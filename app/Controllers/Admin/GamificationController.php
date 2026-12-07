<?php
declare(strict_types=1);

namespace CareerPulse\Controllers\Admin;

use CareerPulse\Controllers\CatalogQueries;
use CareerPulse\Controllers\RewardShopPassService;
use CareerPulse\RewardsCatalog;

final class GamificationController extends AdminController
{
    use CatalogQueries;

    public function index(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->postIsValid()) {
            $action = (string) ($_POST['action'] ?? $_POST['gamification_action'] ?? '');
            if ($action === 'review_submission') {
                $this->reviewSubmission();
            } elseif ($action === 'award_badge') {
                $this->awardBadge();
            } elseif ($action === 'remove_badge') {
                $this->removeBadge();
            } elseif ($action === 'adjust_points') {
                $this->adjustPoints();
            } else {
                flash('error', 'Action gamification inconnue.');
            }
            redirect_to('admin/gamification');
        }

        $pending = $this->db->query(
            "SELECT s.id, s.user_id, s.course_id, s.original_name, s.mime_type, s.proof_size, s.submitted_at,
                    u.username, u.email, c.title AS course_title
             FROM course_completion_submissions s
             INNER JOIN users u ON u.id = s.user_id
             INNER JOIN courses c ON c.id = s.course_id
             WHERE s.status = 'pending'
             ORDER BY s.submitted_at ASC, s.id ASC"
        )->fetchAll();

        $search = trim((string) ($_GET['q'] ?? ''));
        $studentQuery = $this->db->prepare(
            "SELECT u.id, u.username, u.email, u.status,
                    GREATEST(0,
                        COALESCE((SELECT SUM(cc.points_awarded) FROM course_completions cc WHERE cc.user_id = u.id), 0)
                        + COALESCE((SELECT SUM(pa.delta_points) FROM reward_point_adjustments pa WHERE pa.user_id = u.id), 0)
                        - COALESCE((SELECT SUM(sp.points_spent) FROM reward_shop_purchases sp WHERE sp.user_id = u.id), 0)
                    ) AS points,
                    COALESCE((SELECT SUM(cc.points_awarded) FROM course_completions cc WHERE cc.user_id = u.id), 0) AS course_points,
                    COALESCE((SELECT SUM(pa.delta_points) FROM reward_point_adjustments pa WHERE pa.user_id = u.id), 0) AS manual_points,
                    GREATEST(0,
                        COALESCE((SELECT SUM(cc.points_awarded) FROM course_completions cc WHERE cc.user_id = u.id), 0)
                        + COALESCE((SELECT SUM(pa.delta_points) FROM reward_point_adjustments pa WHERE pa.user_id = u.id), 0)
                    ) AS lifetime_points,
                    (SELECT COUNT(*) FROM course_completions cc WHERE cc.user_id = u.id) AS completed_count,
                    (SELECT COUNT(*) FROM user_badges ub WHERE ub.user_id = u.id) AS badge_count,
                    (SELECT COUNT(*) FROM reward_coupons rc WHERE rc.user_id = u.id) AS coupon_count
             FROM users u
             WHERE u.role = 'user'
               AND (:username_search = '%%' OR u.username LIKE :username_like)
               AND (:email_search = '%%' OR u.email LIKE :email_like)
             ORDER BY points DESC, u.username ASC
             LIMIT 150"
        );
        $searchPattern = $search === '' ? '%%' : '%' . $search . '%';
        $studentQuery->execute([
            'username_search' => $searchPattern,
            'username_like' => $searchPattern,
            'email_search' => $searchPattern,
            'email_like' => $searchPattern,
        ]);
        $students = $studentQuery->fetchAll();

        $badgesByStudent = [];
        $badgeRows = $this->db->query(
            'SELECT ub.user_id, ub.badge_key, ub.unlocked_at, award.reason, admin.username AS admin_name
             FROM user_badges ub
             LEFT JOIN reward_admin_badge_awards award ON award.id = (
                 SELECT MAX(latest.id)
                 FROM reward_admin_badge_awards latest
                 WHERE latest.user_id = ub.user_id AND latest.badge_key = ub.badge_key
             )
             LEFT JOIN users admin ON admin.id = award.admin_id
             ORDER BY ub.unlocked_at DESC'
        )->fetchAll();
        foreach ($badgeRows as $row) {
            $badgesByStudent[(int) $row['user_id']][] = $row;
        }

