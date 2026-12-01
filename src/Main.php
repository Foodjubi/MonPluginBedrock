<?php

declare(strict_types=1);

namespace monplugin;

use pocketmine\plugin\PluginBase;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\utils\TextFormat;

/**
 * Classe principale : PocketMine la cree au chargement du plugin.
 */
final class Main extends PluginBase implements Listener{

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

	/** Appele quand le serveur s'arrete (commande stop). */
	protected function onDisable() : void {
		$this->getLogger()->info("MonPlugin est désactivé.");
	}
}

