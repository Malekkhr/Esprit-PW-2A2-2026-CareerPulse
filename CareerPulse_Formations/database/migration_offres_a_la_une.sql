-- À exécuter une seule fois sur une base CareerPulse déjà installée.
USE formation;

ALTER TABLE offers
    ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0 AFTER status;
