<?php
declare(strict_types=1);
namespace monplugin\items\armor;
use customiesdevs\customies\item\ItemComponents;
use customiesdevs\customies\item\ItemComponentsTrait;
use pocketmine\inventory\ArmorInventory;
use pocketmine\item\Armor;
use pocketmine\item\ArmorTypeInfo;
use pocketmine\item\ItemIdentifier;
use pocketmine\item\ItemTypeIds;
use pocketmine\item\VanillaArmorMaterials;
class VibraniumArmor extends Armor implements ItemComponents{

    use ItemComponentsTrait;

    public const PIECES = [
        "vibranium_helmet" => [
            "Casque en Vibranium", 3, 407, ArmorInventory::SLOT_HEAD
        ],
        "vibranium_chestplate" => [
            "Plastron en Vibranium", 8, 592, ArmorInventory::SLOT_CHEST
        ],
        "vibranium_leggings" => [
            "Jambières en Vibranium", 6, 555, ArmorInventory::SLOT_LEGS
        ],
        "vibranium_boots" => [
            "Bottes en Vibranium", 3, 481, ArmorInventory::SLOT_FEET
        ],
    ];

    public function __construct(private string $piece){
        [$name, $defense, $durability, $slot] = self::PIECES[$piece];

        parent::__construct(
            new ItemIdentifier(ItemTypeIds::newId()),
            $name,
            new ArmorTypeInfo($defense, $durability, $slot, 3, true, VanillaArmorMaterials::NETHERITE())
        );

        $this->initComponent($piece);
    }

    public static function minecraftId(string $piece) : string {
        return "monplugin:" . $piece;
    }

    public function getPiece() : string {
        return $this->piece;
    }
}