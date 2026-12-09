<?php

declare(strict_types=1);

namespace monplugin\items;

use customiesdevs\customies\item\ItemComponents;
use customiesdevs\customies\item\ItemComponentsTrait;
use customiesdevs\customies\item\component\DiggerComponent;
use pocketmine\block\BlockToolType;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\ItemIdentifier;
use pocketmine\item\ItemTypeIds;
use pocketmine\item\Pickaxe;
use pocketmine\item\ToolTier;

// L'objet Minecraft avec son propre identifiant et son icône.
final class VibraniumTool extends Pickaxe implements ItemComponents{
    use ItemComponentsTrait;

    public const IDENTIFIER = "monplugin:vibranium_pickaxe";

    public function __construct(){
        parent::__construct(
            new ItemIdentifier(ItemTypeIds::newId()),
            "Pioche en Vibranium",
            ToolTier::NETHERITE
        );
        $this->initComponent("vibranium_pickaxe");

        // Le client reçoit les mêmes blocs minables à la pioche que le serveur.
        $digger = new DiggerComponent(true);
        foreach(VanillaBlocks::getAll() as $block){
            if(($block->getBreakInfo()->getToolType() & BlockToolType::PICKAXE) !== 0){
                $digger->withBlocks(ToolTier::NETHERITE->getBaseEfficiency(), $block);
            }
        }
        $this->addComponent($digger);
    }
}
