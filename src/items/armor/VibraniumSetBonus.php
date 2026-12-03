<?php
namespace monplugin\items\armor;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\player\Player;
use WeakMap;

class VibraniumSetBonus{

    private WeakMap $originalAutoJump;
    private WeakMap $grantedSpeed;

    public function __construct(){
        $this->originalAutoJump = new WeakMap();
        $this->grantedSpeed = new WeakMap();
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

    public function clear(Player $player) : void{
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