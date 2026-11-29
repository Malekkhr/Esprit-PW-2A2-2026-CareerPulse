<?php
declare(strict_types=1);

namespace CareerPulse\Models;

use PDOException;

final class Category extends Model
{
    public static function all(): array
    {
        $sql = 'SELECT c.id, c.name, c.description, c.created_at, COUNT(co.id) AS course_count
                FROM categories c
                LEFT JOIN courses co ON co.category_id = c.id
                GROUP BY c.id, c.name, c.description, c.created_at
                ORDER BY c.name ASC';
        return self::db()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Retourne l'id créé ou null si le nom existe déjà. */
    public static function create(string $name, string $description): ?int
    {
        try {
            $stmt = self::db()->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
            $stmt->execute([$name, $description]);
            return (int) self::db()->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return null;
            }
            throw $e;
        }
    }

    public static function update(int $id, string $name, string $description): bool
    {
        try {
            $stmt = self::db()->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
            $stmt->execute([$name, $description, $id]);
            self::db()->prepare('UPDATE courses SET category = ? WHERE category_id = ?')->execute([$name, $id]);
            return true;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return false;
            }
            throw $e;
        }
    }

    public static function delete(int $id): void
    {
        self::db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
    }
}
