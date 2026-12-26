<?php
declare(strict_types=1);

namespace CareerPulse\Controllers\Admin;

use CareerPulse\BadgeStudio;
use CareerPulse\Controllers\CatalogQueries;
use CareerPulse\Controllers\RewardShopCatalog;
use CareerPulse\Controllers\RewardShopPassService;
use CareerPulse\Controllers\RewardNotifications;
use CareerPulse\Controllers\ShopTheme;
use CareerPulse\RewardsCatalog;

final class GamificationController extends AdminController
{
    use CatalogQueries;

    public function index(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->postIsValid()) {
            $this->handlePostAction();
            if (($_POST['action'] ?? '') === 'update_badge' && !empty($_POST['badge_key'])) {
                redirect_to('admin/gamification', ['edit_badge' => (string) $_POST['badge_key']]);
            }
            redirect_to('admin/gamification');
        }

        $editBadge = null;
        $editKey = (string) ($_GET['edit_badge'] ?? '');
        if ($editKey !== '') {
            $candidate = $this->findBadge($editKey);
            if ($candidate !== null && empty($candidate['secret'])) {
                $editBadge = $candidate;
            }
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
        foreach ($this->rewardBadgeCatalog() as $badge) {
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
            'badges' => $this->rewardBadgeCatalog(),
            'editBadge' => $editBadge,
            'rarities' => RewardsCatalog::RARITIES,
            'shopTheme' => \CareerPulse\Controllers\ShopTheme::current($this->db),
            'shopCatalog' => \CareerPulse\Controllers\RewardShopCatalog::all($this->db, true),
        ]);
    }

    /** Traite une seule action envoyée depuis le formulaire admin. */
    private function handlePostAction(): void
    {
        $action = (string) ($_POST['action'] ?? $_POST['gamification_action'] ?? '');

        switch ($action) {
            case 'review_submission':
                $this->reviewSubmission();
                break;
            case 'award_badge':
                $this->awardBadge();
                break;
            case 'save_shop_theme':
                $this->saveShopTheme();
                break;
            case 'save_shop_item':
                $this->saveShopItem();
                break;
            case 'create_badge':
                $this->createBadge();
                break;
            case 'update_badge':
                $this->createBadge(true);
                break;
            case 'remove_badge':
                $this->removeBadge();
                break;
            case 'adjust_points':
                $this->adjustPoints();
                break;
            default:
                flash('error', 'Action gamification inconnue.');
        }
    }

    private function saveShopTheme(): void
    {
        $key = (string) ($_POST['theme_key'] ?? '');

        if ($key === 'custom') {
            $primary = (string) ($_POST['primary_color'] ?? '');
            $accent = (string) ($_POST['accent_color'] ?? '');
            $key = 'custom:' . $primary . ':' . $accent;
        }

        $isKnownPalette = isset(ShopTheme::PALETTES[$key]);
        if (!$isKnownPalette && !ShopTheme::isCustom($key)) {
            flash('error', 'Palette inconnue.');
            return;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO reward_shop_theme (id, theme_key)
             VALUES (1, :key)
             ON DUPLICATE KEY UPDATE theme_key = VALUES(theme_key)'
        );
        $stmt->execute(['key' => $key]);
        flash('success', 'Palette de la boutique enregistrée.');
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
            || ($decision === 'approve' && ($badge === null || ($_POST['model_confirmed'] ?? '') !== '1'))) {
            flash('error', 'Pour valider, choisis un badge et confirme la conformité au modèle. Pour refuser, indique un motif.');
            return;
        }

        try {
            $this->db->beginTransaction();
            $beforeRanking = $decision === 'approve' ? RewardNotifications::snapshotForChange($this->db) : null;
            $stmt = $this->db->prepare(
                'SELECT id, user_id, course_id, status, mime_type FROM course_completion_submissions WHERE id = :id FOR UPDATE'
            );
            $stmt->execute(['id' => $submissionId]);
            $submission = $stmt->fetch();
            if (!$submission || $submission['status'] !== 'pending') {
                $this->db->rollBack();
                flash('error', 'Cette preuve a déjà été traitée ou n’existe plus.');
                return;
            }
            if ($decision === 'approve' && $submission['mime_type'] !== 'application/pdf') {
                $this->db->rollBack();
                flash('error', 'Seule une attestation PDF conforme au modèle peut être validée.');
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
                if ($firstCompletion) {
                    RewardNotifications::recordOvertakes($this->db, $userId, $beforeRanking);
                }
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
        if (!RewardNotifications::awardBadge($this->db, $userId, $badgeKey)) {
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
            $beforeRanking = RewardNotifications::snapshotForChange($this->db);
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
            RewardNotifications::recordOvertakes($this->db, $userId, $beforeRanking);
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

    private function saveShopItem(): void
    {
        $key = trim((string) ($_POST['item_key'] ?? ''));
        $type = (string) ($_POST['item_type'] ?? '');
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $rarity = (string) ($_POST['rarity'] ?? '');
        $price = filter_var($_POST['points'] ?? null, FILTER_VALIDATE_INT);
        $asset = (string) ($_POST['asset'] ?? '');
        $style = (string) ($_POST['frame_style'] ?? 'frame-leaf');
        $enabled = isset($_POST['enabled']) ? 1 : 0;
        $featured = isset($_POST['featured']) ? 1 : 0;

        // On garde une copie des articles pour vérifier qu'une modification existe.
        $existingItems = [];
        foreach (RewardShopCatalog::all($this->db, true) as $item) {
            $existingItems[$item['key']] = $item;
        }

        $isValid = $this->isValidShopItem(
            $key,
            $type,
            $name,
            $description,
            $price,
            $rarity,
            $asset,
            $style,
            $existingItems
        );
        if (!$isValid) {
            flash('error', 'Vérifie les champs de l’article.');
            return;
        }

        if ($key === '') {
            $key = $type . '-' . bin2hex(random_bytes(8));
        }

        $assetPath = $type === 'avatar'
            ? 'app/Views/assets/front/img/shop/' . $asset
            : '';

        $stmt = $this->db->prepare(
            'INSERT INTO reward_shop_catalog
                (item_key, item_type, name, description, points, rarity, asset, frame_style, enabled, featured)
             VALUES
                (:key, :type, :name, :description, :points, :rarity, :asset, :style, :enabled, :featured)
             ON DUPLICATE KEY UPDATE
                name = VALUES(name),
                description = VALUES(description),
                points = VALUES(points),
                rarity = VALUES(rarity),
                asset = VALUES(asset),
                frame_style = VALUES(frame_style),
                enabled = VALUES(enabled),
                featured = VALUES(featured)'
        );
        $stmt->execute([
            'key' => $key,
            'type' => $type,
            'name' => $name,
            'description' => $description,
            'points' => $price,
            'rarity' => $rarity,
            'asset' => $assetPath,
            'style' => $style,
            'enabled' => $enabled,
            'featured' => $featured,
        ]);

        flash('success', 'Article enregistré dans la boutique.');
    }

    private function isValidShopItem(
        string $key,
        string $type,
        string $name,
        string $description,
        int|false $price,
        string $rarity,
        string $asset,
        string $style,
        array $existingItems
    ): bool {
        if (!in_array($type, ['avatar', 'frame'], true)) {
            return false;
        }
        if (mb_strlen($name) < 3 || mb_strlen($name) > 80) {
            return false;
        }
        if (mb_strlen($description) < 5 || mb_strlen($description) > 180) {
            return false;
        }
        if ($price === false || $price < 0 || $price > 100000) {
            return false;
        }
        if (!isset(RewardsCatalog::RARITIES[$rarity])) {
            return false;
        }
        if ($type === 'avatar' && !in_array($asset, RewardShopCatalog::AVATARS, true)) {
            return false;
        }
        if ($type === 'frame' && !in_array($style, RewardShopCatalog::FRAMES, true)) {
            return false;
        }
        if ($key !== '' && (!isset($existingItems[$key]) || $existingItems[$key]['type'] !== $type)) {
            return false;
        }

        return true;
    }

    private function createBadge(bool $editing = false): void
    {
        $existingBadge = null;
        if ($editing) {
            $existingBadge = $this->findBadge((string) ($_POST['badge_key'] ?? ''));
            if ($existingBadge === null || !empty($existingBadge['secret'])) {
                flash('error', 'Badge introuvable ou non modifiable.');
                return;
            }
        }
        $name = trim((string) ($_POST['badge_name'] ?? ''));
        $description = trim((string) ($_POST['badge_description'] ?? ''));
        $symbol = (string) ($_POST['badge_symbol'] ?? '');
        $color = (string) ($_POST['badge_color'] ?? '');
        $icon = BadgeStudio::icon($symbol, $color) ?? '';
        $rarity = (string) ($_POST['rarity'] ?? '');
        $criteriaType = (string) ($_POST['criteria_type'] ?? '');
        $criteriaValue = $criteriaType === 'manual'
            ? 0
            : filter_var($_POST['criteria_value'] ?? null, FILTER_VALIDATE_INT);

        if (isset($_POST['custom_colors'])) {
            $mainColor = (string) ($_POST['badge_main'] ?? '');
            $accentColor = (string) ($_POST['badge_accent'] ?? '');
            $icon = BadgeStudio::customIcon($symbol, $mainColor, $accentColor) ?? '';
        }
        $keepIcon = $editing && isset($_POST['keep_icon']);
        if ($keepIcon) {
            $icon = $existingBadge['icon'];
        }

        $nameError = $this->badgeNameError($name);
        if ($nameError !== null) {
            flash('error', $nameError);
            return;
        }

        if (!$this->isValidBadge($name, $description, $icon, $rarity, $criteriaType, $criteriaValue, $keepIcon)) {
            flash('error', 'Complète le nom, la description et les critères du badge.');
            return;
        }

        if ($editing) {
            $update = $this->db->prepare(
                'INSERT INTO reward_custom_badges
                    (badge_key, name, description, icon, rarity, criteria_type, criteria_value)
                 VALUES (:key, :name, :description, :icon, :rarity, :type, :value)
                 ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description),
                    icon = VALUES(icon), rarity = VALUES(rarity), criteria_type = VALUES(criteria_type),
                    criteria_value = VALUES(criteria_value)'
            );
            $update->execute([
                'key' => $existingBadge['key'], 'name' => $name, 'description' => $description,
                'icon' => $icon, 'rarity' => $rarity, 'type' => $criteriaType, 'value' => $criteriaValue,
            ]);
            flash('success', 'Badge modifié. Les attributions existantes sont conservées.');
            return;
        }

        $insert = $this->db->prepare(
            'INSERT INTO reward_custom_badges
                (badge_key, name, description, icon, rarity, criteria_type, criteria_value)
             VALUES
                (:key, :name, :description, :icon, :rarity, :type, :value)'
        );
        $insert->execute([
            'key' => 'custom_' . bin2hex(random_bytes(12)),
            'name' => $name,
            'description' => $description,
            'icon' => $icon,
            'rarity' => $rarity,
            'type' => $criteriaType,
            'value' => $criteriaValue,
        ]);
        flash('success', 'Badge créé et ajouté à la collection.');
    }

    private function badgeNameError(string $name): ?string
    {
        if (mb_strlen($name) < 3 || mb_strlen($name) > 80) {
            return 'Le nom doit contenir entre 3 et 80 caractères.';
        }
        $pattern = '/^[\p{L}\p{N}](?:[\p{L}\p{N}\p{M} \x{0027}\x{2019}&-]*[\p{L}\p{N}\p{M}])?$/uD';
        if (preg_match($pattern, $name) !== 1) {
            return 'Utilise des lettres, chiffres, espaces, tirets, apostrophes ou &. Commence et termine par une lettre ou un chiffre.';
        }
        if (!preg_match('/\p{L}/u', $name) || preg_match_all('/[\p{L}\p{N}]/u', $name) < 2) {
            return 'Ajoute un nom complet avec au moins 2 lettres ou chiffres et au moins une lettre.';
        }
        if (preg_match('/(\p{L})\1{3}|(\p{L}{2,4})\2{2}/iu', $name)) {
            return 'Évite les lettres ou groupes de lettres répétés comme ghghgh ou aaaa.';
        }
        return null;
    }

    private function isValidBadge(
        string $name,
        string $description,
        string $icon,
        string $rarity,
        string $criteriaType,
        int|false $criteriaValue,
        bool $keepIcon = false
    ): bool {
        if (mb_strlen($name) < 3 || mb_strlen($name) > 80) {
            return false;
        }
        if (mb_strlen($description) < 8 || mb_strlen($description) > 180) {
            return false;
        }
        if (!$keepIcon && !$this->isKnownBadgeIcon($icon)) {
            return false;
        }
        if (!in_array($rarity, ['bronze', 'silver', 'gold', 'legendary'], true)) {
            return false;
        }
        if (!in_array($criteriaType, ['manual', 'courses', 'points'], true)) {
            return false;
        }
        if ($criteriaValue === false || $criteriaValue < 0 || $criteriaValue > 1000) {
            return false;
        }

        return $criteriaType === 'manual' || $criteriaValue >= 1;
    }

    private function isKnownBadgeIcon(string $icon): bool
    {
        foreach (BadgeStudio::SYMBOLS as $symbol => $label) {
            foreach (BadgeStudio::COLORS as $color => $colorLabel) {
                if (BadgeStudio::icon($symbol, $color) === $icon) {
                    return true;
                }
            }
        }

        // L'icône personnalisée est déjà créée par BadgeStudio::customIcon().
        return str_starts_with($icon, 'badge-custom-');
    }

    private function findBadge(string $key): ?array
    {
        foreach ($this->rewardBadgeCatalog() as $badge) {
            if ($badge['key'] === $key) {
                return $badge;
            }
        }
        return null;
    }
}
