<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

use CareerPulse\Models\OfferModel;
use CareerPulse\Models\OfferTypeModel;

/** Requêtes PDO préparées et jointures partagées par les vues front et back. */
trait OfferQueries
{
    /** Gouvernorats tunisiens proposés dans les filtres, même sans offre publiée. */
    private const TUNISIA_GOVERNORATES = [
        'Ariana', 'Béja', 'Ben Arous', 'Bizerte', 'Gabès', 'Gafsa', 'Jendouba', 'Kairouan',
        'Kasserine', 'Kébili', 'Le Kef', 'Mahdia', 'Manouba', 'Médenine', 'Monastir',
        'Nabeul', 'Sfax', 'Sidi Bouzid', 'Siliana', 'Sousse', 'Tataouine', 'Tozeur',
        'Tunis', 'Zaghouan',
    ];

    /** Ferme en base les offres publiées dont la date limite est passée. */
    private function closeExpiredOffers(): void
    {
        $this->db->exec("UPDATE offers SET status = 'Clôturée' WHERE status = 'Publiée' AND deadline >= '1000-01-01' AND deadline < CURDATE()");
    }

    /** @return OfferTypeModel[] */
    private function fetchOfferTypes(bool $activeOnly = false): array
    {
        $sql = 'SELECT ot.id, ot.name, ot.description, ot.status, ot.created_at,
                       COUNT(o.id) AS offer_count
                FROM offer_types ot
                LEFT JOIN offers o ON o.type_id = ot.id'
            . ($activeOnly ? " WHERE ot.status = 'active'" : '')
            . ' GROUP BY ot.id, ot.name, ot.description, ot.status, ot.created_at
                ORDER BY ot.name ASC';

        $types = [];
        foreach ($this->db->query($sql)->fetchAll() as $row) {
            $types[] = OfferTypeModel::fromArray($row);
        }
        return $types;
    }

    private function findOfferType(int $id, bool $activeOnly = false): ?OfferTypeModel
    {
        $sql = 'SELECT id, name, description, status, created_at FROM offer_types WHERE id = :id'
            . ($activeOnly ? " AND status = 'active'" : '');
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? OfferTypeModel::fromArray($row) : null;
    }

