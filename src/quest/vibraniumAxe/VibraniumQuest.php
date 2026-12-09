<?php

declare(strict_types=1);

namespace monplugin\quest\vibraniumAxe;

use customiesdevs\customies\block\CustomiesBlockFactory;
use customiesdevs\customies\item\CreativeInventoryInfo;
use customiesdevs\customies\item\CustomiesItemFactory;
use monplugin\blocks\VibraniumOre;
use monplugin\items\VibraniumAxe;
use monplugin\items\VibraniumMaterial;
use pocketmine\command\CommandSender;
use pocketmine\crafting\ExactRecipeIngredient;
use pocketmine\crafting\FurnaceRecipe;
use pocketmine\crafting\FurnaceType;
use pocketmine\entity\Location;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\inventory\FurnaceSmeltEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerEntityInteractEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\item\Item;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskScheduler;
use pocketmine\Server;
use pocketmine\utils\Config;

final class VibraniumQuest implements Listener{

    private const NEW = 0;
    private const MINE = 1;
    private const SMELT = 2;
    private const COMPLETE = 3;
    private const OWNER_TAG = "monplugin_vibranium_quest_owner";

    private array $formRequests = [];

    public function __construct(
        private Config $progress,
        private TaskScheduler $scheduler
    ){}

    public static function registerContent() : void{
        $items = CustomiesItemFactory::getInstance();

        $items->registerItem(
            static fn() => new VibraniumMaterial("Vibranium brut", "raw_vibranium"),
            VibraniumMaterial::RAW_ID
        );

        $items->registerItem(
            static fn() => new VibraniumMaterial("Lingot de Vibranium", "vibranium_ingot"),
            VibraniumMaterial::INGOT_ID
        );

        $items->registerItem(
            static fn() => new VibraniumAxe(),
            VibraniumAxe::IDENTIFIER
        );

        CustomiesBlockFactory::getInstance()->registerBlock(
            static fn() => new VibraniumOre(),
            VibraniumOre::IDENTIFIER,
            new CreativeInventoryInfo(CreativeInventoryInfo::CATEGORY_CONSTRUCTION, "")
        );

        VibraniumMentor::register();
    }

    public function registerRecipe(Server $server) : void{
        $manager = $server->getCraftingManager()->getFurnaceRecipeManager(FurnaceType::FURNACE);
        $raw = $this->item(VibraniumMaterial::RAW_ID);
        $ingot = $this->item(VibraniumMaterial::INGOT_ID);
        $recipe = new FurnaceRecipe($ingot, new ExactRecipeIngredient($raw));
        $manager->register($recipe);
    }

    public function spawnMentor(CommandSender $sender) : bool{
        if(!$sender instanceof Player){
            $sender->sendMessage("Utilise /quetevibranium en jeu, à l'endroit où placer le PNJ.");
            return true;
        }

        $position = $sender->getPosition();
        $world = $sender->getWorld();
        $yaw = $sender->getLocation()->yaw;
        $location = Location::fromObject($position, $world, $yaw);

        $mentor = new VibraniumMentor($location, $sender->getSkin());
        $mentor->setNameTag("§6Forgeron du Vibranium\n§eClic droit");
        $mentor->setNameTagVisible();
        $mentor->setNameTagAlwaysVisible();
        $mentor->setCanSaveWithChunk(true);
        $mentor->spawnToAll();

        $this->openQuest($sender, $mentor);

        return true;
    }

    public function onMentorDamage(EntityDamageEvent $event) : void{
        if($event->getEntity() instanceof VibraniumMentor){
            $event->cancel();
        }
    }

    public function onMentorInteract(PlayerEntityInteractEvent $event) : void{
        $mentor = $event->getEntity();

        if($event->isCancelled() || !$mentor instanceof VibraniumMentor){
            return;
        }

        $event->cancel();
        $this->openQuest($event->getPlayer(), $mentor);
    }

    public function onQuit(PlayerQuitEvent $event) : void{
        unset($this->formRequests[$event->getPlayer()->getUniqueId()->toString()]);
    }

    private function openQuest(Player $player, VibraniumMentor $mentor) : void{
        $id = $player->getUniqueId()->toString();
        if(isset($this->formRequests[$id])){
            return;
        }

        $stage = $this->stage($player);
        [$screen, $message, $label] = match($stage){
            self::NEW => [
                VibraniumQuestForm::INTRO,
                "Je te confie un minerai de Vibranium. Rapporte-moi le lingot fondu et je te donnerai ma hache.",
                "Accepter la quête",
            ],
            self::MINE => [
                VibraniumQuestForm::MINE,
                "Pose et casse le minerai en survie avec une pioche adaptée. Ramasse le Vibranium brut.",
                "",
            ],
            self::SMELT => [
                VibraniumQuestForm::SMELT,
                "Fais fondre le Vibranium brut dans un four classique, puis rapporte-moi le lingot.",
                "Rendre mon lingot",
            ],
            default => [
                VibraniumQuestForm::COMPLETE,
                "Tu m'as rapporté le lingot. La hache en Vibranium est à toi.",
                "",
            ],
        };

        $request = new \stdClass();
        $this->formRequests[$id] = $request;

        $release = function() use ($id, $request) : bool{
            if(($this->formRequests[$id] ?? null) !== $request){
                return false;
            }

            unset($this->formRequests[$id]);
            return true;
        };

        $action = $label === "" ? null : function(Player $viewer) use ($mentor, $stage) : void{
            if(!$this->nearMentor($viewer, $mentor) || $this->stage($viewer) !== $stage){
                $this->showNotice($viewer, "Reparle au Forgeron pour actualiser ta quête.");
                return;
            }

            if($stage === self::NEW){
                $this->start($viewer);
            }elseif($stage === self::SMELT){
                $this->claim($viewer);
            }
        };

        $form = new VibraniumQuestForm($screen, $message, $label, $action, $release);
        $this->scheduler->scheduleDelayedTask(new ClosureTask(
            function() use ($id, $player, $mentor, $request, $form, $release) : void{
                if(($this->formRequests[$id] ?? null) !== $request){
                    return;
                }
                if(!$this->nearMentor($player, $mentor)){
                    $release();
                    return;
                }
                $player->sendForm($form);
            }
        ), 2);

        $this->scheduler->scheduleDelayedTask(new ClosureTask(
            function() use ($release) : void{
                $release();
            }
        ), 2400);
    }

