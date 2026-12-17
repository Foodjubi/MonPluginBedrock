<?php

namespace monplugin\items;

use monplugin\items\armor\CustomItem;
use pocketmine\item\Item;
use pocketmine\nbt\tag\StringTag;

final class CustomItemRegistry{

    private array $items = [];
    public function register(CustomItem $item) : void{
        $id = $item->getId();
        if(isset($this->items[$id])){
            throw new \InvalidArgumentException("Item déjà enregistré : " . $id);
        }
        $this->items[$id] = $item;
    }
    public function get(string $id) : ?CustomItem{
        return $this->items[$id] ?? null;
    }
    public function fromItem(Item $item) : ?CustomItem{
        $tag = $item->getNamedTag()->getTag(CustomItem::TAG_ID);

        if(!$tag instanceof StringTag){
            return null;
        }

        return $this->get($tag->getValue());
    }


    public function getIds() : array{
        return array_keys($this->items);
    }
}
