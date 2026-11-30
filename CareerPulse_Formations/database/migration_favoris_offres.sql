-- Ajoute les favoris d’offres pour une base formation déjà installée.
USE formation;

CREATE TABLE IF NOT EXISTS offer_favorites (
    user_id    INT UNSIGNED NOT NULL,
    offer_id   INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, offer_id),
    KEY idx_offer_favorites_offer (offer_id),
    CONSTRAINT fk_offer_favorites_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_offer_favorites_offer FOREIGN KEY (offer_id) REFERENCES offers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
