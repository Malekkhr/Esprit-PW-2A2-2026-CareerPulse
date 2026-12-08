<?php
declare(strict_types=1);

namespace CareerPulse;

/**
 * Statuts d'une candidature et règles de transition.
 * Le statut « Retirée » est réservé à l'étudiant et est définitif.
 */
final class ApplicationStatus
{
    public const SENT = 'Envoyée';
    public const REVIEW = 'En étude';
    public const INTERVIEW = 'Entretien';
    public const ACCEPTED = 'Acceptée';
    public const REFUSED = 'Refusée';
    public const WITHDRAWN = 'Retirée';

    /** Tous les statuts, dans l'ordre du parcours. */
    /** Limites de saisie du module (CV en octets, textes en caractères). */
    public const CV_MAX_BYTES = 2 * 1024 * 1024;
    public const COVER_MIN = 50;
    public const COVER_MAX = 2000;
    public const TEXT_MAX = 1000;

    public const ALL = [self::SENT, self::REVIEW, self::INTERVIEW, self::ACCEPTED, self::REFUSED, self::WITHDRAWN];

    /** Statuts que l'administration peut attribuer. */
    public const ADMIN_ASSIGNABLE = [self::SENT, self::REVIEW, self::INTERVIEW, self::ACCEPTED, self::REFUSED];

    /** Statuts pour lesquels l'étudiant peut encore retirer sa candidature. */
    private const WITHDRAWABLE = [self::SENT, self::REVIEW, self::INTERVIEW];

    public static function isValid(string $status): bool
    {
        return in_array($status, self::ALL, true);
    }

    public static function canWithdraw(string $status): bool
    {
        return in_array($status, self::WITHDRAWABLE, true);
    }

    /** Une candidature retirée est figée : plus aucun changement de statut ni de rendez-vous. */
    public static function isLocked(string $status): bool
    {
        return $status === self::WITHDRAWN;
    }

    /** Candidature « vivante » : en attente d'une décision. */
    public static function isOpen(string $status): bool
    {
        return in_array($status, [self::SENT, self::REVIEW, self::INTERVIEW], true);
    }

    /** Suffixe de classe CSS du badge (ok / warn / info / off). */
    public static function tone(string $status): string
    {
        return match ($status) {
            self::ACCEPTED => 'ok',
            self::INTERVIEW => 'info',
            self::REVIEW => 'warn',
            self::REFUSED => 'bad',
            default => 'off',
        };
    }
}
