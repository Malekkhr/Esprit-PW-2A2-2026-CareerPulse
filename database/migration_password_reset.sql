-- À exécuter une seule fois si la base `formation` existe déjà.
USE formation;

CREATE TABLE IF NOT EXISTS password_resets (
    user_id      INT UNSIGNED NOT NULL PRIMARY KEY,
    code_hash    VARCHAR(255) NOT NULL,
    expires_at   DATETIME NOT NULL,
    attempts     TINYINT UNSIGNED NOT NULL DEFAULT 0,
    last_sent_at DATETIME NOT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
