<?php

declare(strict_types=1);

namespace monplugin;

use pocketmine\plugin\PluginBase;

/**
 * Classe principale : PocketMine la cree au chargement du plugin.
 */
final class Main extends PluginBase {

	/** Appele une fois quand le serveur active le plugin. */
	protected function onEnable() : void {
		$this->getLogger()->info("MonPlugin est activé ! en mode test !");
	}

	/** Appele quand le serveur s'arrete (commande stop). */
	protected function onDisable() : void {
		$this->getLogger()->info("MonPlugin est désactivé.");
	}
}

