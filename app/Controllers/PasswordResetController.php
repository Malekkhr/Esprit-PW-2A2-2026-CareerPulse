<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

use CareerPulse\Database;
use PDO;
use Throwable;

/** Parcours public de demande et de réinitialisation du mot de passe. */
final class PasswordResetController extends Controller
{
    private const TOKEN_LIFETIME_SECONDS = 3600;

    public function forgot(): void
    {
        if (!empty($_SESSION['user_id'])) {
            redirect_to('profile');
        }

        $errors = [];
        $old = ['email' => ''];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['email'] = strtolower(trim((string) ($_POST['email'] ?? '')));
            if ($this->postIsValid()) {
                if ($old['email'] === '' || strlen($old['email']) > 190 || filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false) {
                    $errors[] = 'Veuillez saisir une adresse e-mail valide.';
                } else {
                    $this->sendResetLink($old['email']);
                    // La réponse reste identique pour ne pas révéler les comptes existants.
                    flash('success', 'Si cette adresse correspond à un compte actif, un lien de réinitialisation vient d’être envoyé. Il est valable pendant 60 minutes.');
                    redirect_to('forgot-password');
                }
            }
        }

        $this->render('front', 'forgot-password', 'Mot de passe oublié', 'login', [
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    private function sendResetLink(string $email): void
    {
        $pdo = Database::connection();
        $pdo->exec('DELETE FROM password_resets WHERE expires_at <= UTC_TIMESTAMP()');

        $find = $pdo->prepare("SELECT id FROM users WHERE email = :email AND status = 'active' LIMIT 1");
        $find->execute(['email' => $email]);
        $user = $find->fetch();
        if (!$user) {
            return;
        }

        $recent = $pdo->prepare(
            'SELECT id FROM password_resets
             WHERE user_id = :user_id AND created_at >= UTC_TIMESTAMP() - INTERVAL 1 MINUTE LIMIT 1'
        );
        $recent->execute(['user_id' => (int) $user['id']]);
        if ($recent->fetch()) {
            return;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + self::TOKEN_LIFETIME_SECONDS);

        $pdo->beginTransaction();
        try {
            // Chaque compte ne conserve qu'un jeton actif ; une nouvelle demande invalide l'ancien.
            $delete = $pdo->prepare('DELETE FROM password_resets WHERE user_id = :user_id');
            $delete->execute(['user_id' => (int) $user['id']]);

            $insert = $pdo->prepare(
                'INSERT INTO password_resets (user_id, token_hash, expires_at, created_at)
                 VALUES (:user_id, :token_hash, :expires_at, UTC_TIMESTAMP())'
            );
            $insert->execute([
                'user_id' => (int) $user['id'],
                'token_hash' => $tokenHash,
                'expires_at' => $expiresAt,
            ]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $mailConfig = require dirname(__DIR__, 2) . '/config/mail.php';
        $baseUrl = rtrim((string) ($mailConfig['base_url'] ?? ''), '?&');
        if (!filter_var($baseUrl, FILTER_VALIDATE_URL) || !in_array(parse_url($baseUrl, PHP_URL_SCHEME), ['http', 'https'], true)) {
            error_log('[CareerPulse] URL publique invalide dans config/mail.php.');
            return;
        }

        $separator = str_contains($baseUrl, '?') ? '&' : '?';
        $resetUrl = $baseUrl . $separator . http_build_query([
            'page' => 'reset-password',
            'token' => $token,
        ]);
        $fromEmail = (string) ($mailConfig['from_email'] ?? '');
        $fromName = trim(str_replace(["\r", "\n", '"'], '', (string) ($mailConfig['from_name'] ?? 'CareerPulse')));
        if ($fromName === '') {
            $fromName = 'CareerPulse';
        }
        if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            error_log('[CareerPulse] Adresse expéditeur invalide dans config/mail.php.');
            return;
        }

        $message = "Bonjour,\r\n\r\n"
            . "Une demande de réinitialisation du mot de passe de votre compte CareerPulse a été reçue.\r\n"
            . "Pour choisir un nouveau mot de passe, ouvrez ce lien dans l’heure :\r\n"
            . $resetUrl . "\r\n\r\n"
            . "Si vous n’avez pas demandé cette réinitialisation, ignorez ce message. Votre mot de passe actuel reste inchangé.\r\n\r\n"
            . "L’équipe CareerPulse";
        $headers = implode("\r\n", [
            'From: "' . $fromName . '" <' . $fromEmail . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ]);

        if (!mail($email, 'CareerPulse - Password reset', $message, $headers)) {
            error_log('[CareerPulse] Échec de l’envoi d’un e-mail de réinitialisation. Vérifiez le transport PHP mail().');
        }
    }

    public function reset(): void
    {
        if (!empty($_SESSION['user_id'])) {
            redirect_to('profile');
        }

        $token = trim((string) ($_POST['token'] ?? $_GET['token'] ?? ''));
        $resetEmail = $this->emailForValidToken($token);
        $canReset = $resetEmail !== null;
        $errors = [];

        if (!$canReset) {
            $errors[] = 'Ce lien est invalide, expiré ou déjà utilisé. Demandez un nouveau lien.';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->postIsValid()) {
            $password = (string) ($_POST['password'] ?? '');
            $confirmation = (string) ($_POST['password_confirm'] ?? '');
            $errors = $this->validatePassword($password, $confirmation);

            if ($errors === []) {
                $email = $this->applyReset($token, $password);
                if ($email === null) {
                    $canReset = false;
                    $resetEmail = null;
                    $errors[] = 'Ce lien est invalide, expiré ou déjà utilisé. Demandez un nouveau lien.';
                } else {
                    $_SESSION['_prefill_login_email'] = $email;
                    flash('success', 'Votre mot de passe a été réinitialisé. Connectez-vous avec votre e-mail et votre nouveau mot de passe.');
                    redirect_to('login');
                }
            }
        }

        $this->render('front', 'reset-password', 'Réinitialiser le mot de passe', 'login', [
            'errors' => $errors,
            'canReset' => $canReset,
            'resetEmail' => $resetEmail ?? '',
            'token' => $token,
        ]);
    }

    private function emailForValidToken(string $token): ?string
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/i', $token)) {
            return null;
        }

        $stmt = Database::connection()->prepare(
            'SELECT u.email
             FROM password_resets AS r
             INNER JOIN users AS u ON u.id = r.user_id
             WHERE r.token_hash = :token_hash AND r.expires_at > UTC_TIMESTAMP()
             LIMIT 1'
        );
        $stmt->execute(['token_hash' => hash('sha256', $token)]);
        $email = $stmt->fetchColumn();

        return $email === false ? null : (string) $email;
    }

    /** @return string[] */
    private function validatePassword(string $password, string $confirmation): array
    {
        $errors = [];
        if (strlen($password) < 8) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif (strlen($password) > 72) {
            $errors[] = 'Le mot de passe ne doit pas dépasser 72 caractères.';
        } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            $errors[] = 'Le mot de passe doit contenir au moins une lettre et un chiffre.';
        }
        if ($password !== $confirmation) {
            $errors[] = 'Les deux mots de passe ne correspondent pas.';
        }

        return $errors;
    }

    private function applyReset(string $token, string $password): ?string
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'SELECT u.id, u.email
                 FROM password_resets AS r
                 INNER JOIN users AS u ON u.id = r.user_id
                 WHERE r.token_hash = :token_hash AND r.expires_at > UTC_TIMESTAMP()
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->execute(['token_hash' => hash('sha256', $token)]);
            $user = $stmt->fetch();
            if (!$user) {
                $pdo->rollBack();
                return null;
            }

            $update = $pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
            $update->execute([
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'id' => (int) $user['id'],
            ]);
            $delete = $pdo->prepare('DELETE FROM password_resets WHERE user_id = :user_id');
            $delete->execute(['user_id' => (int) $user['id']]);
            $pdo->commit();

            return (string) $user['email'];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
