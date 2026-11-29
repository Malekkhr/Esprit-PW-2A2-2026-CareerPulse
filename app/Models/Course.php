<?php
declare(strict_types=1);

namespace CareerPulse\Models;

final class Course extends Model
{
    public static function all(): array
    {
        $sql = 'SELECT co.id, co.category_id, co.title, COALESCE(ca.name, co.category) AS category,
                       co.duration, co.level, co.image, co.skills, co.description, co.status
                FROM courses co
                LEFT JOIN categories ca ON ca.id = co.category_id
                ORDER BY co.id DESC';
        return self::db()->query($sql)->fetchAll();
    }

    public static function published(): array
    {
        $sql = "SELECT co.id, co.category_id, co.title, COALESCE(ca.name, co.category) AS category,
                       co.duration, co.level, co.image, co.skills, co.description, co.status
                FROM courses co
                LEFT JOIN categories ca ON ca.id = co.category_id
                WHERE co.status = 'Publiée'
                ORDER BY co.id DESC";
        return self::db()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM courses WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO courses (category_id, title, category, duration, level, image, skills, description, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['category_id'],
            $data['title'],
            $data['category'],
            $data['duration'],
            $data['level'],
            $data['image'],
            $data['skills'],
            $data['description'],
            $data['status'],
        ]);
        return (int) self::db()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = self::db()->prepare(
            'UPDATE courses
             SET category_id = ?, title = ?, category = ?, duration = ?, level = ?, image = ?, skills = ?, description = ?, status = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['category_id'],
            $data['title'],
            $data['category'],
            $data['duration'],
            $data['level'],
            $data['image'],
            $data['skills'],
            $data['description'],
            $data['status'],
            $id,
        ]);
    }

    public static function delete(int $id): void
    {
        self::db()->prepare('DELETE FROM courses WHERE id = ?')->execute([$id]);
    }

    public static function enroll(int $userId, int $courseId): bool
    {
        $stmt = self::db()->prepare('INSERT IGNORE INTO course_enrollments (user_id, course_id) VALUES (?, ?)');
        $stmt->execute([$userId, $courseId]);
        return $stmt->rowCount() > 0;
    }

    public static function unenroll(int $userId, int $courseId): void
    {
        self::db()->prepare('DELETE FROM course_enrollments WHERE user_id = ? AND course_id = ?')->execute([$userId, $courseId]);
    }

    public static function enrolledIdsForUser(int $userId): array
    {
        $stmt = self::db()->prepare('SELECT course_id FROM course_enrollments WHERE user_id = ?');
        $stmt->execute([$userId]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    public static function enrolledCoursesForUser(int $userId): array
    {
        $sql = 'SELECT co.id, co.title, COALESCE(ca.name, co.category) AS category, co.duration, co.level, co.image, co.skills, ce.enrolled_at
                FROM course_enrollments ce
                INNER JOIN courses co ON co.id = ce.course_id
                LEFT JOIN categories ca ON ca.id = co.category_id
                WHERE ce.user_id = ?
                ORDER BY ce.enrolled_at DESC';
        $stmt = self::db()->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function countEnrollments(): int
    {
        return (int) self::db()->query('SELECT COUNT(*) FROM course_enrollments')->fetchColumn();
    }
}
