-- Ajoute les logos d’entreprise et les régions aux offres déjà enregistrées.
USE formation;

ALTER TABLE offers
    ADD COLUMN company_logo VARCHAR(255) NULL AFTER company,
    ADD COLUMN region VARCHAR(100) NOT NULL DEFAULT '' AFTER location,
    ADD KEY idx_offer_region_status (region, status);

-- Valeur de départ afin que les offres existantes soient immédiatement filtrables.
UPDATE offers SET region = location WHERE region = '' AND location <> '';
