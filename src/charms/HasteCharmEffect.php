<?php

declare(strict_types=1);

namespace monplugin\charms;

use pocketmine\entity\effect\Effect; // Le type d'effet, par exemple Célérité.
use pocketmine\entity\effect\EffectInstance; // Un effet précis, avec une durée et un niveau.
use pocketmine\entity\effect\EffectManager; // Gère les effets actifs du joueur.
use pocketmine\entity\effect\VanillaEffects; // Donne accès aux effets Minecraft.
use pocketmine\item\Item; // Type de l'objet dans la main gauche.
use pocketmine\player\Player; // Type du joueur.
use WeakMap; // Associe chaque joueur à l'effet posé par son charm.

final class HasteCharmEffect{

    private WeakMap $effectApplied;

    public function __construct(){
        $this->effectApplied = new WeakMap();
    }

    public function update(Player $player) : void {

        $offhand = $player->getOffHandInventory()->getItem(0);

        $effects = $player->getEffects();

        $haste = VanillaEffects::HASTE();

        $current = $effects->get($haste);

        $applied = $this->effectApplied[$player] ?? null;

        if(!($offhand instanceof HasteCharm) || !$player->isAlive()){
            if($applied !== null && $current === $applied){
                $effects->remove($haste);
            }

            unset($this->effectApplied[$player]);
            return;

        }

        if($current !== null && $current === $applied && $current->getDuration() > 10){
            return;
        }

        $effect = new EffectInstance(effectType: $haste, duration: 30, amplifier: 1, visible: false);

        if($effects->add($effect)){
            $this->effectApplied[$player] = $effect;
        }
    }

}