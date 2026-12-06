-- À exécuter une seule fois si la base `formation` existe déjà.
USE formation;

-- ---------- Quiz de placement : questions gérées depuis le back-office + historique des notes ----------
CREATE TABLE IF NOT EXISTS quiz_questions (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    question      VARCHAR(500) NOT NULL,
    options       TEXT NOT NULL,                       -- JSON : liste de 4 propositions
    correct_index TINYINT UNSIGNED NOT NULL,           -- index (à partir de 0) de la bonne réponse
    is_active     TINYINT(1) NOT NULL DEFAULT 1,       -- 0 = question masquée du quiz
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS quiz_attempts (
    id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id  INT UNSIGNED NOT NULL,
    score    TINYINT UNSIGNED NOT NULL,
    total    TINYINT UNSIGNED NOT NULL,
    level    VARCHAR(20) NOT NULL,
    taken_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_quiz_attempt_user (user_id, taken_at),
    CONSTRAINT fk_quiz_attempt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Questions par défaut (insérées uniquement si la table est vide).
INSERT INTO quiz_questions (question, options, correct_index)
SELECT s.question, s.options, s.correct_index FROM (
    SELECT 'Que signifie le sigle HTML ?' AS question, '["High Tech Modern Language","HyperText Markup Language","Hyperlink Text Management Language","Home Tool Markup Language"]' AS options, 1 AS correct_index
    UNION ALL
    SELECT 'Quel langage sert à mettre en forme une page web (couleurs, marges, mise en page) ?', '["CSS","SQL","PHP","JSON"]', 0
    UNION ALL
    SELECT 'Quelle commande SQL permet de lire des données dans une table ?', '["INSERT","UPDATE","SELECT","DROP"]', 2
    UNION ALL
    SELECT 'En PHP, par quel symbole commence le nom d’une variable ?', '["@","#","&","$"]', 3
    UNION ALL
    SELECT 'En JavaScript (ES6), quel mot-clé déclare une variable qui ne peut pas être réassignée ?', '["var","const","let","static"]', 1
    UNION ALL
    SELECT 'En SQL, quelle clause filtre les lignes AVANT le regroupement (GROUP BY) ?', '["HAVING","ORDER BY","WHERE","LIMIT"]', 2
    UNION ALL
    SELECT 'Dans une architecture MVC, quel élément est chargé d’afficher l’interface à l’utilisateur ?', '["La Vue","Le Modèle","Le Contrôleur","Le Routeur"]', 0
    UNION ALL
    SELECT 'Pourquoi utilise-t-on des requêtes préparées avec PDO ?', '["Pour accélérer le chargement des images","Pour chiffrer les mots de passe","Pour se protéger des injections SQL","Pour compresser le CSS"]', 2
    UNION ALL
    SELECT 'Quelle est la bonne pratique pour stocker un mot de passe en base de données ?', '["En clair, pour pouvoir le renvoyer par e-mail","Encodé en base64","Haché avec MD5","Haché avec password_hash() (bcrypt)"]', 3
    UNION ALL
    SELECT 'Une attaque XSS injecte du script dans une page vue par d’autres utilisateurs. Quelle fonction PHP s’en protège à l’affichage ?', '["htmlspecialchars()","password_hash()","md5()","session_start()"]', 0
) AS s
WHERE NOT EXISTS (SELECT 1 FROM quiz_questions);

-- Reprend les notes déjà enregistrées (colonnes users.quiz_*) dans l'historique, une seule fois.
INSERT INTO quiz_attempts (user_id, score, total, level, taken_at)
SELECT u.id, u.quiz_score, (SELECT COUNT(*) FROM quiz_questions), u.level, COALESCE(u.quiz_taken_at, NOW())
FROM users u
WHERE u.quiz_score IS NOT NULL AND u.level IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM quiz_attempts a WHERE a.user_id = u.id);
