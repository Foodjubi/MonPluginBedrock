<?php

namespace monplugin\items;

use pocketmine\item\Item;
use customiesdevs\customies\item\CustomiesItemFactory;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;

class VibraniumPickaxe extends CustomItem {

    public function getId(): string{
        return 'vibranium_pickaxe';
    }

    protected function buildItem(): Item {

        $pickaxe = CustomiesItemFactory::getInstance()->get(VibraniumTool::IDENTIFIER);
        $pickaxe->setCustomName("§dPioche en Vibranium");
        $pickaxe->setLore([
            "§7Rareté : §dRare",
            "§7Une pioche au mineage efficace"
        ]);

        $pickaxe->addEnchantment(new EnchantmentInstance(
            VanillaEnchantments::EFFICIENCY(),
            8
        ));

        return $pickaxe;

    }

}