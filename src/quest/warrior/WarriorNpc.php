<?php

declare(strict_types=1);

namespace monplugin\quest\warrior;

use pocketmine\entity\EntityDataHelper; // Relit la position depuis les données sauvegardées.
use pocketmine\entity\EntityFactory; // Registre natif des entités PocketMine.
use pocketmine\entity\Human; // Entité capable de porter un skin de joueur.
use pocketmine\nbt\tag\CompoundTag; // Type du conteneur de données NBT.
use pocketmine\world\World; // Type du monde dans lequel on recharge le PNJ.
final class WarriorNpc extends Human{

    public function register() : void{

        EntityFactory::getInstance()->register(
            self::class,
            static function(World $world, CompoundTag $nbt) : WarriorNpc{
                return new WarriorNpc(
                    EntityDataHelper::parseLocation($nbt, $world),
                    self::parseSkinNBT($nbt),
                    $nbt
                );
            },
            ["monplguin:varrior"]
        );

    }

}