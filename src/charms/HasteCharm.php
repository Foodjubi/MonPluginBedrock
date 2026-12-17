<?php

declare(strict_types=1);

namespace monplugin\charms;

use customiesdevs\customies\item\component\AllowOffHandComponent; // Autorise la main gauche.
use customiesdevs\customies\item\ItemComponents; // Interface utilisée par Customies.
use customiesdevs\customies\item\ItemComponentsTrait; // Fournit les méthodes des composants.
use pocketmine\item\Item; // Classe de base des objets.
use pocketmine\item\ItemIdentifier; // Type de l'identifiant interne d'un objet.
use pocketmine\item\ItemTypeIds; // Génère les identifiants internes.

class HasteCharm extends Item implements ItemComponents {

    use ItemComponentsTrait;

    public const IDENTIFIER = "monplugin:haste_charm";

    public function __construct(){

        $identifier = new ItemIdentifier(ItemTypeIds::newId());

        parent::__construct($identifier, "Charm de célérité");

        $this->initComponent("haste_charm");
        $this->addComponent(new AllowOffHandComponent(true));

    }

    public function getMaxStackSize(): int{
        return 1;
    }

}