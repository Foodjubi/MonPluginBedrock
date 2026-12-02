<?php

namespace monplugin\PocketAdminWeather;

use pocketmine\network\mcpe\protocol\LevelEventPacket;
use pocketmine\network\mcpe\protocol\types\LevelEvent;
use pocketmine\player\Player;
use pocketmine\world\World;

final class WeatherManager
{
    public const CLEAR = "clear";
    public const RAIN = "rain";
    public const THUNDER = "thunder";

    private array $weatherByWorld = [];

    public function getWeather(World $world) : string{
        return $this->weatherByWorld[$world->getFolderName()] ?? self::CLEAR;
    }

    public function setWeather(World $world, string $weather) : void
    {
        if(!in_array($weather, [self::CLEAR, self::RAIN, self::THUNDER], true)){
            throw new \InvalidArgumentException("Météo inconnue : " . $weather);
        }

        $this->weatherByWorld[$world->getFolderName()] = $weather;
        foreach ($world->getPlayers() as $player){
            $this->sync($player);
        }


    }

    public function sync(Player $player) : void{
        if(!$player->isConnected()){
            return;
        }

        $weather = $this->getWeather($player->getWorld());

        $rain = $weather !== self::CLEAR;
        $thunder = $weather === self::THUNDER;

        $session = $player->getNetworkSession();

        // Démarrer ou arrêter la pluie.
        $session->sendDataPacket(LevelEventPacket::create(
            $rain ? LevelEvent::START_RAIN : LevelEvent::STOP_RAIN,
            $rain ? 65535 : 0,
            null
        ));

        // Démarrer ou arrêter l'orage visuel.
        $session->sendDataPacket(LevelEventPacket::create(
            $thunder ? LevelEvent::START_THUNDER : LevelEvent::STOP_THUNDER,
            $thunder ? 65535 : 0,
            null
        ));
    }

}