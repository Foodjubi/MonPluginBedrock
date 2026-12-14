<?php

declare(strict_types=1);

namespace monplugin\forge;

use InvalidArgumentException;

enum ForgeRarity : string{
    case COMMON = "commun";
    case UNCOMMON = "peu_commun";
    case RARE = "rare";
    case EXTRA_RARE = "extra_rare";
    case EPIC = "epique";
    case LEGENDARY = "legendaire";
    case SUPREMIUM = "supremium";

    public const int TOTAL_WEIGHT = 1000;

    public function label() : string{
        return match($this){
            self::COMMON => "Commun",
            self::UNCOMMON => "Peu commun",
            self::RARE => "Rare",
            self::EXTRA_RARE => "Extra rare",
            self::EPIC => "Épique",
            self::LEGENDARY => "Légendaire",
            self::SUPREMIUM => "SUPREMIUM",
        };
    }

    public function textColor() : string{
        return match($this){
            self::COMMON => "§7",
            self::UNCOMMON => "§a",
            self::RARE => "§9",
            self::EXTRA_RARE => "§b",
            self::EPIC => "§d",
            self::LEGENDARY => "§6",
            self::SUPREMIUM => "§c",
        };
    }

    public function weight() : int{
        return match($this){
            self::COMMON => 420,
            self::UNCOMMON => 280,
            self::RARE => 150,
            self::EXTRA_RARE => 80,
            self::EPIC => 40,
            self::LEGENDARY => 25,
            self::SUPREMIUM => 5,
        };
    }

    public function enchantmentLevel() : int{
        return match($this){
            self::COMMON, self::UNCOMMON => 0,
            self::RARE => 1,
            self::EXTRA_RARE => 2,
            self::EPIC => 3,
            self::LEGENDARY => 5,
            self::SUPREMIUM => 6,
        };
    }

    public function damageBonus() : int{
        // Un nombre négatif retire des dégâts de base.
        return match($this){
            self::COMMON => 2,
            self::UNCOMMON => -8,
            self::RARE => 5,
            self::EXTRA_RARE => 8,
            self::EPIC => 12,
            self::LEGENDARY => 16,
            self::SUPREMIUM => 22,
        };
    }

    public function speedBonus() : int{
        return $this === self::UNCOMMON ? -5 : 0;
    }

    public function siphonChance() : int{
        // Chaque valeur représente des chances sur 100 pour un coup valide.
        return match($this){
            self::COMMON => 3,
            self::UNCOMMON => 0,
            self::RARE => 5,
            self::EXTRA_RARE => 7,
            self::EPIC => 10,
            self::LEGENDARY => 14,
            self::SUPREMIUM => 20,
        };
    }

    /** @return list<string> */
    public function effectLines() : array{
        if($this === self::UNCOMMON){
            return [
                "§cLame fêlée · " . $this->damageBonus() . " % dégâts de base",
                "§c" . $this->speedBonus() . " % cadence d'attaque",
            ];
        }

        return [
            "§bFrappe runique · +" . $this->damageBonus() . " % dégâts de base",
            "§dSiphon vital · " . $this->siphonChance() . " % de rendre 1 cœur",
        ];
    }

    public static function roll() : self{
        return self::fromTicket(random_int(1, self::TOTAL_WEIGHT));
    }

    public static function fromTicket(int $ticket) : self{
        if($ticket < 1 || $ticket > self::TOTAL_WEIGHT){
            throw new InvalidArgumentException("Ticket de forge hors limites");
        }

        // Chaque rareté occupe une tranche de tickets de la taille de son poids.
        foreach(self::cases() as $rarity){
            $ticket -= $rarity->weight();
            if($ticket <= 0){
                return $rarity;
            }
        }

        throw new \LogicException("Les poids de la forge ne couvrent pas tous les tickets");
    }
}