<?php

declare(strict_types=1);

namespace monplugin\lootbox;

use pocketmine\form\Form;
use pocketmine\player\Player;

final class LootboxRouletteForm implements Form{

    /** @param int $offset La première position de la rangée, entre 0 et 11. */
    public function __construct(private int $offset){}

    public function jsonSerialize() : array{
        return [
            "type" => "form",
            // Le pack lit le nombre à la fin pour choisir la bonne animation.
            "title" => "Roulette des runes · " . $this->offset,
            "content" => "Le résultat sera aussi annoncé dans le chat.",
            "buttons" => [["text" => "Fermer"]],
        ];
    }

    public function handleResponse(Player $player, $data) : void{
        // Fermer l'écran ne change pas le gain déjà enregistré par le serveur.
    }
}
