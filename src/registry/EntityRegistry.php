<?php

declare(strict_types=1);

namespace monplugin\registry;

use customiesdevs\customies\entity\CustomiesEntityFactory;
use monplugin\boss\ZombieEmerge;


final class EntityRegistry{

    public static function register() : void{
        $factory = CustomiesEntityFactory::getInstance();

        $factory->registerEntity(
            ZombieEmerge::class,
            ZombieEmerge::IDENTIFIER
        );
    }

}