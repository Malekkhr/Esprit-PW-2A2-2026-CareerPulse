<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

use CareerPulse\CourseLevel;
use CareerPulse\RewardsCatalog;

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
                    $result = $this->completeCourse($userId, $courseId);
                    if ($result === 'completed_10') {
                        flash('success', 'Formation validée : +100 points et réduction de 10 % débloquée !');
                    } elseif ($result === 'completed_5') {
                        flash('success', 'Formation validée : +100 points et réduction de 5 % débloquée !');
                    } elseif ($result === 'completed') {
                        flash('success', 'Formation validée ! Tu gagnes 100 points.');
                    } elseif ($result === 'already') {
                        flash('error', 'Cette formation est déjà validée : les points ne sont attribués qu’une fois.');
                    } else {
                        flash('error', 'Inscris-toi à cette formation avant de la valider.');
                    }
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

    /** Enregistre une fin de formation une seule fois, attribue les points et crée les récompenses. */
    private function completeCourse(int $userId, int $courseId): string
    {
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

            $insert = $this->db->prepare(
                'INSERT IGNORE INTO course_completions (user_id, course_id, points_awarded) VALUES (:user_id, :course_id, 100)'
            );
            $insert->execute(['user_id' => $userId, 'course_id' => $courseId]);
            if ($insert->rowCount() === 0) {
                $this->db->commit();
                return 'already';
            }

            $this->synchronizeRewardBadges($userId);
            $points = $this->fetchRewardPoints($userId);
            $newDiscount = 0;
            foreach (RewardsCatalog::DISCOUNTS as $discount) {
                if ($points >= $discount['points']) {
                    $coupon = 'CP' . $discount['percent'] . '-' . strtoupper(bin2hex(random_bytes(5)));
                    $reward = $this->db->prepare(
                        'INSERT IGNORE INTO reward_coupons (user_id, reward_percent, coupon_code) VALUES (:user_id, :percent, :code)'
                    );
                    $reward->execute([
                        'user_id' => $userId,
                        'percent' => $discount['percent'],
                        'code' => $coupon,
                    ]);
                    if ($reward->rowCount() > 0) {
                        $newDiscount = $discount['percent'];
                    }
                }
            }

            $this->db->commit();

            return $newDiscount > 0 ? 'completed_' . $newDiscount : 'completed';
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

}
