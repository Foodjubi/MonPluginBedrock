<?php

declare(strict_types=1);

namespace monplugin;

use pocketmine\plugin\PluginBase;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\utils\TextFormat;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\item\VanillaItems;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\item\Item;


/**
 * Classe principale : PocketMine la cree au chargement du plugin.
 */
final class Main extends PluginBase implements Listener{

    private array $healCooldowns = [];

	/** Appele une fois quand le serveur active le plugin. */
	protected function onEnable() : void {
		$this->getLogger()->info("MonPlugin est activé ! en mode test !");
        $this->getServer()->getPluginManager()->registerEvents($this, $this);
	}


    public function onJoin(PlayerJoinEvent $event): void{
        $player = $event->getPlayer();
        $name = $player->getName();

        $this->getServer()->broadcastMessage(TextFormat::GOLD . 'Bienvenue ' . TextFormat::RED . $name . TextFormat::GOLD . ' sur le server !!');
        $player->sendMessage(TextFormat::GOLD . 'Bienvenue ' . TextFormat::RED . $name . TextFormat::GOLD . ' à toi !!!');
    }

    public function onCommand(CommandSender $sender, Command $command, string $label, array $args): bool{
        if($command->getName() === "salut"){
            $name = $sender->getName();
            $sender->sendMessage(TextFormat::BLUE . "Salut " . TextFormat::RED . $name . TextFormat::BLUE .' !!');
            return true;
        }
        if($command->getName() === "healstick"){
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
            }

            $sender->getInventory()->addItem($stick);
            $sender->sendMessage(TextFormat::GREEN . "HealStick obtenue");
            return true;

        }
        return false;
    }

    private function heal(Player $player, Item $item) : void{
        if($item->getNamedTag()->getByte("monplugin_healstick", 0) !== 1){
            return;
        }

        $id = $player->getUniqueId()->toString();
        $now = microtime(true);
        $next = $this->healCooldowns[$id] ?? 0;
        if($now < $next){
            $player->sendMessage("Attends " . ceil($next - $now) . " s.");
            return;
        }
        if($player->getHealth(min($player->getHealth() >= $player->getMaxHealth()))) {
            $player->sendMessage("Ta vie est deja pleine");
        }

        $player->setHealth(min($player->getHealth() >= $player->getMaxHealth()), true);
        $this->healCooldowns[$id] = $now + 5;
        $player->sendMessage(TextFormat::GREEN . "Soin effectué avec succès !");
    }

    public function OnItemUse(PlayerItemUseEvent $event): void{
        $this->heal($event->getPlayer(), $event->getItem());
    }

	/** Appele quand le serveur s'arrete (commande stop). */
	protected function onDisable() : void {
		$this->getLogger()->info("MonPlugin est désactivé.");
	}
}

