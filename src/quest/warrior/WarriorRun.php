<?php

declare(strict_types=1);

namespace monplugin\quest\warrior;

use pocketmine\entity\Location; // Représente une position avec son monde et son orientation.
use pocketmine\player\Player; // Représente le joueur.

final class WarriorRun{

    public array $mobs = [];

    public array $pending = [];

    public int $wave = 0;
    public int $nextWaveTick = 0;
    private int $nextSpawn = 0;

    public function __construct(public readonly Player $player, public readonly Location $location, private readonly array $spawnPoints, public readonly ?WarriorMobKind $hunt){}

    public function isDungeon() : bool{
        return $this->hunt === null;
    }

    public function nextSpawnPoint () : Location{

        $position = $this->spawnPoints[$this->nextSpawn];

        ++$this->nextSpawn;

        if(!isset($this->spawnPoints[$this->nextSpawn])){
            $this->nextSpawn = 0;
        }

        return $position;

    }
}