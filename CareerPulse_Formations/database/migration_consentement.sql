-- À exécuter une seule fois sur une base CareerPulse déjà installée.
USE formation;
ALTER TABLE users
    ADD COLUMN consent_at DATETIME NULL,
    ADD COLUMN consent_version VARCHAR(20) NULL;
