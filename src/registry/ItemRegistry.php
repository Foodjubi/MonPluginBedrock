<?php

declare(strict_types=1);

namespace monplugin\registry;

use customiesdevs\customies\item\CustomiesItemFactory;
use monplugin\charms\HasteCharm;
use monplugin\items\VibraniumSwordTool;
use monplugin\items\VibraniumTool;
use monplugin\items\armor\VibraniumArmor;

final class ItemRegistry{

    public static function register() : void{

        $factory = CustomiesItemFactory::getInstance();
        $factory->registerItem(
            static fn() => new VibraniumTool(),
            VibraniumTool::IDENTIFIER
        );

        $factory->registerItem(
            static fn() => new VibraniumSwordTool(),
            VibraniumSwordTool::IDENTIFIER
        );

        foreach (array_keys(VibraniumArmor::PIECES) as $piece){
            $factory->registerItem(
                static fn() => new VibraniumArmor($piece),
                VibraniumArmor::minecraftId($piece)
            );
        }

        $factory->registerItem(
            static fn() => new HasteCharm(),
            HasteCharm::IDENTIFIER
        );

    }

}