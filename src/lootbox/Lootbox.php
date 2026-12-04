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
    private array $spinning =  [];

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

        $event->cancel();

        $player = $event->getPlayer();
        $id = $player->getUniqueId()->toString();
        $position = $event->getBlock()->getPosition();
        $key = $this->blockKey($position);

        if(isset($this->reserved[$key]) || isset($this->opening[$id]) || isset($this->spinning[$id])){
            $player->sendMessage("§eUne roue est deja en cours");
            return;
        }

        $this->deliver($player, $id);
        $this->reserved[$key] = true;
        $this->opening[$id] = true;

        $this->scheduler->scheduleDelayedTask(
            new ClosureTask(function() use ($player, $position, $key, $id) : void{
                // Le joueur a pu se déconnecter ou changer de monde entre-temps.
                if(!$player->isConnected() || !$position->isValid() || $player->getWorld() !== $position->getWorld()){
                    // On libère le coffret et le joueur pour qu'ils puissent réessayer.
                    unset($this->reserved[$key], $this->opening[$id]);
                    return;
                }

                $this->openWheel($player, $position, $key, $id);
            }),
            2
        );
    }

    public function onBreak(BlockBreakEvent $event) : void{
        if($event->getBlock() instanceof LootboxBlock && isset($this->reserved[$this->blockKey($event->getBlock()->getPosition())])){
            $event->cancel();
        }
    }

    public function onJoin(PlayerJoinEvent $event) : void{
        $player = $event->getPlayer();
        $this->deliver($player, $player->getUniqueId()->toString());
    }

    public function onQuit(PlayerQuitEvent $event) : void{
        $id = $event->getPlayer()->getUniqueId()->toString();
        unset($this->spinning[$id]);
    }

    private function openWheel(Player $player, Position $position, string $key, string $id) : void{
        $menu = InvMenu::create(InvMenu::TYPE_DOUBLE_CHEST);
        $menu->setName("§6Coffret des runes §8• §fRoue du butin");
        $menu->setListener(InvMenu::readonly());

        $inventory = $menu->getInventory();
        $glass = VanillaBlocks::STAINED_GLASS_PANE()->setColor(DyeColor::BLACK)->asItem()->setCustomName(" ");

        for($slot = 0; $slot < $inventory->getSize(); ++$slot){
            $inventory->setItem($slot, $glass);
        }

        $inventory->setItem(self::POINTER_SLOT, VanillaItems::NETHER_STAR()->setCustomName("§6▲ Lot sélectionné"));
        $inventory->setItem(self::STATUS_SLOT, VanillaItems::CLOCK()->setCustomName("§eLa roue tourne…"));

        $winner = LootWheel::draw();
        $offset = LootWheel::offsetForWinner($winner, self::STEPS);
        $this->drawWheel($inventory, $offset);

        $menu->send($player, callback: function(bool $opened) use ($inventory, $player, $position, $key, $id, $winner, $offset){
            unset($this->reserved[$key], $this->opening[$id]);

            if(!$opened || !$player->isConnected() || !$position->isValid() || $player->getWorld() !== $position->getWorld()){
                return;
            }

            $world = $position->getWorld();

            if(!$world->getBlock($position) instanceof LootboxBlock){
                $player->sendMessage("§cLe coffret a disparu avant l'ouverture.");
                $player->removeCurrentWindow();
                return;
            }

            $this->pending->set($id, $winner);
            $this->pending->save();
            $world->setBlock($position, VanillaBlocks::AIR());
            $this->spinning[$id] = $player;
            $this->animate($player, $inventory, $id, $winner, $offset, 1);
        });
    }

    private function drawWheel(Inventory $inventory, int $offset) : void{
        $ids = LootWheel::ids();

        foreach (LootWheel::SLOTS as $index => $slot){
            $id = $ids[LootWheel::wrapIndex($index + $offset)];
            $inventory->setItem($slot, LootWheel::item($id));
        }
    }

    private function animate(Player $player, Inventory $inventory, string $id, string $winner, int $offset, int $step) : void{
        $delay = $step <= 12 ? 2 : ($step <= 19 ? 4 : 7);

        $this->scheduler->scheduleDelayedTask(
            new ClosureTask(function() use ($player, $inventory, $id, $winner, $offset, $step) : void{
                if(($this->spinning[$id] ?? null) !== $player || !$player->isConnected()){
                    return;
                }

                $this->drawWheel($inventory, $offset + $step);

                if($player->getCurrentWindow() === $inventory){
                    $player->getWorld()->addSound($player->getPosition(), new ClickSound(), [$player]);
                }

                if($step < self::STEPS){
                    $this->animate($player, $inventory, $id, $winner, $offset, $step + 1);
                    return;
                }

                unset($this->spinning[$id]);

                $inventory->setItem(self::STATUS_SLOT, LootWheel::item($winner)->setCustomName("§aBtutin remis"));

                $this->deliver($player, $id);
            }),
            $delay
        );
    }

    private function deliver(Player $player, string $id) : void{
        $winner = $this->pending->get($id, null);

        if(!is_string($winner) || !isset(LootWheel::PRIZES[$winner])){
            return;
        }

        $item = LootWheel::item($winner);
        $count = $item->getCount();
        $name = $item->getName();
        $this->pending->remove($id);
        $this->pending->save();

        foreach ($player->getInventory()->addItem($item) as $remaining){
            $player->getWorld()->dropItem($player->getPosition(), $remaining);
        }

        $player->getWorld()->addSound($player->getPosition(), new XpCollectSound(), [$player]);

        $player->sendMessage("§aButin récupéré : §f{$count} × {$name}");

    }

    private function blockKey(Position $position) : string{
        // Inclut le monde pour distinguer deux coffrets aux mêmes coordonnées.
        return $position->getWorld()->getId() . ":" .
            $position->getFloorX() . ":" .
            $position->getFloorY() . ":" .
            $position->getFloorZ();
    }

}