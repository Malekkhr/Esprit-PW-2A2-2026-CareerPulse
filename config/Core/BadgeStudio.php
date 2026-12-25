<?php
declare(strict_types=1);

namespace CareerPulse;

class BadgeStudio
{
    public const SYMBOLS = [
        'rocket' => 'Fusée',
        'telescope' => 'Télescope',
        'compass' => 'Boussole',
        'planet' => 'Planète',
        'star' => 'Étoile',
        'gem' => 'Gemme',
        'flame' => 'Flamme',
        'shield' => 'Bouclier',
    ];

    private const LEGACY_SYMBOLS = ['crown', 'bolt', 'book'];

    public const COLORS = [
        'coral' => 'Corail',
        'violet' => 'Violet',
        'ocean' => 'Océan',
        'emerald' => 'Émeraude',
        'sunset' => 'Ambre',
        'rose' => 'Rose',
    ];

    public static function icon(string $symbol, string $color): ?string
    {
        if (!isset(self::SYMBOLS[$symbol], self::COLORS[$color])) {
            return null;
        }

        return "badge-studio-$symbol-$color.svg";
    }

    public static function customIcon(string $symbol, string $main, string $accent): ?string
    {
        $colorPattern = '/^#[0-9a-f]{6}$/i';
        if (!isset(self::SYMBOLS[$symbol]) || !preg_match($colorPattern, $main) || !preg_match($colorPattern, $accent)) {
            return null;
        }

        $main = strtolower(substr($main, 1));
        $accent = strtolower(substr($accent, 1));
        return "badge-custom-$symbol-$main-$accent.svg";
    }

    private static function mix(string $hex, int $target, int $amount): string
    {
        $result = '#';
        foreach ([1, 3, 5] as $position) {
            $value = hexdec(substr($hex, $position, 2));
            $mixed = (int) round($value + ($target - $value) * $amount / 100);
            $result .= str_pad(dechex($mixed), 2, '0', STR_PAD_LEFT);
        }

        return $result;
    }

    public static function image(string $icon): string
    {
        $pattern = '/^badge-custom-([a-z]+)-([0-9a-f]{6})-([0-9a-f]{6})\.svg$/';
        if (!preg_match($pattern, $icon, $parts)) {
            return 'app/Views/assets/front/img/badges/' . $icon;
        }

        $symbol = $parts[1];
        if (!isset(self::SYMBOLS[$symbol]) && !in_array($symbol, self::LEGACY_SYMBOLS, true)) {
            return 'app/Views/assets/front/img/badges/' . $icon;
        }

        // On part du dessin violet pour appliquer les couleurs choisies.
        $file = dirname(__DIR__, 2) . "/app/Views/assets/front/img/badges/badge-studio-$symbol-violet.svg";
        $svg = file_get_contents($file);
        $main = '#' . $parts[2];
        $accent = '#' . $parts[3];
        $oldColors = ['#e0aaff', '#9455ed', '#4c2685', '#24304e', '#e9b952'];
        $newColors = [self::mix($main, 255, 55), $main, self::mix($main, 0, 48), $accent, $accent];
        $svg = str_replace($oldColors, $newColors, $svg);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
