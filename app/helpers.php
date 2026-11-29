<?php
declare(strict_types=1);

/** Échappement HTML (protection XSS) : à utiliser pour TOUT affichage de donnée. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Jauge visuelle du niveau d'une formation : débutant 3/5, intermédiaire 4/5, avancé 5/5. */
function course_difficulty_meter(string $level): string
{
    $normalized = strtolower(trim($level));
    $score = $normalized === 'débutant' ? 3 : ($normalized === 'intermédiaire' ? 4 : 5);
    $modifier = $score === 3 ? 'beginner' : ($score === 4 ? 'intermediate' : 'advanced');
    $bars = '';
    for ($bar = 1; $bar <= $score; $bar++) {
        $bars .= '<span aria-hidden="true"></span>';
    }
    $accessibleLabel = 'Niveau ' . $level . ', ' . $score . ' sur 5';

    return '<span class="cp-level-meter cp-level-meter--' . $modifier . '" role="img" aria-label="' . e($accessibleLabel) . '" title="' . e($accessibleLabel) . '">'
        . '<span class="cp-level-bars" aria-hidden="true">' . $bars . '</span>'
        . '<span class="cp-level-meter-label">' . e($level) . '</span>'
        . '</span>';
}

/** URL d'une action du point d'entrée unique : index.php?action=... */
function route(string $action, array $parameters = []): string
{
    return 'index.php?' . http_build_query(['action' => $action] + $parameters);
}

// ---------------------------------------------------------------------------
// CSRF : un jeton unique par session, vérifié avec hash_equals()
// ---------------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $submitted = null): bool
{
    $submitted = $submitted ?? (string) ($_POST['csrf_token'] ?? '');
    $known = (string) ($_SESSION['csrf_token'] ?? '');

    return $submitted !== '' && $known !== '' && hash_equals($known, $submitted);
}

// ---------------------------------------------------------------------------
// Messages flash + redirection
// ---------------------------------------------------------------------------
function flash(string $type, string $message): void
{
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

function consume_flash(): ?array
{
    $message = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);

    return is_array($message) ? $message : null;
}

// ---------------------------------------------------------------------------
// Conservation de la saisie après une erreur de validation (pattern « old input »)
// ---------------------------------------------------------------------------
/** Mémorise la saisie du formulaire juste avant une redirection vers ce même formulaire. */
function remember_input(array $data): void
{
    $_SESSION['_old'] = array_map(static fn ($v): string => is_scalar($v) ? (string) $v : '', $data);
}

/** Retourne la saisie mémorisée (consommée une seule fois par requête) ou la valeur par défaut. */
function old_input(string $key, string $default = ''): string
{
    static $old = null;
    if ($old === null) {
        $old = is_array($_SESSION['_old'] ?? null) ? $_SESSION['_old'] : [];
        unset($_SESSION['_old']);
    }

    return array_key_exists($key, $old) ? (string) $old[$key] : $default;
}

function redirect_to(string $action, array $parameters = []): never
{
    header('Location: ' . route($action, $parameters));
    exit;
}
