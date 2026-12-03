<?php

namespace monplugin\items;


use customiesdevs\customies\item\CustomiesItemFactory;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\Item;
class VibraniumSword extends \monplugin\items\CustomItem
{

    public function getId(): string{
        return 'vibranium_sword';
    }

    protected function buildItem(): Item {

        $sword = CustomiesItemFactory::getInstance()->get(VibraniumSwordTool::IDENTIFIER);
        $sword->setCustomName("§dEpee en Vibranium");
        $sword->setLore([
            "§7Rareté : §dRare",
            "§7Une épee au dégats efficace"
        ]);


        $sword->addEnchantment(new EnchantmentInstance(
            VanillaEnchantments::SHARPNESS(),
            7
        ));

        return $sword;

    }
}