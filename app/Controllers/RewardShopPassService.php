<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

use PDO;
use LogicException;

/** Pass temporaire qui rend les articles de la boutique gratuits pendant 7 jours. */
final class RewardShopPassService
{
    public const DROP_DENOMINATOR = 137500;
    public const DURATION_DAYS = 7;

    /** À appeler dans la transaction d'approbation d'une première fin de formation. */
    public static function grantRandomOnCompletion(PDO $db, int $userId, int $submissionId): bool
    {
        if (!$db->inTransaction()) {
            throw new LogicException('Le tirage doit rester dans la transaction de validation.');
        }
        if ($userId < 1 || $submissionId < 1 || random_int(1, self::DROP_DENOMINATOR) !== 1) {
            return false;
        }

        // Sérialise les gains du même étudiant ; le compte à rebours commencera à l'activation.
        $lockUser = $db->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE');
        $lockUser->execute(['id' => $userId]);
        if (!$lockUser->fetchColumn()) {
            throw new LogicException('Étudiant introuvable pour le pass boutique.');
        }

        $grant = $db->prepare(
            "INSERT INTO reward_shop_passes (user_id, source_submission_id, expires_at)
             VALUES (:user_id, :submission_id, '1970-01-01 00:00:00')"
        );
        $grant->execute(['user_id' => $userId, 'submission_id' => $submissionId]);
        $badge = $db->prepare('INSERT IGNORE INTO user_badges (user_id, badge_key) VALUES (:user_id, :badge_key)');
        $badge->execute(['user_id' => $userId, 'badge_key' => 'secret_shop_pass']);
        return true;
    }

