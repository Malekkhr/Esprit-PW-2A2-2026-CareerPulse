<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

use CareerPulse\RewardsCatalog;
use PDO;
use Throwable;

/** Notifications liées aux badges et aux changements de classement. */
final class RewardNotifications
{
    public static function unreadCount(PDO $db, int $userId): int
    {
        $stmt = $db->prepare('SELECT COUNT(*) FROM reward_notifications WHERE user_id = :id AND read_at IS NULL');
        $stmt->execute(['id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public static function recent(PDO $db, int $userId): array
    {
        $stmt = $db->prepare(
            'SELECT id, kind, message, created_at, read_at FROM reward_notifications
             WHERE user_id = :id ORDER BY id DESC LIMIT 50'
        );
        $stmt->execute(['id' => $userId]);
        return $stmt->fetchAll();
    }

    public static function markAllRead(PDO $db, int $userId): void
    {
        $stmt = $db->prepare(
            'UPDATE reward_notifications SET read_at = CURRENT_TIMESTAMP WHERE user_id = :id AND read_at IS NULL'
        );
        $stmt->execute(['id' => $userId]);
    }

    private static function add(PDO $db, int $userId, string $kind, string $message): void
    {
        $stmt = $db->prepare(
            'INSERT INTO reward_notifications (user_id, kind, message) VALUES (:id, :kind, :message)'
        );
        $stmt->execute(['id' => $userId, 'kind' => $kind, 'message' => $message]);
    }

    /** Une notification seulement lorsque le badge vient réellement d’être ajouté. */
    public static function awardBadge(PDO $db, int $userId, string $key): bool
    {
        $ownTransaction = !$db->inTransaction();
        if ($ownTransaction) {
            $db->beginTransaction();
        }
        try {
            $insert = $db->prepare('INSERT IGNORE INTO user_badges (user_id, badge_key) VALUES (:id, :key)');
            $insert->execute(['id' => $userId, 'key' => $key]);
            $awarded = $insert->rowCount() === 1;
            if ($awarded) {
                $custom = $db->prepare('SELECT name FROM reward_custom_badges WHERE badge_key = :key');
                $custom->execute(['key' => $key]);
                $name = $custom->fetchColumn();
                if ($name === false) {
                    $name = $key;
                    foreach (RewardsCatalog::BADGES as $badge) {
                        if ($badge['key'] === $key) {
                            $name = $badge['name'];
                            break;
                        }
                    }
                }
                self::add($db, $userId, 'badge', 'Badge débloqué : ' . $name);
            }
            if ($ownTransaction) {
                $db->commit();
            }
            return $awarded;
        } catch (Throwable $e) {
            if ($ownTransaction && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    private static function scores(PDO $db): array
    {
        $rows = $db->query(
            "SELECT u.id, u.username, GREATEST(0, COALESCE(c.points, 0) + COALESCE(a.points, 0)) AS points
             FROM users u
             LEFT JOIN (SELECT user_id, SUM(points_awarded) AS points FROM course_completions GROUP BY user_id) c
                ON c.user_id = u.id
             LEFT JOIN (SELECT user_id, SUM(delta_points) AS points FROM reward_point_adjustments GROUP BY user_id) a
                ON a.user_id = u.id
             WHERE u.role = 'user' AND u.status = 'active'"
        )->fetchAll();
        $scores = [];
        foreach ($rows as $row) {
            $scores[(int) $row['id']] = ['name' => $row['username'], 'points' => (int) $row['points']];
        }
        return $scores;
    }

    /** À appeler dans la transaction avant de modifier les points. */
    public static function snapshotForChange(PDO $db): array
    {
        // Les changements de points prennent les mêmes verrous dans le même ordre.
        $db->query("SELECT id FROM users WHERE role = 'user' AND status = 'active' ORDER BY id FOR UPDATE")->fetchAll();
        return self::scores($db);
    }

    /** Enregistre uniquement les dépassements réels, y compris après un retrait de points. */
    public static function recordOvertakes(PDO $db, int $changedId, array $before): void
    {
        $after = self::scores($db);
        if (!isset($before[$changedId], $after[$changedId])) {
            return;
        }
        $old = $before[$changedId]['points'];
        $new = $after[$changedId]['points'];
        foreach ($before as $otherId => $other) {
            if ($otherId === $changedId) {
                continue;
            }
            if ($old <= $other['points'] && $new > $other['points']) {
                self::add($db, $otherId, 'overtaken', $before[$changedId]['name'] . ' t’a dépassé dans le classement.');
            } elseif ($old >= $other['points'] && $new < $other['points']) {
                self::add($db, $changedId, 'overtaken', $other['name'] . ' t’a dépassé dans le classement.');
            }
        }
    }
}
