<?php

declare(strict_types=1);

namespace monplugin\libs\invmenu\session\network\handler;

use Closure;
use monplugin\libs\invmenu\session\network\NetworkStackLatencyEntry;

interface PlayerNetworkHandler{

	public function createNetworkStackLatencyEntry(Closure $then) : NetworkStackLatencyEntry;
}
