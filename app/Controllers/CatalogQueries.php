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
                co.duration, co.level, co.image, co.logo, co.skills, co.description, co.status, co.price, co.created_at';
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

    /** @return int[] identifiants des formations où l'inscription de l'utilisateur est ACCEPTÉE par l'admin */
    private function fetchEnrolledIds(int $userId): array
    {
        $stmt = $this->db->prepare("SELECT course_id FROM course_enrollments WHERE user_id = :user_id AND status = 'accepted'");
        $stmt->execute(['user_id' => $userId]);

        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** @return array<int, string> état de chaque demande d'inscription : id formation => pending|accepted|refused */
    private function fetchEnrollmentStatuses(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT course_id, status FROM course_enrollments WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);
        $statuses = [];
        foreach ($stmt->fetchAll() as $row) {
            $statuses[(int) $row['course_id']] = (string) $row['status'];
        }

        return $statuses;
    }

    /** @return CourseModel[] */
    private function fetchEnrolledCourses(int $userId): array
    {
        $sql = 'SELECT ' . $this->courseColumns() . ', ce.enrolled_at
                FROM course_enrollments ce
                INNER JOIN courses co ON co.id = ce.course_id
                LEFT JOIN categories ca ON ca.id = co.category_id
                WHERE ce.user_id = :user_id AND ce.status = \'accepted\'
                ORDER BY ce.enrolled_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return array_map(static fn (array $row): CourseModel => CourseModel::fromArray($row), $stmt->fetchAll());
    }
    /** @return int[] identifiants des formations déjà terminées */
    private function fetchCompletedCourseIds(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT course_id FROM course_completions WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);

        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    private function fetchRewardPoints(int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT
                COALESCE((SELECT SUM(points_awarded) FROM course_completions WHERE user_id = :earned_user), 0)
                + COALESCE((SELECT SUM(delta_points) FROM reward_point_adjustments WHERE user_id = :adjusted_user), 0)
                - COALESCE((SELECT SUM(points_spent) FROM reward_shop_purchases WHERE user_id = :spent_user), 0)'
        );
        $stmt->execute(['earned_user' => $userId, 'adjusted_user' => $userId, 'spent_user' => $userId]);

        return max(0, (int) $stmt->fetchColumn());
    }

    /** Total de progression gagné (sert aux niveaux, qui ne baissent pas lors d'un achat boutique). */
    private function fetchRewardLifetimePoints(int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE((SELECT SUM(points_awarded) FROM course_completions WHERE user_id = :earned_user), 0)
                    + COALESCE((SELECT SUM(delta_points) FROM reward_point_adjustments WHERE user_id = :adjusted_user), 0)'
        );
        $stmt->execute(['earned_user' => $userId, 'adjusted_user' => $userId]);

        return max(0, (int) $stmt->fetchColumn());
    }

    /** @return string[] clés des badges débloqués */
    private function fetchRewardBadgeKeys(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT badge_key FROM user_badges WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);

        return array_map('strval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** Dernière demande de validation par formation, pour afficher son état au membre. */
    private function fetchCompletionSubmissionStatuses(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT course_id, status, review_note, submitted_at
             FROM course_completion_submissions
             WHERE user_id = :user_id
             ORDER BY submitted_at DESC, id DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        $statuses = [];
        foreach ($stmt->fetchAll() as $row) {
            $courseId = (int) $row['course_id'];
            if (!isset($statuses[$courseId])) {
                $statuses[$courseId] = $row;
            }
        }

        return $statuses;
    }

    /** @return string[] clés des cosmétiques déjà achetés */
    private function fetchPurchasedShopItemKeys(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT item_key FROM reward_shop_purchases WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);

        return array_map('strval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** Apparence active du membre. */
    private function fetchRewardLoadout(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT avatar_key, frame_key FROM user_reward_loadouts WHERE user_id = :user_id LIMIT 1');
        $stmt->execute(['user_id' => $userId]);
        $loadout = $stmt->fetch();

        return $loadout ?: ['avatar_key' => 'avatar-default', 'frame_key' => 'frame-none'];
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
