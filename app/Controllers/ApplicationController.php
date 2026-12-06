<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

use CareerPulse\ApplicationStatus;

/**
 * Candidatures et suivi de carrière côté étudiant (frontoffice).
 * Toutes les écritures sont en POST + CSRF ; une candidature n'est jamais lisible par un autre étudiant.
 */
final class ApplicationController extends DatabaseController
{
    use ApplicationQueries;

    /** Mes candidatures : tableau de bord de suivi, statistiques et rappels d'entretien. */
    public function index(): void
    {
        $userId = $this->requireStudent();
        $statusFilter = (string) ($_GET['status'] ?? '');
        if (!ApplicationStatus::isValid($statusFilter)) {
            $statusFilter = '';
        }

        $this->render('front', 'applications', 'Mes candidatures', 'applications', [
            'applications' => $this->fetchApplications(['user_id' => $userId, 'status' => $statusFilter]),
            'stats' => $this->applicationStats($userId),
            'upcoming' => $this->fetchUpcomingInterviews($userId, 5),
            'statusFilter' => $statusFilter,
        ]);
    }

    /** Détail d'une candidature : lettre, CV, chronologie, ajout de notes et d'entretiens. */
    public function show(): void
    {
        $userId = $this->requireStudent();
        $application = $this->findApplication((int) ($_GET['id'] ?? 0), $userId);
        if ($application === null) {
            $this->notFound();
            return;
        }

        $this->render('front', 'application-show', 'Suivi de candidature', 'applications', [
            'application' => $application,
            'events' => $this->fetchApplicationEvents($application->getId()),
        ]);
    }

    /** Dépôt d'une candidature depuis la fiche d'une offre. */
    public function apply(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect_to('offers');
        }
        $offerId = max(0, (int) ($_POST['offer_id'] ?? 0));
        $back = static fn () => redirect_to('offers', $offerId > 0 ? ['id' => $offerId] : []);
        if (!$this->postIsValid()) {
            $back();
        }
        $userId = $this->requireStudent();

        $stmt = $this->db->prepare(
            "SELECT o.id FROM offers o INNER JOIN offer_types ot ON ot.id = o.type_id
             WHERE o.id = :id AND o.status = 'Publiée' AND ot.status = 'active' AND (o.deadline IS NULL OR o.deadline >= CURDATE())"
        );
        $stmt->execute(['id' => $offerId]);
        if ($stmt->fetchColumn() === false) {
            flash('error', 'Cette offre n’accepte plus de candidatures.');
            redirect_to('offers');
        }

        $letter = trim(str_replace("\r\n", "\n", (string) ($_POST['cover_letter'] ?? '')));
        $error = $this->validateCoverLetter($letter) ?? $this->validateCvUpload();
        if ($error === null && empty($_POST['share_consent'])) {
            $error = 'Vous devez accepter la transmission de votre candidature à l’employeur.';
        }
        if ($error !== null) {
            remember_input(['cover_letter' => $letter]);
            flash('error', $error);
            $back();
        }

        $cv = $this->storeCvUpload();
        try {
            $this->db->beginTransaction();
            $insert = $this->db->prepare(
                'INSERT INTO applications (user_id, offer_id, cover_letter, cv_file, cv_original_name)
                 VALUES (:user_id, :offer_id, :cover_letter, :cv_file, :cv_original_name)'
            );
            $insert->execute([
                'user_id' => $userId,
                'offer_id' => $offerId,
                'cover_letter' => $letter,
                'cv_file' => $cv[0] ?? null,
                'cv_original_name' => $cv[1] ?? null,
            ]);
            $applicationId = (int) $this->db->lastInsertId();
            $this->addApplicationEvent($applicationId, 'status', 'Candidature envoyée', null, null, 'user');
            $this->db->commit();
        } catch (\PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($cv !== null) {
                $this->deleteCvFile($cv[0]);
            }
            if ($exception->getCode() === '23000') { // clé UNIQUE : déjà candidat à cette offre
                flash('error', 'Vous avez déjà postulé à cette offre.');
                $back();
            }
            throw $exception;
        }

