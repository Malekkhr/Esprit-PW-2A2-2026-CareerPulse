-- À exécuter une seule fois si la base `formation` existe déjà.
USE formation;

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
    purchased_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reward_shop_item (user_id, item_key),
    CONSTRAINT fk_reward_shop_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
    source_submission_id INT UNSIGNED NOT NULL,
    granted_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at          DATETIME NOT NULL,
    celebrated_at       DATETIME NULL DEFAULT NULL,
    UNIQUE KEY uq_reward_shop_pass_submission (source_submission_id),
    KEY idx_reward_shop_pass_user_expiry (user_id, expires_at),
    KEY idx_reward_shop_pass_reveal (user_id, celebrated_at, id),
    CONSTRAINT fk_reward_shop_pass_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reward_shop_pass_submission FOREIGN KEY (source_submission_id) REFERENCES course_completion_submissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