    private function showNotice(Player $player, string $message) : void{
        $player->sendTip($message);
    }

    public function onOreBreak(BlockBreakEvent $event) : void{
        if($event->isCancelled() || !$event->getBlock() instanceof VibraniumOre){
            return;
        }

        $player = $event->getPlayer();

        if(!$player->isSurvival(true)){
            $event->cancel();
            $this->showNotice($player, "Passe en mode Survie pour miner ce bloc.");
            return;
        }

        if($this->stage($player) !== self::MINE){
            $event->cancel();
            $this->showNotice($player, "Tu peux casser ce minerai pendant l'étape de minage du Forgeron.");
            return;
        }

        if(!$event->getBlock()->getBreakInfo()->isToolCompatible($event->getItem())){
            $event->cancel();
            $this->showNotice($player, "Il te faut une pioche en fer ou mieux pour casser ce minerai.");
            return;
        }

        $owner = $player->getUniqueId()->toString();
        $event->setDrops([$this->taggedItem(VibraniumMaterial::RAW_ID, $owner)]);
        $this->setStage($player, self::SMELT);
        $this->showNotice($player, "Minerai cassé ! Ramasse le brut et fais-le fondre dans un four classique avec du charbon.");
    }

    public function onSmelt(FurnaceSmeltEvent $event) : void{
        if($event->isCancelled() || $event->getSource()->getTypeId() !== $this->item(VibraniumMaterial::RAW_ID)->getTypeId()){
            return;
        }

        $owner = $event->getSource()->getNamedTag()->getString(self::OWNER_TAG, "");

        if($owner !== ""){
            $result = $this->taggedItem(VibraniumMaterial::INGOT_ID, $owner);
            $event->setResult($result->setCount($event->getResult()->getCount()));
        }
    }

    private function start(Player $player) : void{
        if($this->stage($player) !== self::NEW){
            return;
        }

        $ore = CustomiesBlockFactory::getInstance()->get(VibraniumOre::IDENTIFIER)->asItem();

        if(!$player->getInventory()->canAddItem($ore)){
            $this->showNotice($player, "Ton inventaire est plein. Libère une place, puis reparle au Forgeron.");
            return;
        }

        $player->getInventory()->addItem($ore);
        $this->setStage($player, self::MINE);
        $this->showNotice($player, "Quête acceptée ! Pose ton minerai, puis casse-le avec une pioche en fer ou mieux.");
    }

    private function claim(Player $player) : void{
        if($this->stage($player) !== self::SMELT){
            return;
        }

        $proof = $this->taggedItem(VibraniumMaterial::INGOT_ID, $player->getUniqueId()->toString());
        $inventory = $player->getInventory();
        $found = false;

        foreach($inventory->getContents() as $stack){
            if($stack->equals($proof, true, true)){
                $found = true;
                break;
            }
        }

        if(!$found){
            $this->showNotice($player, "Je n'ai pas trouvé ton lingot. Fais fondre le brut de ta quête et prends le lingot dans la sortie du four.");
            return;
        }

        $inventory->removeItem($proof);

        foreach($inventory->addItem($this->item(VibraniumAxe::IDENTIFIER)) as $leftover){
            $player->getWorld()->dropItem($player->getPosition(), $leftover);
        }

        $this->setStage($player, self::COMPLETE);
        $this->showNotice($player, "Récompense reçue : une hache en Vibranium.");
    }

    private function nearMentor(Player $player, VibraniumMentor $mentor) : bool{
        if(!$player->isConnected() || $mentor->isClosed() || $player->getWorld() !== $mentor->getWorld()){
            return false;
        }

        return $player->getPosition()->distanceSquared($mentor->getPosition()) <= 36;
    }

    private function item(string $identifier) : Item{
        return CustomiesItemFactory::getInstance()->get($identifier);
    }

    private function taggedItem(string $identifier, string $owner) : Item{
        $item = $this->item($identifier);
        $tag = $item->getNamedTag();
        $tag->setString(self::OWNER_TAG, $owner);

        return $item->setNamedTag($tag);
    }

    private function stage(Player $player) : int{
        return (int) $this->progress->get($player->getUniqueId()->toString(), self::NEW);
    }

    private function setStage(Player $player, int $stage) : void{
        $this->progress->set($player->getUniqueId()->toString(), $stage);
        $this->progress->save();
    }
}