<?php
declare(strict_types=1);
namespace monplugin\command;
use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;

final class SalutCommand {
    public function execute(CommandSender $sender): bool{
        $name = $sender->getName();
        $sender->sendMessage(TextFormat::BLUE . "Salut " . TextFormat::RED . $name . TextFormat::BLUE .' !!');
        return true;
    }
}