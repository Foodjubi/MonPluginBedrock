<?php

declare(strict_types=1);

namespace monplugin\trade;

use pocketmine\item\Item; // Type des objets proposés.
use pocketmine\player\Player; // Type des deux participants.

class TradeSession{

    public bool $accepted = false;

    public array $offers = [[], []];
    public array $ready = [false, false];

    public int $revision = 0;

    public function __construct(public readonly Player $inviter, public readonly Player $recipient){}

    public function side(Player $player) : int {
        if($player === $this->inviter){
            return 0;
        }
        return 1;
    }

    public function notify (string $message) : void {
        foreach ([$this->inviter, $this->recipient] as $player) {
            if($player->isConnected()){
                $player->sendMessage($message);
            }
        }
    }

}