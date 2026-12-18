CREATE TABLE IF NOT EXISTS plugin_collateral_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    contract_id BIGINT UNSIGNED NOT NULL,
    kind ENUM('cheque','promissory','gold','other') NOT NULL,
    label VARCHAR(100) NOT NULL,
    initial_toman BIGINT UNSIGNED NOT NULL,
    valued_on DATE NOT NULL,
    due_on DATE NULL,
    storage_location VARCHAR(120) NULL,
    sayad_status ENUM('not_applicable','pending','registered','confirmed') NOT NULL,
    request_key CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    request_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (contract_id, id),
    INDEX (due_on, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS plugin_collateral_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    item_id BIGINT UNSIGNED NOT NULL,
    operation ENUM('created','received','moved','sayad_registered','sayad_confirmed') NOT NULL,
    actor_id BIGINT UNSIGNED NOT NULL,
    previous_location VARCHAR(120) NULL,
    next_location VARCHAR(120) NULL,
    reference VARCHAR(120) NULL,
    request_key CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    request_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (item_id, request_key),
    FOREIGN KEY (item_id) REFERENCES plugin_collateral_items(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
