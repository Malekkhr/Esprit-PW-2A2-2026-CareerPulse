<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

use CareerPulse\CourseLevel;
use CareerPulse\ApplicationStatus;
use CareerPulse\Database;
use CareerPulse\Models\UserModel;
use CareerPulse\RewardsCatalog;
use CareerPulse\SmtpMailer;
use PDOException;

/**
 * AuthController : TOUTE la logique d'authentification (workshop Sessions & Sécurité).
 *  - inscription (validation serveur, hachage password_hash, rôle forcé à « user »)
 *  - mot de passe oublié (réinitialisation par e-mail + nouveau mot de passe)
 *  - connexion / déconnexion (password_verify, session_regenerate_id)
 *  - contrôle d'accès : isAuthenticated(), requireAuth(), hasRole(), requireRole()
 *  - protection CSRF des formulaires d'authentification
 *  - espace utilisateur (frontoffice) : dashboard
 */
final class AuthController extends DatabaseController
{
    use UserQueries;
    use ApplicationQueries;
    use CatalogQueries;

    /** Protection anti force brute : 5 échecs => connexion bloquée 5 minutes. */
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 300;
    /** Empreinte bcrypt factice : permet de faire un password_verify() même si l'e-mail n'existe pas (temps de réponse constant). */
    private const DUMMY_HASH = '$2y$10$8Q8RbTz.9OGHlaXJ6FM2KeZSaV4cBIMsGk6HCPcM1ywOaHdpY4aeq';
    private const CONSENT_VERSION = '1.0';

    // ======================================================================
    // ÉTAT DE LA SESSION + CONTRÔLE DES RÔLES (méthodes statiques)
    // ======================================================================
    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function hasRole(string $role): bool
    {
        return self::isAuthenticated() && ($_SESSION['role'] ?? null) === $role;
    }

    /**
     * Redirige vers la connexion (et arrête le script) si personne n'est connecté.
     * Le compte est AUSSI revérifié en base à chaque appel : un compte supprimé ou suspendu
     * perd son accès immédiatement, y compris dans le frontoffice (inscription aux formations, profil...).
     */
    public static function requireAuth(): void
    {
        if (!self::isAuthenticated()) {
            flash('error', 'Connectez-vous pour accéder à cette page.');
            redirect_to('login');
        }

        $stmt = Database::getConnexion()->prepare('SELECT role, status FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => (int) $_SESSION['user_id']]);
        $row = $stmt->fetch();

        if (!$row || $row['status'] !== 'active') {
            self::destroySession();
            session_start();
            flash('error', 'Votre compte n’est plus disponible. Reconnectez-vous.');
            redirect_to('login');
        }

        $_SESSION['role'] = (string) $row['role']; // resynchronise la session avec la base
    }

    /**
     * Bloque l'accès (403) si l'utilisateur n'a pas le rôle exigé.
     * Le rôle est relu en base À CHAQUE appel (via requireAuth) et pas seulement à la connexion :
     * un admin rétrogradé ou un compte suspendu perd son accès immédiatement.
     */
    public static function requireRole(string $role): void
    {
        self::requireAuth();

        if ($_SESSION['role'] !== $role) {
            (new ErrorController())->forbidden();
            exit;
        }
    }

    /**
     * Page d'atterrissage : admin => backoffice ; étudiant qui n'a pas encore passé le quiz de placement => quiz ;
     * sinon => espace étudiant.
     */
    public static function landingAction(): string
    {
        if (($_SESSION['role'] ?? '') === 'admin') {
            return 'admin';
        }

        return self::isAuthenticated() && self::currentUserLevel() === null ? 'quiz' : 'dashboard';
    }

    /** Niveau de l'utilisateur connecté (lu en base), ou null si le quiz n'a pas encore été passé. */
    public static function currentUserLevel(): ?string
    {
        if (!self::isAuthenticated()) {
            return null;
        }

        $stmt = Database::getConnexion()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => (int) $_SESSION['user_id']]);
        $row = $stmt->fetch();
        $level = is_array($row) ? ($row['level'] ?? null) : null;

