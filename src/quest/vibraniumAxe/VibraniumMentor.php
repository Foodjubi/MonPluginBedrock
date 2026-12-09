<?php
declare(strict_types=1);
namespace monplugin\quest\vibraniumAxe;

use pocketmine\entity\EntityDataHelper;
use pocketmine\entity\EntityFactory;
use pocketmine\entity\Human;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\world\World;

class VibraniumMentor extends Human{

    public static function register() : void{
        EntityFactory::getInstance()->register(
            self::class,

            static function(World $world, CompoundTag $nbt) : VibraniumMentor{
                $location = EntityDataHelper::parseLocation($nbt, $world);
                $skin = self::parseSkinNBT($nbt);

                return new self($location, $skin, $nbt);
            },

            ["monplugin:vibranium_mentor"]
        );
    }

}