<?php
declare(strict_types=1);

namespace CareerPulse\Controllers\Admin;

use CareerPulse\Controllers\QuizQueries;
use PDOException;

/**
 * Back-office du quiz de placement :
 *  - onglet « Questions » : l'admin crée, modifie, active/désactive et supprime les questions ;
 *  - onglet « Notes »     : notes obtenues par les étudiants qui ont passé le quiz.
 * Écritures : POST + CSRF uniquement.
 */
final class QuizController extends AdminController
{
    use QuizQueries;

    private const OPTION_COUNT = 4;

    public function index(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->postIsValid()) {
            $this->handlePost();
        }

        $tab = ($_GET['tab'] ?? 'questions') === 'results' ? 'results' : 'questions';
        $tableMissing = false;
        $questions = [];
        $attempts = [];
        $stats = ['attempts' => 0, 'students' => 0, 'average' => 0.0, 'levels' => []];
        $editing = null;

        try {
            $questions = $this->fetchAllQuestions();
            if ($tab === 'results') {
                $levelFilter = (string) ($_GET['level'] ?? '');
                $search = trim((string) ($_GET['q'] ?? ''));
                $attempts = $this->fetchAttempts($levelFilter, $search);
                $stats = $this->fetchStats();
            }
        } catch (PDOException $e) {
            $tableMissing = true;
        }

        $editId = (int) ($_GET['edit'] ?? 0);
        foreach ($questions as $q) {
            if ($q['id'] === $editId) {
                $editing = $q;
            }
        }

