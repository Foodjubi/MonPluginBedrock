<?php

declare(strict_types=1);

namespace monplugin\libs\invmenu\type\util\builder;

use monplugin\libs\invmenu\type\InvMenuType;

interface InvMenuTypeBuilder{

	public function build() : InvMenuType;
}
