<?php

declare(strict_types=1);

namespace monplugin\trade;

use pocketmine\command\CommandSender; // Type d'une personne ou de la console qui envoie une commande.
use pocketmine\event\Listener; // Permet de recevoir les événements PocketMine.
use pocketmine\event\player\PlayerDeathEvent; // Signale qu'un joueur est mort.
use pocketmine\event\player\PlayerQuitEvent; // Signale qu'un joueur s'est déconnecté.
use pocketmine\player\Player; // Type d'un joueur.
use pocketmine\plugin\PluginBase; // Donne accès au plugin et à son serveur.
use pocketmine\scheduler\ClosureTask; // Exécute une fonction après un délai.

class TradeManager implements Listener{

    private const int INVITE_TICKS = 600;

    private array $sessions = [];

    public function __construct(private readonly PluginBase $plugin){}

    public function execute(CommandSender $sender, array $args) : bool {

        if(!$sender instanceof Player){
            $sender->sendMessage("Cette commande s'utilise en jeu");

            return true;
        }

        $action = $args[0] ?? "";

        $id = $sender->getUniqueId()->toString();

        $trade = $this->sessions[$id] ?? null;

        switch (strtolower($action)) {
            case "":
                if($trade !== null && $trade->accepted){
                    $this->openEditor($sender, $trade);
                    break;
                }
                $sender->sendMessage("§e/trade <pseudo> · /trade accepter · /trade annuler");
                break;

            case "accepter":
                $this->accept($sender, $trade);
                break;

            case "voir":
                if($trade !== null && $trade->accepted){
                    $this->openReview($sender, $trade);
                }else{
                    $sender->sendMessage("§cAucun échange accepté.");
                }
                break;

                case "annuler":
                    if($trade === null){
                        $sender->sendMessage("§cAucun échange à annuler.");
                        break;
                    }
                    $this->close($trade, "§eÉchange annulé par " . $sender->getName() . ".");
                    break;

                    default:
                        $this->invite($sender, implode(" ", $args));
                        break;
        }
        return true;
    }

    private function invite(Player $inviter, string $name): void{
        $recipient = $this->plugin->getServer()->getPlayerExact($name);

        if($recipient === null || $recipient === $inviter || !$inviter->isAlive() || !$recipient->isAlive()){
            $inviter->sendMessage("§cChoisis le pseudo exact d'un autre joueur connecté.");
            return;
        }

        $left = $inviter->getUniqueId()->toString();
        $right = $recipient->getUniqueId()->toString();

        if(isset($this->sessions[$left]) || isset($this->sessions[$right])){
            $inviter->sendMessage("§cUn des joueurs a déjà une demande ou un échange en cours.");
            return;
        }

        $trade = new TradeSession($inviter, $recipient);

        $this->sessions[$left] = $trade;
        $this->sessions[$right] = $trade;

        $inviter->sendMessage("§eDemande envoyée à " . $recipient->getName() . ".");
        $recipient->sendMessage("§e" . $inviter->getName() . " propose un échange. /trade accepter ou /trade annuler.");

        $this->plugin->getScheduler()->scheduleDelayedTask(
            new ClosureTask(function() use ($trade, $left) : void {
                if(($this->sessions[$left] ?? null) === $trade && !$trade->accepted){
                    $this->close($trade, "§eLa demande d'échange a expiré.");
                }
            }),
            self::INVITE_TICKS
        );
    }

    private function accept(Player $player, ?TradeSession $trade) : void {
        if($trade === null || $trade->recipient !== $player ||$trade->accepted){
            $player->sendMessage("§cTu n'as pas la demande d'échange à accepter");
            return;
        }

        $trade->accepted = true;
        $trade->notify("§aÉchange accepté. Clique sur tes piles pour les proposer.");

        $this->openEditor($trade->inviter, $trade);
        $this->openEditor($trade->recipient, $trade);
    }

    private function isActive(Player $player, TradeSession $trade) : bool {
        return $player->isConnected() && $player->isAlive() && $trade->accepted && ($this->sessions[$player->getUniqueId()->toString()] ?? null) === $trade;
    }

