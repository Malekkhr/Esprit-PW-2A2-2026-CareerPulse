<?php
declare(strict_types=1);
namespace CareerPulse\Models;

use PDO;

final class PromotionModel
{
    public function __construct(private PDO $db) {}

    public function available(): array
    {
        $today = date('Y-m-d');
        $stmt = $this->db->prepare("SELECT * FROM promotions WHERE status = 'active' AND start_date <= :begin AND end_date >= :end ORDER BY end_date, id");
        $stmt->execute(['begin' => $today, 'end' => $today]);
        return $stmt->fetchAll();
    }

    public static function state(array $promotion, string $today): string
    {
        if ($promotion['status'] !== 'active') return 'Inactive';
        if ($promotion['start_date'] > $today) return 'Planifiée';
        if ($promotion['end_date'] < $today) return 'Expirée';
        return 'En cours';
    }
}