        flash('success', 'Votre candidature a été envoyée. Suivez son évolution depuis cette page.');
        redirect_to('applications/show', ['id' => $applicationId]);
    }

    /** L'étudiant retire sa candidature (définitif). */
    public function withdraw(): void
    {
        $application = $this->ownedApplicationForWrite();
        if (!ApplicationStatus::canWithdraw($application->getStatus())) {
            flash('error', 'Cette candidature ne peut plus être retirée.');
            redirect_to('applications/show', ['id' => $application->getId()]);
        }

        $this->db->beginTransaction();
        $update = $this->db->prepare('UPDATE applications SET status = :new WHERE id = :id AND status = :old');
        $update->execute(['new' => ApplicationStatus::WITHDRAWN, 'id' => $application->getId(), 'old' => $application->getStatus()]);
        if ($update->rowCount() === 1) {
            $this->addApplicationEvent($application->getId(), 'status', 'Candidature retirée', 'Retrait demandé par l’étudiant.', null, 'user');
        }
        $this->db->commit();

        flash('success', 'Votre candidature a été retirée.');
        redirect_to('applications/show', ['id' => $application->getId()]);
    }

    /** Ajoute une note personnelle ou un entretien (rappel) à la chronologie. */
    public function event(): void
    {
        $application = $this->ownedApplicationForWrite();
        $target = ['id' => $application->getId()];
        $kind = (string) ($_POST['kind'] ?? '');

        if ($kind === 'note') {
            $details = trim((string) ($_POST['details'] ?? ''));
            $error = $details === '' ? 'Écrivez le contenu de la note.' : $this->validateFreeText($details, 'La note');
            if ($error === null) {
                $this->addApplicationEvent($application->getId(), 'note', 'Note personnelle', $details, null, 'user');
                flash('success', 'Note ajoutée à votre suivi.');
            }
        } elseif ($kind === 'interview') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $details = trim((string) ($_POST['details'] ?? ''));
            [$eventAt, $dateError] = $this->parseInterviewDate((string) ($_POST['event_at'] ?? ''));
            $error = $title === '' ? 'Donnez un intitulé à l’entretien.' : null;
            $error ??= mb_strlen($title) > 160 ? 'Intitulé : 160 caractères maximum.' : null;
            $error ??= $dateError ?? $this->validateFreeText($details, 'Les détails');
            if ($error === null) {
                $this->addApplicationEvent($application->getId(), 'interview', $title, $details, $eventAt, 'user');
                flash('success', 'Entretien ajouté : il apparaîtra dans vos rappels.');
            }
        } else {
            $error = 'Action inconnue.';
        }

        if ($error !== null) {
            flash('error', $error);
        }
        redirect_to('applications/show', $target);
    }

    /** Téléchargement d'un CV : propriétaire de la candidature ou administrateur uniquement. */
    public function cv(): void
    {
        AuthController::requireAuth();
        $isAdmin = AuthController::hasRole('admin');
        $application = $this->findApplication((int) ($_GET['id'] ?? 0), $isAdmin ? 0 : (int) $_SESSION['user_id']);
        if ($application === null || !$application->hasCv()) {
            $this->notFound();
            return;
        }
        $this->streamCv($application);
    }

    /** Réservé aux comptes étudiants connectés (un administrateur n'a pas de candidatures). */
    private function requireStudent(): int
    {
        AuthController::requireAuth();
        if (AuthController::hasRole('admin')) {
            flash('error', 'Les candidatures sont réservées aux comptes étudiants. Consultez-les depuis le back-office.');
            redirect_to('admin/applications');
        }

        return (int) $_SESSION['user_id'];
    }

    /** Contrôles communs aux écritures sur une candidature existante (POST, CSRF, propriétaire, non retirée). */
    private function ownedApplicationForWrite(): \CareerPulse\Models\ApplicationModel
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect_to('applications');
        }
        $id = max(0, (int) ($_POST['application_id'] ?? 0));
        if (!$this->postIsValid()) {
            redirect_to($id > 0 ? 'applications/show' : 'applications', $id > 0 ? ['id' => $id] : []);
        }
        $userId = $this->requireStudent();
        $application = $this->findApplication($id, $userId);
        if ($application === null) {
            flash('error', 'Candidature introuvable.');
            redirect_to('applications');
        }
        if (ApplicationStatus::isLocked($application->getStatus())) {
            flash('error', 'Cette candidature a été retirée : elle n’est plus modifiable.');
            redirect_to('applications/show', ['id' => $id]);
        }

        return $application;
    }
}
