-- CareerPulse : Module « Candidature et suivi de carrière »
-- À importer une seule fois dans phpMyAdmin sur une base `formation` déjà installée
-- (une nouvelle installation via formation.sql inclut déjà ces tables).
USE formation;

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
