<?php
declare(strict_types=1);

// Valeurs génériques; configurez config/mail.local.php pour l'envoi SMTP réel.
return [
    'host' => getenv('CAREERPULSE_SMTP_HOST') ?: 'smtp.gmail.com',
    'port' => (int) (getenv('CAREERPULSE_SMTP_PORT') ?: 587),
    'encryption' => getenv('CAREERPULSE_SMTP_ENCRYPTION') ?: 'tls', // tls (587) ou ssl (465)
    'username' => getenv('CAREERPULSE_SMTP_USERNAME') ?: '',
    'password' => getenv('CAREERPULSE_SMTP_PASSWORD') ?: '',
    'from_email' => getenv('CAREERPULSE_SMTP_FROM_EMAIL') ?: '',
    'from_name' => getenv('CAREERPULSE_SMTP_FROM_NAME') ?: 'CareerPulse',
    'timeout' => (int) (getenv('CAREERPULSE_SMTP_TIMEOUT') ?: 15),
];
