<?php

namespace monplugin\lootbox;
use customiesdevs\customies\block\CustomiesBlockFactory;
use monplugin\libs\invmenu\InvMenu;
use pocketmine\block\VanillaBlocks;
use pocketmine\block\utils\DyeColor;
use pocketmine\command\CommandSender;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\inventory\Inventory;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskScheduler;
use pocketmine\utils\Config;
use pocketmine\world\Position;
use pocketmine\world\sound\ClickSound;
use pocketmine\world\sound\XpCollectSound;
class Lootbox implements Listener{

    private const STEPS = 24;
    private const POINTER_SLOT = 13;
    private const STATUS_SLOT = 22;

    private array $reserved = [];
    private array $opening = [];
    private array $spining =  [];

    public function __construct(
        private TaskScheduler $scheduler,
        private Config $pending
    ) {}

    public function give(CommandSender $sender) : bool{
        if(!$sender instanceof Player){
            $sender->sendMessage("§cUtilise /lootbox depuis Minecraft");
            return true;
        }
        $box = CustomiesBlockFactory::getInstance()->get(LootboxBlock::IDENTIFIER)->asItem();

        if(!$sender->getInventory()->canAddItem($box)){
            $sender->sendMessage("§cTon inventaire est plein.");
            return true;
        }

        $sender->getInventory()->addItem($box);
        $sender->sendMessage("§aPose ton Coffret des runes, puis fais un clic droit dessus.");

        return true;

    }

    public function onInteract(PlayerInteractEvent $event) : void{
        if($event->isCancelled() || $event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK || !$event->getBlock() instanceof LootboxBlock){
            return;
        }
    }

}