<?php

declare(strict_types=1);

namespace monplugin\registry;

use customiesdevs\customies\block\CustomiesBlockFactory;
use monplugin\lootbox\LootboxBlock;

class BlockRegistry{

    public static function register() : void{
        $factory = CustomiesBlockFactory::getInstance();

        $factory->registerBlock(
            static fn() => new LootboxBlock(),
            LootboxBlock::IDENTIFIER
        );
    }

}