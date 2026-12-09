<?php
declare(strict_types=1);
namespace monplugin\items\armor;
use pocketmine\color\Color;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\player\Player;
use pocketmine\world\particle\DustParticle;
use WeakMap;

class VibraniumSetBonus{

    private WeakMap $originalAutoJump;
    private WeakMap $grantedSpeed;

    private DustParticle $greenDust;
    private DustParticle $mintDust;
    private WeakMap $orbitAngles;

    public function __construct(){
        $this->originalAutoJump = new WeakMap();
        $this->grantedSpeed = new WeakMap();
        $this->orbitAngles = new WeakMap();

        //particules
        $this->greenDust = new DustParticle(new Color(28, 180, 95));
        $this->mintDust = new DustParticle(new Color(130, 255, 193));
    }

    public function update(Player $player) : void{
        if(!$player->isAlive() || !$this->hasFullSet($player)){
            $this->clear($player);
            return;
        }

        if(!isset($this->originalAutoJump[$player])){
            $this->originalAutoJump[$player] = $player->hasAutoJump();
        }

        $player->setAutoJump(true);
        $this->showOrbit($player);

        $effects = $player->getEffects();
        $speed = VanillaEffects::SPEED();
        $active = $effects->get($speed);
        $ours = $this->grantedSpeed[$player] ?? null;

        if($active !== null){
            if($active !== $ours && $active->getAmplifier() >= 1){
                return;
            }

            if($active === $ours && $active->getDuration() > 10){
                return;
            }
        }

        $bonus = new EffectInstance($speed, 25, 1, visible: false);

        if($effects->add($bonus)){
            $this->grantedSpeed[$player] = $bonus;
        }

    }

    private function ShowOrbit(Player $player) : void{
        $angle = $this->orbitAngles[$player] ?? 0.0;
        $world = $player->getWorld();
        $center = $player->getPosition();
        $radius = 0.85;

        for($point = 0; $point < 3; ++$point){
            // Trois points rapprochés forment une courte traînée.
            $a = $angle - $point * 0.18;
            $x = cos($a) * $radius;
            $z = sin($a) * $radius;
            $height = sin($a * 2) * 0.18;

            $world->addParticle(
                $center->add($x, 0.55 + $height, $z),
                $this->greenDust
            );

            // Inverser x et z place la seconde traînée à l'opposé du cercle.
            $world->addParticle(
                $center->add(-$x, 1.30 - $height, -$z),
                $this->mintDust
            );
        }

        // Avance l'angle pour le prochain passage et le ramène après un tour.
        $this->orbitAngles[$player] = fmod($angle + 0.55, 2 * M_PI);
    }


    public function clear(Player $player) : void{
        unset($this->orbitAngles[$player]);
        if(isset($this->originalAutoJump[$player])){
            $player->setAutoJump($this->originalAutoJump[$player]);
            unset($this->originalAutoJump[$player]);
        }

        $ownEffect = $this->grantedSpeed[$player] ?? null;
        unset($this->grantedSpeed[$player]);

        $effects = $player->getEffects();
        $speed = VanillaEffects::SPEED();

        if($ownEffect !== null && $effects->get($speed) === $ownEffect){
            $effects->remove($speed);
        }
    }

    private function hasFullSet(Player $player) : bool{
        $armor = $player->getArmorInventory();

        foreach (VibraniumArmor::PIECES as $piece => [,,, $slot]){
            $item = $armor->getItem($slot);

            if(!$item instanceof VibraniumArmor || $item->getPiece() !== $piece){
                return false;
            }
        }

        return true;
    }
}