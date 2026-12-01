<?php

namespace monplugin\healstick;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\utils\TextFormat;
use pocketmine\world\particle\HappyVillagerParticle;
use pocketmine\world\sound\XpCollectSound;
use function monplugin\heal;
use function monplugin\playHealEffects;

class HealStick{

    private const TAG_NAME = "monplugin_healstick";

    private PluginBase $plugin;

    private array $healCooldowns = [];

    public function __construct(PluginBase $plugin){
        $this->plugin = $plugin;
    }

    public function createItem() : Item{
        $stick = VanillaItems::STICK();

        $stick->setCustomName(
            TextFormat::GREEN . "Healstick"
        );

        // Le marqueur NBT permet de reconnaître notre bâton.
        $tag = $stick->getNamedTag();
        $tag->setByte(self::TAG_NAME, 1);
        $stick->setNamedTag($tag);

        return $stick;
    }

    public function heal(Player $player, Item $item) : void{
        if($item->getNamedTag()->getByte("monplugin_healstick", 0) !== 1){
            return;
        }
        if($item->getNamedTag()->getByte(self::TAG_NAME, 0) !== 1){
            return;
        }

        $id = $player->getUniqueId()->toString();
        $now = microtime(true);
        $next = $this->healCooldowns[$id] ?? 0;
        if($now < $next){
            $player->sendMessage("Attends " . ceil($next - $now) . " s.");
            return;
        }
        if($player->getHealth() >= $player->getMaxHealth()) {
            $player->sendMessage("Ta vie est deja pleine");
            return;
        }

        $player->setHealth(min($player->getHealth() +6, $player->getMaxHealth()));
        $this->healCooldowns[$id] = $now + 5;
        $this->playHealEffects($player);
        $player->sendMessage(TextFormat::GREEN . "Soin effectué avec succès !");
    }

    private function playHealEffects(Player $player): void {
        $player->getWorld()->addSound(
            $player->getPosition(), new XpCollectSound()
        );
        for ($step = 0; $step < 10; $step++) {
            $this->plugin->getScheduler()->scheduleDelayedTask(
                new ClosureTask(function() use ($player, $step): void {
                    if (!$player->isConnected() || !$player->isAlive()) {
                        return;
                    }
                    $angle = $step * 0.75;
                    $pos = $player->getPosition()->add(
                        cos($angle) * 0.8,
                        0.3 + $step * 0.16,
                        sin($angle) * 0.8
                    );
                    $player->getWorld()->addParticle(
                        $pos, new HappyVillagerParticle()
                    );
                }), $step * 2 + 1
            );
        }
    }

}