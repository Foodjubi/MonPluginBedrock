<?php

declare(strict_types=1);

namespace monplugin;


use monplugin\command\CustomItemCommand;
use monplugin\command\HealStickCommand;
use monplugin\command\SalutCommand;
use monplugin\healstick\HealStick;
use monplugin\items\CustomItemRegistry;
use monplugin\items\VibraniumSword;
use monplugin\listener\PlayerListener;
use monplugin\PocketAdminWeather\PocketAdminWeather;
use monplugin\PocketAdminWeather\WeatherManager;
use monplugin\registry\BlockRegistry;
use monplugin\registry\EntityRegistry;
use monplugin\registry\ItemRegistry;
use pocketmine\plugin\PluginBase;
use pocketmine\event\Listener;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\item\VanillaItems;
use pocketmine\scheduler\ClosureTask;
use monplugin\command\ModeCommande;
use monplugin\libs\invmenu\InvMenuHandler;
use monplugin\items\VibraniumPickaxe;
use monplugin\boss\SummonZombieEmerge;
use monplugin\items\armor\VibraniumArmor;
use monplugin\items\armor\VibraniumArmorItem;
use monplugin\items\armor\VibraniumSetBonus;
use monplugin\rpg\Bucheron;
use pocketmine\player\Player;
use pocketmine\utils\Config;
use monplugin\lootbox\Lootbox;
use monplugin\quest\vibraniumAxe\VibraniumQuest;
use monplugin\charms\HasteCharmEffect;
use monplugin\forge\MagicForge;
use monplugin\forge\MagicForgeBlock;
use monplugin\trade\TradeManager;
/**
 * Classe principale : PocketMine la cree au chargement du plugin.
 */
final class Main extends PluginBase implements Listener{


    private SalutCommand $salutCommand;
    private HealStickCommand $healStickCommand;

    private ModeCommande $modeCommande;

    private CustomItemCommand $customItemCommand;
    private ?VibraniumSetBonus $vibraniumSetBonus = null;
    private Bucheron $bucheron;
    private Lootbox $lootbox;
    private  VibraniumQuest $vibraniumQuest;

    private HasteCharmEffect $hasteCharmEffect;

    private TradeManager $tradeManager;

    protected function onLoad() : void{

        ItemRegistry::register();
        BlockRegistry::register();
        EntityRegistry::register();

        VibraniumQuest::registerContent();
        MagicForgeBlock::register();
    }

	/** Appele une fois quand le serveur active le plugin. */
	protected function onEnable() : void {
		$this->getLogger()->info("MonPlugin est activé ! en mode test !");
        $this->getServer()->getPluginManager()->registerEvents($this, $this);

        if(!InvMenuHandler::isRegistered()){
            InvMenuHandler::register($this);
        }

        $this->tradeManager = new TradeManager($this);
        $this->getServer()->getPluginManager()->registerEvents($this->tradeManager, $this);

        $progress = new Config($this->getDataFolder() . "vibranium_quest.json", Config::JSON);
        $this->vibraniumQuest = new VibraniumQuest($progress, $this->getScheduler());
        $this->vibraniumQuest->registerRecipe($this->getServer());
        $this->getServer()->getPluginManager()->registerEvents($this->vibraniumQuest, $this);

        $data = new Config($this->getDataFolder() . "bucheron.json", Config::JSON);
        $this->bucheron = new Bucheron($data, $this->getScheduler());

        $weatherManager = new WeatherManager();
        $registry = new CustomItemRegistry();
        $healStick = new HealStick($this);

        $registry->register($healStick);
        $registry->register(new PocketAdminWeather($weatherManager));
        $registry->register(new VibraniumPickaxe());
        $registry->register(new VibraniumSword());

        foreach (array_keys(VibraniumArmor::PIECES) as $piece) {
            $registry->register(new VibraniumArmorItem($piece));
        }

        $bonus = new VibraniumSetBonus();
        $this->vibraniumSetBonus = $bonus;

        $this->getScheduler()->scheduleRepeatingTask(
            new ClosureTask(function () use ($bonus): void {
                foreach ($this->getServer()->getOnlinePlayers() as $player) {
                    $bonus->update($player);
                }
            }),
            5
        );

        $this->salutCommand = new SalutCommand();
        $this->healStickCommand = new HealStickCommand($healStick);
        $this->modeCommande = new ModeCommande();
        $this->modeCommande->initialiser($this);
        $this->customItemCommand = new customItemCommand($registry);

        $this->getServer()->getPluginManager()->registerEvents(new PlayerListener($registry), $this);
        $this->getServer()->getPluginManager()->registerEvents($this->bucheron, $this);

        $this->getScheduler()->scheduleRepeatingTask(
            new ClosureTask(function() use ($weatherManager) : void{
                foreach($this->getServer()->getOnlinePlayers() as $player){
                    $weatherManager->sync($player);
                }
            }),
            40
        );

        $this->lootbox = new Lootbox(
            $this->getScheduler(),
            new Config($this->getDataFolder() . "lootbox_pending.json", Config::JSON)
        );

        $this->getServer()->getPluginManager()->registerEvents($this->lootbox, $this);

        $this->hasteCharmEffect = new HasteCharmEffect();
        $this->getScheduler()->scheduleRepeatingTask(
            new ClosureTask(function() : void{
                foreach($this->getServer()->getOnlinePlayers() as $player){
                    $this->hasteCharmEffect->update($player);
                }
            }),
            1
        );

        MagicForge::enable($this);

        $this->getLogger()->info("MonPlugin : registre et météo prêts.");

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
        if($command->getName() === "customitem"){
            return $this->customItemCommand->execute($sender, $args);
        }
        if($command->getName() === "fossoyeur"){
            return SummonZombieEmerge::execute($sender);
        }if($command->getName() === "bucheron"){
            if(!$sender instanceof Player){
                $sender->sendMessage("Utilise /bucheron depuis Minecraft.");
                return true;
            }

            $this->bucheron->openMenu($sender);
            return true;
        }

        if($command->getName() === "lootbox"){
            return $this->lootbox->give($sender);
        }

        if($command->getName() === "quetevibranium"){
            return $this->vibraniumQuest->spawnMentor($sender);
        }
        if($command->getName() === "trade"){
            return $this->tradeManager->execute($sender, $args);
        }

        return false;

    }

	/** Appele quand le serveur s'arrete (commande stop). */
	protected function onDisable() : void {
		$this->getLogger()->info("MonPlugin est désactivé.");

        foreach ($this->getServer()->getOnlinePlayers() as $player) {
            $this->vibraniumSetBonus?->clear($player);
        }
	}
}

