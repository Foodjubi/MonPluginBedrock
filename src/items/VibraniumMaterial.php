<?php
declare(strict_types=1);
namespace monplugin\items;

use customiesdevs\customies\item\ItemComponents;
use customiesdevs\customies\item\ItemComponentsTrait;
use pocketmine\item\Item;
use pocketmine\item\ItemIdentifier;
use pocketmine\item\ItemTypeIds;

class VibraniumMaterial extends Item implements ItemComponents{

    use ItemComponentsTrait;

    public const RAW_ID = "monplugin:raw_vibranium";
    public const INGOT_ID = "monplugin:vibranium_ingot";

    public function __construct(string $name, string $texture){
        parent::__construct(new ItemIdentifier(ItemTypeIds::newId()), $name);
        $this->initComponent($texture);
    }

}