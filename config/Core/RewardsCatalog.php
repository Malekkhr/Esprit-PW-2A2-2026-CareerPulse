<?php
declare(strict_types=1);

namespace CareerPulse;

/** Barème unique des rangs, badges et codes de réduction CareerPulse. */
final class RewardsCatalog
{
    public const LEVELS = [
        ['number' => 1, 'name' => 'Débutant', 'min' => 0],
        ['number' => 2, 'name' => 'Petit Poucet', 'min' => 100],
        ['number' => 3, 'name' => 'Explorateur du savoir', 'min' => 300],
        ['number' => 4, 'name' => 'Ninja des compétences', 'min' => 600],
        ['number' => 5, 'name' => 'Légende CareerPulse', 'min' => 1000],
    ];

    public const RARITIES = [
        'bronze' => ['label' => 'Bronze', 'class' => 'bronze'],
        'silver' => ['label' => 'Argent', 'class' => 'silver'],
        'gold' => ['label' => 'Or', 'class' => 'gold'],
        'legendary' => ['label' => 'Légendaire', 'class' => 'legendary'],
        'mythic' => ['label' => 'Mythique', 'class' => 'mythic'],
    ];

    public const BADGES = [
        ['key' => 'first_course', 'name' => 'Premier pas', 'description' => 'Terminer une formation', 'icon' => 'badge-premier-pas.svg', 'required' => 1, 'rarity' => 'bronze'],
        ['key' => 'three_courses', 'name' => 'Bibliothèque vivante', 'description' => 'Terminer 3 formations', 'icon' => 'badge-bibliotheque.svg', 'required' => 3, 'rarity' => 'silver'],
        ['key' => 'five_courses', 'name' => 'Éclair du savoir', 'description' => 'Terminer 5 formations', 'icon' => 'badge-eclair.svg', 'required' => 5, 'rarity' => 'gold'],
        ['key' => 'ten_courses', 'name' => 'Couronne CareerPulse', 'description' => 'Terminer 10 formations', 'icon' => 'badge-couronne.svg', 'required' => 10, 'rarity' => 'legendary'],
        ['key' => 'secret_shop_pass', 'name' => 'Le Secret doré', 'description' => 'Une lueur dorée se cache dans le parcours. Si elle te choisit, les prix de la boutique disparaissent pendant sept jours.', 'icon' => '../shop/free-shop-token.png', 'rarity' => 'mythic', 'secret' => true],
    ];

    /** Les réglages enregistrés remplacent les valeurs du catalogue en gardant la clé du badge. */
    public static function mergeBadges(array $savedBadges): array
    {
        $badges = [];
        foreach (self::BADGES as $badge) {
            $badges[$badge['key']] = $badge;
        }
        foreach ($savedBadges as $badge) {
            $key = $badge['key'];
            if (!empty($badges[$key]['secret'])) {
                continue;
            }
            $badges[$key] = array_merge($badges[$key] ?? [], $badge);
        }
        return array_values($badges);
    }

    /** Cosmétiques achetables avec les points gagnés dans les formations. */
    public const SHOP_ITEMS = [
        ['key' => 'avatar-fox', 'type' => 'avatar', 'name' => 'Renard étoilé', 'description' => 'Un compagnon curieux pour ton profil.', 'points' => 120, 'rarity' => 'bronze', 'asset' => 'app/Views/assets/front/img/shop/avatar-fox.svg'],
        ['key' => 'avatar-owl', 'type' => 'avatar', 'name' => 'Hibou savant', 'description' => 'Pour les explorateurs du savoir.', 'points' => 220, 'rarity' => 'silver', 'asset' => 'app/Views/assets/front/img/shop/avatar-owl.svg'],
        ['key' => 'avatar-robot', 'type' => 'avatar', 'name' => 'Robot Nova', 'description' => 'Un avatar aux couleurs de CareerPulse.', 'points' => 320, 'rarity' => 'gold', 'asset' => 'app/Views/assets/front/img/shop/avatar-robot.svg'],
        ['key' => 'avatar-astronaut', 'type' => 'avatar', 'name' => 'Astronaute', 'description' => 'Pour viser les étoiles.', 'points' => 450, 'rarity' => 'legendary', 'asset' => 'app/Views/assets/front/img/shop/avatar-astronaut.svg'],
        ['key' => 'avatar-comet', 'type' => 'avatar', 'name' => 'Comète bleue', 'description' => 'Un compagnon venu tracer sa route parmi les étoiles.', 'points' => 520, 'rarity' => 'legendary', 'asset' => 'app/Views/assets/front/img/shop/avatar-comet.svg'],
        ['key' => 'avatar-phoenix', 'type' => 'avatar', 'name' => 'Phénix solaire', 'description' => 'Une silhouette mythique, réservée aux parcours les plus brillants.', 'points' => 720, 'rarity' => 'mythic', 'asset' => 'app/Views/assets/front/img/shop/avatar-phoenix.svg'],
        ['key' => 'frame-leaf', 'type' => 'frame', 'name' => 'Cadre Émeraude', 'description' => 'Un halo végétal autour de ton avatar.', 'points' => 150, 'rarity' => 'bronze', 'asset' => null],
        ['key' => 'frame-silver', 'type' => 'frame', 'name' => 'Cadre Argent', 'description' => 'Une bordure brillante et élégante.', 'points' => 280, 'rarity' => 'silver', 'asset' => null],
        ['key' => 'frame-gold', 'type' => 'frame', 'name' => 'Cadre Royal', 'description' => 'Un cadre doré pour tes réussites.', 'points' => 420, 'rarity' => 'gold', 'asset' => null],
        ['key' => 'frame-aurora', 'type' => 'frame', 'name' => 'Cadre Aurore', 'description' => 'Un halo irisé aux reflets du lever du jour.', 'points' => 380, 'rarity' => 'gold', 'asset' => null],
        ['key' => 'frame-cosmic', 'type' => 'frame', 'name' => 'Cadre Cosmique', 'description' => 'Un effet lumineux réservé aux légendes.', 'points' => 600, 'rarity' => 'legendary', 'asset' => null],
        ['key' => 'frame-amethyst', 'type' => 'frame', 'name' => 'Cadre Améthyste', 'description' => 'Une lueur violette pour un profil hors du commun.', 'points' => 780, 'rarity' => 'mythic', 'asset' => null],
    ];

    public const DISCOUNTS = [
        ['percent' => 5, 'points' => 300],
        ['percent' => 10, 'points' => 600],
    ];
}
