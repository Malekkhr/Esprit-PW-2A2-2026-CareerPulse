<?php
declare(strict_types=1);

namespace CareerPulse\Controllers\Admin;

use CareerPulse\Controllers\CatalogQueries;

final class CourseController extends AdminController
{
    use CatalogQueries;

    private const ALLOWED_IMAGES = ['course-1.png', 'course-2.png', 'course-3.png'];
    private const ALLOWED_LEVELS = ['Débutant', 'Intermédiaire', 'Avancé'];
    private const ALLOWED_STATUS = ['Publiée', 'Brouillon'];
    /** Durée : nombre + unité (ex : « 4 semaines », « 40 heures », « 2 mois »). */
    private const DURATION_PATTERN = '/^\d{1,3}\s?(heures?|h|jours?|j|semaines?|mois)$/iu';
    private const MAX_DESCRIPTION = 2000;

    public function index(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->postIsValid()) {
            $action = (string) ($_POST['action'] ?? 'create');

            if ($action === 'enrollment_accept' || $action === 'enrollment_refuse') {
                $this->decideEnrollment((int) ($_POST['enrollment_id'] ?? 0), $action === 'enrollment_accept');
                redirect_to('admin/courses');
            }

            if ($action === 'delete') {
                $id = (int) ($_POST['course_id'] ?? 0);
                if ($id > 0) {
                    $this->removeUploadedLogo($this->findCourse($id)?->getLogo() ?? '');
                    $this->deleteCourse($id);
                    flash('success', 'La formation a été supprimée.');
                }
                redirect_to('admin/courses');
            }

            $title = trim((string) ($_POST['title'] ?? ''));
            $categoryId = (int) ($_POST['category_id'] ?? 0);
            $duration = trim((string) ($_POST['duration'] ?? ''));
            $level = (string) ($_POST['level'] ?? 'Débutant');
            $image = (string) ($_POST['image'] ?? 'course-1.png');
            $skills = trim((string) ($_POST['skills'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $status = (string) ($_POST['status'] ?? 'Publiée');
            $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);

            $category = $categoryId > 0 ? $this->findCategory($categoryId) : null;

            $errors = $this->validateCourse($title, $category !== null, $duration, $skills, $description);
            if ($price === false || $price < 0 || $price > 100000) {
                $errors[] = 'Le prix doit être compris entre 0 et 100 000 DT.';
            }
            $logoError = $this->validateLogoUpload();
            if ($logoError !== null) {
                $errors[] = $logoError;
            }
            $existingCourse = $action === 'update' ? $this->findCourse((int) ($_POST['course_id'] ?? 0)) : null;
            $removeLogo = $existingCourse !== null && (string) ($_POST['remove_logo'] ?? '') === '1';
            if ($errors !== []) {
                // On garde la saisie : l'administrateur corrige au lieu de tout retaper.
                flash('error', implode(' ', $errors));
                remember_input([
                    'title' => $title, 'category_id' => $categoryId, 'duration' => $duration, 'level' => $level,
                    'image' => $image, 'skills' => $skills, 'description' => $description, 'status' => $status,
                    'price' => $price === false ? '' : (string) $price,
                ]);
                $editId = (int) ($_POST['course_id'] ?? 0);
                redirect_to('admin/courses', $action === 'update' && $editId > 0 ? ['edit' => $editId] : []);
            }

            $payload = [
                'category_id' => $category->getId(),
                'title' => $title,
                'category' => $category->getName(),
                'duration' => $duration,
                'level' => in_array($level, self::ALLOWED_LEVELS, true) ? $level : 'Débutant',
                'image' => in_array($image, self::ALLOWED_IMAGES, true) ? $image : 'course-1.png',
                'skills' => $skills,
                'description' => $description,
                'status' => in_array($status, self::ALLOWED_STATUS, true) ? $status : 'Publiée',
                'price' => (float) $price,
                'logo' => $removeLogo ? '' : ($existingCourse?->getLogo() ?? ''),
            ];
            $newLogo = $this->storeUploadedLogo();
            if ($newLogo !== null) {
                $payload['logo'] = $newLogo;
            }
            if (($newLogo !== null || $removeLogo) && $existingCourse !== null) {
                $this->removeUploadedLogo($existingCourse->getLogo());
            }

            if ($action === 'update') {
                $id = (int) ($_POST['course_id'] ?? 0);
                if ($id > 0 && $this->findCourse($id) !== null) {
                    $this->updateCourse($id, $payload);
                    flash('success', 'La formation a été mise à jour.');
                }
            } else {
                $this->createCourse($payload);
                flash('success', 'La nouvelle formation a été ajoutée au catalogue.');
            }
            redirect_to('admin/courses');
        }

        $editId = (int) ($_GET['edit'] ?? 0);

        $this->render('admin', 'courses', 'Gestion des formations', 'admin/courses', [
            'courses' => $this->fetchCourses(),
            'categories' => $this->fetchCategories(),
            'editingCourse' => $editId > 0 ? $this->findCourse($editId) : null,
            'pendingEnrollments' => $this->fetchPendingEnrollments(),
        ]);
    }

    /**
     * Demandes d'inscription en attente (les plus anciennes d'abord), avec l'étudiant et la formation.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchPendingEnrollments(): array
    {
        $sql = "SELECT ce.id, ce.enrolled_at, u.username, u.email, u.level AS user_level,
                       co.id AS course_id, co.title AS course_title, co.level AS course_level
                FROM course_enrollments ce
                INNER JOIN users u ON u.id = ce.user_id
                INNER JOIN courses co ON co.id = ce.course_id
                WHERE ce.status = 'pending'
                ORDER BY ce.enrolled_at ASC, ce.id ASC";

        return $this->db->query($sql)->fetchAll();
    }

    /** Accepte ou refuse une demande encore « en attente » (une décision déjà prise n'est pas écrasée). */
    private function decideEnrollment(int $enrollmentId, bool $accept): void
    {
        if ($enrollmentId <= 0) {
            return;
        }

        $info = $this->db->prepare(
            'SELECT u.username, co.title
             FROM course_enrollments ce
             INNER JOIN users u ON u.id = ce.user_id
             INNER JOIN courses co ON co.id = ce.course_id
             WHERE ce.id = :id'
        );
        $info->execute(['id' => $enrollmentId]);
        $row = $info->fetch();

        $update = $this->db->prepare(
            "UPDATE course_enrollments SET status = :status, decided_at = NOW() WHERE id = :id AND status = 'pending'"
        );
        $update->execute(['status' => $accept ? 'accepted' : 'refused', 'id' => $enrollmentId]);

        if (!$row || $update->rowCount() === 0) {
            flash('error', 'Cette demande a déjà été traitée ou n’existe plus.');
            return;
        }

        flash('success', 'Inscription de « ' . $row['username'] . ' » à « ' . $row['title'] . ' » ' . ($accept ? 'acceptée.' : 'refusée.'));
    }

    /**
     * Validation serveur d'une formation (même règles que le JavaScript de admin-formations.js).
     *
     * @return string[]
     */
    private function validateCourse(string $title, bool $categoryExists, string $duration, string $skills, string $description): array
    {
        $errors = [];
        if ($title === '') {
            $errors[] = 'Le titre est obligatoire.';
        } elseif (mb_strlen($title) > 200) {
            $errors[] = 'Le titre ne doit pas dépasser 200 caractères.';
        }
        if (!$categoryExists) {
            $errors[] = 'Choisissez une catégorie valide.';
        }
        if ($duration === '') {
            $errors[] = 'La durée est obligatoire.';
        } elseif (mb_strlen($duration) > 60 || !preg_match(self::DURATION_PATTERN, $duration)) {
            $errors[] = 'Durée invalide : indiquez un nombre et une unité (ex : 4 semaines, 40 heures, 2 mois).';
        }
        if (mb_strlen($skills) > 255) {
            $errors[] = 'Les compétences ne doivent pas dépasser 255 caractères.';
        }
        if (mb_strlen($description) > self::MAX_DESCRIPTION) {
            $errors[] = 'La description ne doit pas dépasser ' . self::MAX_DESCRIPTION . ' caractères.';
        }

        return $errors;
    }

    private function createCourse(array $d): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO courses (category_id, title, category, duration, level, image, logo, skills, description, status, price)
             VALUES (:category_id, :title, :category, :duration, :level, :image, :logo, :skills, :description, :status, :price)'
        );
        $stmt->execute($d);
    }

    private function updateCourse(int $id, array $d): void
    {
        $stmt = $this->db->prepare(
            'UPDATE courses
             SET category_id = :category_id, title = :title, category = :category, duration = :duration,
                 level = :level, image = :image, logo = :logo, skills = :skills, description = :description, status = :status, price = :price
             WHERE id = :id'
        );
        $stmt->execute($d + ['id' => $id]);
    }

    private function validateLogoUpload(): ?string
    {
        $file = $_FILES['logo'] ?? null;
        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { return null; }
        if ((int) $file['error'] !== UPLOAD_ERR_OK) { return 'Le téléversement du logo a échoué.'; }
        if ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) { return 'Le logo doit faire 2 Mo maximum.'; }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) ($file['tmp_name'] ?? ''));
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) { return 'Le logo doit être une image PNG, JPG ou WebP.'; }
        return null;
    }

    private function storeUploadedLogo(): ?string
    {
        $file = $_FILES['logo'] ?? null;
        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) { return null; }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
        if ($extension === null) { return null; }
        $directory = dirname(__DIR__, 3) . '/app/Views/assets/front/img/courses';
        if (!is_dir($directory)) { mkdir($directory, 0755, true); }
        $filename = 'course-' . bin2hex(random_bytes(12)) . '.' . $extension;
        if (!move_uploaded_file((string) $file['tmp_name'], $directory . '/' . $filename)) { return null; }
        return 'app/Views/assets/front/img/courses/' . $filename;
    }

    private function removeUploadedLogo(string $path): void
    {
        if (preg_match('~^app/Views/assets/front/img/courses/course-[a-f0-9]{24}\.(?:jpg|png|webp)$~', $path) !== 1) { return; }
        $file = dirname(__DIR__, 3) . '/' . $path;
        if (is_file($file)) { unlink($file); }
    }

    private function deleteCourse(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM courses WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