        $this->render('admin', 'quiz', 'Gestion du quiz', 'admin/quiz', [
            'tab' => $tab,
            'tableMissing' => $tableMissing,
            'questions' => $questions,
            'editing' => $editing,
            'attempts' => $attempts,
            'stats' => $stats,
            'levelFilter' => (string) ($_GET['level'] ?? ''),
            'search' => trim((string) ($_GET['q'] ?? '')),
            'optionCount' => self::OPTION_COUNT,
        ]);
    }

    private function handlePost(): void
    {
        $action = (string) ($_POST['action'] ?? '');
        $id = (int) ($_POST['question_id'] ?? 0);

        try {
            switch ($action) {
                case 'delete':
                    if ($id > 0 && $this->wouldLeaveNoActive($id)) {
                        flash('error', 'Impossible : le quiz doit garder au moins une question active.');
                    } elseif ($id > 0) {
                        $this->db->prepare('DELETE FROM quiz_questions WHERE id = :id')->execute(['id' => $id]);
                        flash('success', 'La question a été supprimée.');
                    }
                    break;

                case 'toggle':
                    $row = $this->findQuestion($id);
                    if ($row !== null && $row['active'] && $this->wouldLeaveNoActive($id)) {
                        flash('error', 'Impossible : le quiz doit garder au moins une question active.');
                    } elseif ($row !== null) {
                        $this->db->prepare('UPDATE quiz_questions SET is_active = :a WHERE id = :id')
                            ->execute(['a' => $row['active'] ? 0 : 1, 'id' => $id]);
                        flash('success', $row['active'] ? 'Question désactivée : elle n’apparaît plus dans le quiz.' : 'Question activée.');
                    }
                    break;

                case 'seed':
                    $this->seedDefaults();
                    break;

                case 'create':
                case 'update':
                    $this->saveQuestion($action, $id);
                    break;
            }
        } catch (PDOException $e) {
            flash('error', 'Table du quiz introuvable : importez database/migration_quiz.sql.');
        }

        redirect_to('admin/quiz');
    }

    private function saveQuestion(string $action, int $id): void
    {
        $question = trim((string) ($_POST['question'] ?? ''));
        $rawOptions = is_array($_POST['options'] ?? null) ? $_POST['options'] : [];
        $options = [];
        for ($i = 0; $i < self::OPTION_COUNT; $i++) {
            $options[] = trim((string) ($rawOptions[$i] ?? ''));
        }
        $correct = (string) ($_POST['correct'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $error = null;
        if ($question === '' || mb_strlen($question) > 500) {
            $error = 'La question est obligatoire (500 caractères max.).';
        } elseif (in_array('', $options, true) || max(array_map('mb_strlen', $options)) > 150) {
            $error = 'Les ' . self::OPTION_COUNT . ' propositions sont obligatoires (150 caractères max. chacune).';
        } elseif (count(array_unique(array_map('mb_strtolower', $options))) < self::OPTION_COUNT) {
            $error = 'Les propositions doivent être toutes différentes.';
        } elseif (!ctype_digit($correct) || (int) $correct >= self::OPTION_COUNT) {
            $error = 'Choisissez la bonne réponse.';
        } elseif ($action === 'update' && ($id <= 0 || $this->findQuestion($id) === null)) {
            $error = 'Question introuvable.';
        } elseif ($action === 'update' && !$isActive && $this->wouldLeaveNoActive($id)) {
            $error = 'Le quiz doit garder au moins une question active.';
        }

        if ($error !== null) {
            flash('error', $error);
            $old = ['question' => $question, 'correct' => $correct, 'is_active' => (string) $isActive];
            foreach ($options as $i => $o) {
                $old['option' . $i] = $o;
            }
            remember_input($old);
            redirect_to('admin/quiz', $action === 'update' ? ['edit' => $id] : []);
        }

        $params = [
            'question' => $question,
            'options' => json_encode($options, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'correct' => (int) $correct,
            'active' => $isActive,
        ];
        if ($action === 'update') {
            $this->db->prepare(
                'UPDATE quiz_questions SET question = :question, options = :options, correct_index = :correct, is_active = :active WHERE id = :id'
            )->execute($params + ['id' => $id]);
            flash('success', 'Question mise à jour.');
        } else {
            $this->db->prepare(
                'INSERT INTO quiz_questions (question, options, correct_index, is_active) VALUES (:question, :options, :correct, :active)'
            )->execute($params);
            flash('success', 'Question ajoutée au quiz.');
        }
    }

    /** Copie les questions de config/quiz.php dans la base (uniquement si la table est vide). */
    private function seedDefaults(): void
    {
        if ((int) $this->db->query('SELECT COUNT(*) FROM quiz_questions')->fetchColumn() > 0) {
            flash('error', 'Des questions existent déjà.');

            return;
        }
        $stmt = $this->db->prepare('INSERT INTO quiz_questions (question, options, correct_index) VALUES (:q, :o, :c)');
        foreach ($this->fileQuizQuestions() as $q) {
            $stmt->execute([
                'q' => $q['question'],
                'o' => json_encode($q['options'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'c' => $q['answer'],
            ]);
        }
        flash('success', 'Les questions par défaut ont été importées.');
    }

    /** Vrai si retirer cette question (suppression/désactivation) ne laisserait plus aucune question active. */
    private function wouldLeaveNoActive(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM quiz_questions WHERE is_active = 1 AND id <> :id');
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetchColumn() === 0;
    }

    /** @return array{id:int,question:string,options:string[],correct:int,active:bool}|null */
    private function findQuestion(int $id): ?array
    {
        foreach ($this->fetchAllQuestions() as $q) {
            if ($q['id'] === $id) {
                return $q;
            }
        }

        return null;
    }

    /** @return array<int, array{id:int,question:string,options:string[],correct:int,active:bool}> */
    private function fetchAllQuestions(): array
    {
        $out = [];
        foreach ($this->db->query('SELECT * FROM quiz_questions ORDER BY id')->fetchAll() as $row) {
            $out[] = [
                'id' => (int) $row['id'],
                'question' => (string) $row['question'],
                'options' => $this->decodeQuizOptions((string) $row['options']),
                'correct' => (int) $row['correct_index'],
                'active' => (bool) $row['is_active'],
            ];
        }

        return $out;
    }

    /** @return array<int, array<string, mixed>> */
    private function fetchAttempts(string $level, string $search): array
    {
        $sql = 'SELECT a.id, a.user_id, a.score, a.total, a.level, a.taken_at, u.username, u.email
                FROM quiz_attempts a INNER JOIN users u ON u.id = a.user_id WHERE 1=1';
        $params = [];
        if (in_array($level, ['Débutant', 'Intermédiaire', 'Avancé'], true)) {
            $sql .= ' AND a.level = :level';
            $params['level'] = $level;
        }
        if ($search !== '') {
            $sql .= ' AND (u.username LIKE :s OR u.email LIKE :s)';
            $params['s'] = '%' . addcslashes($search, '%_\\') . '%';
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY a.taken_at DESC, a.id DESC LIMIT 300');
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /** @return array{attempts:int,students:int,average:float,levels:array<string,int>} */
    private function fetchStats(): array
    {
        $row = $this->db->query(
            'SELECT COUNT(*) AS attempts, COUNT(DISTINCT user_id) AS students,
                    COALESCE(AVG(CASE WHEN total > 0 THEN score / total * 100 END), 0) AS average
             FROM quiz_attempts'
        )->fetch();

        // Répartition des niveaux actuels des étudiants (dernier résultat).
        $levels = ['Débutant' => 0, 'Intermédiaire' => 0, 'Avancé' => 0];
        foreach ($this->db->query("SELECT level, COUNT(*) AS n FROM users WHERE role = 'user' AND level IS NOT NULL GROUP BY level")->fetchAll() as $l) {
            if (isset($levels[$l['level']])) {
                $levels[$l['level']] = (int) $l['n'];
            }
        }

        return [
            'attempts' => (int) $row['attempts'],
            'students' => (int) $row['students'],
            'average' => round((float) $row['average'], 1),
            'levels' => $levels,
        ];
    }
}
