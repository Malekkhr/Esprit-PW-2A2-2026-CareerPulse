<?php
declare(strict_types=1);

// Copiez ce fichier en mail.local.php puis remplacez les valeurs fictives.
// Gmail : utilisez un mot de passe d'application, jamais votre mot de passe normal.
return [
    'host' => 'smtp.gmail.com',
    'port' => 465,
    'encryption' => 'ssl',
    'username' => 'votre-adresse@gmail.com',
    'password' => 'votre-mot-de-passe-application',
    'from_email' => 'votre-adresse@gmail.com',
    'from_name' => 'CareerPulse',
    'timeout' => 20,
];