        $badgeMap = [];
        foreach (RewardsCatalog::BADGES as $badge) {
            $badgeMap[$badge['key']] = $badge;
        }
        foreach ($students as &$student) {
            $student['level_name'] = $this->levelName((int) $student['lifetime_points']);
            $student['unlocked_badges'] = [];
            foreach ($badgesByStudent[(int) $student['id']] ?? [] as $earned) {
                if (isset($badgeMap[$earned['badge_key']])) {
                    $student['unlocked_badges'][] = $badgeMap[$earned['badge_key']];
                }
            }
        }
        unset($student);

        $metrics = $this->db->query(
            "SELECT
                (SELECT COUNT(*) FROM users WHERE role = 'user') AS student_count,
                GREATEST(0,
                    (SELECT COALESCE(SUM(points_awarded), 0) FROM course_completions)
                    + (SELECT COALESCE(SUM(delta_points), 0) FROM reward_point_adjustments)
                    - (SELECT COALESCE(SUM(points_spent), 0) FROM reward_shop_purchases)
                ) AS points_total,
                (SELECT COUNT(*) FROM user_badges) AS badge_total,
                (SELECT COUNT(*) FROM reward_coupons) AS coupon_total"
        )->fetch();

        $activity = $this->db->query(
            'SELECT a.delta_points AS points_delta, a.reason, a.created_at,
                    u.username AS student_name, admin.username AS admin_name
             FROM reward_point_adjustments a
             INNER JOIN users u ON u.id = a.user_id
             LEFT JOIN users admin ON admin.id = a.admin_id
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT 12'
        )->fetchAll();

        $badgeActivity = $this->db->query(
            'SELECT a.badge_key, a.reason, a.awarded_at,
                    u.username AS student_name, admin.username AS admin_name
             FROM reward_admin_badge_awards a
             INNER JOIN users u ON u.id = a.user_id
             LEFT JOIN users admin ON admin.id = a.admin_id
             ORDER BY a.awarded_at DESC, a.id DESC
             LIMIT 12'
        )->fetchAll();

