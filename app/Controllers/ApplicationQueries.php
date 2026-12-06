<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

use CareerPulse\ApplicationStatus;
use CareerPulse\Models\ApplicationModel;

/**
 * Requêtes PDO (toutes préparées) et règles communes du module Candidatures,
 * partagées par le frontoffice (étudiant) et le backoffice (administrateur).
 * Utilisé dans une classe qui expose $this->db (DatabaseController).
 */
trait ApplicationQueries
{
    /** Requête de base : candidature + étudiant + offre + type + prochain entretien à venir. */
    private function applicationSelectSql(): string
    {
        return "SELECT a.id, a.user_id, u.username, u.email, a.offer_id, o.title AS offer_title, o.company,
               ot.name AS type_name, a.cover_letter, a.cv_file, a.cv_original_name, a.status, a.created_at, a.updated_at,
               (SELECT MIN(ev.event_at) FROM application_events ev
                 WHERE ev.application_id = a.id AND ev.kind = 'interview' AND ev.event_at >= NOW()) AS next_interview_at
        FROM applications a
        INNER JOIN users u ON u.id = a.user_id
        INNER JOIN offers o ON o.id = a.offer_id
        INNER JOIN offer_types ot ON ot.id = o.type_id";
    }

    /**
     * Liste de candidatures. Filtres : user_id, status, q (offre / entreprise / étudiant).
     *
     * @return ApplicationModel[]
     */
    private function fetchApplications(array $filters = []): array
    {
        $where = [];
        $params = [];
        if (!empty($filters['user_id'])) {
            $where[] = 'a.user_id = :user_id';
            $params['user_id'] = (int) $filters['user_id'];
        }
        if (!empty($filters['status']) && ApplicationStatus::isValid((string) $filters['status'])) {
            $where[] = 'a.status = :status';
            $params['status'] = (string) $filters['status'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(o.title LIKE :q OR o.company LIKE :q OR u.username LIKE :q OR u.email LIKE :q)';
            $params['q'] = '%' . addcslashes((string) $filters['q'], '%_\\') . '%';
        }

        $sql = $this->applicationSelectSql() . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where))
            . ' ORDER BY a.updated_at DESC, a.id DESC LIMIT 200';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return array_map(static fn (array $row): ApplicationModel => ApplicationModel::fromArray($row), $stmt->fetchAll());
    }

    /** Une candidature par identifiant ; $userId > 0 restreint à son propriétaire. */
    private function findApplication(int $id, int $userId = 0): ?ApplicationModel
    {
        $sql = $this->applicationSelectSql() . ' WHERE a.id = :id' . ($userId > 0 ? ' AND a.user_id = :user_id' : '');
        $params = ['id' => $id] + ($userId > 0 ? ['user_id' => $userId] : []);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row ? ApplicationModel::fromArray($row) : null;
    }

    /** Chronologie d'une candidature (du plus récent au plus ancien). */
    private function fetchApplicationEvents(int $applicationId): array
    {
        $stmt = $this->db->prepare(
            'SELECT ev.id, ev.kind, ev.title, ev.details, ev.event_at, ev.author_role, ev.created_at, u.username AS author_name
             FROM application_events ev
             LEFT JOIN users u ON u.id = ev.author_id
             WHERE ev.application_id = :id
             ORDER BY ev.created_at DESC, ev.id DESC'
        );
        $stmt->execute(['id' => $applicationId]);

        return $stmt->fetchAll();
    }

    private function addApplicationEvent(int $applicationId, string $kind, string $title, ?string $details, ?string $eventAt, string $authorRole): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO application_events (application_id, kind, title, details, event_at, author_id, author_role)
             VALUES (:application_id, :kind, :title, :details, :event_at, :author_id, :author_role)'
        );
        $stmt->execute([
            'application_id' => $applicationId,
            'kind' => $kind,
            'title' => $title,
            'details' => ($details === null || $details === '') ? null : $details,
            'event_at' => $eventAt,
            'author_id' => (int) ($_SESSION['user_id'] ?? 0) ?: null,
            'author_role' => $authorRole,
        ]);
        // « dernière activité » : sert au tri des listes (étudiant et administration)
        $this->db->prepare('UPDATE applications SET updated_at = NOW() WHERE id = :id')->execute(['id' => $applicationId]);
    }

    /** Répartition des candidatures par statut : ['total' => n, 'by_status' => [statut => n]]. */
    private function applicationStats(int $userId = 0): array
    {
        $stmt = $this->db->prepare(
            'SELECT status, COUNT(*) AS total FROM applications' . ($userId > 0 ? ' WHERE user_id = :user_id' : '') . ' GROUP BY status'
        );
        $stmt->execute($userId > 0 ? ['user_id' => $userId] : []);
        $byStatus = array_fill_keys(ApplicationStatus::ALL, 0);
        foreach ($stmt->fetchAll() as $row) {
            $byStatus[(string) $row['status']] = (int) $row['total'];
        }

        $total = array_sum($byStatus);
        $answerable = $total - $byStatus[ApplicationStatus::WITHDRAWN];
        $answered = $answerable - $byStatus[ApplicationStatus::SENT];

        return [
            'total' => $total,
            'by_status' => $byStatus,
            'open' => $byStatus[ApplicationStatus::SENT] + $byStatus[ApplicationStatus::REVIEW] + $byStatus[ApplicationStatus::INTERVIEW],
            // Part des candidatures (hors retirées) qui ont reçu une réponse de l'administration.
            'response_rate' => $answerable > 0 ? (int) round($answered / $answerable * 100) : 0,
        ];
    }

    /** Entretiens à venir (rappels) des candidatures encore ouvertes ou acceptées. */
    private function fetchUpcomingInterviews(int $userId = 0, int $limit = 5): array
    {
        $stmt = $this->db->prepare(
            "SELECT ev.title, ev.details, ev.event_at, a.id AS application_id, o.title AS offer_title, o.company, u.username
             FROM application_events ev
             INNER JOIN applications a ON a.id = ev.application_id
             INNER JOIN offers o ON o.id = a.offer_id
             INNER JOIN users u ON u.id = a.user_id
             WHERE ev.kind = 'interview' AND ev.event_at >= NOW()
               AND a.status NOT IN ('Retirée','Refusée')"
            . ($userId > 0 ? ' AND a.user_id = :user_id' : '')
            . ' ORDER BY ev.event_at ASC LIMIT ' . max(1, $limit)
        );
        $stmt->execute($userId > 0 ? ['user_id' => $userId] : []);

        return $stmt->fetchAll();
    }

    /** @return array<int, array{id:int,status:string}> offer_id => candidature de l'étudiant. */
    private function fetchApplicationsByOffer(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        $stmt = $this->db->prepare('SELECT id, offer_id, status FROM applications WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['offer_id']] = ['id' => (int) $row['id'], 'status' => (string) $row['status']];
        }

        return $map;
    }

    // ------------------------------------------------------------------
    // Validation des saisies (la validation JavaScript n'est qu'une aide)
    // ------------------------------------------------------------------

    private function validateCoverLetter(string $text): ?string
    {
        $length = mb_strlen($text);
        if ($length < ApplicationStatus::COVER_MIN) {
            return 'La lettre de motivation doit contenir au moins ' . ApplicationStatus::COVER_MIN . ' caractères.';
        }
        if ($length > ApplicationStatus::COVER_MAX) {
            return 'La lettre de motivation ne doit pas dépasser ' . ApplicationStatus::COVER_MAX . ' caractères.';
        }

        return null;
    }

    /** Valide un texte libre (note, détails) : longueur maximale uniquement. */
    private function validateFreeText(string $text, string $label, int $max = ApplicationStatus::TEXT_MAX): ?string
    {
        return mb_strlen($text) > $max ? $label . ' : ' . $max . ' caractères maximum.' : null;
    }

    /**
     * Valide la date d'un entretien saisie par un <input type="datetime-local">.
     *
     * @return array{0: ?string, 1: ?string} [date SQL 'Y-m-d H:i:s' ou null, message d'erreur ou null]
     */
    private function parseInterviewDate(string $value): array
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', trim($value));
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return [null, 'Indiquez une date et une heure d’entretien valides.'];
        }
        $now = new \DateTimeImmutable('now');
        if ($date > $now->modify('+2 years') || $date < $now->modify('-1 year')) {
            return [null, 'La date de l’entretien doit être comprise entre l’an dernier et dans deux ans.'];
        }

        return [$date->format('Y-m-d H:i:s'), null];
    }

    // ------------------------------------------------------------------
    // CV : stockage hors dossier public + téléchargement contrôlé
    // ------------------------------------------------------------------

    private function cvDirectory(): string
    {
        return dirname(__DIR__, 2) . '/storage/applications';
    }

    /** Vérifie le CV téléversé (PDF, 2 Mo max). Retourne un message d'erreur ou null (aucun fichier = valide). */
    private function validateCvUpload(): ?string
    {
        $file = $_FILES['cv'] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $error = (int) ($file['error'] ?? UPLOAD_ERR_OK);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return 'Le CV doit faire 2 Mo maximum.';
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            return 'Le téléversement du CV a échoué. Réessayez.';
        }
        if ((int) ($file['size'] ?? 0) > ApplicationStatus::CV_MAX_BYTES) {
            return 'Le CV doit faire 2 Mo maximum.';
        }
        $tmp = (string) $file['tmp_name'];
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $handle = fopen($tmp, 'rb');
        $magic = $handle !== false ? (string) fread($handle, 5) : '';
        if ($handle !== false) {
            fclose($handle);
        }
        if ($mime !== 'application/pdf' || $magic !== '%PDF-') {
            return 'Le CV doit être un fichier PDF.';
        }

        return null;
    }

    /** Enregistre le CV validé. Retourne [nom stocké, nom d'origine] ou null s'il n'y a pas de fichier. */
    private function storeCvUpload(): ?array
    {
        $file = $_FILES['cv'] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $directory = $this->cvDirectory();
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        $guard = $directory . '/.htaccess'; // bloque l'accès direct par URL sous Apache : seul le contrôleur sert les CV
        if (!is_file($guard)) {
            file_put_contents($guard, "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        }
        $stored = 'cv-' . bin2hex(random_bytes(16)) . '.pdf';
        if (!move_uploaded_file((string) $file['tmp_name'], $directory . '/' . $stored)) {
            return null;
        }
        $original = preg_replace('/[^\p{L}\p{N}._ -]+/u', '_', basename((string) ($file['name'] ?? 'cv.pdf'))) ?? 'cv.pdf';
        $original = mb_substr(trim($original), 0, 150);
        if (!str_ends_with(mb_strtolower($original), '.pdf')) {
            $original .= '.pdf';
        }

        return [$stored, $original];
    }

    private function deleteCvFile(string $stored): void
    {
        if (preg_match('/^cv-[a-f0-9]{32}\.pdf$/', $stored) !== 1) {
            return;
        }
        $path = $this->cvDirectory() . '/' . $stored;
        if (is_file($path)) {
            unlink($path);
        }
    }

    /** Envoie le CV en téléchargement (l'appelant a déjà contrôlé les droits d'accès). */
    private function streamCv(ApplicationModel $application): never
    {
        $stored = $application->getCvFile();
        $path = $this->cvDirectory() . '/' . $stored;
        if (preg_match('/^cv-[a-f0-9]{32}\.pdf$/', $stored) !== 1 || !is_file($path)) {
            http_response_code(404);
            echo 'CV introuvable.';
            exit;
        }
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $application->getCvOriginalName()) ?: 'cv.pdf';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . (string) filesize($path));
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }
}
