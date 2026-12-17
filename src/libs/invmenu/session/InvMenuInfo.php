<?php

declare(strict_types=1);

namespace monplugin\libs\invmenu\session;

use monplugin\libs\invmenu\InvMenu;
use monplugin\libs\invmenu\type\graphic\InvMenuGraphic;

final class InvMenuInfo{

	public function __construct(
		readonly public InvMenu $menu,
		readonly public InvMenuGraphic $graphic,
		readonly public ?string $graphic_name
	){}
}
