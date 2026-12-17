<?php

declare(strict_types=1);

namespace monplugin\boss;

use monplugin\forge\ForgeRarity;
use monplugin\forge\ForgeSwordFactory;
use pocketmine\inventory\PlayerInventory; // Type de l'inventaire réel du joueur.
use pocketmine\inventory\SimpleInventory; // Type de l'inventaire temporaire.
use pocketmine\item\Item; // Type de l'épée attendue pendant un reroll.
use pocketmine\item\VanillaItems; // Donne accès au lingot de fer et au bâton.

final class ForgeInventory{

    public const int FORGE_IRON = 2;
    public const int FORGE_STICKS = 1;
    public const int REROLL_IRON = 1;

    private function __construct(){}

    public static function forge(PlayerInventory $inventory) : ?int{

        $iron = VanillaItems::IRON_INGOT()->setCount(self::FORGE_IRON);

        $stick = VanillaItems::STICK()->setCount(self::FORGE_STICKS);

        if(!$inventory->contains($iron) || !$inventory->contains($stick)){
            return null;
        }

        $draft = self::copy($inventory);

        if($draft->removeItem($iron, $stick) !== []){
            return null;
        }

        $sword = ForgeSwordFactory::forge(ForgeRarity::roll());

        if($draft->addItem($sword !== [])){
            return null;
        }

        foreach ($draft->getContents() as $slot => $item){
            if($item->equals($sword)){
                $inventory->setContents($draft->getContents);
                return $slot;
            }
        }

        return null;
    }

    public static function reroll(PlayerInventory $inventory, int $slot, Item $expected) : bool{
        if(!$inventory->slotExistes($slot) || !$inventory->getItem($slot)->equalsExact($expected) || ForgeSwordFactory::inspect($expected) === null){
            return false;
        }

        $iron = VanillaItems::IRON_INGOT()->setCount(self::REROLL_IRON);

        $draft = self::copy($inventory);

        if($draft->removeItem($iron) !== []){
            return false;
        }

        $draft->setItem($slot, ForgeSwordFactory::reroll($expected, ForgeRarity::roll()));

        $inventory->setContents($draft->getContents());

        return true;
    }

    public static function copy(PlayerInventory $inventory) : SimpleInventory{
        $draft = new SimpleInventory($inventory->getSize());
        $draft->setContents($inventory->getContents());

        return $draft;
    }

}