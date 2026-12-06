<?php
declare(strict_types=1);

namespace CareerPulse\Controllers\Admin;

use CareerPulse\Controllers\OfferQueries;

final class OfferController extends AdminController
{
    use OfferQueries;

    private const WORK_MODES = ['Sur site', 'Hybride', 'Télétravail'];
    private const STATUSES = ['Brouillon', 'Publiée', 'Clôturée'];

    public function index(): void
    {
        $this->closeExpiredOffers();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->postIsValid()) {
            $action = (string) ($_POST['action'] ?? '');
            $id = (int) ($_POST['offer_id'] ?? 0);

            if ($action === 'delete') {
                if ($id > 0 && $this->offerHasApplications($id)) {
                    flash('error', 'Cette offre a reçu des candidatures : elle ne peut pas être supprimée. Passez-la au statut « Clôturée ».');
                } elseif ($id > 0) {
                    $offerBeforeDelete = $this->findOffer($id);
                    $stmt = $this->db->prepare('DELETE FROM offers WHERE id = :id');
                    $stmt->execute(['id' => $id]);
                    if ($stmt->rowCount() > 0 && $offerBeforeDelete !== null) {
                        $this->removeUploadedLogo($offerBeforeDelete->getCompanyLogo());
                    }
                    flash($stmt->rowCount() > 0 ? 'success' : 'error', $stmt->rowCount() > 0 ? 'L’offre a été supprimée.' : 'Offre introuvable.');
                } else {
                    flash('error', 'Offre introuvable.');
                }
                redirect_to('admin/offers');
            }

            $payload = [
                'type_id' => (int) ($_POST['type_id'] ?? 0),
                'title' => trim((string) ($_POST['title'] ?? '')),
                'company' => trim((string) ($_POST['company'] ?? '')),
                'location' => trim((string) ($_POST['location'] ?? '')),
                'region' => trim((string) ($_POST['region'] ?? '')),
                'work_mode' => (string) ($_POST['work_mode'] ?? ''),
                'description' => trim((string) ($_POST['description'] ?? '')),
                'requirements' => trim((string) ($_POST['requirements'] ?? '')),
                'deadline' => trim((string) ($_POST['deadline'] ?? '')),
                'status' => (string) ($_POST['status'] ?? 'Brouillon'),
                'is_featured' => isset($_POST['is_featured']) && (string) $_POST['is_featured'] === '1' ? 1 : 0,
            ];

            $existingOffer = $action === 'update' && $id > 0 ? $this->findOffer($id) : null;
            $removeCompanyLogo = $existingOffer !== null
                && isset($_POST['remove_company_logo'])
                && (string) $_POST['remove_company_logo'] === '1';
            $payload['company_logo'] = $existingOffer?->getCompanyLogo() ?? '';
            if ($removeCompanyLogo) {
                $payload['company_logo'] = '';
            }
            $errors = $this->validateOffer($payload);
            if (!in_array($action, ['create', 'update'], true)) {
                $errors[] = 'Action invalide.';
            }
            if ($action === 'update' && ($id <= 0 || $this->findOffer($id) === null)) {
                $errors[] = 'L’offre à modifier est introuvable.';
            }

            if (in_array($action, ['create', 'update'], true) && $this->offerAlreadyExists($payload['title'], $payload['company'], $action === 'update' ? $id : 0)) {
                $errors[] = 'Cette entreprise possède déjà une offre portant ce titre.';
            }
            $logoError = $this->validateLogoUpload();
            if ($logoError !== null) {
                $errors[] = $logoError;
            }

            if ($errors !== []) {
                flash('error', implode(' ', $errors));
                remember_input($payload + ['remove_company_logo' => $removeCompanyLogo ? 1 : 0]);
                redirect_to('admin/offers', $action === 'update' && $id > 0 ? ['edit' => $id] : []);
            }

            // Une date limite vide doit rester NULL en base, sinon MySQL peut la convertir en 0000-00-00.
            if ($payload['deadline'] === '') {
                $payload['deadline'] = null;
            }

            $newLogoPath = $this->storeUploadedLogo();
            if ($newLogoPath !== null) {
                $payload['company_logo'] = $newLogoPath;
            }

            if ($action === 'update') {
                $stmt = $this->db->prepare(
                    'UPDATE offers SET type_id = :type_id, title = :title, company = :company,
                     company_logo = :company_logo, location = :location, region = :region, work_mode = :work_mode, description = :description,
                     requirements = :requirements, deadline = :deadline, status = :status, is_featured = :is_featured WHERE id = :id'
                );
                $stmt->execute($payload + ['id' => $id]);
                if (($newLogoPath !== null || $removeCompanyLogo) && $existingOffer !== null) {
                    $this->removeUploadedLogo($existingOffer->getCompanyLogo());
                }
                flash('success', 'L’offre a été mise à jour.');
            } else {
                $stmt = $this->db->prepare(
                    'INSERT INTO offers (type_id, title, company, company_logo, location, region, work_mode, description, requirements, deadline, status, is_featured)
                     VALUES (:type_id, :title, :company, :company_logo, :location, :region, :work_mode, :description, :requirements, :deadline, :status, :is_featured)'
                );
                $stmt->execute($payload);
                flash('success', 'L’offre a été ajoutée.');
            }
            redirect_to('admin/offers');
        }

