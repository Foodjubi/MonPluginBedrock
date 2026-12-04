<?php

declare(strict_types=1);

namespace monplugin\rpg;

use Closure;
use pocketmine\form\Form;
use pocketmine\player\Player;

final class ProgressForm implements Form{
    /** @param list<array{label:string,image:string,page:?int,level?:int}> $buttons */
    public function __construct(
        private string $content,
        private array $buttons,
        private Closure $onPage,
        private string $title = "Bûcheron"
    ){}

    public function jsonSerialize() : array{
        return [
            "type" => "form",
            "title" => $this->title,
            "content" => $this->content,
            "buttons" => array_map(static fn(array $button) : array => [
                // Le texte devient l'infobulle dans l'interface du pack.
                "text" => $button["label"],
                "image" => [
                    "type" => "path",
                    "data" => "textures/ui/monplugin/bucheron/" . $button["image"],
                ],
            ], $this->buttons),
        ];
    }

    public function handleResponse(Player $player, $data) : void{
        if(!is_int($data)){
            return;
        }
        $button = $this->buttons[$data] ?? null;
        if($button !== null && $button["page"] !== null){
            // Une étoile ouvre son détail. Un bouton de navigation change de page.
            ($this->onPage)($player, $button["page"], $button["level"] ?? null);
        }
    }
}
