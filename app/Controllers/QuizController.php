<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

use CareerPulse\CourseLevel;

/**
 * Quiz de placement : l'étudiant le passe juste après son inscription (à sa première connexion).
 * Son niveau (Débutant / Intermédiaire / Avancé) détermine les formations qu'il peut débloquer.
 * La correction est faite côté serveur : les bonnes réponses ne quittent jamais le serveur.
 */
final class QuizController extends DatabaseController
{
    use CatalogQueries;
    use UserQueries;
    use QuizQueries;

    /** true : l'étudiant peut repasser le quiz depuis son espace (le nouveau résultat remplace l'ancien). */
    private const ALLOW_RETAKE = true;

    /** GET : affiche le quiz ; POST : corrige, enregistre le niveau puis redirige vers le résultat. */
    public function index(): void
    {
        $this->guardStudent();

        $questions = $this->loadQuestions();
        if ($questions === []) {
            flash('error', 'Le quiz n’est pas disponible pour le moment. Réessayez plus tard.');
            redirect_to('dashboard');
        }
        $currentLevel = AuthController::currentUserLevel();
        $retake = $currentLevel !== null;

        // Déjà passé et repasser n'est pas autorisé (ou simple consultation) : on montre le résultat.
        if ($currentLevel !== null && (!self::ALLOW_RETAKE || ($_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_GET['retake'])))) {
            redirect_to('quiz/result');
        }

        $errors = [];
        $answers = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->postIsValid()) {
            $raw = is_array($_POST['answers'] ?? null) ? $_POST['answers'] : [];
            foreach ($questions as $i => $q) {
                $value = $raw[$i] ?? null;
                if (is_string($value) && ctype_digit($value) && (int) $value < count($q['options'])) {
                    $answers[$i] = (int) $value;
                }
            }

            if (count($answers) < count($questions)) {
                $errors[] = 'Veuillez répondre à toutes les questions (' . count($answers) . ' / ' . count($questions) . ' répondues).';
            } else {
                $score = 0;
                foreach ($questions as $i => $q) {
                    if ($answers[$i] === $q['answer']) {
                        $score++;
                    }
                }
                $level = CourseLevel::fromScore($score, count($questions));
                $this->saveResult((int) $_SESSION['user_id'], $score, count($questions), $level);
                redirect_to('quiz/result');
            }
        }

        // On retire les bonnes réponses avant de passer les questions à la vue.
        $publicQuestions = array_map(
            static fn (array $q): array => ['question' => $q['question'], 'options' => $q['options']],
            $questions
        );

        $this->render('front', 'quiz', 'Quiz de niveau', 'quiz', [
            'questions' => $publicQuestions,
            'answers' => $answers,
            'errors' => $errors,
            'isRetake' => $retake,
        ]);
    }

    /** Résultat du quiz : niveau obtenu + formations débloquées. */
    public function result(): void
    {
        $this->guardStudent();

        $user = $this->findUserById((int) $_SESSION['user_id']);
        if ($user === null || !CourseLevel::isValid($user->getLevel())) {
            redirect_to('quiz');
        }

        $level = $user->getLevel();
        $accessible = [];
        $lockedCount = 0;
        foreach ($this->fetchCourses(true) as $course) {
            if (CourseLevel::canAccess($level, $course->getLevel())) {
                $accessible[] = $course;
            } else {
                $lockedCount++;
            }
        }

        $this->render('front', 'quiz-result', 'Résultat du quiz', 'quiz', [
            'level' => $level,
            'score' => (int) $user->getQuizScore(),
            'total' => $this->lastAttemptTotal((int) $user->getId()) ?? count($this->loadQuestions()),
            'accessibleCourses' => $accessible,
            'lockedCount' => $lockedCount,
            'canRetake' => self::ALLOW_RETAKE,
        ]);
    }

    /** Réservé aux étudiants connectés (les administrateurs n'ont pas de quiz). */
    private function guardStudent(): void
    {
        AuthController::requireAuth();
        if (AuthController::hasRole('admin')) {
            flash('success', 'Les administrateurs n’ont pas besoin de passer le quiz de niveau.');
            redirect_to('admin');
        }
    }

    /** @return array<int, array{question: string, options: string[], answer: int}> */
    private function loadQuestions(): array
    {
        return $this->fetchActiveQuizQuestions();
    }

    /** Met à jour le niveau de l'étudiant ET ajoute la note à l'historique consulté par l'admin. */
    private function saveResult(int $userId, int $score, int $total, string $level): void
    {
        $this->db->beginTransaction();
        try {
            $sql = 'UPDATE users SET level = :level, quiz_score = :score, quiz_taken_at = NOW() WHERE id = :id';
            $this->db->prepare($sql)->execute(['level' => $level, 'score' => $score, 'id' => $userId]);

            try {
                $this->db->prepare(
                    'INSERT INTO quiz_attempts (user_id, score, total, level, taken_at) VALUES (:user_id, :score, :total, :level, NOW())'
                )->execute(['user_id' => $userId, 'score' => $score, 'total' => $total, 'level' => $level]);
            } catch (\PDOException $e) {
                // Table d'historique absente (migration non importée) : le niveau reste enregistré.
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** Nombre de questions du dernier passage (le quiz a pu changer depuis). */
    private function lastAttemptTotal(int $userId): ?int
    {
        try {
            $stmt = $this->db->prepare('SELECT total FROM quiz_attempts WHERE user_id = :id ORDER BY taken_at DESC, id DESC LIMIT 1');
            $stmt->execute(['id' => $userId]);
            $total = $stmt->fetchColumn();

            return $total === false ? null : (int) $total;
        } catch (\PDOException $e) {
            return null;
        }
    }
}
