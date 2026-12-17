<?php

declare(strict_types=1);

namespace monplugin\lootbox;
use customiesdevs\customies\block\BlockComponents;
use customiesdevs\customies\block\BlockComponentsTrait;
use customiesdevs\customies\block\component\CollisionBoxComponent;
use customiesdevs\customies\block\component\GeometryComponent;
use customiesdevs\customies\block\component\SelectionBoxComponent;
use pocketmine\block\BlockBreakInfo;
use pocketmine\block\BlockIdentifier;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\BlockTypeInfo;
use pocketmine\block\Opaque;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;

class LootboxBlock extends Opaque implements BlockComponents{
    use BlockComponentsTrait;

    public const IDENTIFIER = "monplugin:lootbox";

    public function __construct()
    {
        parent::__construct(
            new BlockIdentifier(BlockTypeIds::newId()),
            "Coffret des runes",
            new BlockTypeInfo(new BlockBreakInfo(1.5))
        );

        $this->initComponent("monplugin_lootbox", false);
        $this->addComponent(new GeometryComponent("geometry.monplugin.lootbox"));

        $origin = new Vector3(-7, 0, -6);
        $size = new Vector3(14, 13, 12);

        $this->addComponent(new CollisionBoxComponent(true, $origin, $size));
        $this->addComponent(new SelectionBoxComponent(true, $origin, $size));

    }

    protected function recalculateCollisionBoxes(): array{
        return [
            new AxisAlignedBB(1 / 16, 0, 2 / 16, 15 /16, 13 / 16, 14 / 16)
        ];
    }

}