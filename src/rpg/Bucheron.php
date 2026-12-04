<?php

namespace monplugin\rpg;
use pocketmine\block\BlockTypeIds;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\Listener;
use pocketmine\player\Player;
use pocketmine\utils\Config;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskScheduler;
class Bucheron implements Listener{

    private const XP_PER_LOG = 10;
    private const MAX_LEVEL = 30;
    private const LEVELS_PER_PAGE = 6;

    private const LOGS = [
        BlockTypeIds::OAK_LOG,
        BlockTypeIds::SPRUCE_LOG,
        BlockTypeIds::BIRCH_LOG,
        BlockTypeIds::JUNGLE_LOG,
        BlockTypeIds::ACACIA_LOG,
        BlockTypeIds::DARK_OAK_LOG,
        BlockTypeIds::MANGROVE_LOG,
        BlockTypeIds::CHERRY_LOG,
        BlockTypeIds::PALE_OAK_LOG,
    ];

    public function __construct(private Config $data, private TaskScheduler $scheduler) {}

    public function onBlockBreak(BlockBreakEvent $event): void{
        $player = $event->getPlayer();
        $blockType = $event->getBlock()->getTypeId();

        if($event->isCancelled() || !$player->isSurvival(true) || !in_array($blockType, self::LOGS, true)){
            return;
        }

        $oldXp = $this->getXp($player);
        $xp = min($oldXp + self::XP_PER_LOG, self::threshold(self::MAX_LEVEL));

        if($xp === $oldXp){
            return;
        }

        $this->data->set($player->getUniqueId()->toString(), $xp);
        $this->data->save();

        $level = self::levelAt($xp);
        $gain = $xp - $oldXp;
        $message = "§a+{$gain} XP Bûcheron §8| §7Niveau {$level}";

        if($level > self::levelAt($oldXp)){
            $message = "§6Niveau {$level} atteint ! §a+{$gain} XP Bûcheron";
            $player->sendTitle($message);
        }

        $player->sendActionBarMessage($message);
    }

    public function openMenu(Player $player, ?int $page = null, ?int $selectedLevel = null): void{

        $xp = $this->getXp($player);
        $level = self::levelAt($xp);

        $currentPage= intdiv(min($level, self::MAX_LEVEL - 1), self::LEVELS_PER_PAGE);
        $lastPage = intdiv(self::MAX_LEVEL - 1, self::LEVELS_PER_PAGE);
        $page = max(0, min($lastPage, $page ?? $currentPage));

        $from = $page * self::LEVELS_PER_PAGE + 1;
        $to = min($from + self::LEVELS_PER_PAGE - 1, self::MAX_LEVEL);

        $lines = [
            "§aNiveau {$level} §7/ " . self::MAX_LEVEL .
                "   §7XP : §f{$xp} §7/ " . self::threshold(self::MAX_LEVEL),
        ];

        if($level < self::MAX_LEVEL){
            $start = self::threshold($level);
            $target = self::threshold($level + 1);
            $progress = $xp - $start;
            $needed = $target - $start;
            $remaining = $target - $xp;

            $lines[] = "§7Niveau suivant : §a{$progress} §7/ §f{$needed} XP";
            $lines[] = self::bar($progress, $needed, 18) . " §7{$remaining} XP à gagner";
        }
        else{
            $lines[] = "§6Niveau maximum atteint";
        }

        $lines[] = "§6Carte des niveaux {$from}–{$to} §7• " . ($page + 1) . "/" . ($lastPage + 1);
        if($selectedLevel !== null && $selectedLevel >= $from && $selectedLevel <= $to){
            $this->openLevelDetail($player, $page, $selectedLevel, $xp);
            return;
        }

        // Les six premières entrées correspondent aux étoiles.
        // Le même ordre détermine leur position à l'écran et l'index reçu au clic.
        $buttons = [];
        for($n = $from; $n <= $to; ++$n){
            $state = $n <= $level ? "done" : ($n === $level + 1 ? "next" : "locked");
            $buttons[] = [
                "label" => self::levelDetail($n, $xp),
                "image" => "star_{$n}_{$state}",
                "page" => $page,
                "level" => $n,
            ];
        }
        if($page > 0){
            $buttons[] = ["label" => "Précédent", "image" => "nav_prev", "page" => $page - 1];
        }
        if($page < $lastPage){
            $buttons[] = ["label" => "Suivant", "image" => "nav_next", "page" => $page + 1];
        }
        if($page !== $currentPage){
            $buttons[] = ["label" => "Ma progression", "image" => "nav_home", "page" => $currentPage];
        }
        $buttons[] = ["label" => "Fermer", "image" => "nav_close", "page" => null];

        $player->sendForm(new ProgressForm(implode("\n", $lines), $buttons, function(
            Player $viewer, int $selectedPage, ?int $level
        ) : void{
            $this->scheduler->scheduleDelayedTask(new ClosureTask(function() use ($viewer, $selectedPage, $level) : void{
                if($viewer->isConnected()){
                    $this->openMenu($viewer, $selectedPage, $level);
                }
            }), 3);
        }));
    }

    private function openLevelDetail(Player $player, int $page, int $level, int $xp) : void{
        // Le sablier mesure uniquement le chemin entre les deux seuils.
        $start = self::threshold($level - 1);
        $target = self::threshold($level);
        $total = $target - $start;
        $earned = max(0, min($total, $xp - $start));
        $percent = intdiv($earned * 100, $total);
        $missing = max(0, $target - $xp);

        $summary = $missing === 0
            ? "§a100 %  |  Niveau atteint"
            : "§e{$percent} %  |  Encore {$missing} XP";

        $player->sendForm(new ProgressForm(
            $summary,
            [["label" => "Retour", "image" => "hourglass_{$percent}", "page" => $page]],
            function(Player $viewer, int $returnPage) : void{
                $this->scheduler->scheduleDelayedTask(
                    new ClosureTask(function() use ($viewer, $returnPage) : void{
                        if($viewer->isConnected()){
                            $this->openMenu($viewer, $returnPage);
                        }
                    }),
                    3
                );
            },
            "Bûcheron · Niveau {$level}"
        ));
    }

    private static function levelDetail(int $level, int $xp) : string{
        $threshold = self::threshold($level);
        $missing = max(0, $threshold - $xp);
        return "Niv. {$level} : {$threshold} XP • " . ($missing === 0 ? "Atteint" : "Manque {$missing} XP");
    }

    private function getXp(Player $player): ?int{
        $savedXp = (int) $this->data->get($player->getUniqueId()->toString(), 0);

        return max(0, min(self::threshold(self::MAX_LEVEL), $savedXp));
    }

    private static function threshold(int $level): int{
        return 50 * $level * $level;
    }

    private static function levelAt(int $xp): int{
        $level = 0;

        while($level < self::MAX_LEVEL && $xp >= self::threshold($level + 1)){
            ++$level;
        }

        return $level;
    }

    private static function bar(int $progress, int $needed, int $width): string{
        $filled = intdiv($progress * $width, $needed);
        return "§a" . str_repeat("■", $filled) . "§8" . str_repeat("■", $width - $filled);
    }

}
