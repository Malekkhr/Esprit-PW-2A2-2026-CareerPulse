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
            if ($action === 'unenroll') {
                $this->unenroll($userId, $courseId);
                flash('success', 'Votre inscription à cette formation a été annulée.');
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
}
