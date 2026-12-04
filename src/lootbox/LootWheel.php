<?php

namespace monplugin\lootbox;

namespace monplugin\lootbox;
use http\Exception\InvalidArgumentException;
use pocketmine\item\Item;
use pocketmine\item\StringToItemParser;
final class LootWheel{

    public const SLOTS = [4, 5, 15, 24, 33, 41, 40, 39, 29, 20, 11, 3];

    public const PRIZES = [
        "iron_ingot" => [6, 18],
        "gold_ingot" => [4, 13],
        "copper_ingot" => [10, 18],
        "netherite_ingot" => [1, 2],
        "diamond" => [2, 6],
        "emerald" => [3, 7],
        "lapis_lazuli" => [8, 8],
        "amethyst_shard" => [6, 7],
        "quartz" => [6, 7],
        "redstone" => [8, 7],
        "prismarine_crystals" => [4, 5],
        "echo_shard" => [1, 2],
    ];

    public static function ids(): array{
        return array_keys(self::PRIZES);
    }

    public static function draw() : string{
        $total = 0;

        foreach (self::PRIZES as [, $weight]){
            $total += $weight;
        }

        return self::prizeForTicket(random_int(1, $total));

    }

    public static function prizeForTicket(int $ticket) : string{

        foreach (self::PRIZES as $id => [, $weight]){
            $ticket -= $weight;

            if($ticket <= 0){
                return $id;
            }
        }

        throw new \OutOfRangeException("Ticket hors des poids de la roue.");

    }

    public function item(string $id) : Item{
        $item = StringToItemParser::getInstance()->parse($id);

        if($item === null || !isset(seld::PRIZES[$id])) {
            throw new \OutOfRangeException("Butin inconnu : " . $id);
        }

        return $item->setCount(self::PRIZES[$id][0]);
    }

    public static function offsetForWinner(string $winner, int $steps) : int{
        $ids = self::ids();
        $winnerIndex = array_search($winner, $ids, true);

        if($winnerIndex === false){
            throw new InvalidArgumentException("Butin absent de la roue");
        }

        return self::wrapIndex($winnerIndex - $steps);
    }

    public static function wrapIndex(int $index) : int{
        $size = count (self::SLOTS);

        return (($index % $size) + $size) % $size;
    }

}