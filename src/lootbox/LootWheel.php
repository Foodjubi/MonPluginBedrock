<?php

declare(strict_types=1);

namespace monplugin\lootbox;

use InvalidArgumentException;
use OutOfRangeException;
use pocketmine\item\Item;
use pocketmine\item\StringToItemParser;

final class LootWheel{


    public const PRIZES = [
        "iron_ingot" => [6, 18, "Fer"],
        "gold_ingot" => [4, 13, "Or"],
        "copper_ingot" => [10, 18, "Cuivre"],
        "netherite_ingot" => [1, 2, "Netherite"],
        "diamond" => [2, 6, "Diamant"],
        "emerald" => [3, 7, "Émeraude"],
        "lapis_lazuli" => [8, 8, "Lapis-lazuli"],
        "amethyst_shard" => [6, 7, "Améthyste"],
        "quartz" => [6, 7, "Quartz"],
        "redstone" => [8, 7, "Redstone"],
        "prismarine_crystals" => [4, 5, "Cristaux marins"],
        "echo_shard" => [1, 2, "Éclat d’écho"],
    ];

    public static function ids() : array{
        return array_keys(self::PRIZES);
    }


    //Calcule le poids des chaques items pour qu'ils atteignent 100 pour 100% de loot
    public static function totalWeights() : int{
        $total = 0;

        foreach (self::PRIZES as [, $weight]){
            $total += $weight;
        }

        return $total;
    }

    //rrenvoit le pourcentage de chance de l'id (PRIZES)
    public static function chancePercent(string $id) : float{
        if(!isset(self::PRIZES[$id])){
            throw new OutOfRangeException("Butin inconnu : " . $id);
        }

        $weight = self::PRIZES[$id][1];

        return $weight / self::totalWeights() * 100;
    }

    //prend un  nombre au hasard puis appelle prizeForTicket
    public static function draw() : string{
        $ticket = random_int(1, self::totalWeights());

        return self::prizeForTicket($ticket);
    }

    //retourne l'identifiant du ticket
    public static function prizeForTicket(int $ticket) : string{
        if($ticket < 1){
            throw new OutOfRangeException("Le premier ticket est le 1.");
        }

        foreach (self::PRIZES as $id => [, $weight]){
            $ticket -= $weight;
            if($ticket <= 0){
                return $id;
            }
        }

        throw new OutOfRangeException("Ticket hors des poids de la roulette.");
    }

    //renvoit l'item pour l'afficher
    public static function item(string $id) : Item{
        $item = StringToItemParser::getInstance()->parse($id);

        if($item == null || !isset(self::PRIZES[$id])){
            throw new OutOfRangeException("Butin inconnu : " . $id);
        }

        return $item->setCount(self::PRIZES[$id][0]);
    }

    public static function offsetForWinner(string $winner, int $steps, int $centerIndex) : int{
        $winnerIdex = array_search($winner, self::ids(), true);

        if($winnerIdex === false){
            throw new InvalidArgumentException("Butin absent de la roulette.");
        }

        return self::wrapIndex($winnerIdex - $steps - $centerIndex);
    }

    public static function wrapIndex(int $index) : int{
        $totalPrizes = count(self::PRIZES);

        return (($index % $totalPrizes) + $totalPrizes) % $totalPrizes;
    }

}