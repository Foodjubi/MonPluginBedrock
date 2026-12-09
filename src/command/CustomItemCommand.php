<?php
declare(strict_types=1);
namespace monplugin\command;

use monplugin\items\CustomItemRegistry;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

final class CustomItemCommand{

    private CustomItemRegistry $registry;

    public function __construct(CustomItemRegistry $registry){
        $this->registry = $registry;
    }

    public function execute(CommandSender $sender, array $args){

        if(!$sender instanceof Player){
            $sender->sendMessage("§cCette commande doit etre effectué par un joueur");
            return true;
        }

        if(!$sender->hasPermission("monplugin.command.customitem")){
            $sender->sendMessage("§cTu n'as pas la permission");
            return true;
        }

        $id = strtolower($args[0] ?? "");
        $customItem = $this->registry->get($id);

        if($customItem === null){
            $sender->sendMessage("§e/customitem " . implode("|", $this->registry->getIds()));
            return true;
        }

        $item = $customItem->createItem();

        if(!$sender->getInventory()->canAddItem($item)){
            $sender->sendMessage("§cTon inventaire est plein");
            return true;
        }

        $sender->getInventory()->addItem($item);
        $sender->sendMessage("§aItem reçu : " . $id);

        return true;

    }

}