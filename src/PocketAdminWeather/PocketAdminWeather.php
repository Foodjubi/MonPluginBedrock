<?php

namespace monplugin\PocketAdminWeather;

use monplugin\items\armor\CustomItem;
use monplugin\libs\invmenu\InvMenu;
use monplugin\libs\invmenu\transaction\DeterministicInvMenuTransaction;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

class PocketAdminWeather extends CustomItem{

    private const PERMISSION = "monplugin.admin.weather";

    private WeatherManager $weatherManager;

    public function __construct(WeatherManager $weatherManager){
        $this->weatherManager = $weatherManager;
    }

    public function getId(): string{
        return "pocketadminweather";
    }

    protected  function buildItem() : Item{
        return VanillaItems::COMPASS()->setCustomName("§bPocketAdminWeather");
    }

    public function onUse(Player $player) : void {
        if(!$player->hasPermission(self::PERMISSION)){
            $player->sendMessage("§cTu n'as pas la permission");
            return;
        }

        $menu = $this->createMenu($player);
        $menu->send($player, callback : function(bool $succes) use ($player) : void{
            if(!$succes && $player->isConnected()){
                $player->sendMessage("§cImpossible d'ouvrir le menu météo.");
            }
        });
    }

    private function createMenu(Player $player) : InvMenu{
        $world = $player->getWorld();
        $menu = InvMenu::create(InvMenu::TYPE_DOUBLE_CHEST);
        $menu->setName("§bMétéo : " . $world->getFolderName());
        $inventory = $menu->getInventory();

        for($slot = 0; $slot < $inventory->getSize(); $slot++){
            $inventory->setItem($slot, VanillaBlocks::STAINED_GLASS_PANE()->setColor(DyeColor::BLACK)->asItem()->setCustomName(" "));
        }

        $inventory->setItem(20, VanillaItems::GLOWSTONE_DUST()->setCustomName("§eSoleil"));
        $inventory->setItem(22, VanillaItems::WATER_BUCKET()->setCustomName("§bPluie"));
        $inventory->setItem(24, VanillaItems::AMETHYST_SHARD()->setCustomName("§dOrage Visuel"));

        $menu->setListener(InvMenu::readonly(
            function(DeterministicInvMenuTransaction $click) use ($menu, $world) : void{
                $action = $click->getAction();

                if($action->getInventory() !== $menu->getInventory()){
                    return;
                }

                $slot = $action->getSlot();

                if($slot !== 20 && $slot !== 22 && $slot !== 24){
                    return;
                }

                $click->then(function(Player $player) use ($slot, $menu, $world) : void{
                    if(!$player->hasPermission(self::PERMISSION)){
                        return;
                    }

                    if(!$player->isConnected()){
                        return;
                    }

                    if($player->getCurrentWindow() !== $menu->getInventory()){
                        return;
                    }
                    if($player->getWorld() !== $world){
                        return;
                    }
                    if($slot === 20){
                        $weather = WeatherManager::CLEAR;
                    }elseif ($slot === 22){
                        $weather = WeatherManager::RAIN;
                    }else{
                        $weather = WeatherManager::THUNDER;
                    }

                    $player->removeCurrentWindow();
                    $this->weatherManager->setWeather($world, $weather);
                    $player->sendMessage("§aMétéo visuelle du monde : " . $weather);
                });

            }
        ));

        return $menu;
    }

}