<?php

declare(strict_types=1);

namespace monplugin\forge;

use pocketmine\event\entity\EntityDamageByEntityEvent; // Événement déclenché quand une entité en frappe une autre.
use pocketmine\event\entity\EntityDamageEvent; // Contient les identifiants des causes de dégâts.
use pocketmine\event\entity\EntityRegainHealthEvent; // Permet de demander un soin à PocketMine.
use pocketmine\event\Listener; // Permet à PocketMine d'enregistrer les méthodes qui écoutent les événements.
use pocketmine\event\player\PlayerInteractEvent; // Donne accès aux clics d'un joueur sur les blocs.
use pocketmine\item\Item; // Type de l'objet que le menu a trouvé dans la main du joueur.
use pocketmine\player\Player; // Type des joueurs.
use pocketmine\plugin\PluginBase; // Donne accès au serveur et au planificateur du plugin.
use pocketmine\scheduler\ClosureTask; // Exécute une fonction après un délai.
use pocketmine\world\Position; // Représente des coordonnées avec leur monde.
use stdClass; // Sert à créer une marque unique pour une ouverture du menu.
use WeakMap; // Associe des données à un joueur sans conserver le joueur en mémoire à elle seule.

final class MagicForge implements Listener{

    private const float MAX_DISTANCE_SQUARED = 36.0;
    private const int FORM_REFRESH_TICKS = 4;
    private const int BASE_ATTACK_TICKS = 10;
    private const int SIPHON_COOLDOWN_TICKS = 20;
    private const float SIPHON_HEALTH_POINTS = 2.0;

    private WeakMap $menus;
    private WeakMap $lastOpenTick;
    private WeakMap $nextAttack;
    private WeakMap $nextSiphon;

    private function __construct(private readonly PluginBase  $plugin) {
        $this->menus = new WeakMap();
        $this->lastOpenTick = new WeakMap();
        $this->nextAttack = new WeakMap();
        $this->nextSiphon = new WeakMap();
    }

    public static function enable(PluginBase $plugin): self {
        $forge = new self($plugin);
        $plugin->getServer()->getPluginManager()->registerEvents($forge, $plugin);

        return $forge;
    }

    public function onInteract(PlayerInteractEvent $event) : void{
        if($event->isCancelled() || $event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK
            || !$event->getBlock() instanceof MagicForgeBlock){
            return;
        }

        $event->cancel();
        $player = $event->getPlayer();
        $tick = $this->plugin->getServer()->getTick();
        if($tick - ($this->lastOpenTick[$player] ?? -8) < 8){
            return;
        }

        $this->lastOpenTick[$player] = $tick;
        $this->show($player, $event->getBlock()->getPosition(), $player->getInventory()->getHeldItemIndex());
    }

    private function show(Player $player, Position $position, int $slot) : void{
        if(!$this->canUse($player, $position)){
            return;
        }

        $request = new stdClass();
        $this->menus[$player] = $request;
        $inventory = $player->getInventory();
        /** @var Item $sword */
        $sword = $inventory->getItem($slot);
        $rarity = ForgeSwordFactory::inspect($sword);
        $body = $this->menuText($rarity);

        $player->sendForm(new MagicForgeForm(
            $rarity,
            $body,
            function(Player $viewer, int $action) use ($request, $position, $slot, $sword, $rarity) : void{
                if(($this->menus[$viewer] ?? null) !== $request || !$this->canUse($viewer, $position)){
                    return;
                }

                unset($this->menus[$viewer]);
                $inventory = $viewer->getInventory();

                if($action === MagicForgeForm::FORGE){
                    $resultSlot = ForgeInventory::forge($inventory);
                    if($resultSlot === null){
                        $viewer->sendMessage("§cIl faut 2 lingots de fer, 1 bâton et une place pour l'épée.");
                        return;
                    }
                }else{
                    if($rarity === null){
                        $viewer->sendMessage("§eTiens une épée de la forge en main et rouvre le menu pour la reroll.");
                        return;
                    }
                    if(!ForgeInventory::reroll($inventory, $slot, $sword)){
                        $viewer->sendMessage("§cLe reroll demande 1 lingot et l'épée doit rester dans sa case.");
                        return;
                    }
                    $resultSlot = $slot;
                }

                $result = ForgeSwordFactory::inspect($inventory->getItem($resultSlot));
                if($result !== null){
                    $viewer->sendMessage("§6Rareté obtenue · " . $result->textColor() . $result->label());
                }
                $this->refresh($viewer, $position, $resultSlot);
            }
        ));
    }

