<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

use PDOException;

/**
 * Accès aux questions du quiz de placement, partagé entre le front (passage du quiz)
 * et le back-office (gestion des questions). Nécessite la propriété $this->db (PDO).
 *
 * Les questions vivent dans la table quiz_questions. Si cette table n'existe pas encore
 * (migration non importée) ou est totalement vide, on retombe sur config/quiz.php.
 */
trait QuizQueries
{
    /**
     * Questions ACTIVES, dans l'ordre, au format {question, options[], answer}.
     *
     * @return array<int, array{question: string, options: string[], answer: int}>
     */
    private function fetchActiveQuizQuestions(): array
    {
        try {
            if ((int) $this->db->query('SELECT COUNT(*) FROM quiz_questions')->fetchColumn() === 0) {
                return $this->fileQuizQuestions();
            }
            $rows = $this->db->query('SELECT * FROM quiz_questions WHERE is_active = 1 ORDER BY id')->fetchAll();
        } catch (PDOException $e) {
            return $this->fileQuizQuestions();
        }

        $questions = [];
        foreach ($rows as $row) {
            $questions[] = [
                'question' => (string) $row['question'],
                'options' => $this->decodeQuizOptions((string) $row['options']),
                'answer' => (int) $row['correct_index'],
            ];
        }

        return $questions;
    }

    /** @return array<int, array{question: string, options: string[], answer: int}> */
    private function fileQuizQuestions(): array
    {
        $questions = require __DIR__ . '/../../config/quiz.php';

        return array_values(is_array($questions) ? $questions : []);
    }

    /** @return string[] */
    private function decodeQuizOptions(string $json): array
    {
        $options = json_decode($json, true);

        return is_array($options) ? array_values(array_map('strval', $options)) : [];
    }
}
