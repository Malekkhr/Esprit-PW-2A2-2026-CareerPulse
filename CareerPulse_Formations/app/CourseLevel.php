<?php
declare(strict_types=1);

namespace CareerPulse;

/**
 * Niveaux (Débutant < Intermédiaire < Avancé) : sert au quiz de placement
 * et au verrouillage des formations selon le niveau de l'étudiant.
 *
 * Règle : un étudiant accède aux formations de SON niveau et des niveaux inférieurs
 * (ex : « Débutant » => formations Débutant uniquement ; « Intermédiaire » => Débutant + Intermédiaire).
 */
final class CourseLevel
{
    public const BEGINNER = 'Débutant';
    public const INTERMEDIATE = 'Intermédiaire';
    public const ADVANCED = 'Avancé';

    private const RANKS = [
        self::BEGINNER => 1,
        self::INTERMEDIATE => 2,
        self::ADVANCED => 3,
    ];

    public static function isValid(string $level): bool
    {
        return isset(self::RANKS[$level]);
    }

    /** Rang d'un niveau de formation ; un niveau inconnu est traité comme « Débutant » (jamais verrouillé à tort). */
    public static function rank(string $level): int
    {
        return self::RANKS[$level] ?? 1;
    }

    /** Niveau de l'étudiant (null = quiz pas encore passé) => peut-il accéder à une formation de ce niveau ? */
    public static function canAccess(?string $studentLevel, string $courseLevel): bool
    {
        if ($studentLevel === null || !self::isValid($studentLevel)) {
            return false;
        }

        return self::rank($courseLevel) <= self::rank($studentLevel);
    }

    /** Niveau obtenu d'après le score : moins de 50 % => Débutant, moins de 80 % => Intermédiaire, sinon Avancé. */
    public static function fromScore(int $score, int $total): string
    {
        $percent = $total > 0 ? ($score / $total) * 100 : 0;
        if ($percent < 50) {
            return self::BEGINNER;
        }

        return $percent < 80 ? self::INTERMEDIATE : self::ADVANCED;
    }
}
