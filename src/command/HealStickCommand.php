<?php
declare(strict_types=1);
namespace monplugin\command;

use monplugin\healstick\HealStick;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
class HealStickCommand{

    private HealStick $healStick;

    public function __construct(HealStick $healStick){
        $this->healStick = $healStick;
    }

    public function execute(CommandSender $sender): bool {
        if(!$sender instanceof Player){
            $sender->sendMessage("Commande réservé aux joueurs.");
            return true;
        }

        $stick = $this->healStick->createItem();

        if(!$sender->getInventory()->canAddItem($stick)){
            $sender->sendMessage(TextFormat::RED . "Inventaire plein !");
            return true;
        }

        $sender->getInventory()->addItem($stick);
        $sender->sendMessage(TextFormat::GREEN . "HealStick obtenue");
        return true;


    }


}