    private function refresh(Player $player,Position $position, int $slot) : void {

        $this->plugin->getScheduler()->scheduleDelayedTask(
            new ClosureTask(function() use ($player, $position, $slot) : void {
             if(!isset($this->menus[$player])){
                 $this->show($player, $position, $slot);
             }
            }),
            self::FORM_REFRESH_TICKS
        );
    }

    private function menuText(?ForgeRarity $rarity) : string {
        if($rarity === null){
            return "Forge une épée en fer pour tirer sa première rareté.\n" . "Tiens une épée de la forge pour relancer sa rareté.\n\n" . "Forger · 2 fer + 1 bâton\nReroll · 1 fer";
        }

        $level = $rarity->enchantmentLevel();
        $lines = [$rarity->textColor() . $rarity->label() . "§r", ...$rarity->effectLines()];

        if($level > 0){
            $lines[] = "§rTranchant {$level} · Solidité {$level}";
        }

        $lines[] = "§rForger · 2 fer + 1 bâton / Reroll · 1 fer";
        return implode("\n", $lines);
    }

    private function canUse(Player $player, Position $position) : bool{
        return $player->isConnected() && $player->isAlive()
            && $player->getWorld() === $position->getWorld()
            && $player->getPosition()->distanceSquared($position->add(0.5, 0.5, 0.5)) <= self::MAX_DISTANCE_SQUARED
            && $position->getWorld()->getBlock($position) instanceof MagicForgeBlock;
    }

    /** @priority HIGHEST */
    public function onMelee(EntityDamageByEntityEvent $event) : void{
        $player = $event->getDamager();
        if($event->isCancelled() || $event->getCause() !== EntityDamageEvent::CAUSE_ENTITY_ATTACK
            || !$player instanceof Player){
            return;
        }

        $rarity = ForgeSwordFactory::inspect($player->getInventory()->getItemInHand());
        if($rarity === null){
            return;
        }

        if($rarity->speedBonus() < 0
            && $this->plugin->getServer()->getTick() < (int) ceil($this->nextAttack[$player] ?? 0.0)){
            $event->cancel();
            return;
        }

        // Exemple : 100 + 22 donne un multiplicateur de 1,22.
        $base = $event->getBaseDamage();
        $event->setBaseDamage($base * (100 + $rarity->damageBonus()) / 100);
    }

    /** @priority MONITOR */
    public function observeMelee(EntityDamageByEntityEvent $event) : void{
        $player = $event->getDamager();
        if($event->isCancelled() || $event->getFinalDamage() <= 0.0
            || $event->getCause() !== EntityDamageEvent::CAUSE_ENTITY_ATTACK
            || !$player instanceof Player){
            return;
        }

        $rarity = ForgeSwordFactory::inspect($player->getInventory()->getItemInHand());
        if($rarity === null){
            return;
        }

        $tick = $this->plugin->getServer()->getTick();
        if($rarity->speedBonus() < 0){
            $this->recordAttack($player, $rarity, $tick);
        }

        $this->trySiphon($player, $event, $rarity->siphonChance(), $tick);
    }

    private function recordAttack(Player $player, ForgeRarity $rarity, int $tick) : void {

        $previous = $this->nextAttack[$player] ?? null;

        $start = (float) $tick;

        if($previous !== null && $tick === (int) ceil($previous)){$start = $previous;}

        $this->nextAttack[$player] = $start + $this->attackInterval($rarity);
    }

    private function trySiphon(Player $player, EntityDamageByEntityEvent $event, int $chance, int $tick) : void {
        if($chance === 0  || $event->getEntity() === $player || $player->getHealth() >= $player->getMaxHealth() || $tick < ($this->nextSiphon[$player] ?? 0) || random_int(1, 100) > $chance){return;}

        $this->plugin->getScheduler()->scheduleDelayedTask(
            new ClosureTask(function() use ($player, $event) : void {
               $tick = $this->plugin->getServer()->getTick();

               if($event->isCancelled() || $event->getFinalDamage() <= 0.0 || !$player->isConnected() || !$player->isAlive() || $player->getHealth() >= $player->getMaxHealth() || $tick < ($this->nextSiphon[$player] ?? 0)){return;}

               $this->nextSiphon[$player] = $tick + self::SIPHON_COOLDOWN_TICKS;

               $player->heal(new EntityRegainHealthEvent($player, self::SIPHON_HEALTH_POINTS, EntityRegainHealthEvent::CAUSE_CUSTOM));
            }),
            1
        );
    }

    private function attackInterval(ForgeRarity $rarity) : float {
        return self::BASE_ATTACK_TICKS * 100 / (100 + $rarity->speedBonus());
    }
}