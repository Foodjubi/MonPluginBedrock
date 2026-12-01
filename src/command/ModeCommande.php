<?php

namespace monplugin\command;

use monplugin\Main;
use monplugin\libs\invmenu\InvMenu;
use monplugin\libs\invmenu\InvMenuHandler;
use monplugin\libs\invmenu\transaction\DeterministicInvMenuTransaction;
use pocketmine\command\CommandSender;
use pocketmine\item\VanillaItems;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\block\VanillaBlocks;
use pocketmine\block\utils\DyeColor;


class ModeCommande {

    private const PERMISSION = "monplugin.command.mode";

    public function initialiser(Main $plugin) : void {
        if(!InvMenuHandler::isRegistered()){
            InvMenuHandler::register($plugin);
        }
    }

    public function execute(CommandSender $sender) : bool {
        if(!$sender instanceof Player){
            $sender->sendMessage("Cette commande se fait en jeu");
        }
        if($sender->hasPermission(self::PERMISSION)){
            $sender->sendMessage("§cTu n'as pas la perm d'utiliser cette commande");
        }

        $menu = $this->createMenu();
        $menu->send($sender, callback: function(bool $succes) use ($sender) : void{
            if($succes && $sender->isConnected()){
                $sender->sendMessage("§cImpossible d'ouvrir le menu.");
            }
        });
        return true;
    }

    private function createMenu() : InvMenu{
        $menu = InvMenu::create(InvMenu::TYPE_DOUBLE_CHEST);
        $menu->setClickable(false);
        $menu->setName("§6Choisis ton mode de jeu");
        $inventaire = $menu->getInventory();
        for($i = 0; $i < $inventaire->getCount(); $i++){
            if($i === 20){
                $inventaire->setItem(20, VanillaItems::IRON_SWORD()->setCustomName("§aSurvie"));
            }
            elseif ($i === 22){
                $inventaire->setItem(22, VanillaItems::DIAMOND()->setCustomName("§bCréatif"));
            }
            elseif ($i === 24){
                $inventaire->setItem(24, VanillaItems::BOOK()->setCustomName("§eSpectateur"));
            }
            $inventaire->setIntem($i, VanillaBlocks::STAINED_GLASS_PANE()->setColor(DyeColor::BLACK)->asItem()->setCustomName(" "));
        }
        $menu->setListener(InvMenu::readonly(function(DeterministicInvMenuTransaction $click) use ($menu) : void{
            $action = $click->getAction();
            if($action->getInventory() !== $menu->getInventory()){
                return;
            }
            $case = $action->getSlot();
            if($case !== 20 && $case !== 22 && $case !== 24){
                return;
            }

            $click->then(function(Player $player) use ($menu, $case) : void{
                if($player->isConnected()){
                    return;
                }
                if(!$player->hasPermission(self::PERMISSION)){
                    $player->sendMessage("§cTu n'as plus la permission");
                    return;
                }
                if($player->getCurrentWindow() !== $menu->getInventory()){
                    return;
                }
                if($case === 20){
                    $mode = GameMode::SURVIVAL;
                    $name = "Survie";
                }elseif ($case === 22){
                    $mode = GameMode::CREATIVE;
                    $name = "Creatif";
                }elseif ($case === 24){
                    $mode = GameMode::SPECTATOR;
                    $name = "Spectateur";
                }

                $player->removeCurrentWindow();
                if($player->getGamemode() === $mode){
                    $player->sendMessage("§eTu es déjâ en mode ${name}}.");
                }
                if($player->setGamemode($mode)){
                    $player->sendMessage("§aMode de jeu : ${name}");
                }else{
                    $player->sendMessage("§cLe changement de mode a été refusé");
                }
            });
        }));
        return $menu;
    }


}