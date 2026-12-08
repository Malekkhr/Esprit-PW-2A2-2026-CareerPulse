<?php
declare(strict_types=1);

namespace CareerPulse\Controllers\Admin;

use PDOException;

/** Gestion administrative des campagnes promotionnelles CareerPulse. */
final class PromotionController extends AdminController
{
    public function index(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->postIsValid()) redirect_to('admin/promotions');
            $action = (string) ($_POST['action'] ?? 'create');
            $id = (int) ($_POST['promotion_id'] ?? 0);

            if ($action === 'delete') {
                $stmt = $this->db->prepare('DELETE FROM promotions WHERE id = :id');
                $stmt->execute(['id' => $id]);
                flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'La promotion a été supprimée.' : 'Promotion introuvable.');
                redirect_to('admin/promotions');
            }

            $data = [
                'name' => trim((string) ($_POST['name'] ?? '')),
                'description' => trim((string) ($_POST['description'] ?? '')),
                'promo_code' => strtoupper(trim((string) ($_POST['promo_code'] ?? ''))),
                'discount_percent' => filter_var($_POST['discount_percent'] ?? null, FILTER_VALIDATE_INT),
                'start_date' => trim((string) ($_POST['start_date'] ?? '')),
                'end_date' => trim((string) ($_POST['end_date'] ?? '')),
                'status' => (string) ($_POST['status'] ?? 'active'),
            ];
            $errors = [];
            if ($data['name'] === '' || mb_strlen($data['name']) > 120) $errors[] = 'Le nom est obligatoire (120 caractères maximum).';
            if (mb_strlen($data['description']) > 1000) $errors[] = 'La description est limitée à 1 000 caractères.';
            if ($data['promo_code'] === '' || !preg_match('/^[A-Z0-9_-]{3,30}$/', $data['promo_code'])) $errors[] = 'Le code promo doit contenir 3 à 30 caractères (lettres, chiffres, tiret ou underscore).';
            if ($data['discount_percent'] === false || $data['discount_percent'] < 1 || $data['discount_percent'] > 90) $errors[] = 'La réduction doit être comprise entre 1 et 90 %.';
            foreach (['start_date', 'end_date'] as $field) {
                $date = $data[$field];
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) $errors[] = 'Les dates de la promotion sont obligatoires et doivent être valides.';
            }
            if (!$errors && $data['end_date'] < $data['start_date']) $errors[] = 'La date de fin doit être postérieure ou égale à la date de début.';
            if (!in_array($data['status'], ['active', 'inactive'], true)) $errors[] = 'Le statut sélectionné est invalide.';
            if (!in_array($action, ['create', 'update'], true)) $errors[] = 'Action invalide.';
            if ($action === 'update' && ($id <= 0 || !$this->findPromotion($id))) $errors[] = 'La promotion à modifier est introuvable.';

            if ($errors) {
                flash('error', implode(' ', $errors));
                remember_input($data);
                redirect_to('admin/promotions', $action === 'update' && $id > 0 ? ['edit' => $id] : []);
            }

            try {
                if ($action === 'update') {
                    $sql = 'UPDATE promotions SET name=:name, description=:description, promo_code=:promo_code, discount_percent=:discount_percent, start_date=:start_date, end_date=:end_date, status=:status WHERE id=:id';
                    $data['id'] = $id;
                    $message = 'Promotion mise à jour avec succès.';
                } else {
                    $sql = 'INSERT INTO promotions (name, description, promo_code, discount_percent, start_date, end_date, status) VALUES (:name, :description, :promo_code, :discount_percent, :start_date, :end_date, :status)';
                    $message = 'Promotion créée avec succès.';
                }
                $stmt = $this->db->prepare($sql);
                $stmt->execute($data);
                flash('success', $message);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    flash('error', 'Ce code promo existe déjà. Choisissez un autre code.');
                    remember_input($data);
                    redirect_to('admin/promotions', $action === 'update' && $id > 0 ? ['edit' => $id] : []);
                }
                throw $e;
            }
            redirect_to('admin/promotions');
        }

        $stmt = $this->db->query('SELECT * FROM promotions ORDER BY created_at DESC, id DESC');
        $this->render('admin', 'promotions', 'Gestion des promotions', 'admin/promotions', [
            'promotions' => $stmt->fetchAll(),
            'editingPromotion' => isset($_GET['edit']) ? $this->findPromotion((int) $_GET['edit']) : null,
        ]);
    }

    private function findPromotion(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM promotions WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
