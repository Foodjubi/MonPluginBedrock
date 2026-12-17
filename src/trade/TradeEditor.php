<?php

declare(strict_types=1);

namespace monplugin\trade;

use Closure; // Type d'une fonction qu'on donne en argument.
use monplugin\libs\invmenu\InvMenu; // Bibliothèque d'inventaires déjà présente dans ton plugin.
use monplugin\libs\invmenu\transaction\DeterministicInvMenuTransaction; // Décrit un clic dont le déplacement est annulé.
use pocketmine\item\VanillaItems; // Permet de créer les boutons en papier.
use pocketmine\player\Player; // Type du joueur qui voit l'inventaire.

final class TradeEditor{

    private const int FIRST_OFFER_SLOT = 36;
    private const int OFFER_LIMIT = 9;
    private const int REVIEW_SLOT = 49;
    private const int CANCEL_SLOT = 53;

    public static function open(Player $player, TradeSession $trade, Closure $isActive, Closure $changed, Closure $review, Closure $cancel) : void {
        $menu = InvMenu::create(InvMenu::TYPE_DOUBLE_CHEST);
        $menu->setName("Échange · Clique pour proposer");

        self::render($menu, $player, $trade);

        $menu->setListener(InvMenu::readonly(static function(DeterministicInvMenuTransaction $transaction) use ($menu, $trade, $isActive, $changed, $review, $cancel) : void{
            $slot = $transaction->getAction()->getSlot();
            $displayed = $transaction->getOut();
            $transaction->then(static function (Player $viewer) use ($menu, $trade, $isActive, $changed, $review, $cancel, $slot, $displayed) : void {

                if(!$isActive() || $viewer->getCurrentWindow() !== $menu->getInventory()){return;}
                if($slot === self::REVIEW_SLOT){
                    $viewer->removeCurrentWindow();
                    $review();
                    return;
                }
                if($slot === self::CANCEL_SLOT){
                    $viewer->removeCurrentWindow();
                    $cancel();
                    return;
                }

                $side = $trade->side($viewer);

                if($slot < self::FIRST_OFFER_SLOT){

                    $stack = $viewer->getInventory()->getItem($slot);

                    if(!$stack->equalsExact($displayed) || $stack->isNull()){
                        self::render($menu, $viewer, $trade);
                        return;
                    }

                    if(isset($trade->offers[$side][$slot])){
                        unset($trade->offers[$side][$slot]);
                    }elseif (count($trade->offers[$side]) < self::OFFER_LIMIT){
                        $trade->offers[$side][$slot] = ["stack" => clone $stack, "quantity" => $stack->getCount()];
                    }else {
                        $viewer->sendMessage("§eTu peux proposer jusqu'à 9 piles.");
                        return;
                    }

                }
                else{
                    $sourceSlot = array_keys($trade->offers[$side])[$slot - self::FIRST_OFFER_SLOT] ?? null;
                    if($sourceSlot === null || !$trade->offers[$side][$sourceSlot]["stack"]->equalsExact($displayed)){return;}

                    unset($trade->offers[$side][$sourceSlot]);
                }

                $changed();
                self::render($menu, $viewer, $trade);
            });
        }));

        $menu->send($player, null, static function(bool $opened) use ($player) : void {
            if(!$opened && $player->isConnected()){
                $player->sendMessage("§cL'inventaire d'échange n'a pas pu s'ouvrir. Réessaie avec /trade.");
            }
        });
    }

    private static function render(InvMenu $menu, Player $player, TradeSession $trade) : void {

        $items = $player->getInventory()->getContents();

        $slot = self::FIRST_OFFER_SLOT;

        foreach ($trade->offers[$trade->side($player)] as $offer){
            $items[$slot++] = clone $offer["stack"];
        }

        $items[self::REVIEW_SLOT] = VanillaItems::PAPER()->setCustomName("§aVoir les offres et confirmer");
        $items[self::CANCEL_SLOT] = VanillaItems::PAPER()->setCustomName("§cAnnuler l'échange");
        $menu->getInventory()->setContents($items);
    }

}