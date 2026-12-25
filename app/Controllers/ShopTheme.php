<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

use PDO;
use PDOException;

class ShopTheme
{
    public const PALETTES = [
        'aurora' => ['CareerPulse', '#17251d', '#0f2a1d', '#1f3d2b', '#d9a531', '#f3f7f3'],
        'ocean' => ['Océan électrique', '#082a48', '#075b99', '#229fe5', '#4ee5cf', '#eaf7ff'],
        'sunset' => ['Sunset', '#421b32', '#a13359', '#f26960', '#ffc65b', '#fff1e9'],
        'emerald' => ['Émeraude', '#10392e', '#15734f', '#38b87f', '#c5de63', '#eaf9ef'],
        'cosmic' => ['Cosmos', '#111633', '#363d93', '#7959dc', '#e277d9', '#f0efff'],
        'rose' => ['Rose néon', '#421438', '#a22b72', '#ed62a5', '#ffab73', '#fff0f7'],
        'gold' => ['Or impérial', '#34230d', '#82551c', '#d79829', '#ffe59b', '#fff7e5'],
        'lagoon' => ['Lagune', '#07393e', '#087d80', '#25c8c2', '#a8ed92', '#e7faf8'],
    ];

    public static function isCustom(string $key): bool
    {
        return (bool) preg_match('/^custom:#[0-9a-f]{6}:#[0-9a-f]{6}$/i', $key);
    }

    public static function current(PDO $db): string
    {
        try {
            $key = $db->query('SELECT theme_key FROM reward_shop_theme WHERE id=1')->fetchColumn();
        } catch (PDOException $e) {
            // La palette par défaut reste disponible avant l’import de la table.
            if (($e->errorInfo[1] ?? null) !== 1146) {
                throw $e;
            }
            return 'aurora';
        }

        if (is_string($key) && (isset(self::PALETTES[$key]) || self::isCustom($key))) {
            return $key;
        }
        return 'aurora';
    }

    public static function css(string $key): string
    {
        if (self::isCustom($key)) {
            $parts = explode(':', $key);
            $mainColor = $parts[1];
            $accentColor = $parts[2];

            return '--st-ink:#201b35;'
                . '--st-dark:#40315e;'
                . '--st-main:' . $mainColor . ';'
                . '--st-accent:' . $accentColor . ';'
                . '--st-soft:color-mix(in srgb,' . $mainColor . ' 10%,white)';
        }

        $palette = self::PALETTES[$key] ?? self::PALETTES['aurora'];

        return '--st-ink:' . $palette[1] . ';'
            . '--st-dark:' . $palette[2] . ';'
            . '--st-main:' . $palette[3] . ';'
            . '--st-accent:' . $palette[4] . ';'
            . '--st-soft:' . $palette[5];
    }
}