    private function openEditor(Player $player, TradeSession $trade) : void {

        if(!$this->isActive($player, $trade)){return;}

        TradeEditor::open($player, $trade, fn() : bool => $this->isActive($player, $trade), function() use ($trade) : void{
            ++$trade->revision;
            $trade->ready = [false, false];
            $trade->notify("§eOffre modifiée. Les deux joueurs doivent confirmer la nouvelle offre.");
        },
        function() use($player, $trade) : void{
            $this->plugin->getScheduler()->scheduleDelayedTask(
                new ClosureTask(function() use ($player, $trade) : void{
                    $this->openReview($player, $trade);
                }),
                3
            );
        },
            fn() => $this->close($trade, "§eÉchange annulé par " . $player->getName() . ".")
        );
    }

    private function openReview(Player $player, TradeSession $trade, ?int $detail = null) : void{
        if(!$this->isActive($player, $trade)){return;}

        $revision = $trade->revision;

        $rows = [];

        $status = [];

        foreach ([$trade->inviter, $trade->recipient] as $side => $participant){

            $owner = $participant === $player ? "Ton offre" : "Offre de " . $participant->getName();

            $status[] = $owner . " · " . count($trade->offers[$side]) . " pile(s) · " . ($trade->ready[$side] ? "confirmée" : "en attente");

            foreach ($trade->offers[$side] as $offer){
                $rows[] = ["owner" => $owner, "item" => $offer["stack"], "quantity" => $offer["quantity"]];
            }
        }

        $message = implode("\n", $status);

        if($detail !== null && isset($rows[$detail])){
            $row = $rows[$detail];

            $message .= "\n\n" . $row["quantity"] . " x " . $row["item"]->getName();

            foreach ($row["item"]->getLore() as $line){
                $message .= "\n" . $line;
            }
        }

        $player->sendForm(new TradeForm($message, $rows, function(Player $viewer, int $button) use ($trade, $revision) : void {
            if(!$this->isActive($viewer, $trade)){return;}

            if($button === 1){
                $this->openEditor($viewer, $trade);
                return;
            }

            if($trade->revision !== $revision){
                $viewer->sendMessage("§eL'offre a changé. Vérifie les nouveaux objets avant de confirmer.");
                $this->openReview($viewer, $trade);
                return;
            }

            if($button === 0){
                $this->confirm($trade, $trade->side($viewer));
                return;
            }

            $this->openReview($viewer, $trade, $button - 2);
        }));
    }

    private function confirm(TradeSession $trade, int $side) : void{
        if($trade->offers[0] === [] || $trade->offers[1] === []){
            $trade->notify("§cChacun doit proposer au moins un objet.");
            return;
        }

        $trade->ready[$side] = true;

        if(!$trade->ready[0] || !$trade->ready[1]){
            $trade->notify("§eUn accord reçu. L’autre joueur doit aussi cliquer sur Trade.");
            return;
        }

        $left = $trade->inviter->getInventory();
        $right = $trade->recipient->getInventory();
        $result = TradeInventory::prepare($left, $trade->offers[0],$right, $trade->offers[1]);

        if($result === null){
            $this->close($trade, "§cÉchange annulé. Une pile a changé ou un inventaire manque de place.");
            return;
        }

        $left->setContents($result[0]);
        $right->setContents($result[1]);

        $this->close($trade, "§aÉchange réussi");
    }

    public function close(TradeSession $trade, string $message) : void {
        unset($this->sessions[$trade->inviter->getUniqueId()->toString()]);
        unset($this->sessions[$trade->recipient->getUniqueId()->toString()]);

        $trade->notify($message);
    }

    public function onQuit(PlayerQuitEvent $event) : void{
        $this->cancelFor($event->getPlayer());
    }

    public function onDeath(PlayerDeathEvent $event) : void {
        $this->cancelFor($event->getPlayer());
    }

    private function cancelFor(Player $player) : void{
        $trade = $this->sessions[$player->getUniqueId()->toString()] ?? null;

        if($trade !== null){
            $this->close($trade, "§eÉchange annulé, un joueur n'est plus disponible.");
        }
    }
}