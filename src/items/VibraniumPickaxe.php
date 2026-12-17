<?php
declare(strict_types=1);
namespace monplugin\items;

use customiesdevs\customies\item\CustomiesItemFactory;
use monplugin\items\armor\CustomItem;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\Item;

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