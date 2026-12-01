<?php

namespace monplugin\command;

use monplugin\healstick\HealStick;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
class HealStickCommand{

    private HealStick $healStick;

    public function __construct(){
        $this->healStick = $healStick;
    }

    public function execute(CommandSender $sender): bool {
        if(!$sender instanceof Player){
            $sender->sendMessage("Commande réservé aux joueurs.");
            return true;
        }

        $stick = VanillaItems::STICK();
        $stick->setCustomName(TextFormat::GREEN . "Healstick");

        $tag = $stick->getNamedTag();
        $tag->setByte("monplugin_healstick", 1);

        $stick->setNamedTag($tag);
        if(!$sender->getInventory()->canAddItem($stick)){
            $sender->sendMessage(TextFormat::RED . "Inventaire plein !");
            return true;
        }

        $sender->getInventory()->addItem($stick);
        $sender->sendMessage(TextFormat::GREEN . "HealStick obtenue");
        return true;


    }


}