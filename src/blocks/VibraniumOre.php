<?php
declare(strict_types=1);
namespace monplugin\blocks;

use customiesdevs\customies\block\BlockComponents;
use customiesdevs\customies\block\BlockComponentsTrait;
use pocketmine\block\BlockBreakInfo;
use pocketmine\block\BlockIdentifier;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\BlockTypeInfo;
use pocketmine\block\Opaque;
use pocketmine\item\Item;
use pocketmine\item\ToolTier;
class VibraniumOre extends Opaque implements BlockComponents{

    use BlockComponentsTrait;

    public const IDENTIFIER = "monplugin:vibranium_ore";

    public function __construct(){
        parent::__construct(
            new BlockIdentifier(BlockTypeIds::newId()),
            "Minerais de Vibranium",
            new BlockTypeInfo(BlockBreakInfo::pickaxe(4.5, ToolTier::NETHERITE))
        );

        $this->initComponent("vibranium_ore", false);
    }

    public function getDropsForCompatibleTool(Item $item): array{
        return [];
    }

}