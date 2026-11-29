<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

use CareerPulse\Models\CategoryModel;
use CareerPulse\Models\CourseModel;
use CareerPulse\RewardsCatalog;

/**
 * Requêtes SQL préparées de lecture sur les catégories, formations et inscriptions,
 * partagées entre les contrôleurs. Nécessite la propriété $this->db (PDO).
 */
trait CatalogQueries
{
    /** Colonnes communes des requêtes sur les formations (pas de constante dans un trait : compatibilité PHP < 8.2). */
    private function courseColumns(): string
    {
        return 'co.id, co.category_id, co.title, COALESCE(ca.name, co.category) AS category,
                co.duration, co.level, co.image, co.skills, co.description, co.status, co.created_at';
    }

    /** @return CategoryModel[] */
    private function fetchCategories(): array
    {
        $sql = 'SELECT c.id, c.name, c.description, c.created_at, COUNT(co.id) AS course_count
                FROM categories c
                LEFT JOIN courses co ON co.category_id = c.id
                GROUP BY c.id, c.name, c.description, c.created_at
                ORDER BY c.name ASC';

        return array_map(static fn (array $row): CategoryModel => CategoryModel::fromArray($row), $this->db->query($sql)->fetchAll());
    }

    private function findCategory(int $id): ?CategoryModel
    {
        $stmt = $this->db->prepare('SELECT id, name, description, created_at FROM categories WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? CategoryModel::fromArray($row) : null;
    }

    /** @return CourseModel[] */
    private function fetchCourses(bool $publishedOnly = false): array
    {
        $sql = 'SELECT ' . $this->courseColumns() . ' FROM courses co LEFT JOIN categories ca ON ca.id = co.category_id'
            . ($publishedOnly ? " WHERE co.status = 'Publiée'" : '')
            . ' ORDER BY co.id DESC';

        return array_map(static fn (array $row): CourseModel => CourseModel::fromArray($row), $this->db->query($sql)->fetchAll());
    }

    private function findCourse(int $id): ?CourseModel
    {
        $sql = 'SELECT ' . $this->courseColumns() . ' FROM courses co LEFT JOIN categories ca ON ca.id = co.category_id WHERE co.id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? CourseModel::fromArray($row) : null;
    }

    /** @return int[] identifiants des formations auxquelles l'utilisateur est inscrit */
    private function fetchEnrolledIds(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT course_id FROM course_enrollments WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);

        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** @return CourseModel[] */
    private function fetchEnrolledCourses(int $userId): array
    {
        $sql = 'SELECT ' . $this->courseColumns() . ', ce.enrolled_at
                FROM course_enrollments ce
                INNER JOIN courses co ON co.id = ce.course_id
                LEFT JOIN categories ca ON ca.id = co.category_id
                WHERE ce.user_id = :user_id
                ORDER BY ce.enrolled_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return array_map(static fn (array $row): CourseModel => CourseModel::fromArray($row), $stmt->fetchAll());
    }

    /** @return int[] identifiants des formations terminées par l'utilisateur */
    private function fetchCompletedCourseIds(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT course_id FROM course_completions WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);

        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    private function fetchRewardPoints(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COALESCE(SUM(points_awarded), 0) FROM course_completions WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    /** @return string[] clés des badges durablement débloqués */
    private function fetchRewardBadgeKeys(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT badge_key FROM user_badges WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);

        return array_map('strval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** Synchronise les badges avec le nombre de formations terminées (utile après migration). */
    private function synchronizeRewardBadges(int $userId): void
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM course_completions WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);
        $completedCount = (int) $stmt->fetchColumn();
        $insert = $this->db->prepare('INSERT IGNORE INTO user_badges (user_id, badge_key) VALUES (:user_id, :badge_key)');

        foreach (RewardsCatalog::BADGES as $badge) {
            if ($completedCount >= $badge['required']) {
                $insert->execute(['user_id' => $userId, 'badge_key' => $badge['key']]);
            }
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function fetchRewardCoupons(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT rc.reward_percent, rc.coupon_code, rc.granted_at, rr.redeemed_at
             FROM reward_coupons rc
             LEFT JOIN reward_redemptions rr ON rr.coupon_id = rc.id
             WHERE rc.user_id = :user_id
             ORDER BY rc.reward_percent ASC'
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }
}
