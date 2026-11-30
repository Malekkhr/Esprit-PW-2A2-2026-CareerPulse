<?php
declare(strict_types=1);

/**
 * Quiz de placement (10 questions, une seule bonne réponse chacune).
 * 'answer' = index (à partir de 0) de la bonne réponse dans 'options'.
 * Les réponses ne sont JAMAIS envoyées au navigateur : la correction se fait côté serveur.
 * Barème : 0-4 bonnes réponses => Débutant, 5-7 => Intermédiaire, 8-10 => Avancé.
 */
return [
    [
        'question' => 'Que signifie le sigle HTML ?',
        'options' => ['High Tech Modern Language', 'HyperText Markup Language', 'Hyperlink Text Management Language', 'Home Tool Markup Language'],
        'answer' => 1,
    ],
    [
        'question' => 'Quel langage sert à mettre en forme une page web (couleurs, marges, mise en page) ?',
        'options' => ['CSS', 'SQL', 'PHP', 'JSON'],
        'answer' => 0,
    ],
    [
        'question' => 'Quelle commande SQL permet de lire des données dans une table ?',
        'options' => ['INSERT', 'UPDATE', 'SELECT', 'DROP'],
        'answer' => 2,
    ],
    [
        'question' => 'En PHP, par quel symbole commence le nom d’une variable ?',
        'options' => ['@', '#', '&', '$'],
        'answer' => 3,
    ],
    [
        'question' => 'En JavaScript (ES6), quel mot-clé déclare une variable qui ne peut pas être réassignée ?',
        'options' => ['var', 'const', 'let', 'static'],
        'answer' => 1,
    ],
    [
        'question' => 'En SQL, quelle clause filtre les lignes AVANT le regroupement (GROUP BY) ?',
        'options' => ['HAVING', 'ORDER BY', 'WHERE', 'LIMIT'],
        'answer' => 2,
    ],
    [
        'question' => 'Dans une architecture MVC, quel élément est chargé d’afficher l’interface à l’utilisateur ?',
        'options' => ['La Vue', 'Le Modèle', 'Le Contrôleur', 'Le Routeur'],
        'answer' => 0,
    ],
    [
        'question' => 'Pourquoi utilise-t-on des requêtes préparées avec PDO ?',
        'options' => ['Pour accélérer le chargement des images', 'Pour chiffrer les mots de passe', 'Pour se protéger des injections SQL', 'Pour compresser le CSS'],
        'answer' => 2,
    ],
    [
        'question' => 'Quelle est la bonne pratique pour stocker un mot de passe en base de données ?',
        'options' => ['En clair, pour pouvoir le renvoyer par e-mail', 'Encodé en base64', 'Haché avec MD5', 'Haché avec password_hash() (bcrypt)'],
        'answer' => 3,
    ],
    [
        'question' => 'Une attaque XSS injecte du script dans une page vue par d’autres utilisateurs. Quelle fonction PHP s’en protège à l’affichage ?',
        'options' => ['htmlspecialchars()', 'password_hash()', 'md5()', 'session_start()'],
        'answer' => 0,
    ],
];
