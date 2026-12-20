CREATE TABLE IF NOT EXISTS customer_point_rule_versions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rule_id BIGINT UNSIGNED NOT NULL,
    activity_key VARCHAR(80) NOT NULL,
    activity_title VARCHAR(150) NOT NULL,
    description VARCHAR(255) NULL,
    source_type VARCHAR(20) NOT NULL,
    points INT UNSIGNED NOT NULL,
    is_active TINYINT(1) NOT NULL,
    recorded_by BIGINT UNSIGNED NULL,
    recorded_at DATETIME NOT NULL,
    KEY idx_point_rule_versions_rule (rule_id, id),
    CONSTRAINT fk_point_rule_versions_rule FOREIGN KEY (rule_id) REFERENCES customer_point_rules (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @loyalty_rule_version_column_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'customer_point_ledger'
      AND COLUMN_NAME = 'rule_version_id'
);
SET @loyalty_rule_version_sql := IF(
    @loyalty_rule_version_column_exists = 0,
    'ALTER TABLE customer_point_ledger ADD COLUMN rule_version_id BIGINT UNSIGNED NULL AFTER rule_id, ADD KEY idx_point_ledger_rule_version (rule_version_id), ADD CONSTRAINT fk_point_ledger_rule_version FOREIGN KEY (rule_version_id) REFERENCES customer_point_rule_versions (id)',
    'SELECT 1'
);
PREPARE loyalty_rule_version_stmt FROM @loyalty_rule_version_sql;
EXECUTE loyalty_rule_version_stmt;
DEALLOCATE PREPARE loyalty_rule_version_stmt;

INSERT INTO customer_point_rule_versions
    (rule_id, activity_key, activity_title, description, source_type, points, is_active, recorded_by, recorded_at)
SELECT r.id, r.activity_key, r.title, r.description, r.source_type, r.points, r.is_active, NULL, NOW()
FROM customer_point_rules r
WHERE NOT EXISTS (SELECT 1 FROM customer_point_rule_versions v WHERE v.rule_id = r.id)
ORDER BY r.id;
