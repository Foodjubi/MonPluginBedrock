<?php

declare(strict_types=1);
namespace monplugin\items\armor;

use pocketmine\item\Item;
use pocketmine\player\Player;

abstract class CustomItem {
    public const TAG_ID = "monplugin_item";

    abstract public function getId() : string; //creér l'item
    abstract protected function buildItem() : Item; // apparence de l'item

    public function onUse(Player $player) : void {} // quand on use

    //on crée l'item
    final public function createItem() : Item {
        $item = $this->buildItem();
        $item->getNamedTag()->setString(self::TAG_ID, $this->getId());
        return $item;
    }


}