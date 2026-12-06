<?php
declare(strict_types=1);

namespace CareerPulse\Controllers\Admin;

use CareerPulse\ApplicationStatus;
use CareerPulse\Controllers\ApplicationQueries;
use CareerPulse\Models\ApplicationModel;

/**
 * Backoffice : traitement des candidatures (statuts, entretiens, commentaires).
 * Rôle « admin » contrôlé en base à chaque requête (AdminController) ; écritures en POST + CSRF.
 */
final class ApplicationController extends AdminController
{
    use ApplicationQueries;

    public function index(): void
    {
        $search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        $statusFilter = (string) ($_GET['status'] ?? '');
        if (!ApplicationStatus::isValid($statusFilter)) {
            $statusFilter = '';
        }

        $this->render('admin', 'applications', 'Candidatures', 'admin/applications', [
            'applications' => $this->fetchApplications(['q' => $search, 'status' => $statusFilter]),
            'stats' => $this->applicationStats(),
            'upcoming' => $this->fetchUpcomingInterviews(0, 6),
            'search' => $search,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function show(): void
    {
        $application = $this->findApplication((int) ($_GET['id'] ?? 0));
        if ($application === null) {
            flash('error', 'Candidature introuvable.');
            redirect_to('admin/applications');
        }

        $this->render('admin', 'application-show', 'Candidature n° ' . $application->getId(), 'admin/applications', [
            'application' => $application,
            'events' => $this->fetchApplicationEvents($application->getId()),
        ]);
    }

    /** Change le statut (journalisé dans la chronologie, commentaire facultatif visible de l'étudiant). */
    public function status(): void
    {
        $application = $this->applicationForWrite();
        $newStatus = (string) ($_POST['status'] ?? '');
        $comment = trim((string) ($_POST['comment'] ?? ''));

        if (!in_array($newStatus, ApplicationStatus::ADMIN_ASSIGNABLE, true)) {
            $error = 'Statut non autorisé.';
        } elseif ($newStatus === $application->getStatus()) {
            $error = 'La candidature a déjà ce statut.';
        } else {
            $error = $this->validateFreeText($comment, 'Le commentaire', 500);
        }

        if ($error !== null) {
            flash('error', $error);
        } else {
            $this->db->beginTransaction();
            $update = $this->db->prepare('UPDATE applications SET status = :new WHERE id = :id AND status = :old');
            $update->execute(['new' => $newStatus, 'id' => $application->getId(), 'old' => $application->getStatus()]);
            if ($update->rowCount() === 1) {
                $this->addApplicationEvent($application->getId(), 'status', 'Statut : ' . $newStatus, $comment, null, 'admin');
            }
            $this->db->commit();
            flash('success', 'Statut mis à jour : ' . $newStatus . '.');
        }
        redirect_to('admin/applications/show', ['id' => $application->getId()]);
    }

    /** Planifie un entretien (rappel visible de l'étudiant) ou ajoute un commentaire de l'équipe. */
    public function event(): void
    {
        $application = $this->applicationForWrite();
        $kind = (string) ($_POST['kind'] ?? '');
        $details = trim((string) ($_POST['details'] ?? ''));
        $error = null;

        if ($kind === 'note') {
            $error = $details === '' ? 'Écrivez le contenu du commentaire.' : $this->validateFreeText($details, 'Le commentaire');
            if ($error === null) {
                $this->addApplicationEvent($application->getId(), 'note', 'Commentaire de l’équipe', $details, null, 'admin');
                flash('success', 'Commentaire ajouté : l’étudiant le voit dans son suivi.');
            }
        } elseif ($kind === 'interview') {
            $title = trim((string) ($_POST['title'] ?? ''));
            [$eventAt, $dateError] = $this->parseInterviewDate((string) ($_POST['event_at'] ?? ''));
            $error = $title === '' ? 'Donnez un intitulé à l’entretien.' : null;
            $error ??= mb_strlen($title) > 160 ? 'Intitulé : 160 caractères maximum.' : null;
            $error ??= $dateError ?? $this->validateFreeText($details, 'Les détails');
            if ($error === null) {
                $this->db->beginTransaction();
                $this->addApplicationEvent($application->getId(), 'interview', $title, $details, $eventAt, 'admin');
                if (in_array($application->getStatus(), [ApplicationStatus::SENT, ApplicationStatus::REVIEW], true)) {
                    $this->db->prepare('UPDATE applications SET status = :new WHERE id = :id')
                        ->execute(['new' => ApplicationStatus::INTERVIEW, 'id' => $application->getId()]);
                    $this->addApplicationEvent($application->getId(), 'status', 'Statut : ' . ApplicationStatus::INTERVIEW, 'Passage automatique à la planification d’un entretien.', null, 'admin');
                }
                $this->db->commit();
                flash('success', 'Entretien planifié : l’étudiant le voit dans ses rappels.');
            }
        } else {
            $error = 'Action inconnue.';
        }

        if ($error !== null) {
            flash('error', $error);
        }
        redirect_to('admin/applications/show', ['id' => $application->getId()]);
    }

    /** Suppression définitive (candidature, chronologie en cascade, fichier CV). */
    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect_to('admin/applications');
        }
        if (!$this->postIsValid()) {
            redirect_to('admin/applications');
        }
        $application = $this->findApplication((int) ($_POST['application_id'] ?? 0));
        if ($application === null) {
            flash('error', 'Candidature introuvable.');
            redirect_to('admin/applications');
        }

        $stmt = $this->db->prepare('DELETE FROM applications WHERE id = :id');
        $stmt->execute(['id' => $application->getId()]);
        if ($stmt->rowCount() > 0 && $application->hasCv()) {
            $this->deleteCvFile($application->getCvFile());
        }
        flash('success', 'La candidature a été supprimée.');
        redirect_to('admin/applications');
    }

    /** Contrôles communs aux écritures : POST, CSRF, candidature existante et non retirée. */
    private function applicationForWrite(): ApplicationModel
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect_to('admin/applications');
        }
        $id = max(0, (int) ($_POST['application_id'] ?? 0));
        if (!$this->postIsValid()) {
            redirect_to($id > 0 ? 'admin/applications/show' : 'admin/applications', $id > 0 ? ['id' => $id] : []);
        }
        $application = $this->findApplication($id);
        if ($application === null) {
            flash('error', 'Candidature introuvable.');
            redirect_to('admin/applications');
        }
        if (ApplicationStatus::isLocked($application->getStatus())) {
            flash('error', 'Cette candidature a été retirée par l’étudiant : elle n’est plus modifiable.');
            redirect_to('admin/applications/show', ['id' => $id]);
        }

        return $application;
    }
}
