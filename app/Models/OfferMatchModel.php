<?php
declare(strict_types=1);

namespace CareerPulse\Models;

/** Calcul simple et explicable de la compatibilité entre un étudiant et une offre. */
final class OfferMatchModel
{
    /**
     * @return array{score: int, reasons: string[]}
     */
    public static function calculate(OfferModel $offer, UserModel $user): array
    {
        $offerText = self::normalize(implode(' ', [
            $offer->getTitle(),
            $offer->getDescription(),
            $offer->getRequirements(),
        ]));
        $offerWords = self::words($offerText);
        $score = 0;
        $reasons = [];

        $skills = preg_split('/[,;\n]+/', $user->getSkills()) ?: [];
        $cleanSkills = [];
        foreach ($skills as $skill) {
            $skill = trim($skill);
            if ($skill !== '') {
                $cleanSkills[] = $skill;
            }
        }
        $skills = $cleanSkills;
        if ($skills !== []) {
            $matchedSkills = [];
            foreach ($skills as $skill) {
                if (self::skillMatches($skill, $offerText, $offerWords)) {
                    $matchedSkills[] = $skill;
                }
            }
            if ($matchedSkills !== []) {
                $score += (int) round(50 * count($matchedSkills) / count($skills));
                $reasons[] = 'Compétences communes : ' . implode(', ', $matchedSkills);
            }
        }

        $profileWords = self::keywords($user->getStudy() . ' ' . $user->getGoal());
        $matchedWords = [];
        foreach ($profileWords as $word) {
            if (str_contains($offerText, $word)) {
                $matchedWords[] = $word;
            }
        }
        if ($matchedWords !== []) {
            $score += min(30, count($matchedWords) * 5);
            $reasons[] = 'Votre filière ou votre objectif correspond';
        }

        $level = self::normalize($user->getLevel());
        if ($level !== '' && str_contains(self::normalize($offer->getRequirements()), $level)) {
            $score += 20;
            $reasons[] = 'Votre niveau est mentionné dans les critères';
        }

        return ['score' => min(100, $score), 'reasons' => $reasons];
    }

    public static function hasProfileData(UserModel $user): bool
    {
        return trim($user->getSkills() . $user->getStudy() . $user->getGoal()) !== ''
            || $user->getLevel() !== '';
    }

    private static function keywords(string $text): array
    {
        $words = preg_split('/[^a-z0-9+#]+/', self::normalize($text)) ?: [];
        $ignored = ['avec', 'dans', 'pour', 'une', 'des', 'les', 'sur', 'mon', 'mes', 'aux', 'est', 'sont', 'formation', 'objectif', 'apprendre', 'etudiant', 'etudiante'];

        $keywords = [];
        foreach ($words as $word) {
            if (strlen($word) >= 4 && !in_array($word, $ignored, true) && !in_array($word, $keywords, true)) {
                $keywords[] = $word;
            }
        }

        return $keywords;
    }

    /** Reconnaît une compétence avec son nom courant, son abréviation ou une petite faute. */
    private static function skillMatches(string $skill, string $offerText, array $offerWords): bool
    {
        $normalized = self::normalize($skill);
        if ($normalized === '') {
            return false;
        }

        $skillName = self::canonicalSkill($normalized);
        foreach (self::skillVariants($skillName) as $variant) {
            if (strlen($variant) <= 2) {
                if (in_array($variant, $offerWords, true)) {
                    return true;
                }
            } elseif (str_contains($offerText, $variant)) {
                return true;
            }
        }

        $skillWords = self::words($skillName);
        if ($skillWords === []) {
            return false;
        }

        foreach ($skillWords as $skillWord) {
            $found = false;
            foreach ($offerWords as $offerWord) {
                if (self::wordsAreClose($skillWord, $offerWord)) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                return false;
            }
        }

        return true;
    }

    /** Convertit les abréviations habituelles en un nom de compétence commun. */
    private static function canonicalSkill(string $skill): string
    {
        $compact = preg_replace('/[^a-z0-9+#]/', '', $skill) ?? $skill;
        $aliases = [
            'js' => 'javascript', 'javascript' => 'javascript', 'ecmascript' => 'javascript',
            'html' => 'html', 'htm' => 'html', 'hypertextmarkuplanguage' => 'html',
            'css' => 'css', 'css3' => 'css', 'cascadingstylesheets' => 'css',
            'ts' => 'typescript', 'typescript' => 'typescript',
            'py' => 'python', 'python' => 'python',
            'node' => 'nodejs', 'nodejs' => 'nodejs',
            'reactjs' => 'react', 'react' => 'react',
            'vuejs' => 'vue', 'vue' => 'vue',
            'angularjs' => 'angular', 'angular' => 'angular',
            'csharp' => 'c#', 'c#' => 'c#', 'cpp' => 'c++', 'c++' => 'c++',
            'mysql' => 'mysql', 'mariadb' => 'mysql',
            'postgres' => 'postgresql', 'postgresql' => 'postgresql',
            'ux' => 'ux design', 'ui' => 'ui design',
        ];

        return $aliases[$compact] ?? $skill;
    }

    /** Formes écrites courantes que l'on traite comme la même compétence. */
    private static function skillVariants(string $skill): array
    {
        $variants = [
            'javascript' => ['javascript', 'ecmascript', 'js'],
            'html' => ['html', 'htm', 'hypertext markup language'],
            'css' => ['css', 'css3', 'cascading style sheets'],
            'typescript' => ['typescript', 'ts'],
            'python' => ['python', 'py'],
            'nodejs' => ['nodejs', 'node.js', 'node js'],
            'react' => ['react', 'reactjs', 'react.js'],
            'vue' => ['vue', 'vuejs', 'vue.js'],
            'angular' => ['angular', 'angularjs'],
            'c#' => ['c#', 'csharp', 'c sharp'],
            'c++' => ['c++', 'cpp'],
            'mysql' => ['mysql', 'mariadb'],
            'postgresql' => ['postgresql', 'postgres'],
            'ux design' => ['ux design', 'ux', 'user experience'],
            'ui design' => ['ui design', 'ui', 'user interface'],
        ];

        return $variants[$skill] ?? [$skill];
    }

    /** Découpe le texte en mots tout en gardant les noms comme C++ et C#. */
    private static function words(string $text): array
    {
        $words = preg_split('/[^a-z0-9+#]+/', self::normalize($text)) ?: [];
        return array_values(array_filter($words, static fn (string $word): bool => $word !== ''));
    }

    private static function wordsAreClose(string $first, string $second): bool
    {
        if ($first === $second) {
            return true;
        }

        $length = strlen($first);
        if ($length < 4 || abs($length - strlen($second)) > 1) {
            return false;
        }

        $distance = levenshtein($first, $second);
        $allowedDistance = $length >= 8 ? 2 : 1;
        if ($distance <= $allowedDistance) {
            return true;
        }

        // levenshtein compte deux fois une inversion de lettres voisines (ex. htlm).
        if ($length === strlen($second)) {
            $differences = [];
            for ($index = 0; $index < $length; $index++) {
                if ($first[$index] !== $second[$index]) {
                    $differences[] = $index;
                }
            }
            if (count($differences) === 2) {
                [$left, $right] = $differences;
                return $right === $left + 1
                    && $first[$left] === $second[$right]
                    && $first[$right] === $second[$left];
            }
        }

        return false;
    }

    private static function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = strtr($text, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'ç' => 'c',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ÿ' => 'y',
        ]);

        return trim(preg_replace('/\s+/', ' ', $text) ?? $text);
    }
}