        $filters = $this->adminFilters();
        $editId = (int) ($_GET['edit'] ?? 0);
        $this->render('admin', 'offers', 'Gestion des offres', 'admin/offers', [
            'offers' => $this->fetchOffers($filters),
            'offerTypes' => $this->fetchOfferTypes(),
            'offerRegions' => $this->fetchOfferRegions(),
            'filters' => $filters,
            'editingOffer' => $editId > 0 ? $this->findOffer($editId) : null,
        ]);
    }

    /** Validation côté serveur des valeurs saisies, avant toute écriture PDO. */
    private function validateOffer(array $offer): array
    {
        $errors = [];
        if ($offer['title'] === '') {
            $errors[] = 'Le titre de l’offre est obligatoire.';
        } elseif (mb_strlen($offer['title']) > 160) {
            $errors[] = 'Le titre est limité à 160 caractères.';
        }
        if ($offer['company'] === '') {
            $errors[] = 'Le nom de l’entreprise est obligatoire.';
        } elseif (mb_strlen($offer['company']) > 120) {
            $errors[] = 'Le nom de l’entreprise est limité à 120 caractères.';
        }
        if ($offer['location'] === '') {
            $errors[] = 'Le lieu est obligatoire.';
        } elseif (mb_strlen($offer['location']) > 120) {
            $errors[] = 'Le lieu est limité à 120 caractères.';
        }
        if (mb_strlen($offer['region']) > 100) {
            $errors[] = 'La région est limitée à 100 caractères.';
        }
        if (!in_array($offer['work_mode'], self::WORK_MODES, true)) {
            $errors[] = 'Le mode de travail choisi est invalide.';
        }
        if ($offer['description'] === '') {
            $errors[] = 'La description est obligatoire.';
        } elseif (mb_strlen($offer['description']) > 3000) {
            $errors[] = 'La description est limitée à 3 000 caractères.';
        }
        if (mb_strlen($offer['requirements']) > 2000) {
            $errors[] = 'Les compétences requises sont limitées à 2 000 caractères.';
        }
        if (!in_array($offer['status'], self::STATUSES, true)) {
            $errors[] = 'Le statut choisi est invalide.';
        }
        if ($offer['deadline'] !== '') {
            $date = $offer['deadline'];
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
                || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                $errors[] = 'La date limite n’est pas valide.';
            } elseif ($offer['status'] === 'Publiée' && $date < date('Y-m-d')) {
                $errors[] = 'Une offre publiée ne peut pas avoir une date limite déjà passée.';
            }
        }
        $type = $offer['type_id'] > 0 ? $this->findOfferType($offer['type_id'], true) : null;
        if ($type === null) {
            $errors[] = 'Choisissez un type d’offre actif.';
        }

        return $errors;
    }

    private function adminFilters(): array
    {
        $filters = [];
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        $typeId = max(0, (int) ($_GET['type_id'] ?? 0));
        $region = trim((string) ($_GET['region'] ?? ''));
        $workMode = (string) ($_GET['work_mode'] ?? '');
        $status = (string) ($_GET['status'] ?? '');
        $from = trim((string) ($_GET['deadline_from'] ?? ''));
        $to = trim((string) ($_GET['deadline_to'] ?? ''));
        if ($q !== '') { $filters['q'] = $q; }
        if ($typeId > 0 && $this->findOfferType($typeId) !== null) { $filters['type_id'] = $typeId; }
        if ($region === '__empty' || ($region !== '' && mb_strlen($region) <= 100)) { $filters['region'] = $region; }
        if (in_array($workMode, self::WORK_MODES, true)) { $filters['work_mode'] = $workMode; }
        if (in_array($status, self::STATUSES, true)) { $filters['status'] = $status; }
        foreach (['deadline_from' => $from, 'deadline_to' => $to] as $key => $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                $filters[$key] = $date;
            }
        }
        return $filters;
    }

    private function validateLogoUpload(): ?string
    {
        $file = $_FILES['company_logo'] ?? null;
        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { return null; }
        if ((int) ($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) { return 'Le téléversement du logo a échoué.'; }
        if ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) { return 'Le logo doit faire 2 Mo maximum.'; }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) ($file['tmp_name'] ?? ''));
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) { return 'Le logo doit être une image PNG, JPG ou WebP.'; }
        return null;
    }

    private function storeUploadedLogo(): ?string
    {
        $file = $_FILES['company_logo'] ?? null;
        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { return null; }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
        if ($extension === null) { return null; }
        $directory = dirname(__DIR__, 3) . '/app/Views/assets/front/img/companies';
        if (!is_dir($directory)) { mkdir($directory, 0755, true); }
        $filename = 'company-' . bin2hex(random_bytes(12)) . '.' . $extension;
        if (!move_uploaded_file((string) $file['tmp_name'], $directory . '/' . $filename)) { return null; }
        return 'app/Views/assets/front/img/companies/' . $filename;
    }

    private function removeUploadedLogo(string $path): void
    {
        if (preg_match('~^app/Views/assets/front/img/companies/company-[a-f0-9]{24}\.(?:jpg|png|webp)$~', $path) !== 1) { return; }
        $file = dirname(__DIR__, 3) . '/' . $path;
        if (is_file($file)) { unlink($file); }
    }
    private function offerHasApplications(int $offerId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM applications WHERE offer_id = :offer_id LIMIT 1');
        $stmt->execute(['offer_id' => $offerId]);

        return $stmt->fetchColumn() !== false;
    }

    private function offerAlreadyExists(string $title, string $company, int $exceptId): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM offers WHERE title = :title AND company = :company AND id <> :except_id LIMIT 1');
        $stmt->execute(['title' => $title, 'company' => $company, 'except_id' => $exceptId]);

        return $stmt->fetchColumn() !== false;
    }
}