    /** @return OfferModel[] */
    private function fetchOffers(array $filters = [], bool $publicOnly = false): array
    {
        $where = [];
        $params = [];

        if ($publicOnly) {
            $where[] = "o.status = 'Publiée'";
            $where[] = "ot.status = 'active'";
            $where[] = '(o.deadline IS NULL OR o.deadline >= CURDATE())';
        }
        if (!empty($filters['type_id'])) {
            $where[] = 'o.type_id = :type_id';
            $params['type_id'] = (int) $filters['type_id'];
        }
        if (!empty($filters['work_mode'])) {
            $where[] = 'o.work_mode = :work_mode';
            $params['work_mode'] = (string) $filters['work_mode'];
        }
        if (!empty($filters['region'])) {
            if ($filters['region'] === '__empty') {
                $where[] = "o.region = ''";
            } else {
                $where[] = 'o.region = :region';
                $params['region'] = (string) $filters['region'];
            }
        }
        if (!empty($filters['status'])) {
            $where[] = 'o.status = :status';
            $params['status'] = (string) $filters['status'];
        }
        if (!empty($filters['deadline_from'])) {
            $where[] = 'o.deadline >= :deadline_from';
            $params['deadline_from'] = (string) $filters['deadline_from'];
        }
        if (!empty($filters['deadline_to'])) {
            $where[] = 'o.deadline <= :deadline_to';
            $params['deadline_to'] = (string) $filters['deadline_to'];
        }
        if (!empty($filters['favorite_user_id'])) {
            $where[] = 'EXISTS (SELECT 1 FROM offer_favorites fav WHERE fav.offer_id = o.id AND fav.user_id = :favorite_user_id)';
            $params['favorite_user_id'] = (int) $filters['favorite_user_id'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(o.title LIKE :title_term OR o.company LIKE :company_term OR o.location LIKE :location_term OR o.region LIKE :region_term)';
            $term = '%' . (string) $filters['q'] . '%';
            $params['title_term'] = $term;
            $params['company_term'] = $term;
            $params['location_term'] = $term;
            $params['region_term'] = $term;
        }

        $sql = 'SELECT o.id, o.type_id, ot.name AS type_name, o.title, o.company, o.company_logo, o.location, o.region,
                       o.work_mode, o.description, o.requirements, o.deadline, o.status, o.is_featured, o.created_at
                FROM offers o
                INNER JOIN offer_types ot ON ot.id = o.type_id'
            . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY o.is_featured DESC, o.created_at DESC, o.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $offers = [];
        foreach ($stmt->fetchAll() as $row) {
            $offers[] = OfferModel::fromArray($row);
        }
        return $offers;
    }

    private function findOffer(int $id, bool $publicOnly = false): ?OfferModel
    {
        $sql = 'SELECT o.id, o.type_id, ot.name AS type_name, o.title, o.company, o.company_logo, o.location, o.region,
                       o.work_mode, o.description, o.requirements, o.deadline, o.status, o.is_featured, o.created_at
                FROM offers o
                INNER JOIN offer_types ot ON ot.id = o.type_id
                WHERE o.id = :id'
            . ($publicOnly ? " AND o.status = 'Publiée' AND ot.status = 'active' AND (o.deadline IS NULL OR o.deadline >= CURDATE())" : '');
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? OfferModel::fromArray($row) : null;
    }

    /** @return int[] Identifiants des offres favorites de l'étudiant. */
    private function fetchFavoriteOfferIds(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        $stmt = $this->db->prepare('SELECT offer_id FROM offer_favorites WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);

        $ids = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $offerId) {
            $ids[] = (int) $offerId;
        }
        return $ids;
    }

    /** @return OfferModel[] Offres favorites encore publiées et disponibles. */
    private function fetchFavoriteOffers(int $userId): array
    {
        $sql = 'SELECT o.id, o.type_id, ot.name AS type_name, o.title, o.company, o.company_logo, o.location, o.region,
                       o.work_mode, o.description, o.requirements, o.deadline, o.status, o.is_featured, o.created_at
                FROM offer_favorites fav
                INNER JOIN offers o ON o.id = fav.offer_id
                INNER JOIN offer_types ot ON ot.id = o.type_id
                WHERE fav.user_id = :user_id AND o.status = \'Publiée\' AND ot.status = \'active\'
                  AND (o.deadline IS NULL OR o.deadline >= CURDATE())
                ORDER BY o.is_featured DESC, fav.created_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        $offers = [];
        foreach ($stmt->fetchAll() as $row) {
            $offers[] = OfferModel::fromArray($row);
        }
        return $offers;
    }

    /** @return string[] Regions available in the current offer catalogue. */
    private function fetchOfferRegions(bool $publicOnly = false): array
    {
        $sql = 'SELECT DISTINCT o.region FROM offers o INNER JOIN offer_types ot ON ot.id = o.type_id WHERE o.region <> \'\''
            . ($publicOnly ? " AND o.status = 'Publiée' AND ot.status = 'active' AND (o.deadline IS NULL OR o.deadline >= CURDATE())" : '')
            . ' ORDER BY o.region ASC';

        $regions = self::TUNISIA_GOVERNORATES;
        foreach ($this->db->query($sql)->fetchAll(\PDO::FETCH_COLUMN) as $region) {
            $region = trim((string) $region);
            if ($region !== '' && !in_array($region, $regions, true)) {
                $regions[] = $region;
            }
        }
        sort($regions, SORT_NATURAL | SORT_FLAG_CASE);
        return $regions;
    }

    private function isValidDate(string $date): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return false;
        }

        return checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));
    }

    private function countOffersForType(int $typeId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM offers WHERE type_id = :id');
        $stmt->execute(['id' => $typeId]);

        return (int) $stmt->fetchColumn();
    }

    private function countPublishedOffersForType(int $typeId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM offers WHERE type_id = :id AND status = 'Publiée' AND (deadline IS NULL OR deadline >= CURDATE())");
        $stmt->execute(['id' => $typeId]);

        return (int) $stmt->fetchColumn();
    }
}
