<?php

namespace deiisuu\ItemCooldown;

use pocketmine\event\Listener;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\item\StringToItemParser;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\Config;

class Main extends PluginBase implements Listener {

    private Config $config;

    private array $cache = [];

    protected function onEnable(): void {
        $this->saveResource("config.yml");
        $this->config = new Config($this->getDataFolder() . "config.yml", Config::YAML);
        $this->getServer()->getPluginManager()->registerEvents($this, $this);
    }

    public function onItemUse(PlayerItemUseEvent $event): void {
        $player = $event->getPlayer();
        $item = $event->getItem();
        $config = $this->config;
        $items = $config->get("items");
        if ($items !== null && !empty($items)) {
            foreach ($items as $id => $itemData) {
                $parse = StringToItemParser::getInstance()->parse($id);
                if ($parse !== null && $item->getTypeId() === $parse->getTypeId()) {
                    $playerName = $player->getName();
                    $time = time();
                    if (isset($this->cache[$playerName]) && $this->cache[$playerName] > $time) {
                        $remaining = $this->cache[$playerName] - $time;
                        $this->sendMessage($player, $itemData, $remaining);
                        $event->cancel();
                        return;
                    }
                    $this->cache[$playerName] = $time + $itemData["time"];
                }
            }
        }
    }

    public function sendMessage(Player $player, array $data, int $remaining): void {
        $message = $data["message"];
        $type = $data["message_type"];
        match ($type) {
            "message" => $player->sendMessage(str_replace("{TIME}", $remaining, $message)),
            "popup" => $player->sendPopup(str_replace("{TIME}", $remaining, $message)),
            "title" => $player->sendTitle(str_replace("{TIME}", $remaining, $message)),
            "jukebox_popup" => $player->sendJukeboxPopup(str_replace("{TIME}", $remaining, $message)),
            "action_bar" => $player->sendActionBarMessage(str_replace("{TIME}", $remaining, $message)),
            default => $player->sendMessage(str_replace("{TIME}", $remaining, $message))
        };
    }
}