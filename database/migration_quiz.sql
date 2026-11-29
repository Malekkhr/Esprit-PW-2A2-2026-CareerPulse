-- Migration « Quiz de placement » : à exécuter UNE SEULE FOIS dans phpMyAdmin > SQL
-- sur une base `formation` déjà importée. (Facultatif : l'application ajoute ces colonnes
-- automatiquement lors du premier quiz si elles manquent.)
USE formation;

ALTER TABLE users
    ADD COLUMN level         VARCHAR(20)      NULL AFTER goal,         -- Débutant / Intermédiaire / Avancé (NULL = quiz pas encore passé)
    ADD COLUMN quiz_score    TINYINT UNSIGNED NULL AFTER level,        -- nombre de bonnes réponses
    ADD COLUMN quiz_taken_at DATETIME         NULL AFTER quiz_score;
