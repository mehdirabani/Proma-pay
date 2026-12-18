CREATE TABLE IF NOT EXISTS plugin_treasury_accounts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    kind ENUM('cash','bank') NOT NULL,
    opening_toman BIGINT NOT NULL,
    opening_date DATE NOT NULL,
    actor_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS plugin_treasury_plans (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    request_key CHAR(32) NOT NULL UNIQUE,
    title VARCHAR(180) NOT NULL,
    kind ENUM('receipt','obligation','purchase') NOT NULL,
    amount_toman BIGINT UNSIGNED NOT NULL,
    due_date DATE NOT NULL,
    actor_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cancelled_by INT UNSIGNED NULL,
    cancelled_at DATETIME NULL,
    INDEX (due_date, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS plugin_treasury_movements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    request_key CHAR(32) NOT NULL UNIQUE,
    request_hash CHAR(64) NOT NULL,
    from_account BIGINT UNSIGNED NULL,
    to_account BIGINT UNSIGNED NULL,
    amount_toman BIGINT UNSIGNED NOT NULL,
    effective_date DATE NOT NULL,
    memo VARCHAR(180) NOT NULL,
    payment_source VARCHAR(50) NULL UNIQUE,
    payment_id BIGINT UNSIGNED NULL,
    plan_id BIGINT UNSIGNED NULL,
    reversal_of BIGINT UNSIGNED NULL UNIQUE,
    actor_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (from_account) REFERENCES plugin_treasury_accounts(id),
    FOREIGN KEY (to_account) REFERENCES plugin_treasury_accounts(id),
    FOREIGN KEY (plan_id) REFERENCES plugin_treasury_plans(id),
    FOREIGN KEY (reversal_of) REFERENCES plugin_treasury_movements(id),
    INDEX (effective_date, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS plugin_treasury_snapshots (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    request_key CHAR(32) NOT NULL UNIQUE,
    as_of DATE NOT NULL,
    projection MEDIUMTEXT NOT NULL,
    actor_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
