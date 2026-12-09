<?php

namespace monplugin\lootbox;

use customiesdevs\customies\block\CustomiesBlockFactory;
use pocketmine\block\VanillaBlocks;
use pocketmine\command\CommandSender;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskScheduler;
use pocketmine\utils\Config;
use pocketmine\world\Position;
use pocketmine\world\sound\ClickSound;
use pocketmine\world\sound\XpCollectSound;
final class Lootbox implements Listener{

    private const STEPS = 24;
    private const CENTER_INDEX = 3;
    private const REACH = 6;

    private array $previewing = [];
    private array $spinning = [];

    public function __construct(
        private TaskScheduler $scheduler,
        private Config $pending
    ){}

    public function give(CommandSender $sender) : bool{
        if(!$sender instanceof Player){
            $sender->sendMessage("§cUtilise /lootbox depuis Minecraft.");
            return true;
        }

        // Customies retrouve le bloc. asItem() le rend transportable.
        $box = CustomiesBlockFactory::getInstance()
            ->get(LootboxBlock::IDENTIFIER)
            ->asItem();

        if(!$sender->getInventory()->canAddItem($box)){
            $sender->sendMessage("§cTon inventaire est plein.");
            return true;
        }

        $sender->getInventory()->addItem($box);
        $sender->sendMessage("§aPose ton coffret puis fais un clic droit dessus.");

        return true;
    }

    public function onInteract(PlayerInteractEvent $event) : void{
        if($event->isCancelled() || $event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK){
            return;
        }

        $block = $event->getBlock();

        if(!$block instanceof LootboxBlock){
            return;
        }


        $event->cancel();

        $player = $event->getPlayer();
        $id = $player->getUniqueId()->toString();


        if(isset($this->previewing[$id]) || isset($this->spinning[$id])){
            return;
        }

        $position = $block->getPosition();
        $this->previewing[$id] = $player;

        $this->scheduler->scheduleDelayedTask(
            new ClosureTask(function() use ($player, $position, $id) : void{

                if(($this->previewing[$id] ?? null) !== $player){
                    return;
                }

                if(!$this->canUseBox($player, $position)){
                    unset($this->previewing[$id]);
                    return;
                }

                $this->openPreview($player, $id, $position);
            }),
            2
        );
    }

    public function onJoin(PlayerJoinEvent $event) : void{
        $player = $event->getPlayer();

        $this->deliver($player, $player->getUniqueId()->toString());
    }

    public function onQuit(PlayerQuitEvent $event) : void{
        $id = $event->getPlayer()->getUniqueId()->toString();

        unset($this->previewing[$id], $this->spinning[$id]);
    }

    private function canUseBox(Player $player, Position $position) : bool{
        if(!$player->isConnected() || !$position->isValid() || $player->getWorld() !== $position->getWorld()){
            return false;
        }

        $maxDistanceSquared = self::REACH * self::REACH;

        if($player->getPosition()->distanceSquared($position) > $maxDistanceSquared){
            return false;
        }

        return $position->getWorld()->getBlock($position) instanceof LootboxBlock;
    }

    public function openPreview(Player $player, string $id, Position $position) : void{

        $lines = [];

        foreach (LootWheel::PRIZES as $prizeId => [$count, , $name]){

            $chance = number_format(LootWheel::chancePercent($prizeId), 2, ",", " ");

            $lines[] = "§f{$name} §7×{$count} §8· §a{$chance} %";

        }

        $player->sendForm(new LootboxPreviewForm(

            implode("\n", $lines),

            function(Player $viewer, bool $start) use ($id, $position) : void{

                if(($this->previewing[$id] ?? null) !== $viewer){
                    return;
                }

                unset($this->previewing[$id]);

                if($start){
                    $this->startRoll($viewer, $id, $position);
                }

            }
        ));

    }

    private function startRoll(Player $player, string $id, Position $position) : void{


        if(isset($this->spinning[$id]) || !$this->canUseBox($player, $position)){

            $player->sendMessage("§cCe coffret n’est plus disponible.");
            return;

        }


        $this->deliver($player, $id);

        $winner = LootWheel::draw();
        $offset = LootWheel::offsetForWinner($winner, self::STEPS, self::CENTER_INDEX);


        $this->pending->set($id, $winner);
        $this->pending->save();

        $position->getWorld()->setBlock($position, VanillaBlocks::AIR());

        $this->spinning[$id] = $player;


        $this->scheduler->scheduleDelayedTask(new ClosureTask(
            function() use ($player, $id, $offset) : void{
                if(($this->spinning[$id] ?? null) !== $player || !$player->isConnected()){
                    return;
                }
                // Deux ticks laissent au formulaire de départ le temps de se fermer.
                $player->sendForm(new LootboxRouletteForm($offset));
                $this->animate($player, $id, 1);
            }
        ), 2);
    }

    private function delayForStep(int $step) : int{
        if($step <= 12){
            return 2;
        }

        if($step <= 19){
            return 4;
        }

        return 7;
    }

    private function animate(Player $player, string $id, int $step) : void{
        $this->scheduler->scheduleDelayedTask(new ClosureTask(
            function() use ($player, $id, $step) : void{
                if(($this->spinning[$id] ?? null) !== $player || !$player->isConnected()){
                    return;
                }

                if($step < self::STEPS){
                    // L'interface anime les images. PHP règle le rythme du son.
                    $player->getWorld()->addSound($player->getPosition(), new ClickSound(), [$player]);
                    $this->animate($player, $id, $step + 1);
                    return;
                }

                unset($this->spinning[$id]);
                $this->deliver($player, $id);
            }
        ), $this->delayForStep($step));
    }


    private function deliver(Player $player, string $id) : void{
        $winner = $this->pending->get($id, null);

        if(!is_string($winner) || !isset(LootWheel::PRIZES[$winner])){
            return;
        }

        $item = LootWheel::item($winner);
        [$count, , $name] = LootWheel::PRIZES[$winner];


        $this->pending->remove($id);
        $this->pending->save();

        
        foreach($player->getInventory()->addItem($item) as $remaining){
            $player->getWorld()->dropItem($player->getPosition(), $remaining);
        }

        $player->getWorld()->addSound(
            $player->getPosition(),
            new XpCollectSound(),
            [$player]
        );
        $player->sendMessage("§aVous avez gagné §f{$count} × {$name}§a !");
    }


}