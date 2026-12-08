-- CareerPulse : Module Gestion des Formations, Catégories & Comptes Utilisateurs
-- Importer via phpMyAdmin > Importer (même base de données `formation`)
-- Réimportable : les tables sont créées sans suppression et les données de démo sont protégées contre les doublons.
CREATE DATABASE IF NOT EXISTS formation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE formation;

-- ---------- Comptes Utilisateurs (Inscription, Connexion, Rôles) ----------
-- Structure conforme au workshop « Sessions et Sécurité PHP » (+ champs de profil CareerPulse).
CREATE TABLE IF NOT EXISTS users (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    email      VARCHAR(150) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,                       -- empreinte bcrypt (password_hash), jamais en clair
    role       ENUM('user','admin') NOT NULL DEFAULT 'user', -- user = frontoffice, admin = backoffice
    study      VARCHAR(160) NOT NULL DEFAULT '',
    skills     TEXT NULL,
    goal       TEXT NULL,
    level      VARCHAR(20) NULL,                                  -- niveau issu du quiz de placement (NULL = quiz pas encore passé)
    quiz_score TINYINT UNSIGNED NULL,                             -- nombre de bonnes réponses au quiz
    quiz_taken_at DATETIME NULL,
    status     ENUM('active','suspended') NOT NULL DEFAULT 'active',
    consent_at DATETIME NULL,
    consent_version VARCHAR(20) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Catégories de Formations ----------
CREATE TABLE IF NOT EXISTS categories (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NOT NULL DEFAULT '',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Formations ----------
CREATE TABLE IF NOT EXISTS courses (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NULL,
    title       VARCHAR(200) NOT NULL,
    category    VARCHAR(100) NOT NULL,
    duration    VARCHAR(60)  NOT NULL,
    level       VARCHAR(60)  NOT NULL,
    image       VARCHAR(120) NOT NULL DEFAULT 'course-1.png',
    logo        VARCHAR(255) NULL,
    skills      VARCHAR(255) NOT NULL DEFAULT '',
    description TEXT NULL,
    status      ENUM('Publiée','Brouillon') NOT NULL DEFAULT 'Publiée',
    price       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_course_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Base déjà existante : ajoute la colonne `logo` seulement si elle manque (ré-importable sans erreur).
SET @has_logo := (SELECT COUNT(*) FROM information_schema.COLUMNS
                  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'courses' AND COLUMN_NAME = 'logo');
SET @sql := IF(@has_logo = 0, 'ALTER TABLE courses ADD COLUMN logo VARCHAR(255) NULL AFTER image', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Prix des formations, ajouté aussi aux bases déjà créées.
SET @has_course_price := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'courses' AND COLUMN_NAME = 'price');
SET @sql := IF(@has_course_price = 0, 'ALTER TABLE courses ADD COLUMN price DECIMAL(10,2) NOT NULL DEFAULT 0.00', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ---------- Inscriptions des Utilisateurs aux Formations ----------
CREATE TABLE IF NOT EXISTS course_enrollments (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    course_id   INT UNSIGNED NOT NULL,
    enrolled_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status      ENUM('pending','accepted','refused') NOT NULL DEFAULT 'pending', -- demande validée par l'admin
    decided_at  DATETIME NULL,
    promo_code  VARCHAR(30) NULL,
    original_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    final_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discount_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY uq_user_course (user_id, course_id),
    CONSTRAINT fk_enroll_user   FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    CONSTRAINT fk_enroll_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Base déjà existante : ajoute le statut de la demande. Les inscriptions déjà présentes restent « acceptées ».
SET @has_status := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'course_enrollments' AND COLUMN_NAME = 'status');
SET @sql := IF(@has_status = 0, 'ALTER TABLE course_enrollments ADD COLUMN status ENUM(''pending'',''accepted'',''refused'') NOT NULL DEFAULT ''accepted'' AFTER enrolled_at', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @has_decided := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'course_enrollments' AND COLUMN_NAME = 'decided_at');
SET @sql := IF(@has_decided = 0, 'ALTER TABLE course_enrollments ADD COLUMN decided_at DATETIME NULL AFTER status', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @has_promo_code := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'course_enrollments' AND COLUMN_NAME = 'promo_code');
SET @sql := IF(@has_promo_code = 0, 'ALTER TABLE course_enrollments ADD COLUMN promo_code VARCHAR(30) NULL', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @has_original_price := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'course_enrollments' AND COLUMN_NAME = 'original_price');
SET @sql := IF(@has_original_price = 0, 'ALTER TABLE course_enrollments ADD COLUMN original_price DECIMAL(10,2) NOT NULL DEFAULT 0.00', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @has_final_price := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'course_enrollments' AND COLUMN_NAME = 'final_price');
SET @sql := IF(@has_final_price = 0, 'ALTER TABLE course_enrollments ADD COLUMN final_price DECIMAL(10,2) NOT NULL DEFAULT 0.00', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @has_discount_percent := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'course_enrollments' AND COLUMN_NAME = 'discount_percent');
SET @sql := IF(@has_discount_percent = 0, 'ALTER TABLE course_enrollments ADD COLUMN discount_percent TINYINT UNSIGNED NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
-- Les nouvelles demandes démarrent « en attente » (sans toucher aux lignes existantes).
ALTER TABLE course_enrollments MODIFY status ENUM('pending','accepted','refused') NOT NULL DEFAULT 'pending';

-- ---------- Promotions et codes de réduction ----------
CREATE TABLE IF NOT EXISTS promotions (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name             VARCHAR(120) NOT NULL,
    description      TEXT NULL,
    promo_code       VARCHAR(30) NOT NULL UNIQUE,
    discount_percent TINYINT UNSIGNED NOT NULL,
    start_date       DATE NOT NULL,
    end_date         DATE NOT NULL,
    status           ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_promotion_period (start_date, end_date),
    KEY idx_promotion_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Données initiales : Catégories ----------
INSERT IGNORE INTO categories (id, name, description) VALUES
(1, 'Développement', 'Programmation web, génie logiciel, architectures front-end et back-end.'),
(2, 'Data', 'Bases de données SQL, analyse statistique, visualisation et intelligence artificielle.'),
(3, 'Design', 'Conception centrée utilisateur (UX/UI), prototypage Figma et ergonomie web.'),
(4, 'Cybersécurité', 'Sécurité des réseaux, protection des applications web et bonnes pratiques.');

-- ---------- Données initiales : Formations ----------
INSERT INTO courses (category_id, title, category, duration, level, image, skills, description, status)
SELECT * FROM (
  SELECT 1 AS category_id, 'Développement web avec PHP & MVC' AS title, 'Développement' AS category, '6 semaines' AS duration, 'Débutant' AS level, 'course-1.png' AS image, 'PHP · HTML · CSS · PDO' AS skills, 'Maîtrisez la création d’applications web dynamiques structurées en architecture MVC.' AS description, 'Publiée' AS status
  UNION ALL SELECT 2, 'Découvrir l’analyse de données & SQL', 'Data', '4 semaines', 'Intermédiaire', 'course-2.png', 'SQL · Modélisation · Visualisation', 'Apprenez à interroger des bases relationnelles et à extraire des indicateurs clés.', 'Publiée'
  UNION ALL SELECT 3, 'Concevoir une expérience utilisateur (UX/UI)', 'Design', '3 semaines', 'Débutant', 'course-3.png', 'UX · Recherche · Figma', 'Concevez des interfaces claires, accessibles et adaptées aux besoins des utilisateurs.', 'Publiée'
  UNION ALL SELECT 1, 'JavaScript Moderne (ES6+) & Événements DOM', 'Développement', '5 semaines', 'Intermédiaire', 'course-1.png', 'JavaScript · ES6 · DOM · Events', 'Manipulez le DOM, gérez les événements utilisateurs et structurez votre code JS.', 'Publiée'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM courses);

-- ---------- Comptes de test (mots de passe hachés avec password_hash / bcrypt) ----------
--   admin    : admin@careerpulse.test    / Admin@1234  (rôle admin  => BACKOFFICE)
--   etudiant : etudiant@careerpulse.test / User@1234   (rôle user   => FRONTOFFICE)
-- ⚠ Changez ces mots de passe avant toute mise en ligne.
INSERT IGNORE INTO users (username, email, password, role, study) VALUES
('admin',    'admin@careerpulse.test',    '$2y$10$Ln2QqQXfW/aOh6HXxi9yZeE9TQyc2x5xRsUP9aZmLRHaFlkhDHA7S', 'admin', 'Administration CareerPulse'),
('etudiant', 'etudiant@careerpulse.test', '$2y$10$8Q8RbTz.9OGHlaXJ6FM2KeZSaV4cBIMsGk6HCPcM1ywOaHdpY4aeq', 'user',  'Technologies Web 2A');
-- ---------- Types d’offres (Stage, Alternance, Emploi étudiant, etc.) ----------
CREATE TABLE IF NOT EXISTS offer_types (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80) NOT NULL UNIQUE,
    description VARCHAR(255) NOT NULL DEFAULT '',
    status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Offres reliées à un type (jointure offers.type_id -> offer_types.id) ----------
CREATE TABLE IF NOT EXISTS offers (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    type_id      INT UNSIGNED NOT NULL,
    title        VARCHAR(160) NOT NULL,
    company      VARCHAR(120) NOT NULL,
    company_logo VARCHAR(255) NULL,
    location     VARCHAR(120) NOT NULL,
    region       VARCHAR(100) NOT NULL DEFAULT '',
    work_mode    ENUM('Sur site','Hybride','Télétravail') NOT NULL DEFAULT 'Sur site',
    description  TEXT NOT NULL,
    requirements TEXT NULL,
    deadline     DATE NULL,
    status       ENUM('Brouillon','Publiée','Clôturée') NOT NULL DEFAULT 'Brouillon',
    is_featured  TINYINT(1) NOT NULL DEFAULT 0,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_offer_company_title (company, title),
    KEY idx_offer_type_status (type_id, status),
    KEY idx_offer_deadline (deadline),
    KEY idx_offer_region_status (region, status),
    CONSTRAINT fk_offer_type FOREIGN KEY (type_id) REFERENCES offer_types(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Offres favorites des étudiants ----------
CREATE TABLE IF NOT EXISTS offer_favorites (
    user_id    INT UNSIGNED NOT NULL,
    offer_id   INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, offer_id),
    KEY idx_offer_favorites_offer (offer_id),
    CONSTRAINT fk_offer_favorites_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_offer_favorites_offer FOREIGN KEY (offer_id) REFERENCES offers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Données de démonstration : types et offres CareerPulse.
INSERT IGNORE INTO offer_types (name, description) VALUES
('Stage', 'Stages de fin d’études, d’été et projets de pré-embauche.'),
('Alternance', 'Opportunités en alternance combinant cours et expérience en entreprise.'),
('Emploi étudiant', 'Missions à temps partiel compatibles avec les études.');

INSERT IGNORE INTO offers (type_id, title, company, location, region, work_mode, description, requirements, deadline, status)
SELECT ot.id, 'Stage Développeur PHP / MySQL', 'TechNova', 'Tunis', 'Grand Tunis', 'Hybride',
       'Participez à la création d’applications web en PHP et contribuez à la conception de bases de données relationnelles.',
       'Bases en PHP, HTML, CSS et SQL ; curiosité et envie d’apprendre.',
       DATE_ADD(CURDATE(), INTERVAL 60 DAY), 'Publiée'
FROM offer_types ot WHERE ot.name = 'Stage';

INSERT IGNORE INTO offers (type_id, title, company, location, region, work_mode, description, requirements, deadline, status)
SELECT ot.id, 'Stage UX/UI Designer', 'Campus Digital', 'Ariana', 'Grand Tunis', 'Sur site',
       'Aidez l’équipe produit à analyser les besoins des utilisateurs et à concevoir des prototypes d’interfaces.',
       'Notions de Figma, sens de l’observation et intérêt pour l’expérience utilisateur.',
       DATE_ADD(CURDATE(), INTERVAL 45 DAY), 'Publiée'
FROM offer_types ot WHERE ot.name = 'Stage';

INSERT IGNORE INTO offers (type_id, title, company, location, region, work_mode, description, requirements, deadline, status)
SELECT ot.id, 'Alternance Développeur Front-end', 'BrightLab', 'Tunis', 'Grand Tunis', 'Hybride',
       'Développez des interfaces web accessibles et adaptez-les aux différents formats d’écran.',
       'HTML, CSS, JavaScript et bases de Git.',
       DATE_ADD(CURDATE(), INTERVAL 75 DAY), 'Publiée'
FROM offer_types ot WHERE ot.name = 'Alternance';

INSERT IGNORE INTO offers (type_id, title, company, location, region, work_mode, description, requirements, deadline, status)
SELECT ot.id, 'Assistant support informatique étudiant', 'ServicePlus', 'Sfax', 'Sfax', 'Télétravail',
       'Accompagnez les utilisateurs dans la résolution de demandes simples et documentez les solutions apportées.',
       'Aisance relationnelle, bases informatiques et disponibilité à temps partiel.',
       DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'Publiée'
FROM offer_types ot WHERE ot.name = 'Emploi étudiant';

-- ---------- Gamification : progression, badges et récompenses ----------
CREATE TABLE IF NOT EXISTS course_completions (
    user_id        INT UNSIGNED NOT NULL,
    course_id      INT UNSIGNED NOT NULL,
    points_awarded SMALLINT UNSIGNED NOT NULL DEFAULT 100,
    completed_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, course_id),
    CONSTRAINT fk_completion_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_completion_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reward_coupons (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    reward_percent  TINYINT UNSIGNED NOT NULL,
    coupon_code     VARCHAR(32) NOT NULL UNIQUE,
    granted_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_reward_percent (user_id, reward_percent),
    CONSTRAINT fk_reward_coupon_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_badges (
    user_id     INT UNSIGNED NOT NULL,
    badge_key   VARCHAR(40) NOT NULL,
    unlocked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, badge_key),
    CONSTRAINT fk_user_badge_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reward_redemptions (
    coupon_id   INT UNSIGNED NOT NULL PRIMARY KEY,
    redeemed_by INT UNSIGNED NOT NULL,
    redeemed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_redemption_coupon FOREIGN KEY (coupon_id) REFERENCES reward_coupons(id) ON DELETE CASCADE,
    CONSTRAINT fk_redemption_admin FOREIGN KEY (redeemed_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Preuves envoyées par les étudiants : les 100 points ne sont accordés qu'après revue admin.
CREATE TABLE IF NOT EXISTS course_completion_submissions (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    course_id    INT UNSIGNED NOT NULL,
    original_name VARCHAR(180) NOT NULL,
    mime_type    VARCHAR(100) NOT NULL,
    proof_size   INT UNSIGNED NOT NULL,
    proof_data   MEDIUMBLOB NOT NULL,
    status       ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    review_note  VARCHAR(250) NULL,
    submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at  TIMESTAMP NULL DEFAULT NULL,
    reviewed_by  INT UNSIGNED NULL,
    KEY idx_submission_status (status, submitted_at),
    KEY idx_submission_user_course (user_id, course_id),
    CONSTRAINT fk_submission_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_submission_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT fk_submission_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reward_admin_badge_awards (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    badge_key  VARCHAR(40) NOT NULL,
    admin_id   INT UNSIGNED NOT NULL,
    reason     VARCHAR(250) NOT NULL,
    awarded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_badge_award_user (user_id, awarded_at),
    CONSTRAINT fk_badge_award_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_badge_award_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Une même attribution peut être retirée puis refaite : conserver chaque événement d'audit.
SET @has_unique_badge_award := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'reward_admin_badge_awards'
      AND INDEX_NAME = 'uq_admin_badge_award'
      AND NON_UNIQUE = 0
);
SET @sql := IF(
    @has_unique_badge_award > 0,
    'ALTER TABLE reward_admin_badge_awards DROP INDEX uq_admin_badge_award, ADD INDEX idx_badge_award_user_key (user_id, badge_key)',
    'SELECT 1'
);
PREPARE badge_award_history_stmt FROM @sql;
EXECUTE badge_award_history_stmt;
DEALLOCATE PREPARE badge_award_history_stmt;

CREATE TABLE IF NOT EXISTS reward_point_adjustments (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    admin_id     INT UNSIGNED NOT NULL,
    delta_points INT NOT NULL,
    reason       VARCHAR(250) NOT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_point_adjustment_user (user_id, created_at),
    CONSTRAINT fk_point_adjustment_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_point_adjustment_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Articles cosmétiques : le solde reste calculé depuis les gains, achats et ajustements audités.
CREATE TABLE IF NOT EXISTS reward_shop_purchases (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    item_key     VARCHAR(48) NOT NULL,
    points_spent SMALLINT UNSIGNED NOT NULL,
    acquired_via_pass TINYINT(1) NOT NULL DEFAULT 0,
    purchased_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reward_shop_item (user_id, item_key),
    CONSTRAINT fk_reward_shop_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Identifie les articles obtenus gratuitement grâce au Pass, y compris sur une base existante.
SET @has_pass_purchase_marker := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'reward_shop_purchases'
      AND COLUMN_NAME = 'acquired_via_pass'
);
SET @sql := IF(
    @has_pass_purchase_marker = 0,
    'ALTER TABLE reward_shop_purchases ADD COLUMN acquired_via_pass TINYINT(1) NOT NULL DEFAULT 0 AFTER points_spent',
    'SELECT 1'
);
PREPARE reward_shop_pass_purchase_stmt FROM @sql;
EXECUTE reward_shop_pass_purchase_stmt;
DEALLOCATE PREPARE reward_shop_pass_purchase_stmt;

CREATE TABLE IF NOT EXISTS user_reward_loadouts (
    user_id    INT UNSIGNED NOT NULL PRIMARY KEY,
    avatar_key VARCHAR(48) NOT NULL DEFAULT 'avatar-default',
    frame_key  VARCHAR(48) NOT NULL DEFAULT 'frame-none',
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_reward_loadout_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Pass boutique légendaire : chaque fin validée ne peut en attribuer qu'un seul.
CREATE TABLE IF NOT EXISTS reward_shop_passes (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id             INT UNSIGNED NOT NULL,
    source_submission_id INT UNSIGNED NULL,
    granted_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at          DATETIME NOT NULL,
    celebrated_at       DATETIME NULL DEFAULT NULL,
    UNIQUE KEY uq_reward_shop_pass_submission (source_submission_id),
    KEY idx_reward_shop_pass_user_expiry (user_id, expires_at),
    KEY idx_reward_shop_pass_reveal (user_id, celebrated_at, id),
    CONSTRAINT fk_reward_shop_pass_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- La source de formation est conservée comme référence, mais sans FK pour
-- rester compatible avec les bases existantes et les passes manuels.
SET @has_pass_submission_fk := (
    SELECT COUNT(*)
    FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'reward_shop_passes'
      AND CONSTRAINT_NAME = 'fk_reward_shop_pass_submission'
);
SET @sql := IF(
    @has_pass_submission_fk > 0,
    'ALTER TABLE reward_shop_passes DROP FOREIGN KEY fk_reward_shop_pass_submission',
    'SELECT 1'
);
PREPARE reward_shop_pass_fk_stmt FROM @sql;
EXECUTE reward_shop_pass_fk_stmt;
DEALLOCATE PREPARE reward_shop_pass_fk_stmt;

ALTER TABLE reward_shop_passes
    MODIFY COLUMN source_submission_id INT UNSIGNED NULL;

-- Anciennes bases : colonnes du niveau/quiz sur users (ajoutées seulement si elles manquent).
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'level') = 0, 'ALTER TABLE users ADD COLUMN level VARCHAR(20) NULL', 'SELECT 1');
PREPARE quiz_stmt FROM @sql; EXECUTE quiz_stmt; DEALLOCATE PREPARE quiz_stmt;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'quiz_score') = 0, 'ALTER TABLE users ADD COLUMN quiz_score TINYINT UNSIGNED NULL', 'SELECT 1');
PREPARE quiz_stmt FROM @sql; EXECUTE quiz_stmt; DEALLOCATE PREPARE quiz_stmt;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'quiz_taken_at') = 0, 'ALTER TABLE users ADD COLUMN quiz_taken_at DATETIME NULL', 'SELECT 1');
PREPARE quiz_stmt FROM @sql; EXECUTE quiz_stmt; DEALLOCATE PREPARE quiz_stmt;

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

-- ---------- Module Candidature et suivi de carrière ----------
-- ---------- Candidatures des étudiants aux offres ----------
-- Une seule candidature par étudiant et par offre (UNIQUE user_id + offer_id).
-- offer_id en RESTRICT : une offre qui a reçu des candidatures ne peut pas être supprimée (la clôturer à la place).
CREATE TABLE IF NOT EXISTS applications (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    offer_id         INT UNSIGNED NOT NULL,
    cover_letter     TEXT NOT NULL,
    cv_file          VARCHAR(80) NULL,                 -- nom du fichier stocké dans storage/applications (hors dossier public)
    cv_original_name VARCHAR(160) NULL,                -- nom d’origine, affiché au téléchargement
    status           ENUM('Envoyée','En étude','Entretien','Acceptée','Refusée','Retirée') NOT NULL DEFAULT 'Envoyée',
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_application_user_offer (user_id, offer_id),
    KEY idx_application_status (status),
    KEY idx_application_offer (offer_id),
    CONSTRAINT fk_application_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    CONSTRAINT fk_application_offer FOREIGN KEY (offer_id) REFERENCES offers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Suivi de carrière : chronologie d’une candidature ----------
-- kind = status (changement de statut), interview (entretien planifié = rappel), note (commentaire / note perso).
CREATE TABLE IF NOT EXISTS application_events (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    application_id INT UNSIGNED NOT NULL,
    kind           ENUM('status','interview','note') NOT NULL,
    title          VARCHAR(160) NOT NULL,
    details        TEXT NULL,
    event_at       DATETIME NULL,                      -- date de l’entretien (kind = interview)
    author_id      INT UNSIGNED NULL,
    author_role    ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_event_application (application_id, created_at),
    KEY idx_event_interview (kind, event_at),
    CONSTRAINT fk_event_application FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    CONSTRAINT fk_event_author      FOREIGN KEY (author_id)      REFERENCES users(id)        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
