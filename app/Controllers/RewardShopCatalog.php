<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

use CareerPulse\RewardsCatalog;
use PDO;
use PDOException;

class RewardShopCatalog
{
    public const AVATARS = [
        'avatar-fox.svg', 'avatar-owl.svg', 'avatar-robot.svg',
        'avatar-astronaut.svg', 'avatar-comet.svg', 'avatar-phoenix.svg', 'avatar-default.svg',
    ];

    public const FRAMES = [
        'frame-leaf', 'frame-silver', 'frame-gold', 'frame-aurora', 'frame-cosmic', 'frame-amethyst',
    ];

    public static function all(PDO $db, bool $includeDisabled = false): array
    {
        $items = [];

        // Les articles de base sont disponibles même sans personnalisation.
        foreach (RewardsCatalog::SHOP_ITEMS as $item) {
            $item['enabled'] = 1;
            $item['featured'] = 0;
            $item['frame_style'] = $item['type'] === 'frame' ? $item['key'] : 'frame-leaf';
            $items[$item['key']] = $item;
        }

        try {
            $query = $db->query('SELECT * FROM reward_shop_catalog ORDER BY featured DESC, name ASC');
            $customItems = $query->fetchAll(PDO::FETCH_ASSOC);

            foreach ($customItems as $row) {
                $items[$row['item_key']] = [
                    'key' => $row['item_key'],
                    'type' => $row['item_type'],
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'points' => (int) $row['points'],
                    'rarity' => $row['rarity'],
                    'asset' => $row['asset'] ?: null,
                    'frame_style' => $row['frame_style'],
                    'enabled' => (int) $row['enabled'],
                    'featured' => (int) $row['featured'],
                ];
            }
        } catch (PDOException $e) {
            // La table peut être absente sur une ancienne installation.
            if (($e->errorInfo[1] ?? null) !== 1146) {
                throw $e;
            }
        }

        $visibleItems = [];
        foreach ($items as $item) {
            if (!$includeDisabled && !(bool) $item['enabled']) {
                continue;
            }

            $visibleItems[] = $item;
        }

        // Les articles mis en avant apparaissent en premier.
        usort($visibleItems, static function (array $firstItem, array $secondItem): int {
            return $secondItem['featured'] <=> $firstItem['featured'];
        });

        return $visibleItems;
    }
}
