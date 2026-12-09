<?php

declare(strict_types=1);

namespace monplugin\libs\invmenu\type\graphic\network;

use monplugin\libs\invmenu\session\InvMenuInfo;
use monplugin\libs\invmenu\session\PlayerSession;
use pocketmine\network\mcpe\protocol\ContainerOpenPacket;

interface InvMenuGraphicNetworkTranslator{

	public function translate(PlayerSession $session, InvMenuInfo $current, ContainerOpenPacket $packet) : void;
}
