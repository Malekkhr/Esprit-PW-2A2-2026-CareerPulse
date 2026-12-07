<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

use CareerPulse\CourseLevel;

/**
 * Catalogue public des formations + page détail + inscription / désinscription.
 * Les formations sont verrouillées selon le niveau obtenu au quiz de placement.
 */
final class CourseController extends DatabaseController
{
    use CatalogQueries;

    /** Liste (catalogue) : chaque carte mène à la page détail de la formation. */
    public function index(): void
    {
        $this->processEnrollment('courses');

        $userId = AuthController::isAuthenticated() ? (int) $_SESSION['user_id'] : 0;
        $gate = $this->levelGate();
        $courses = $this->fetchCourses(true);

        $lockedIds = [];
        foreach ($courses as $course) {
            if ($this->isLocked($gate, $course->getLevel())) {
                $lockedIds[] = $course->getId();
            }
        }

        $this->render('front', 'courses', 'Formations & Catégories', 'courses', [
            'courses' => $courses,
            'categories' => $this->fetchCategories(),
            'enrolledIds' => $userId > 0 ? $this->fetchEnrolledIds($userId) : [],
            'completedIds' => $userId > 0 ? $this->fetchCompletedCourseIds($userId) : [],
            'gate' => $gate,
            'lockedIds' => $lockedIds,
        ]);
    }

    /** Page détail : index.php?action=course&id=3 (présentation complète avant l'inscription). */
    public function show(): void
    {
        $courseId = (int) ($_GET['id'] ?? 0);
        $course = $courseId > 0 ? $this->findCourse($courseId) : null;

        // Une formation en brouillon n'est visible que par un administrateur.
        if ($course === null || ($course->getStatus() !== 'Publiée' && !AuthController::hasRole('admin'))) {
            $this->notFound();
            return;
        }

        // Inscription / désinscription depuis cette page : retour sur la même page.
        $this->processEnrollment('course', ['id' => $courseId]);

        $userId = AuthController::isAuthenticated() ? (int) $_SESSION['user_id'] : 0;
        $enrolledIds = $userId > 0 ? $this->fetchEnrolledIds($userId) : [];
        $gate = $this->levelGate();

        $category = $course->getCategoryId() > 0 ? $this->findCategory($course->getCategoryId()) : null;

        // Formations similaires : même catégorie, la formation courante exclue (3 maximum).
        $related = array_values(array_filter(
            $this->fetchCourses(true),
            static fn ($c): bool => $c->getId() !== $course->getId() && $c->getCategoryId() === $course->getCategoryId()
        ));

        $this->render('front', 'course-show', $course->getTitle(), 'courses', [
            'course' => $course,
            'category' => $category,
            'isEnrolled' => in_array($course->getId(), $enrolledIds, true),
            'related' => array_slice($related, 0, 3),
            'gate' => $gate,
            'locked' => $this->isLocked($gate, $course->getLevel()),
        ]);
    }

    /**
     * Situation de l'utilisateur vis-à-vis du verrouillage par niveau.
     * - visiteur ou administrateur : rien n'est verrouillé ('gated' = false) ;
     * - étudiant connecté : 'userLevel' = niveau du quiz, ou null (=> 'needsQuiz' : quiz pas encore passé).
     *
     * @return array{gated: bool, userLevel: ?string, needsQuiz: bool}
     */
    private function levelGate(): array
    {
        if (!AuthController::isAuthenticated() || AuthController::hasRole('admin')) {
            return ['gated' => false, 'userLevel' => null, 'needsQuiz' => false];
        }

        $level = AuthController::currentUserLevel();

        return ['gated' => true, 'userLevel' => $level, 'needsQuiz' => $level === null];
    }

    private function isLocked(array $gate, string $courseLevel): bool
    {
        return $gate['gated'] && !CourseLevel::canAccess($gate['userLevel'], $courseLevel);
    }

