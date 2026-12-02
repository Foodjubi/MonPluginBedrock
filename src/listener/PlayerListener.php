<?php


namespace monplugin\listener;
use monplugin\healstick\HealStick;
use monplugin\items\CustomItemRegistry;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\utils\TextFormat;
use function monplugin\OnItemUse;
use pocketmine\event\player\PlayerInteractEvent;

class PlayerListener implements Listener{

    private CustomItemRegistry $registry;

    public function __construct(CustomItemRegistry $registry){
        $this->registry = $registry;
    }

    public function onJoin(PlayerJoinEvent $event): void{
        $player = $event->getPlayer();
        $name = $player->getName();

        $player->getServer()->broadcastMessage(TextFormat::GOLD . 'Bienvenue ' . TextFormat::RED . $name . TextFormat::GOLD . ' sur le server !!');
        $player->sendMessage(TextFormat::GOLD . 'Bienvenue ' . TextFormat::RED . $name . TextFormat::GOLD . ' à toi !!!');
    }

    public function onItemUse(PlayerItemUseEvent $event): void{
        $item = $this->registry->fromItem($event->getItem());
        if($item === null){
            return;
        }

        $event->cancel();
        $item->onUse($event->getPlayer());
    }

}