<?php

declare(strict_types=1);

namespace monplugin\forge;

use pocketmine\item\enchantment\EnchantmentInstance; // Associe un enchantement à son niveau.
use pocketmine\item\enchantment\VanillaEnchantments; // Donne accès à Tranchant et à Solidité.
use pocketmine\item\Item; // Type commun des objets dans PocketMine.
use pocketmine\item\VanillaItems; // Donne accès à l'épée en fer de Minecraft.
use monplugin\forge\ForgeRarity;

final class ForgeSwordFactory{

    private const string RARITY_TAG = "monplugin_forge_rarity";
    private const string ROLL_TAG = "monplugin_forge_roll";


    private function __construct(){}

    public static function inspect(Item $item) : ?ForgeRarity{

        static $ironSwordType = null;
        $ironSwordType ??= VanillaItems::IRON_SWORD()->getTypeId();

        if($item->getTypeId() !== $ironSwordType){
            return null;
        }

        $tag = $item->getNamedTag();
        if($tag->getString(self::ROLL_TAG, "") === ""){
            return null;
        }

        return ForgeRarity::tryFrom($tag->getString(self::RARITY_TAG, ""));
    }

    public static function forge(ForgeRarity $rarity) : Item{
        return self::applyRarity(VanillaItems::IRON_SWORD(), $rarity);
    }

    public static function reroll(Item $original, ForgeRarity $rarity) : Item{
        return self::applyRarity(clone $original, $rarity);
    }

    private static function applyRarity(Item $sword, ForgeRarity $rarity) : Item {
        $sharpness = VanillaEnchantments::SHARPNESS();
        $unbreaking = VanillaEnchantments::UNBREAKING();

        $sword->removeEnchantment($sharpness);
        $sword->removeEnchantment($unbreaking);

        $level = $rarity->enchantmentLevel();

        if($level > 0){
            $sword->addEnchantment(new EnchantmentInstance($sharpness, $level));
            $sword->addEnchantment(new EnchantmentInstance($unbreaking, $level));
        }

        $sword->setCustomName("§r" . $rarity->textColor() . "Épée en fer");
        $lore = ["§r" . $rarity->textColor() . $rarity->label()];

        foreach ($rarity->effectLines() as $line){
            $lore[] = "§r" . $line;
        }

        $sword->setLore($lore);

        $tag = $sword->getNamedTag();
        $tag->setString(self::RARITY_TAG, $rarity->value);
        $tag->setString(self::ROLL_TAG, self::bytesToHex(random_bytes(12)));

        return $sword->setNamedTag($tag);

    }

    private static function bytesToHex(string $bytes) : string{
        $digits = "0123456789abcdef";
        $result = "";
        $length = strlen($bytes);

        for($index = 0; $index < $length; ++$index){
            $value = ord($bytes[$index]);
            $left = (int) ($value / 16);
            $right = $value % 16;
            $result .= $digits[$left] . $digits[$right];
        }

        return $result; // Renvoie le texte complet.
    } // Fin de bytesToHex().

}