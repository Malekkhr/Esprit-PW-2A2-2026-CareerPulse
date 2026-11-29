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
