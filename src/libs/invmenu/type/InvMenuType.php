<?php

declare(strict_types=1);

namespace monplugin\libs\invmenu\type;

use monplugin\libs\invmenu\InvMenu;
use monplugin\libs\invmenu\type\graphic\InvMenuGraphic;
use pocketmine\inventory\Inventory;
use pocketmine\player\Player;

interface InvMenuType{

	public function createGraphic(InvMenu $menu, Player $player) : ?InvMenuGraphic;

	public function createInventory() : Inventory;
}
