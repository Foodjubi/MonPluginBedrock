<?php

declare(strict_types=1);

namespace monplugin\boss;

use pocketmine\entity\EntitySizeInfo;
use pocketmine\entity\Living;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\math\Vector3;
use pocketmine\math\VoxelRayTrace;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\protocol\BossEventPacket;
use pocketmine\network\mcpe\protocol\PlaySoundPacket;
use pocketmine\network\mcpe\protocol\types\BossBarColor;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataCollection;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties;
use pocketmine\player\Player;

final class ZombieEmerge extends Living {
    public const IDENTIFIER = "monplugin:zombie_emerge";
    const SCALE = 2.0;
    private const TITLE = "§2Le fossoyeur §8-§7Mort-vivant hybride";
    private const EMERGE_TICKS = 60;
    // À ce moment-là, les mains traversent déjà la surface dans l'animation.
    private const EMERGE_SOUND_TICK = 12;

    private const ANIMATION_IDLE = 0;
    private const ANIMATION_WALK = 1;
    private const ANIMATION_DEATH = 2;

    protected int $maxDeadTicks = 40;
    private int $animationState = self::ANIMATION_IDLE;
    private ?Vector3 $previousAnimationPosition = null;

    private int $emergeTicks = self::EMERGE_TICKS;
    private int $attackCooldown = 0;
    private array $barHealth = [];

    public static function getNetworkTypeId(): string {
        return self::IDENTIFIER;
    }

    public function getName(): string{
        return "Le fossoyeur";
    }

    protected function getInitialSizeInfo(): EntitySizeInfo{
        return new EntitySizeInfo(2.0, 0.875);
    }

    protected function initEntity(CompoundTag $nbt): void{
        parent::initEntity($nbt);

        $this->setScale(self::SCALE);
        $this->setMaxHealth(160);
        $this->setHealth(160);
        $this->setCanSaveWithChunk(false);
    }

    public function attack(EntityDamageEvent $event): void{
        if($this->emergeTicks === 0 || $event->getCause() === EntityDamageEvent::CAUSE_VOID){
            $healthBefore = $this->getHealth();
            parent::attack($event);

            // Le son de mort joue séparément si le coup est fatal.
            if($event instanceof EntityDamageByEntityEvent && !$event->isCancelled() &&
                $this->isAlive() && $this->getHealth() < $healthBefore){
                $this->playBossSound("mob.zombie.hurt", 0.9, 0.68);
            }
        }
    }

    protected function entityBaseTick(int $tickDiff = 1): bool{
        $updated = parent::entityBaseTick($tickDiff);

        if(!$this->isAlive() || $this->isClosed()){
            return $updated;
        }

        $this->updateBossBar();
        $this->updateMovementAnimation();
        if ($this->emergeTicks > 0){
            $before = self::EMERGE_TICKS - $this->emergeTicks;
            $this->emergeTicks = max(0, $this->emergeTicks - $tickDiff);
            $elapsed = self::EMERGE_TICKS - $this->emergeTicks;

            // Détecte le franchissement du seuil même si un tick est sauté.
            if($before < self::EMERGE_SOUND_TICK && $elapsed >= self::EMERGE_SOUND_TICK){
                $this->playBossSound("dig.grass", 1.0, 0.65);
                $this->playBossSound("mob.zombie.say", 1.0, 0.52);
            }
            return true;
        }

        $this->attackCooldown = max(0, $this->attackCooldown - $tickDiff);
        $this->pursueNearestPlayer();

        return true;
    }

    private function updateMovementAnimation() : void{
        $position = $this->getPosition();
        $previous = $this->previousAnimationPosition;
        $this->previousAnimationPosition = $position;

        $moving = $previous !== null && $this->emergeTicks === 0 &&
            ($position->x - $previous->x) ** 2 + ($position->z - $previous->z) ** 2 > 0.0004;
        $this->setAnimationState($moving ? self::ANIMATION_WALK : self::ANIMATION_IDLE);
    }

    private function setAnimationState(int $state) : void{
        if($this->animationState === $state){
            return;
        }
        $this->animationState = $state;
        $this->networkPropertiesDirty = true;
        $this->sendData(null, $this->getDirtyNetworkData());
    }

    protected function syncNetworkData(EntityMetadataCollection $properties) : void{
        parent::syncNetworkData($properties);
        $properties->setInt(EntityMetadataProperties::VARIANT, $this->animationState);
    }

    protected function startDeathAnimation() : void{
        // Le client joue la chute des morceaux via le contrôleur du pack.
        $this->setAnimationState(self::ANIMATION_DEATH);
    }

