<?php
declare(strict_types=1);
namespace monplugin\boss;

use pocketmine\block\BlockTypeIds;
use pocketmine\command\CommandSender;
use pocketmine\entity\Location;
use pocketmine\player\Player;

class SummonZombieEmerge
{

    public static function execute(CommandSender $sender): bool
    {
        if (!$sender instanceof Player) {
            $sender->sendMessage("Utilise /fossoyeur depuis Minecraft.");
            return true;
        }

        $world = $sender->getWorld();
        $yaw = $sender->getLocation()->yaw;
        $x = (int)floor($sender->getPosition()->x - 4 * sin(deg2rad($yaw)));
        $y = (int)floor($sender->getPosition()->y);
        $z = (int)floor($sender->getPosition()->z + 4 * cos(deg2rad($yaw)));

        for ($dz = -1; $dz <= 1; ++$dz) {
            for ($dx = -1; $dx <= 1; ++$dx) {
                if (!$world->isInWorld($x + $dx, $y - 1, $z + $dz) ||
                    !$world->isInWorld($x + $dx, $y + 3, $z + $dz) ||
                    !$world->getBlockAt($x + $dx, $y - 1, $z + $dz)->isSolid()) {
                    $sender->sendMessage("Vise un sol plat à quatre blocs devant toi.");
                    return true;
                }
                for ($dy = 0; $dy < 4; ++$dy) {
                    if ($world->getBlockAt($x + $dx, $y + $dy, $z + $dz)->getTypeId() !== BlockTypeIds::AIR) {
                        $sender->sendMessage("Laisse quatre blocs libres au-dessus du point de sortie.");
                        return true;
                    }
                }
            }
        }

        $boss = new ZombieEmerge(new Location($x + 0.5, $y, $z + 0.5, $world, $yaw + 180, 0));
        $boss->spawnToAll();
        return true;
    }
}