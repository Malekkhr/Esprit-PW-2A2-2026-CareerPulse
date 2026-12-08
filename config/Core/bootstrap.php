<?php
declare(strict_types=1);

// NB : session_start() est appelé par app/index.php avec la configuration sécurisée.
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/ApplicationRules.php';

// Chargement automatique des classes MVC et des services communs.
spl_autoload_register(static function (string $class): void {
    $prefix = 'CareerPulse\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relativePath = str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    $appRoot = dirname(__DIR__, 2) . '/app';
    foreach ([$appRoot . '/' . $relativePath, __DIR__ . '/' . $relativePath] as $file) {
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
