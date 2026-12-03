<?php

declare(strict_types=1);

namespace monplugin\items;

use customiesdevs\customies\item\ItemComponents;
use customiesdevs\customies\item\ItemComponentsTrait;
use pocketmine\item\ItemIdentifier;
use pocketmine\item\ItemTypeIds;
use pocketmine\item\Sword;
use pocketmine\item\ToolTier;

final class VibraniumSwordTool extends Sword implements ItemComponents{

    use ItemComponentsTrait;
    public const IDENTIFIER = "monplugin:vibranium_sword";

    public function __construct(){
        parent::__construct(
            new ItemIdentifier(ItemTypeIds::newId()),
            "Épée en Vibranium",
            ToolTier::NETHERITE
        );
        $this->initComponent("vibranium_sword");
    }
}
