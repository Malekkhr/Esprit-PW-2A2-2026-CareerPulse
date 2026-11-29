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

    public const BADGES = [
        ['key' => 'first_course', 'name' => 'Premier pas', 'description' => 'Terminer une formation', 'icon' => 'badge-premier-pas.svg', 'required' => 1],
        ['key' => 'three_courses', 'name' => 'Bibliothèque vivante', 'description' => 'Terminer 3 formations', 'icon' => 'badge-bibliotheque.svg', 'required' => 3],
        ['key' => 'five_courses', 'name' => 'Éclair du savoir', 'description' => 'Terminer 5 formations', 'icon' => 'badge-eclair.svg', 'required' => 5],
        ['key' => 'ten_courses', 'name' => 'Couronne CareerPulse', 'description' => 'Terminer 10 formations', 'icon' => 'badge-couronne.svg', 'required' => 10],
    ];

    public const DISCOUNTS = [
        ['percent' => 5, 'points' => 300],
        ['percent' => 10, 'points' => 600],
    ];
}