        return is_string($level) && CourseLevel::isValid($level) ? $level : null;
    }

    // ======================================================================
    // CSRF
    // ======================================================================
    public function getCsrfToken(): string
    {
        return csrf_token();
    }

    // ======================================================================
    // INSCRIPTION
    // ======================================================================
    /** Affiche le formulaire (GET) ou traite l'inscription (POST). */
    public function registerPage(): void
    {
        if (self::isAuthenticated()) {
            redirect_to(self::landingAction());
        }

        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $this->register($_POST);
            $old = [
                'username' => trim((string) ($_POST['username'] ?? '')),
                'email' => trim((string) ($_POST['email'] ?? '')),
                'study' => trim((string) ($_POST['study'] ?? '')),
                'consent' => (string) ($_POST['consent'] ?? ''),
            ];
            if ($errors === []) {
                // Compte tout juste créé : on ouvre la session et on envoie directement l'étudiant au quiz de niveau.
                $created = $this->findUserByEmail(strtolower(trim((string) ($_POST['email'] ?? ''))));
                if ($created !== null && $created->getStatus() === 'active') {
                    $this->openSession($created);
                    flash('success', 'Compte créé avec succès ! Répondez à ce court quiz pour découvrir votre niveau et débloquer vos formations.');
                    redirect_to(self::landingAction());
                }
                flash('success', 'Compte créé avec succès, vous pouvez maintenant vous connecter.');
                redirect_to('login');
            }
        }

        $this->render('front', 'register', 'Inscription', 'register', ['errors' => $errors, 'old' => $old]);
    }

    /** Vérification de disponibilité à la saisie; la validation finale reste faite lors de l'inscription. */
    public function checkRegistrationAvailability(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
            http_response_code(400);
            echo json_encode(['available' => false, 'message' => 'Actualisez la page puis réessayez.']);
            return;
        }

        $field = (string) ($_POST['field'] ?? '');
        $value = trim((string) ($_POST['value'] ?? ''));
        if ($field === 'username' && preg_match('/^[a-zA-Z0-9_\\-]{3,50}$/', $value)) {
            $stmt = $this->db->prepare('SELECT 1 FROM users WHERE username = :value LIMIT 1');
        } elseif ($field === 'email' && filter_var($value, FILTER_VALIDATE_EMAIL) && strlen($value) <= 150) {
            $value = strtolower($value);
            $stmt = $this->db->prepare('SELECT 1 FROM users WHERE email = :value LIMIT 1');
        } else {
            echo json_encode(['available' => false, 'message' => '']);
            return;
        }
        $stmt->execute(['value' => $value]);
        $available = $stmt->fetchColumn() === false;
        echo json_encode(['available' => $available, 'message' => $available ? 'Disponible.' : 'Cette valeur est déjà utilisée.']);
    }

    /** Valide, hache et enregistre. Retourne la liste des erreurs (vide = succès). */
    public function register(array $post): array
    {
        $errors = [];

        if (!verify_csrf((string) ($post['csrf_token'] ?? ''))) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }

        $username = trim((string) ($post['username'] ?? ''));
        $email = strtolower(trim((string) ($post['email'] ?? '')));
        $study = trim((string) ($post['study'] ?? ''));
        $password = (string) ($post['password'] ?? '');
        $passwordConfirm = (string) ($post['password_confirm'] ?? '');

        if (($post['consent'] ?? '') !== '1') {
            $errors[] = 'Veuillez accepter l’utilisation de vos informations pour créer et gérer votre compte.';
        }
        if ($username === '' || $email === '' || $password === '') {
            $errors[] = 'Tous les champs obligatoires doivent être remplis.';
        }
        if ($username !== '' && !preg_match('/^[a-zA-Z0-9_\-]{3,50}$/', $username)) {
            $errors[] = 'Le nom d’utilisateur doit contenir 3 à 50 caractères (lettres, chiffres, _ ou -).';
        }
        if ($email !== '' && (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            $errors[] = 'Adresse e-mail invalide.';
        }
        if (mb_strlen($study) > 160) {
            $errors[] = 'La formation actuelle ne doit pas dépasser 160 caractères.';
        }
        if ($password !== '') {
            if (strlen($password) < 8) {
                $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
            } elseif (strlen($password) > 72) {
                $errors[] = 'Le mot de passe ne doit pas dépasser 72 caractères.';
            } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
                $errors[] = 'Le mot de passe doit contenir au moins une lettre et un chiffre.';
            }
        }
        if ($password !== $passwordConfirm) {
            $errors[] = 'Les deux mots de passe ne correspondent pas.';
        }
        if ($errors !== []) {
            return $errors;
        }

        if ($this->existsByEmailOrUsername($email, $username)) {
            return ['Cet e-mail ou ce nom d’utilisateur est déjà utilisé.'];
        }

        // Hachage sécurisé (bcrypt) : le mot de passe n'est JAMAIS stocké en clair.
        $user = new UserModel();
        $user->setUsername($username);
        $user->setEmail($email);
        $user->setPassword(password_hash($password, PASSWORD_DEFAULT));
        $user->setStudy($study);
        $user->setRole('user'); // rôle forcé : aucune auto-promotion en admin possible

        try {
            $this->insertUser($user, ($post['consent'] ?? '') === '1');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { // contrainte UNIQUE (course de concurrence)
                return ['Cet e-mail ou ce nom d’utilisateur est déjà utilisé.'];
            }
            throw $e;
        }

        return [];
    }

    private function existsByEmailOrUsername(string $email, string $username): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :email OR username = :username LIMIT 1');
        $stmt->execute(['email' => $email, 'username' => $username]);

        return (bool) $stmt->fetch();
    }

    private function insertUser(UserModel $user, bool $consentAccepted): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password, role, study, consent_at, consent_version) VALUES (:username, :email, :password, :role, :study, :consent_at, :consent_version)'
        );
        $stmt->execute([
            'username' => $user->getUsername(),
            'email' => $user->getEmail(),
            'password' => $user->getPassword(),
            'role' => $user->getRole(),
            'study' => $user->getStudy(),
            'consent_at' => $consentAccepted ? date('Y-m-d H:i:s') : null,
            'consent_version' => $consentAccepted ? self::CONSENT_VERSION : null,
        ]);
    }

    // ======================================================================
    // CONNEXION / DÉCONNEXION
    // ======================================================================
    /** Affiche le formulaire (GET) ou vérifie les identifiants (POST). */
    public function loginPage(): void
    {
        if (self::isAuthenticated()) {
            redirect_to(self::landingAction());
        }

        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $this->login($_POST);
            $old = ['email' => trim((string) ($_POST['email'] ?? ''))];
            if ($errors === []) {
                redirect_to(self::landingAction());
            }
        }

        $this->render('front', 'login', 'Connexion', 'login', ['errors' => $errors, 'old' => $old]);
    }

    /** Vérifie les identifiants et ouvre la session. Retourne les erreurs (vide = succès). */
    public function login(array $post): array
    {
        if (!verify_csrf((string) ($post['csrf_token'] ?? ''))) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }

        // Anti force brute : trop d'échecs récents => on refuse même un bon mot de passe pendant quelques minutes.
        $lockedUntil = (int) ($_SESSION['login_locked_until'] ?? 0);
        if ($lockedUntil > time()) {
            $minutes = (int) ceil(($lockedUntil - time()) / 60);
            return ['Trop de tentatives échouées. Réessayez dans ' . $minutes . ' minute(s).'];
        }

        $email = strtolower(trim((string) ($post['email'] ?? '')));
        $password = (string) ($post['password'] ?? '');

        if ($email === '' || $password === '') {
            return ['Veuillez saisir votre e-mail et votre mot de passe.'];
        }
        if (strlen($email) > 150 || strlen($password) > 72) {
            $this->registerFailedLogin();
            return ['E-mail ou mot de passe incorrect.'];
        }

        $user = $this->findUserByEmail($email);

        // Message volontairement générique : on ne révèle jamais si l'e-mail existe.
        // password_verify() est exécuté dans tous les cas pour que le temps de réponse ne trahisse pas l'existence du compte.
        $hash = $user !== null ? $user->getPassword() : self::DUMMY_HASH;
        $passwordOk = password_verify($password, $hash);
        if ($user === null || !$passwordOk) {
            $this->registerFailedLogin();
            return ['E-mail ou mot de passe incorrect.'];
        }
        if ($user->getStatus() !== 'active') {
            return ['Ce compte est suspendu. Contactez un administrateur.'];
        }

        $this->openSession($user);

        return [];
    }

    /** Ouvre la session d'un utilisateur déjà authentifié (connexion, ou connexion automatique après l'inscription). */
    private function openSession(UserModel $user): void
    {
        // Nouvel identifiant de session : protège contre la fixation de session.
        session_regenerate_id(true);
        unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['username'] = $user->getUsername();
        $_SESSION['role'] = $user->getRole(); // recopié depuis la base, jamais choisi par le visiteur
        $_SESSION['last_activity'] = time();
    }

    /** Compte un échec de connexion ; au-delà du seuil, bloque les tentatives pendant LOCKOUT_SECONDS. */
    private function registerFailedLogin(): void
    {
        $attempts = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
        if ($attempts >= self::MAX_LOGIN_ATTEMPTS) {
            $_SESSION['login_locked_until'] = time() + self::LOCKOUT_SECONDS;
            $attempts = 0;
        }
        $_SESSION['login_attempts'] = $attempts;
    }

    // ======================================================================
    // MOT DE PASSE OUBLIÉ (E-MAIL -> CODE À 4 CHIFFRES -> NOUVEAU MOT DE PASSE)
    // ======================================================================
    private const RESET_CODE_TTL = 600; // 10 minutes

    public function forgotPasswordPage(): void
    {
        if (self::isAuthenticated()) {
            redirect_to(self::landingAction());
        }

        if (isset($_GET['restart']) && $_GET['restart'] === '1') {
            unset($_SESSION['password_reset']);
            redirect_to('forgot-password');
        }

        $errors = [];
        $info = null;
        $flow = $_SESSION['password_reset'] ?? null;

        if (is_array($flow) && isset($flow['expires_at']) && time() > (int) $flow['expires_at']) {
            unset($_SESSION['password_reset']);
            $flow = null;
            $errors[] = 'Le code à 4 chiffres a expiré. Veuillez saisir à nouveau votre e-mail.';
        }

        $step = is_array($flow) ? (string) ($flow['step'] ?? 'email') : 'email';
        $email = is_array($flow) ? (string) ($flow['email'] ?? '') : '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $subAction = (string) ($_POST['reset_action'] ?? $step);

            if ($subAction === 'send_code') {
                $result = $this->sendResetCode($_POST);
                $errors = $result['errors'];
                if ($errors === []) {
                    $flow = $_SESSION['password_reset'];
                    $step = 'code';
                    $email = (string) $flow['email'];
                    $info = $result['info'];
                } else {
                    $step = 'email';
                    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
                }
            } elseif ($subAction === 'verify_code') {
                $errors = $this->verifyResetCode($_POST);
                $flow = $_SESSION['password_reset'] ?? null;
                if ($errors === [] && is_array($flow)) {
                    $step = 'reset';
                    $email = (string) $flow['email'];
                } else {
                    $step = is_array($flow) ? (string) ($flow['step'] ?? 'email') : 'email';
                    $email = is_array($flow) ? (string) ($flow['email'] ?? '') : '';
                }
            } elseif ($subAction === 'reset_password') {
                $errors = $this->resetPassword($_POST);
                $flow = $_SESSION['password_reset'] ?? null;
                if ($errors === []) {
                    flash('success', 'Votre mot de passe a été modifié. Vous pouvez maintenant vous connecter.');
                    redirect_to('login');
                }
                $step = is_array($flow) ? (string) ($flow['step'] ?? 'email') : 'email';
                $email = is_array($flow) ? (string) ($flow['email'] ?? '') : '';
            }
        }

        $this->render('front', 'forgot-password', 'Mot de passe oublié', 'login', [
            'errors' => $errors,
            'info'   => $info,
            'step'   => $step,
            'email'  => $email,
        ]);
    }

    /** Étape 1 : vérifie l'e-mail, génère un code à 4 chiffres et l'envoie par e-mail. */
    private function sendResetCode(array $post): array
    {
        if (!verify_csrf((string) ($post['csrf_token'] ?? ''))) {
            return ['errors' => ['Jeton de sécurité invalide. Veuillez réessayer.'], 'info' => null];
        }

        $lockedUntil = (int) ($_SESSION['reset_locked_until'] ?? 0);
        if ($lockedUntil > time()) {
            $minutes = (int) ceil(($lockedUntil - time()) / 60);
            return ['errors' => ['Trop de tentatives. Réessayez dans ' . $minutes . ' minute(s).'], 'info' => null];
        }

        $email = strtolower(trim((string) ($post['email'] ?? '')));
        if ($email === '' || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['errors' => ['Veuillez saisir une adresse e-mail valide.'], 'info' => null];
        }

        $user = $this->findUserByEmail($email);
        if ($user === null || $user->getStatus() !== 'active' || $user->getRole() === 'admin') {
            $this->registerFailedReset();
            return ['errors' => ['Aucun compte étudiant actif trouvé pour cette adresse e-mail.'], 'info' => null];
        }

        $code = (string) random_int(1000, 9999);
        $_SESSION['password_reset'] = [
            'step'       => 'code',
            'user_id'    => $user->getId(),
            'email'      => $user->getEmail(),
            'code_hash'  => password_hash($code, PASSWORD_DEFAULT),
            'expires_at' => time() + self::RESET_CODE_TTL,
            'verified'   => false,
        ];

        $mailStatus = $this->dispatchResetCodeEmail($user->getEmail(), $user->getUsername(), $code);

        if ($mailStatus === true) {
            return ['errors' => [], 'info' => 'Un code à 4 chiffres vient d’être envoyé à ' . $user->getEmail() . '.'];
        }
        if ($mailStatus === null) {
            $this->writeLocalResetCodeLog($user->getEmail(), $code);
            return [
                'errors' => [],
                'info' => 'Aucun SMTP configuré : code local écrit dans storage/logs/mail_codes.log. Il ne sera pas envoyé par e-mail.',
            ];
        }

        return [
            'errors' => ['Le compte est trouvé, mais l’envoi du code a échoué. Vérifiez les paramètres SMTP et la sortie PHP.'],
            'info' => null,
        ];
    }

    /** Retourne true si envoyé, null si aucun fichier SMTP local n'existe, false si l'envoi configuré échoue. */
    private function dispatchResetCodeEmail(string $email, string $username, string $code): ?bool
    {
        $appRoot = dirname(__DIR__, 2);
        $configPath = null;
        foreach ([$appRoot . '/config/mail.local.php', $appRoot . '/config/mail.local.php.php'] as $candidate) {
            if (is_file($candidate)) {
                $configPath = $candidate;
                break;
            }
        }
        if ($configPath === null) {
            return null;
        }

        try {
            $mailConfig = require $configPath;
            if (!is_array($mailConfig)) {
                throw new \RuntimeException('Le fichier SMTP local doit retourner un tableau de configuration.');
            }

            $body = "Bonjour {$username},\n\n"
                . "Voici votre code de vérification à 4 chiffres pour réinitialiser votre mot de passe CareerPulse :\n\n"
                . "    {$code}\n\n"
                . "Ce code est valable pendant 10 minutes.\n";
            SmtpMailer::send($mailConfig, $email, 'CareerPulse - Votre code de réinitialisation', $body);
            return true;
        } catch (\Throwable $e) {
            error_log('[CareerPulse SMTP] ' . $e->getMessage());
            return false;
        }
    }

    private function writeLocalResetCodeLog(string $email, string $code): void
    {
        $logDir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }
        $logLine = sprintf("[%s] To: %s | Code: %s%s", date('Y-m-d H:i:s'), $email, $code, PHP_EOL);
        @file_put_contents($logDir . '/mail_codes.log', $logLine, FILE_APPEND | LOCK_EX);
    }
    /** Étape 2 : vérifie le code à 4 chiffres saisi dans les 4 cases. */
    private function verifyResetCode(array $post): array
    {
        if (!verify_csrf((string) ($post['csrf_token'] ?? ''))) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }

        $lockedUntil = (int) ($_SESSION['reset_locked_until'] ?? 0);
        if ($lockedUntil > time()) {
            $minutes = (int) ceil(($lockedUntil - time()) / 60);
            return ['Trop de tentatives. Réessayez dans ' . $minutes . ' minute(s).'];
        }

        $flow = $_SESSION['password_reset'] ?? null;
        if (!is_array($flow) || empty($flow['code_hash']) || empty($flow['email'])) {
            unset($_SESSION['password_reset']);
            return ['Session de réinitialisation expirée. Veuillez recommencer.'];
        }

        if (time() > (int) ($flow['expires_at'] ?? 0)) {
            unset($_SESSION['password_reset']);
            return ['Le code à 4 chiffres a expiré. Veuillez demander un nouveau code.'];
        }

        $digits = $post['code_digits'] ?? null;
        if (is_array($digits)) {
            $enteredCode = preg_replace('/\D/', '', implode('', array_map('strval', $digits))) ?? '';
        } else {
            $enteredCode = preg_replace('/\D/', '', (string) ($post['code'] ?? '')) ?? '';
        }

        if (strlen($enteredCode) !== 4) {
            return ['Veuillez saisir les 4 chiffres du code reçu par e-mail.'];
        }

        if (!password_verify($enteredCode, (string) $flow['code_hash'])) {
            $this->registerFailedReset();
            return ['Code à 4 chiffres incorrect. Vérifiez votre boîte mail et réessayez.'];
        }

        unset($_SESSION['reset_attempts'], $_SESSION['reset_locked_until']);
        $_SESSION['password_reset']['verified'] = true;
        $_SESSION['password_reset']['step'] = 'reset';

        return [];
    }

    /** Étape 3 : met à jour le mot de passe une fois le code à 4 chiffres validé. */
    public function resetPassword(array $post): array
    {
        if (!verify_csrf((string) ($post['csrf_token'] ?? ''))) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }

        $flow = $_SESSION['password_reset'] ?? null;
        if (!is_array($flow) || empty($flow['verified']) || empty($flow['email'])) {
            return ['Veuillez d’abord valider le code à 4 chiffres reçu par e-mail.'];
        }

        if (time() > (int) ($flow['expires_at'] ?? 0)) {
            unset($_SESSION['password_reset']);
            return ['Votre session de réinitialisation a expiré. Veuillez recommencer.'];
        }

        $email = (string) $flow['email'];
        $password = (string) ($post['password'] ?? '');
        $passwordConfirm = (string) ($post['password_confirm'] ?? '');

        $errors = [];
        if ($password === '') {
            $errors[] = 'Le nouveau mot de passe est obligatoire.';
        } else {
            if (strlen($password) < 8) {
                $errors[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
            } elseif (strlen($password) > 72) {
                $errors[] = 'Le nouveau mot de passe ne doit pas dépasser 72 caractères.';
            } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
                $errors[] = 'Le nouveau mot de passe doit contenir au moins une lettre et un chiffre.';
            }
        }
        if ($password !== $passwordConfirm) {
            $errors[] = 'Les deux mots de passe ne correspondent pas.';
        }
        if ($errors !== []) {
            return $errors;
        }

        $user = $this->findUserByEmail($email);
        if ($user === null || $user->getStatus() !== 'active' || $user->getRole() === 'admin') {
            unset($_SESSION['password_reset']);
            return ['Impossible de réinitialiser le mot de passe pour cet e-mail.'];
        }

        $stmt = $this->db->prepare('UPDATE users SET password = :password WHERE id = :id');
        $stmt->execute(['password' => password_hash($password, PASSWORD_DEFAULT), 'id' => $user->getId()]);
        unset($_SESSION['password_reset'], $_SESSION['reset_attempts'], $_SESSION['reset_locked_until']);

        return [];
    }

    private function registerFailedReset(): void
    {
        $attempts = (int) ($_SESSION['reset_attempts'] ?? 0) + 1;
        if ($attempts >= self::MAX_LOGIN_ATTEMPTS) {
            $_SESSION['reset_locked_until'] = time() + self::LOCKOUT_SECONDS;
            $attempts = 0;
        }
        $_SESSION['reset_attempts'] = $attempts;
    }

    /**
     * Route « logout » : accepte uniquement un POST avec jeton CSRF valide
     * (un simple lien GET ne peut donc plus déconnecter un utilisateur à son insu).
     */
    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
            redirect_to(self::isAuthenticated() ? self::landingAction() : 'login');
        }
        $this->forceLogout();
    }

    /** Détruit la session (données serveur + cookie) puis renvoie vers la connexion. */
    public function forceLogout(): void
    {
        self::destroySession();
        session_start(); // nouvelle session vide, uniquement pour afficher le message
        flash('success', 'Vous êtes déconnecté.');
        redirect_to('login');
    }

    private static function destroySession(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    // ======================================================================
    // ESPACE UTILISATEUR (frontoffice)
    // ======================================================================
    public function dashboard(): void
    {
        self::requireAuth();

        $user = $this->findUserById((int) $_SESSION['user_id']);
        if ($user === null || $user->getStatus() !== 'active') { // compte supprimé/suspendu alors que la session est active
            $this->forceLogout();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->postIsValid()) {
            if ($user->getRole() !== 'user') {
                flash('error', 'La boutique est réservée aux étudiants.');
                redirect_to('dashboard');
            }
            $this->processRewardShopAction($user->getId());
            redirect_to('dashboard', ['tab' => 'shop']);
        }

        $userId = $user->getId();
        $enrolledCourses = $this->fetchEnrolledCourses($userId);
        $completedCourseIds = $this->fetchCompletedCourseIds($userId);
        $completedCount = count($completedCourseIds);
        $rewardPoints = $this->fetchRewardPoints($userId);
        $rewardLifetimePoints = $this->fetchRewardLifetimePoints($userId);

        $rewardLevels = RewardsCatalog::LEVELS;
        $rewardLevelIndex = 0;
        foreach ($rewardLevels as $index => $level) {
            if ($rewardLifetimePoints >= $level['min']) {
                $rewardLevelIndex = $index;
            }
        }
        $currentRewardLevel = $rewardLevels[$rewardLevelIndex];
        $nextRewardLevel = $rewardLevels[$rewardLevelIndex + 1] ?? null;
        if ($nextRewardLevel !== null) {
            $rewardProgress = (int) round(
                (($rewardLifetimePoints - $currentRewardLevel['min']) / ($nextRewardLevel['min'] - $currentRewardLevel['min'])) * 100
            );
            $pointsToNextLevel = $nextRewardLevel['min'] - $rewardLifetimePoints;
        } else {
            $rewardProgress = 100;
            $pointsToNextLevel = 0;
        }

        $this->syncCustomRewardBadges($userId);
        $unlockedBadgeKeys = $this->fetchRewardBadgeKeys($userId);
        $rewardBadges = $this->rewardBadgeCatalog();
        foreach ($rewardBadges as &$badge) {
            $badge['unlocked'] = in_array($badge['key'], $unlockedBadgeKeys, true);
        }
        unset($badge);

        $purchasedShopItemKeys = $this->fetchPurchasedShopItemKeys($userId);
        $activeShopPass = RewardShopPassService::findActive($this->db, $userId);
        $pendingShopPass = RewardShopPassService::findPendingActivation($this->db, $userId);
        $rewardLoadout = $this->fetchRewardLoadout($userId);
        $shopItems = RewardShopCatalog::all($this->db);
        foreach ($shopItems as &$item) {
            $item['owned'] = in_array($item['key'], $purchasedShopItemKeys, true);
            $item['active'] = $item['type'] === 'avatar'
                ? $rewardLoadout['avatar_key'] === $item['key']
                : $rewardLoadout['frame_key'] === $item['key'];
            $item['freeWithPass'] = $activeShopPass !== null;
            $item['canAfford'] = $item['freeWithPass'] || $rewardPoints >= $item['points'];
        }
        unset($item);
        $activeAvatarAsset = 'app/Views/assets/front/img/shop/avatar-default.svg';
        foreach (RewardShopCatalog::all($this->db, true) as $item) {
            if ($item['type'] === 'avatar' && $rewardLoadout['avatar_key'] === $item['key']) {
                $activeAvatarAsset = $item['asset'];
                break;
            }
        }

        $nextDiscount = null;
        foreach (RewardsCatalog::DISCOUNTS as $discount) {
            if ($rewardLifetimePoints < $discount['points']) {
                $nextDiscount = ['percent' => $discount['percent'], 'points' => $discount['points'] - $rewardLifetimePoints];
                break;
            }
        }

        $applicationStats = $user->getRole() === 'user' ? $this->applicationStats($userId) : ['total' => 0, 'open' => 0, 'by_status' => array_fill_keys(ApplicationStatus::ALL, 0), 'response_rate' => 0];
        $upcomingInterviews = $user->getRole() === 'user' ? $this->fetchUpcomingInterviews($userId, 5) : [];

        $chestReveal = $_SESSION['chest_reveal'] ?? null;
        unset($_SESSION['chest_reveal']);
        $this->render('front', 'dashboard', 'Mon espace', 'dashboard', [
            'chestReveal' => $chestReveal,
            'user' => $user,
            'applicationStats' => $applicationStats,
            'upcomingInterviews' => $upcomingInterviews,
            'enrolledCourses' => $enrolledCourses,
            'completedCourseIds' => $completedCourseIds,
            'completedCount' => $completedCount,
            'rewardPoints' => $rewardPoints,
            'rewardLifetimePoints' => $rewardLifetimePoints,
            'studentRanking' => $user->getRole() === 'user' && ($_GET['tab'] ?? '') === 'ranking'
                ? $this->fetchStudentRanking($userId)
                : null,
            'currentRewardLevel' => $currentRewardLevel,
            'nextRewardLevel' => $nextRewardLevel,
            'rewardProgress' => $rewardProgress,
            'pointsToNextLevel' => $pointsToNextLevel,
            'rewardBadges' => $rewardBadges,
            'ownedRewardBadges' => array_values(array_filter($rewardBadges, static fn(array $badge): bool => $badge['unlocked'])),
            'rewardCoupons' => $this->fetchRewardCoupons($userId),
            'nextDiscount' => $nextDiscount,
            'completionSubmissionStatuses' => $this->fetchCompletionSubmissionStatuses($userId),
            'shopPassReveal' => RewardShopPassService::findPendingReveal($this->db, $userId),
            'activeShopPass' => $activeShopPass,
            'pendingShopPass' => $pendingShopPass,
            'shopItems' => $shopItems,
            'shopTheme' => ShopTheme::current($this->db),
            'purchasedShopItemKeys' => $purchasedShopItemKeys,
            'rewardLoadout' => $rewardLoadout,
            'activeAvatarAsset' => $activeAvatarAsset,
            'activeRewardTab' => in_array(($_GET['tab'] ?? ''), ['shop','trophies','ranking'], true) ? $_GET['tab'] : 'progress',
            'chestAvailable' => count(array_filter($shopItems, static fn(array $item): bool => !$item['owned'])),
            'chestPrice' => 200,
        ]);
    }

    /** Ouvre un coffre contenant un article que l’étudiant ne possède pas. */
    private function openMysteryChest(int $userId): void
    {
        try {
            $this->db->beginTransaction();
            $lock = $this->db->prepare('SELECT id FROM users WHERE id=:id FOR UPDATE');
            $lock->execute(['id' => $userId]);
            if (!$lock->fetchColumn()) {
                throw new \RuntimeException('Compte introuvable.');
            }

            $owned = $this->fetchPurchasedShopItemKeys($userId);
            $catalog = RewardShopCatalog::all($this->db);
            $available = [];
            foreach ($catalog as $item) {
                if (!in_array($item['key'], $owned, true)) {
                    $available[] = $item;
                }
            }

            if (!$available) {
                $this->db->rollBack();
                flash('error', 'Tu possèdes déjà tous les articles disponibles.');
                return;
            }

            if ($this->fetchRewardPoints($userId) < 200) {
                $this->db->rollBack();
                flash('error', 'Il te faut 200 points pour ouvrir un coffre.');
                return;
            }

            $index = random_int(0, count($available) - 1);
            $item = $available[$index];
            $stmt = $this->db->prepare(
                'INSERT INTO reward_shop_purchases (user_id,item_key,points_spent,acquired_via_pass)
                 VALUES (:id,:key,200,0)'
            );
            $stmt->execute(['id' => $userId, 'key' => $item['key']]);
            $this->db->commit();

            $_SESSION['chest_reveal'] = $item;
            flash('success', 'Coffre ouvert ! Tu as obtenu : ' . $item['name'] . ' · ' . $item['rarity'] . '.');
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function processRewardShopAction(int $userId): void
    {
        $action = (string) ($_POST['action'] ?? '');
        $itemKey = trim((string) ($_POST['item_key'] ?? ''));
        if ($action === 'shop_chest') {
            $this->openMysteryChest($userId);
            return;
        }
        if ($action === 'shop_pass_revealed') {
            RewardShopPassService::markRevealed($this->db, $userId, (int) ($_POST['pass_id'] ?? 0));
            return;
        }
        if ($action === 'shop_pass_activate') {
            $this->activateRewardShopPass($userId, (int) ($_POST['pass_id'] ?? 0));
            return;
        }
        $item = null;
        foreach (RewardShopCatalog::all($this->db, $action === 'shop_equip') as $candidate) {
            if ($candidate['key'] === $itemKey) {
                $item = $candidate;
                break;
            }
        }
        if ($action === 'shop_equip' && $itemKey === 'avatar-default') {
            $item = ['key' => $itemKey, 'type' => 'avatar', 'points' => 0];
        } elseif ($action === 'shop_equip' && $itemKey === 'frame-none') {
            $item = ['key' => $itemKey, 'type' => 'frame', 'points' => 0];
        }

        if ($item === null) {
            flash('error', 'Cet article n’existe pas dans la boutique.');
            return;
        }

        try {
            $this->db->beginTransaction();
            $lockUser = $this->db->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE');
            $lockUser->execute(['id' => $userId]);
            if (!$lockUser->fetchColumn()) {
                throw new \RuntimeException('Compte introuvable.');
            }

            if ($action === 'shop_buy') {
                $freeShopPass = RewardShopPassService::findActive($this->db, $userId) !== null;
                $purchasePrice = $freeShopPass ? 0 : (int) $item['points'];
                $owned = $this->db->prepare('SELECT 1 FROM reward_shop_purchases WHERE user_id = :user_id AND item_key = :item_key LIMIT 1');
                $owned->execute(['user_id' => $userId, 'item_key' => $itemKey]);
                if ($owned->fetchColumn()) {
                    $this->db->rollBack();
                    flash('error', 'Tu possèdes déjà cet article.');
                    return;
                }
                if ($this->fetchRewardPoints($userId) < $purchasePrice) {
                    $this->db->rollBack();
                    flash('error', 'Tu n’as pas encore assez de points pour cet article.');
                    return;
                }
                $purchase = $this->db->prepare(
                    'INSERT INTO reward_shop_purchases (user_id, item_key, points_spent, acquired_via_pass)
                     VALUES (:user_id, :item_key, :points, :via_pass)'
                );
                $purchase->execute([
                    'user_id' => $userId,
                    'item_key' => $itemKey,
                    'points' => $purchasePrice,
                    'via_pass' => $freeShopPass ? 1 : 0,
                ]);
                $this->db->commit();
                flash('success', $freeShopPass ? 'Article débloqué gratuitement grâce au Pass boutique !' : 'Article acheté ! Tu peux maintenant l’équiper.');
                return;
            }

            if ($action !== 'shop_equip') {
                $this->db->rollBack();
                flash('error', 'Action boutique invalide.');
                return;
            }

            if (!in_array($itemKey, ['avatar-default', 'frame-none'], true)) {
                $owned = $this->db->prepare('SELECT 1 FROM reward_shop_purchases WHERE user_id = :user_id AND item_key = :item_key LIMIT 1');
                $owned->execute(['user_id' => $userId, 'item_key' => $itemKey]);
                if (!$owned->fetchColumn()) {
                    $this->db->rollBack();
                    flash('error', 'Achète cet article avant de l’équiper.');
                    return;
                }
            }

            $loadout = $this->fetchRewardLoadout($userId);
            $avatarKey = $item['type'] === 'avatar' ? $itemKey : $loadout['avatar_key'];
            $frameKey = $item['type'] === 'frame' ? $itemKey : $loadout['frame_key'];
            $saveLook = $this->db->prepare(
                'INSERT INTO user_reward_loadouts (user_id, avatar_key, frame_key)
                 VALUES (:user_id, :avatar_key, :frame_key)
                 ON DUPLICATE KEY UPDATE avatar_key = VALUES(avatar_key), frame_key = VALUES(frame_key)'
            );
            $saveLook->execute(['user_id' => $userId, 'avatar_key' => $avatarKey, 'frame_key' => $frameKey]);
            $this->db->commit();
            flash('success', 'Ton apparence a été mise à jour.');
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function activateRewardShopPass(int $userId, int $passId): void
    {
        try {
            $this->db->beginTransaction();
            $lockUser = $this->db->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE');
            $lockUser->execute(['id' => $userId]);
            if (!$lockUser->fetchColumn()) {
                throw new \RuntimeException('Compte introuvable.');
            }
            // Recharge le jeton côté serveur au moment du clic : l'ID caché du
            // formulaire peut provenir d'une page profil restée ouverte.
            $pendingPass = RewardShopPassService::findPendingActivation($this->db, $userId);
            if ($pendingPass === null) {
                if (RewardShopPassService::findActive($this->db, $userId) !== null) {
                    $this->db->rollBack();
                    flash('success', 'Ton Pass boutique est déjà activé : toute la boutique est gratuite.');
                    return;
                }
                $this->db->rollBack();
                flash('error', 'Le jeton est présent, mais la base n’a pas encore la mise à jour du pass. Importe database/migration_shop_pass_optional_submission.sql dans phpMyAdmin.');
                return;
            }
            $passId = (int) $pendingPass['id'];
            if (!RewardShopPassService::activatePending($this->db, $userId, $passId)) {
                $this->db->rollBack();
                flash('error', 'Ce jeton a déjà été activé ou n’est plus disponible.');
                return;
            }
            $this->db->commit();
            flash('success', 'Pass activé : toute la boutique est gratuite pendant 7 jours.');
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
