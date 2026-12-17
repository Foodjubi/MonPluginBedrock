<?php
declare(strict_types=1);
namespace monplugin\items\armor;
use customiesdevs\customies\item\CustomiesItemFactory;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\Item;


class VibraniumArmorItem extends CustomItem{

    public function __construct(private string $piece){}

    public function getId(): string{
        return $this->piece;
    }

    public function buildItem() : Item{
        $identifier = VibraniumArmor::minecraftId($this->piece);
        $item = CustomiesItemFactory::getInstance()->get($identifier);

        $item->addEnchantment(new EnchantmentInstance(VanillaEnchantments::PROTECTION(), 6));
        $item->addEnchantment(new EnchantmentInstance(VanillaEnchantments::UNBREAKING(), 6));
        $item->setLore([
            "§7Protection VI * Solidité VI",
            "§aSet complet : Vitesse II et saut auto"
        ]);

        return $item;
    }

}