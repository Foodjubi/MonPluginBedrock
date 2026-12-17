<?php

declare(strict_types=1);

namespace monplugin\trade;

use Closure; // Type de la fonction appelée quand un bouton est cliqué.
use pocketmine\form\Form; // Contrat que le formulaire respecte pour être envoyé au client.
use pocketmine\item\Item; // Type des objets affichés dans les offres.
use pocketmine\item\VanillaItems; // Donne les types d'objets qui ont une miniature.
use pocketmine\player\Player; // Type du joueur qui clique.

final class TradeForm implements Form{
    // !!!!!!! FAIRE UN SYSTEME DE METAMORPH !!!!!!!
    public function __construct(private readonly string $message, private readonly array $rows, private readonly Closure $response){}

    public function jsonSerialize() : array {
        $buttons = [
            ["text"=>"Trade"],
            ["text" => "Modifier mon offre"]
        ];

        foreach ($this->rows as $row) {
            $item = $row["item"];
            $button = ["text" => $row["owner"] . " . " . $row["quantity"] . " x " . $item->getName()];

            $icon = self::icon($item);

            if($icon !== null){
                $button["image"] = ["type" => "path", "data" => $icon];
            }

            $buttons[] = $button;
        }
        return ["type" => "form", "title" => "Échange", "content" => $this->message, "buttons" => $buttons];
    }

    private static function icon(Item $item) : ?string {
        return match($item->getTypeId()){
            VanillaItems::IRON_INGOT()->getTypeId() => "textures/items/iron_ingot",
            VanillaItems::GOLD_INGOT()->getTypeId() => "textures/items/gold_ingot",
            VanillaItems::DIAMOND()->getTypeId() => "textures/items/diamond",
            VanillaItems::EMERALD()->getTypeId() => "textures/items/emerald",
            VanillaItems::IRON_SWORD()->getTypeId() => "textures/items/iron_sword",
            VanillaItems::DIAMOND_SWORD()->getTypeId() => "textures/items/diamond_sword",
            VanillaItems::STICK()->getTypeId() => "textures/items/stick",
            default => null,
        };
    }

    public function handleResponse(Player $player, mixed $data): void {
        if(is_int($data) && $data >= 0 && $data < count($this->rows) + 2){
            ($this->response)($player, $data);
        }
    }

}