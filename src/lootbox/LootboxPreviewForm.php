<?php

namespace monplugin\lootbox;

use Closure;
use pocketmine\form\Form;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;

class LootboxPreviewForm implements Form{

    public const TITLE = "Coffret des runes";

    public function __construct(private string $content, private Closure $onFinish){}

    public function jsonSerialize(): array{
        return [
            "type" => "form",
            "title" => self::TITLE,
            "content" => $this->content,
            "buttons" => [
                ["text" => "Lancer"],
                ["text" => "Fermer"],
            ]
        ];
    }

    public function handleResponse(Player $player, $data): void{
        $start = $data === 0;

        $afterResponse = $this->onFinish;
        $afterResponse($player, $start);
    }

}