    public static function findActive(PDO $db, int $userId): ?array
    {
        $stmt = $db->prepare(
            'SELECT id, expires_at,
                    GREATEST(0, TIMESTAMPDIFF(SECOND, CURRENT_TIMESTAMP, expires_at)) AS seconds_left
             FROM reward_shop_passes
             WHERE user_id = :user_id AND expires_at > CURRENT_TIMESTAMP
             ORDER BY expires_at DESC, id DESC LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        $pass = $stmt->fetch();
        return $pass ?: null;
    }

    public static function findPendingActivation(PDO $db, int $userId): ?array
    {
        $pendingPass = self::findUnactivatedPass($db, $userId);
        if ($pendingPass !== null) {
            return $pendingPass;
        }

        $rearmedPass = self::rearmLegacyPass($db, $userId);
        if ($rearmedPass !== null) {
            return $rearmedPass;
        }

        // Un badge secret attribué manuellement doit aussi donner un vrai pass activable.
        if (self::findActive($db, $userId) !== null || !self::hasShopPassBadge($db, $userId)) {
            return null;
        }

        $submissionId = self::findUnusedSubmission($db, $userId);
        $newPass = self::createPendingPass($db, $userId, $submissionId);
        if ($newPass !== null) {
            return $newPass;
        }

        // Une autre page a peut-être créé le pass au même moment.
        return self::findUnactivatedPass($db, $userId);
    }

    private static function findUnactivatedPass(PDO $db, int $userId): ?array
    {
        $stmt = $db->prepare(
            "SELECT id FROM reward_shop_passes
             WHERE user_id = :user_id AND expires_at = '1970-01-01 00:00:00'
             ORDER BY granted_at ASC, id ASC LIMIT 1"
        );
        $stmt->execute(['user_id' => $userId]);
        $pass = $stmt->fetch();
        return $pass ?: null;
    }

    private static function rearmLegacyPass(PDO $db, int $userId): ?array
    {
        // Les anciennes versions démarraient la semaine dès l'attribution.
        // Réarme une seule fois un ancien pass expiré, même si son animation a
        // déjà été affichée. granted_at sert de marqueur sans nouvelle colonne.
        $legacy = $db->prepare(
            "SELECT id FROM reward_shop_passes
             WHERE user_id = :user_id AND expires_at <= CURRENT_TIMESTAMP
               AND expires_at <> '1970-01-01 00:00:00'
             ORDER BY id ASC LIMIT 1"
        );
        $legacy->execute(['user_id' => $userId]);
        $legacyId = (int) $legacy->fetchColumn();
        if ($legacyId > 0) {
            $rearm = $db->prepare(
                "UPDATE reward_shop_passes
                 SET expires_at = '1970-01-01 00:00:00',
                     granted_at = '1970-01-01 00:00:00',
                     celebrated_at = COALESCE(celebrated_at, CURRENT_TIMESTAMP)
                 WHERE id = :id AND user_id = :user_id AND expires_at <= CURRENT_TIMESTAMP
                   AND expires_at <> '1970-01-01 00:00:00'"
            );
            $rearm->execute(['id' => $legacyId, 'user_id' => $userId]);
            if ($rearm->rowCount() === 1) {
                return ['id' => $legacyId];
            }
        }

        return null;
    }

    private static function hasShopPassBadge(PDO $db, int $userId): bool
    {
        $badge = $db->prepare(
            "SELECT 1 FROM user_badges WHERE user_id = :user_id AND badge_key = 'secret_shop_pass' LIMIT 1"
        );
        $badge->execute(['user_id' => $userId]);
        return (bool) $badge->fetchColumn();
    }

    private static function findUnusedSubmission(PDO $db, int $userId): ?int
    {
        // Si le badge a été attribué manuellement, le pass reste valable même
        // sans attestation source. Les gains aléatoires gardent leur source réelle.
        $submission = $db->prepare(
            "SELECT s.id
             FROM course_completion_submissions s
             WHERE s.user_id = :user_id
               AND NOT EXISTS (
                   SELECT 1 FROM reward_shop_passes p WHERE p.source_submission_id = s.id
               )
             ORDER BY s.reviewed_at DESC, s.id DESC
             LIMIT 1"
        );
        $submission->execute(['user_id' => $userId]);
        $submissionId = (int) $submission->fetchColumn();
        return $submissionId > 0 ? $submissionId : null;
    }

    private static function createPendingPass(PDO $db, int $userId, ?int $submissionId): ?array
    {
        // INSERT IGNORE évite les doublons si deux pages s'ouvrent simultanément.
        $grant = $db->prepare(
            "INSERT IGNORE INTO reward_shop_passes (user_id, source_submission_id, expires_at)
             VALUES (:user_id, :submission_id, '1970-01-01 00:00:00')"
        );
        $grant->execute(['user_id' => $userId, 'submission_id' => $submissionId]);
        if ($grant->rowCount() === 1) {
            return ['id' => (int) $db->lastInsertId()];
        }

        return null;
    }

    public static function findPendingReveal(PDO $db, int $userId): ?array
    {
        $stmt = $db->prepare(
            "SELECT id, expires_at,
                    CASE WHEN expires_at = '1970-01-01 00:00:00' THEN 1 ELSE 0 END AS is_pending,
                    GREATEST(0, TIMESTAMPDIFF(SECOND, CURRENT_TIMESTAMP, expires_at)) AS seconds_left
             FROM reward_shop_passes
             WHERE user_id = :user_id AND celebrated_at IS NULL
             ORDER BY granted_at ASC, id ASC LIMIT 1"
        );
        $stmt->execute(['user_id' => $userId]);
        $pass = $stmt->fetch();
        return $pass ?: null;
    }

    public static function activatePending(PDO $db, int $userId, int $passId): bool
    {
        if (!$db->inTransaction()) {
            throw new LogicException('L’activation du pass doit rester dans une transaction.');
        }
        if ($userId < 1) {
            return false;
        }

        $pendingId = 0;
        if ($passId > 0) {
            $pending = $db->prepare(
                "SELECT id FROM reward_shop_passes
                 WHERE id = :id AND user_id = :user_id AND expires_at = '1970-01-01 00:00:00'
                 FOR UPDATE"
            );
            $pending->execute(['id' => $passId, 'user_id' => $userId]);
            $pendingId = (int) $pending->fetchColumn();
        }
        if ($pendingId < 1) {
            // La page profil peut avoir gardé un ID périmé. Reprend le pass
            // en attente le plus ancien appartenant à cet utilisateur.
            $pending = $db->prepare(
                "SELECT id FROM reward_shop_passes
                 WHERE user_id = :user_id AND expires_at = '1970-01-01 00:00:00'
                 ORDER BY granted_at ASC, id ASC LIMIT 1 FOR UPDATE"
            );
            $pending->execute(['user_id' => $userId]);
            $pendingId = (int) $pending->fetchColumn();
            if ($pendingId < 1) {
                return false;
            }
        }

        $active = $db->prepare(
            'SELECT MAX(expires_at) FROM reward_shop_passes
             WHERE user_id = :user_id AND expires_at > CURRENT_TIMESTAMP'
        );
        $active->execute(['user_id' => $userId]);
        $extendsUntil = $active->fetchColumn();

        $activate = $db->prepare(sprintf(
            "UPDATE reward_shop_passes
             SET expires_at = DATE_ADD(COALESCE(:extends_until, CURRENT_TIMESTAMP), INTERVAL %d DAY)
             WHERE id = :id AND user_id = :user_id AND expires_at = '1970-01-01 00:00:00'",
            self::DURATION_DAYS
        ));
        $activate->execute([
            'extends_until' => $extendsUntil ?: null,
            'id' => $pendingId,
            'user_id' => $userId,
        ]);
        return $activate->rowCount() === 1;
    }

    public static function markRevealed(PDO $db, int $userId, int $passId): void
    {
        if ($passId < 1) {
            return;
        }
        $stmt = $db->prepare(
            'UPDATE reward_shop_passes SET celebrated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND user_id = :user_id AND celebrated_at IS NULL'
        );
        $stmt->execute(['id' => $passId, 'user_id' => $userId]);
    }
}
