<?php

declare(strict_types=1);

namespace monplugin\forge;

use customiesdevs\customies\block\BlockComponents; // Interface requise pour ajouter des composants Bedrock.
use customiesdevs\customies\block\BlockComponentsTrait; // Fournit les méthodes qui gèrent ces composants.
use customiesdevs\customies\block\component\CollisionBoxComponent; // Définit la collision côté client.
use customiesdevs\customies\block\component\GeometryComponent; // Relie le bloc au modèle 3D du pack.
use customiesdevs\customies\block\component\SelectionBoxComponent; // Définit la zone que le joueur vise.
use customiesdevs\customies\block\CustomiesBlockFactory; // Enregistre les blocs personnalisés.
use customiesdevs\customies\item\CreativeInventoryInfo; // Choisit la catégorie dans l'inventaire créatif.
use pocketmine\block\BlockBreakInfo; // Décrit les règles de casse d'un bloc.
use pocketmine\block\BlockIdentifier; // Représente l'identité interne du bloc.
use pocketmine\block\BlockTypeIds; // Génère un identifiant interne disponible.
use pocketmine\block\BlockTypeInfo; // Regroupe les propriétés du type de bloc.
use pocketmine\block\Opaque; // Classe PocketMine utilisée comme base du bloc.
use pocketmine\item\ToolTier; // Permet de choisir le niveau d'outil.
use pocketmine\math\AxisAlignedBB; // Représente une boîte de collision côté serveur.
use pocketmine\math\Vector3; // Contient les trois coordonnées x, y et z.

final class MagicForgeBlock extends Opaque implements BlockComponents{

    use BlockComponentsTrait;

    public const string IDENTIFIER = 'monplugin:magic_forge';

    public function __construct(){
        parent::__construct(new BlockIdentifier(BlockTypeIds::newId()), "Forge Magique", new BlockTypeInfo(BlockBreakInfo::pickaxe(3.0, ToolTier::STONE)));

        $this->initComponent("monplugin_magic_forge", false);
        $this->addComponent(new GeometryComponent("geometry.monplugin.magic_forge"));

        $origin = new Vector3(-8, 0, -8);

        $size = new Vector3(16, 15, 16);

        $this->addComponent(new CollisionBoxComponent(true, $origin, $size));
        $this->addComponent(new SelectionBoxComponent(true, $origin, $size));
    }

    public static function register() : void {

        CustomiesBlockFactory::getInstance()->registerBlock(
            static fn() : MagicForgeBlock => new MagicForgeBlock(),
            self::IDENTIFIER,
            new CreativeInventoryInfo(CreativeInventoryInfo::CATEGORY_CONSTRUCTION, "")
        );
    }

    protected function recalculateCollisionBoxes() : array {
        return [new AxisAlignedBB(0, 0, 0, 1, 15 /16, 1)];
    }



}