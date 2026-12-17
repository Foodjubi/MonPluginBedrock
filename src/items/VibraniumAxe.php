<?php
declare(strict_types=1);
namespace monplugin\items;

use customiesdevs\customies\item\ItemComponents;
use customiesdevs\customies\item\ItemComponentsTrait;
use customiesdevs\customies\item\component\DiggerComponent;
use pocketmine\block\BlockToolType;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\Axe;
use pocketmine\item\ItemIdentifier;
use pocketmine\item\ItemTypeIds;
use pocketmine\item\ToolTier;

class VibraniumAxe extends Axe implements ItemComponents{

    use ItemComponentsTrait;

    public const IDENTIFIER = "monplugin:vibranium_axe";

    public function __construct(){
        parent::__construct(
            new ItemIdentifier(ItemTypeIds::newId()),
            "Hache en vibranium",
            ToolTier::NETHERITE
        );

        $this->initComponent("vibranium_axe");

        $digger = new DiggerComponent(true);

        foreach (VanillaBlocks::getAll() as $block) {

            $tooltype = $block->getBreakInfo()->getToolType();

            if(($tooltype & BlockToolType::AXE) !== 0){
                $speed = ToolTier::NETHERITE->getBaseEfficiency();
                $digger->withBlocks($speed, $block);
            }
        }

        $this->addComponent($digger);

    }
}

