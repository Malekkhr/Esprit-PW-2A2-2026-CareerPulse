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
                if (mb_strlen($skill) >= 2 && str_contains($offerText, self::normalize($skill))) {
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
