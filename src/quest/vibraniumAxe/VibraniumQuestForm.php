<?php

declare(strict_types=1);

namespace monplugin\quest\vibraniumAxe;

use Closure;
use pocketmine\form\Form;
use pocketmine\player\Player;

final class VibraniumQuestForm implements Form{

    public const INTRO = "Départ";
    public const MINE = "Minerai";
    public const SMELT = "Fonderie";
    public const COMPLETE = "Terminée";

    public function __construct(
        private string $screen,
        private string $message,
        private string $label,
        private ?Closure $action,
        private Closure $release
    ){}

    public function jsonSerialize() : array{
        $buttons = [["text" => "Fermer"]];
        if($this->action !== null){
            array_unshift($buttons, ["text" => $this->label]);
        }

        return [
            "type" => "form",
            "title" => "Quête du Vibranium · " . $this->screen,
            "content" => $this->message,
            "buttons" => $buttons,
        ];
    }

    public function handleResponse(Player $player, $data) : void{
        $release = $this->release;
        if(!$release()){
            return;
        }

        if($data === 0 && $this->action !== null){
            $action = $this->action;
            $action($player);
        }
    }
}
