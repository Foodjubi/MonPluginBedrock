<?php

declare(strict_types=1);

namespace monplugin\forge;

use Closure; // Type d'une fonction qu'on peut stocker et exécuter plus tard.
use pocketmine\form\Form; // Contrat que le menu doit respecter pour être envoyé au client.
use pocketmine\player\Player; // Type du joueur qui répond au menu.

class MagicForgeForm implements Form{

    public const string TITLE_PREFIX = "Forge magique · ";

    public const int FORGE = 0;

    public const REROLL = 1;

    public function __construct(private readonly ?ForgeRarity $rarity, private readonly string $message, private readonly Closure $action){}

    public function jsonSerialize() : array {
        return [
            "type" => "form",
            "title" => self::TITLE_PREFIX . ($this->rarity?->value ?? "brut"),
            "content" => $this->message,
            "buttons" => [
                ["text" => "Forger"],
                ["text" => "Reroll"],
                ["text" => "Fermer"],
            ],
        ];
    }

    public function handleResponse(Player $player, mixed $data) : void {
        if($data === self::FORGE || $data === self::REROLL){
            $action = $this->action;
            $action($player, $data);
        }
    }
}