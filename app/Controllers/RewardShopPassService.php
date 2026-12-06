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

        // Sérialise les gains du même étudiant afin que deux passes rares s'additionnent proprement.
        $lockUser = $db->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE');
        $lockUser->execute(['id' => $userId]);
        if (!$lockUser->fetchColumn()) {
            throw new LogicException('Étudiant introuvable pour le pass boutique.');
        }

        $active = $db->prepare(
            'SELECT MAX(expires_at) FROM reward_shop_passes
             WHERE user_id = :user_id AND expires_at > CURRENT_TIMESTAMP'
        );
        $active->execute(['user_id' => $userId]);
        $extendsUntil = $active->fetchColumn();

        $grant = $db->prepare(sprintf(
            'INSERT INTO reward_shop_passes (user_id, source_submission_id, expires_at)
             VALUES (:user_id, :submission_id,
                     DATE_ADD(COALESCE(:extends_until, CURRENT_TIMESTAMP), INTERVAL %d DAY))',
            self::DURATION_DAYS
        ));
        $grant->execute([
            'user_id' => $userId,
            'submission_id' => $submissionId,
            'extends_until' => $extendsUntil ?: null,
        ]);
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

    public static function findPendingReveal(PDO $db, int $userId): ?array
    {
        $stmt = $db->prepare(
            'SELECT id, expires_at,
                    GREATEST(0, TIMESTAMPDIFF(SECOND, CURRENT_TIMESTAMP, expires_at)) AS seconds_left
             FROM reward_shop_passes
             WHERE user_id = :user_id AND celebrated_at IS NULL
             ORDER BY granted_at ASC, id ASC LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        $pass = $stmt->fetch();
        return $pass ?: null;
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