    /**
     * Traite un POST d'inscription / désinscription puis redirige vers $returnAction.
     * Sans POST valide, ne fait rien (la page s'affiche normalement).
     * Le verrouillage par niveau est revérifié ICI, côté serveur (masquer le bouton ne suffit pas).
     */
    private function processEnrollment(string $returnAction, array $returnParams = []): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->postIsValid()) {
            return;
        }

        if (!AuthController::isAuthenticated()) {
            flash('error', 'Connectez-vous à votre compte pour vous inscrire à une formation.');
            redirect_to('login');
        }
        AuthController::requireAuth(); // revérifie en base que le compte est toujours actif

        $userId = (int) $_SESSION['user_id'];
        $action = (string) ($_POST['action'] ?? 'enroll');
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $course = $courseId > 0 ? $this->findCourse($courseId) : null;

        if ($course !== null && ($course->getStatus() === 'Publiée' || AuthController::hasRole('admin'))) {
            if ($action === 'complete') {
                if (!AuthController::hasRole('user')) {
                    flash('error', 'Seuls les étudiants peuvent valider une formation.');
                } else {
                    $result = $this->submitCourseEvidence($userId, $courseId);
                    $messages = [
                        'submitted' => ['success', 'Preuve envoyée. L’admin la vérifiera avant de t’accorder les 100 points et un badge.'],
                        'pending' => ['error', 'Une preuve pour cette formation attend déjà la validation de l’admin.'],
                        'already' => ['error', 'Cette formation est déjà validée et ses points ont été attribués.'],
                        'not_enrolled' => ['error', 'Inscris-toi à cette formation avant d’envoyer une preuve.'],
                        'missing_file' => ['error', 'Ajoute une preuve de fin de formation (PDF, JPG ou PNG).'],
                        'invalid_file' => ['error', 'Le fichier doit être un PDF, JPG ou PNG de 5 Mo maximum.'],
                    ];
                    [$kind, $message] = $messages[$result] ?? ['error', 'La preuve n’a pas pu être envoyée. Réessaie.'];
                    flash($kind, $message);
                }
            } elseif ($action === 'unenroll') {
                if ($this->isCourseCompleted($userId, $courseId)) {
                    flash('error', 'Cette formation est terminée ; elle reste dans ton parcours et ses points sont conservés.');
                } else {
                    $this->unenroll($userId, $courseId);
                    flash('success', 'Votre inscription à cette formation a été annulée.');
                }
            } else {
                $gate = $this->levelGate();
                if ($gate['needsQuiz']) {
                    flash('error', 'Passez d’abord le quiz de niveau : il détermine les formations auxquelles vous pouvez vous inscrire.');
                    redirect_to('quiz');
                }
                if ($this->isLocked($gate, $course->getLevel())) {
                    flash('error', 'Cette formation est de niveau « ' . $course->getLevel() . ' » : votre niveau actuel (« ' . $gate['userLevel'] . ' ») ne vous y donne pas encore accès.');
                    redirect_to($returnAction, $returnParams);
                }

                $added = $this->enroll($userId, $courseId);
                flash('success', $added ? 'Inscription à la formation enregistrée dans votre compte !' : 'Vous êtes déjà inscrit à cette formation.');
            }
        }
        redirect_to($returnAction, $returnParams);
    }

    private function enroll(int $userId, int $courseId): bool
    {
        $stmt = $this->db->prepare('INSERT IGNORE INTO course_enrollments (user_id, course_id) VALUES (:user_id, :course_id)');
        $stmt->execute(['user_id' => $userId, 'course_id' => $courseId]);

        return $stmt->rowCount() > 0;
    }

    private function unenroll(int $userId, int $courseId): void
    {
        $stmt = $this->db->prepare('DELETE FROM course_enrollments WHERE user_id = :user_id AND course_id = :course_id');
        $stmt->execute(['user_id' => $userId, 'course_id' => $courseId]);
    }
    private function isCourseCompleted(int $userId, int $courseId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM course_completions WHERE user_id = :user_id AND course_id = :course_id LIMIT 1');
        $stmt->execute(['user_id' => $userId, 'course_id' => $courseId]);

        return (bool) $stmt->fetchColumn();
    }

    /** Stocke une preuve privée; les points et badges arrivent après validation par un admin. */
    private function submitCourseEvidence(int $userId, int $courseId): string
    {
        $file = $_FILES['completion_proof'] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return 'missing_file';
        }
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return 'invalid_file';
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size < 1 || $size > 5 * 1024 * 1024 || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            return 'invalid_file';
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = (string) $finfo->file((string) $file['tmp_name']);
        if (!in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            return 'invalid_file';
        }
        $proofData = file_get_contents((string) $file['tmp_name']);
        if (!is_string($proofData) || $proofData === '') {
            return 'invalid_file';
        }
        $originalName = trim(basename(str_replace('\\', '/', (string) ($file['name'] ?? 'preuve'))));
        $originalName = mb_substr(preg_replace('/[^\pL\pN ._()\-]/u', '', $originalName) ?: 'preuve', 0, 180);

        $this->db->beginTransaction();
        try {
            $enrollment = $this->db->prepare(
                'SELECT 1 FROM course_enrollments WHERE user_id = :user_id AND course_id = :course_id LIMIT 1 FOR UPDATE'
            );
            $enrollment->execute(['user_id' => $userId, 'course_id' => $courseId]);
            if (!$enrollment->fetchColumn()) {
                $this->db->commit();
                return 'not_enrolled';
            }

            $existing = $this->db->prepare(
                'SELECT 1 FROM course_completions WHERE user_id = :user_id AND course_id = :course_id LIMIT 1 FOR UPDATE'
            );
            $existing->execute(['user_id' => $userId, 'course_id' => $courseId]);
            if ($existing->fetchColumn()) {
                $this->db->commit();
                return 'already';
            }

            $pending = $this->db->prepare(
                "SELECT id FROM course_completion_submissions WHERE user_id = :user_id AND course_id = :course_id AND status = 'pending' LIMIT 1 FOR UPDATE"
            );
            $pending->execute(['user_id' => $userId, 'course_id' => $courseId]);
            if ($pending->fetchColumn()) {
                $this->db->commit();
                return 'pending';
            }

            $insert = $this->db->prepare(
                'INSERT INTO course_completion_submissions
                 (user_id, course_id, original_name, mime_type, proof_size, proof_data)
                 VALUES (:user_id, :course_id, :original_name, :mime_type, :proof_size, :proof_data)'
            );
            $insert->bindValue(':user_id', $userId, \PDO::PARAM_INT);
            $insert->bindValue(':course_id', $courseId, \PDO::PARAM_INT);
            $insert->bindValue(':original_name', $originalName, \PDO::PARAM_STR);
            $insert->bindValue(':mime_type', $mimeType, \PDO::PARAM_STR);
            $insert->bindValue(':proof_size', $size, \PDO::PARAM_INT);
            $insert->bindValue(':proof_data', $proofData, \PDO::PARAM_LOB);
            $insert->execute();

            $this->db->commit();
            return 'submitted';
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

}