        $this->render('admin', 'gamification', 'Gestion gamification', 'admin/gamification', [
            'pendingSubmissions' => $pending,
            'students' => $students,
            'badgesByStudent' => $badgesByStudent,
            'metrics' => $metrics,
            'search' => $search,
            'activity' => $activity,
            'badgeActivity' => $badgeActivity,
            'badges' => RewardsCatalog::BADGES,
            'rarities' => RewardsCatalog::RARITIES,
        ]);
    }

    /** Affiche une preuve stockée en base uniquement à un administrateur connecté. */
    public function evidence(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $stmt = $this->db->prepare(
            'SELECT original_name, mime_type, proof_data FROM course_completion_submissions WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $proof = $stmt->fetch();
        if (!$proof || !in_array($proof['mime_type'], ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            http_response_code(404);
            exit('Preuve introuvable.');
        }

        $name = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $proof['original_name']) ?: 'preuve';
        header('Content-Type: ' . $proof['mime_type']);
        header('Content-Length: ' . strlen((string) $proof['proof_data']));
        header('Content-Disposition: inline; filename="' . $name . '"');
        header('X-Content-Type-Options: nosniff');
        echo $proof['proof_data'];
        exit;
    }

    private function reviewSubmission(): void
    {
        $submissionId = (int) ($_POST['submission_id'] ?? 0);
        $decision = (string) ($_POST['decision'] ?? '');
        $note = trim((string) ($_POST['review_note'] ?? ''));
        $badgeKey = trim((string) ($_POST['badge_key'] ?? ''));
        $badge = $this->findBadge($badgeKey);
        if ($submissionId < 1 || !in_array($decision, ['approve', 'reject'], true) || mb_strlen($note) > 250
            || ($decision === 'reject' && $note === '')
            || ($decision === 'approve' && $badge === null)) {
            flash('error', 'Choisis un badge pour valider, ou indique le motif du refus.');
            return;
        }

        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                'SELECT id, user_id, course_id, status FROM course_completion_submissions WHERE id = :id FOR UPDATE'
            );
            $stmt->execute(['id' => $submissionId]);
            $submission = $stmt->fetch();
            if (!$submission || $submission['status'] !== 'pending') {
                $this->db->rollBack();
                flash('error', 'Cette preuve a déjà été traitée ou n’existe plus.');
                return;
            }

            $userId = (int) $submission['user_id'];
            $courseId = (int) $submission['course_id'];
            if ($decision === 'approve') {
                $completion = $this->db->prepare(
                    'INSERT IGNORE INTO course_completions (user_id, course_id, points_awarded) VALUES (:user_id, :course_id, 100)'
                );
                $completion->execute(['user_id' => $userId, 'course_id' => $courseId]);
                $firstCompletion = $completion->rowCount() === 1;
                $this->grantBadge($userId, $badgeKey, 'Badge attribué après validation de la preuve de formation.');
                $this->grantEligibleCoupons($userId, $this->fetchRewardLifetimePoints($userId));
                $wonShopPass = $firstCompletion
                    && RewardShopPassService::grantRandomOnCompletion($this->db, $userId, $submissionId);
                $status = 'approved';
                $message = 'Preuve validée : 100 points et badge attribués.';
                if ($wonShopPass) {
                    $message .= ' Jeton mythique débloqué : l’étudiant pourra l’activer dans son espace.';
                }
            } else {
                $status = 'rejected';
                $message = 'Preuve refusée. L’étudiant peut la renvoyer avec une note de correction.';
            }

            $update = $this->db->prepare(
                'UPDATE course_completion_submissions
                 SET status = :status, review_note = :review_note, reviewed_at = CURRENT_TIMESTAMP, reviewed_by = :admin_id
                 WHERE id = :id'
            );
            $update->execute([
                'status' => $status,
                'review_note' => $note !== '' ? $note : null,
                'admin_id' => (int) $_SESSION['user_id'],
                'id' => $submissionId,
            ]);
            $this->db->commit();
            flash('success', $message);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function awardBadge(): void
    {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $badgeKey = trim((string) ($_POST['badge_key'] ?? ''));
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if ($reason === '') {
            $reason = 'Attribution manuelle par l’administration.';
        }
        if ($userId < 1 || $this->findBadge($badgeKey) === null || mb_strlen($reason) > 180) {
            flash('error', 'Sélectionne un étudiant et un badge valide.');
            return;
        }
        $student = $this->db->prepare("SELECT 1 FROM users WHERE id = :user_id AND role = 'user'");
        $student->execute(['user_id' => $userId]);
        if (!$student->fetchColumn()) {
            flash('error', 'Étudiant introuvable.');
            return;
        }

        $exists = $this->db->prepare('SELECT 1 FROM user_badges WHERE user_id = :user_id AND badge_key = :badge_key');
        $exists->execute(['user_id' => $userId, 'badge_key' => $badgeKey]);
        if ($exists->fetchColumn()) {
            flash('error', 'Cet étudiant possède déjà ce badge.');
            return;
        }

        try {
            $this->db->beginTransaction();
            $this->grantBadge($userId, $badgeKey, $reason);
            $this->db->commit();
            flash('success', 'Badge attribué au profil sélectionné.');
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function grantBadge(int $userId, string $badgeKey, string $reason): void
    {
        $insert = $this->db->prepare('INSERT IGNORE INTO user_badges (user_id, badge_key) VALUES (:user_id, :badge_key)');
        $insert->execute(['user_id' => $userId, 'badge_key' => $badgeKey]);
        if ($insert->rowCount() === 0) {
            return;
        }
        $audit = $this->db->prepare(
            'INSERT IGNORE INTO reward_admin_badge_awards (user_id, badge_key, admin_id, reason) VALUES (:user_id, :badge_key, :admin_id, :reason)'
        );
        $audit->execute([
            'user_id' => $userId,
            'badge_key' => $badgeKey,
            'admin_id' => (int) $_SESSION['user_id'],
            'reason' => mb_substr($reason, 0, 180),
        ]);
    }

    private function removeBadge(): void
    {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $badgeKey = trim((string) ($_POST['badge_key'] ?? ''));
        $badge = $this->findBadge($badgeKey);
        if ($userId < 1 || $badge === null) {
            flash('error', 'Sélectionne un étudiant et un badge valide à retirer.');
            return;
        }

        try {
            $this->db->beginTransaction();
            $student = $this->lockStudent($userId);
            if ($student === null) {
                $this->db->rollBack();
                flash('error', 'Étudiant introuvable.');
                return;
            }

            $remove = $this->db->prepare(
                'DELETE FROM user_badges WHERE user_id = :user_id AND badge_key = :badge_key'
            );
            $remove->execute(['user_id' => $userId, 'badge_key' => $badgeKey]);
            if ($remove->rowCount() !== 1) {
                $this->db->rollBack();
                flash('error', 'Cet étudiant ne possède plus ce badge.');
                return;
            }

            $revokedPassItems = ['count' => 0, 'names' => []];
            if ($badgeKey === 'secret_shop_pass') {
                $revokedPassItems = ShopPurchaseRevocationService::revokePassPurchases($this->db, $userId);
                $revokePass = $this->db->prepare('DELETE FROM reward_shop_passes WHERE user_id = :user_id');
                $revokePass->execute(['user_id' => $userId]);
            }

            $this->db->commit();
            $message = $badgeKey === 'secret_shop_pass'
                ? 'Badge mythique retiré et Pass boutique révoqué.'
                : 'Badge retiré du profil de ' . $student['username'] . '.';
            if ($revokedPassItems['count'] > 0) {
                $message .= ' Articles gratuits retirés : ' . implode(', ', $revokedPassItems['names']) . '.';
            }
            flash('success', $message);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function adjustPoints(): void
    {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $delta = (int) ($_POST['delta_points'] ?? $_POST['points_delta'] ?? 0);
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if ($userId < 1 || $delta === 0 || abs($delta) > 5000 || $reason === '' || mb_strlen($reason) > 180) {
            flash('error', 'Indique une variation de 1 à 5 000 points et une raison (180 caractères maximum).');
            return;
        }
        $this->db->beginTransaction();
        try {
            $student = $this->lockStudent($userId);
            if ($student === null) {
                $this->db->rollBack();
                flash('error', 'Étudiant introuvable.');
                return;
            }
            $currentPoints = $this->fetchRewardPoints($userId);
            if ($currentPoints + $delta < 0) {
                $this->db->rollBack();
                flash('error', 'Retire moins de points : le solde disponible ne permet pas cette correction.');
                return;
            }
            $revokedItems = $delta < 0
                ? ShopPurchaseRevocationService::revokeForPointRemoval($this->db, $userId, abs($delta))
                : ['count' => 0, 'names' => [], 'points_spent' => 0];
            $insert = $this->db->prepare(
                'INSERT INTO reward_point_adjustments (user_id, admin_id, delta_points, reason)
                 VALUES (:user_id, :admin_id, :delta, :reason)'
            );
            $insert->execute([
                'user_id' => $userId,
                'admin_id' => (int) $_SESSION['user_id'],
                'delta' => $delta,
                'reason' => $reason,
            ]);
            $newCoupons = $delta > 0
                ? $this->grantEligibleCoupons($userId, $this->fetchRewardLifetimePoints($userId))
                : 0;
            $this->db->commit();
            $message = sprintf('%+d points enregistrés pour %s.', $delta, $student['username']);
            if ($newCoupons > 0) {
                $message .= ' ' . $newCoupons . ' nouveau(x) coupon(s) débloqué(s).';
            }
            if ($revokedItems['count'] > 0) {
                $message .= ' Achat(s) payé(s) retiré(s) : ' . implode(', ', $revokedItems['names']) . '.';
            }
            flash('success', $message);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function lockStudent(int $userId): ?array
    {
        $stmt = $this->db->prepare("SELECT id, username FROM users WHERE id = :id AND role = 'user' FOR UPDATE");
        $stmt->execute(['id' => $userId]);
        $student = $stmt->fetch();

        return $student ?: null;
    }

    private function grantEligibleCoupons(int $userId, int $points): int
    {
        $insert = $this->db->prepare(
            'INSERT IGNORE INTO reward_coupons (user_id, reward_percent, coupon_code)
             VALUES (:user_id, :percent, :code)'
        );
        $created = 0;
        foreach (RewardsCatalog::DISCOUNTS as $discount) {
            if ($points < (int) $discount['points']) {
                continue;
            }
            $insert->execute([
                'user_id' => $userId,
                'percent' => (int) $discount['percent'],
                'code' => 'CP' . (int) $discount['percent'] . '-' . strtoupper(bin2hex(random_bytes(5))),
            ]);
            $created += $insert->rowCount();
        }

        return $created;
    }

    private function levelName(int $points): string
    {
        $name = RewardsCatalog::LEVELS[0]['name'];
        foreach (RewardsCatalog::LEVELS as $level) {
            if ($points >= (int) $level['min']) {
                $name = $level['name'];
            }
        }

        return $name;
    }

    private function findBadge(string $key): ?array
    {
        foreach (RewardsCatalog::BADGES as $badge) {
            if ($badge['key'] === $key) {
                return $badge;
            }
        }
        return null;
    }
}
