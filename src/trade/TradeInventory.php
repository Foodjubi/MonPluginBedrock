<?php

declare(strict_types=1);

namespace monplugin\trade;

use pocketmine\inventory\Inventory; // Type commun aux inventaires PocketMine.
use pocketmine\inventory\SimpleInventory; // Sert à construire des inventaires temporaires.
use pocketmine\item\Item; // Type des objets que l'on échange.

final class TradeInventory{

    private function __construct(){}

    public static function prepare(Inventory $left, array $leftOffers, Inventory $right, array $rightOffers) : ?array {

        $leftDraft = new SimpleInventory($left->getSize());
        $leftDraft->setContents($left->getContents());

        $rightDraft = new SimpleInventory($right->getSize());
        $rightDraft->setContents($right->getContents());

        $fromLeft = self::takeOffers($leftDraft, $leftOffers);

        $fromRight = self::takeOffers($rightDraft, $rightOffers);

        if($fromLeft === null || $fromRight === null){
            return null;
        }

        if(($fromRight !== [] && $leftDraft->addItem(...$fromRight) !== []) || ($fromLeft !== [] && $rightDraft->addItem(...$fromLeft) !== [])){
            return null;
        }

        return [$leftDraft->getContents(), $rightDraft->getContents()];
    }

    public static function takeOffers(SimpleInventory $draft, array $offers) : ?array {
        $taken = [];

        foreach ($offers as $slot => $offer) {
            $stack = $draft->getItem($slot);

            $quantity = $offer["quantity"];

            if(!$stack->equalsExact($offer["stack"]) || $quantity < 1 || $quantity > $stack->getCount()) {
                return null;
            }

            $taken[] = (clone $stack)->setCount($quantity);

            $draft->setItem($slot, $stack->setCount($stack->getCount() - $quantity));
        }
        return $taken;
    }

}