    private function pursueNearestPlayer(): void{
        $here = $this->getPosition();
        $nearest = null;
        $distanceSquared = 16 **2;

        foreach ($this->getWorld()->getPlayers() as $player){
            if(!$player->isAlive() || (!$player->isSurvival() && !$player->isAdventure())){
                continue;
            }

            $distance = $here->distanceSquared($player->getPosition());

            if($distance < $distanceSquared){
                $nearest = $player;
                $distanceSquared = $distance;
            }
        }

        if($nearest === null){
            $this->setHorizontalMotion(0.0, 0.0);
            return;
        }

        $offset = $nearest->getPosition()->subtractVector($here);
        $horizontal = sqrt($offset->x ** 2 + $offset->z ** 2);

        if($horizontal > 0.01){
            $this->setRotation(rad2deg(atan2(-$offset->x, $offset->z)), 0);
        }

        if($distanceSquared <= 2.3 ** 2){
            $this->setHorizontalMotion(0.0, 0.0);

            if($this->attackCooldown === 0 && $this->hasClearStrike($nearest)){
                $strike = new EntityDamageByEntityEvent($this, $nearest, EntityDamageEvent::CAUSE_ENTITY_ATTACK, 7.0);
                $healthBefore = $nearest->getHealth();
                $nearest->attack($strike);
                if(!$strike->isCancelled() && $nearest->getHealth() < $healthBefore){
                    $this->playBossSound("mob.zombie.say", 0.85, 0.85);
                }
                $this->attackCooldown = 24;
            }
            return;
        }

        if($horizontal > 0.01){
            $this->setHorizontalMotion(0.18 * $offset->x / $horizontal, 0.18 * $offset->z / $horizontal);
        }
        else{
            $this->setHorizontalMotion(0.0, 0.0);
        }
    }

    private function hasClearStrike(Player $player): bool{
        $from = $this->getPosition()->add(0, 1.0, 0);
        $to = $player->getEyePos();

        foreach (VoxelRayTrace::betweenPoints($from, $to) as $voxel){
            $block = $this->getWorld()->getBlockAt($voxel->getFloorX(), $voxel->getFloorY(), $voxel->getFloorZ());
            if($block->calculateIntercept($from, $to) !== null){
                return false;
            }
        }
        return true;
    }

    private function setHorizontalMotion(float $x, float $z) : void{
        $motion = $this->getMotion();

        if(abs($motion->x - $x) > 0.001 || abs($motion->z - $z) > 0.001){
            $this->setMotion(new Vector3($x, $motion->y, $z));
        }
    }

    private function updateBossBar(): void{
        $percent = $this->getHealth() / $this->getMaxHealth();
        foreach ($this->getViewers() as $player){
            $viewerId = $player->getId();
            $previous = $this->barHealth[$viewerId] ?? null;

            if($previous === $percent){
                continue;
            }

            $packet = $previous === null ? BossEventPacket::show($this->getId(), self::TITLE, $percent, BossBarColor::GREEN) : BossEventPacket::healthPercent($this->getId(), $percent);
            $player->getNetworkSession()->sendDataPacket($packet);
            $this->barHealth[$viewerId] = $percent;
        }

    }

    private function hideBossBar(Player $player): void{
        $viewerId = $player->getId();

        if(isset($this->barHealth[$viewerId])){
            if($player->isConnected()){
                $player->getNetworkSession()->sendDataPacket(BossEventPacket::hide($this->getId()));
            }

            unset($this->barHealth[$viewerId]);
        }
    }

    public function despawnFrom(Player $player, bool $send = true): void{
        $this->hideBossBar($player);
        parent::despawnFrom($player, $send);
    }

    private function playBossSound(string $sound, float $volume, float $pitch) : void{
        // Chaque joueur à portée entend le son à la position du Fossoyeur.
        $pos = $this->getPosition();

        $packet = new PlaySoundPacket();
        $packet->soundName = $sound;
        $packet->x = $pos->x;
        $packet->y = $pos->y;
        $packet->z = $pos->z;
        $packet->volume = $volume;
        $packet->pitch = $pitch;
        $packet->loopCount = 0;
        $packet->bypassListenerRangeCheck = false;
        $packet->serverSoundHandle = null;
        $packet->playbackPositionSeconds = null;

        $this->getWorld()->broadcastPacketToViewers($pos, $packet);
    }

    protected function onDeath(): void{
        $this->playBossSound("mob.skeleton.death", 1.0, 0.65);
        foreach ($this->getViewers() as $player){
            $this->hideBossBar($player);
        }
        parent::onDeath();
    }

}