<?php

declare(strict_types=1);

namespace monplugin;

use monplugin\command\HealStickCommand;
use monplugin\command\SalutCommand;
use monplugin\healstick\HealStick;
use monplugin\listener\PlayerListener;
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
use pocketmine\world\biome\HellBiome;
use pocketmine\world\sound\XpCollectSound;
use pocketmine\world\particle\HappyVillagerParticle;
use pocketmine\scheduler\ClosureTask;
use monplugin\command\ModeCommande;

/**
 * Classe principale : PocketMine la cree au chargement du plugin.
 */
final class Main extends PluginBase implements Listener{

    private SalutCommand $salutCommand;
    private HealStickCommand $healStickCommand;

    private ModeCommande $modeCommande;


	/** Appele une fois quand le serveur active le plugin. */
	protected function onEnable() : void {
		$this->getLogger()->info("MonPlugin est activé ! en mode test !");
        $this->getServer()->getPluginManager()->registerEvents($this, $this);


        $healStick = new HealStick($this);
        $this->getServer()->getPluginManager()->registerEvents(new PlayerListener($healStick), $this);
        $this->healStickCommand  = new HealStickCommand($healStick);

        $this->salutCommand = new SalutCommand();

        $this->modeCommande = new ModeCommande();
        $this->modeCommande->initialiser($this);
	}
    public function onCommand(CommandSender $sender, Command $command, string $label, array $args): bool{


        if($command->getName() === "salut"){
            return $this->salutCommand->execute($sender);
        }

        if($command->getName() === "healstick"){
            return $this->healStickCommand->execute($sender);
        }
        if($command->getName() === "mode"){
            return $this->modeCommande->execute($sender);
        }

        return false;

    }

	/** Appele quand le serveur s'arrete (commande stop). */
	protected function onDisable() : void {
		$this->getLogger()->info("MonPlugin est désactivé.");
	}
}

