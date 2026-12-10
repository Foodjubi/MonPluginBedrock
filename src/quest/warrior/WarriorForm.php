<?php

declare(strict_types=1);

namespace monplugin\quest\warrior;

use Closure; // Type PHP d'une fonction stockée dans une variable.
use pocketmine\form\Form; // Contrat attendu par PocketMine pour envoyer un formulaire.
use pocketmine\player\Player; // Représente le joueur qui répond.

final class WarriorForm implements Form{

    public function __construct(private readonly string $message, private string $button, private readonly ?Closure $action){}

}