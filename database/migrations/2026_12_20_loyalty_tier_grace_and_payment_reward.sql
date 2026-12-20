SET @loyalty_tier_grace_column_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'customer_loyalty_tiers'
      AND COLUMN_NAME = 'grace_days'
);
SET @loyalty_tier_grace_sql := IF(
    @loyalty_tier_grace_column_exists = 0,
    'ALTER TABLE customer_loyalty_tiers ADD COLUMN grace_days SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER benefits',
    'SELECT 1'
);
PREPARE loyalty_tier_grace_stmt FROM @loyalty_tier_grace_sql;
EXECUTE loyalty_tier_grace_stmt;
DEALLOCATE PREPARE loyalty_tier_grace_stmt;

CREATE TABLE IF NOT EXISTS customer_loyalty_tier_grace (
    customer_id BIGINT UNSIGNED PRIMARY KEY,
    tier_id BIGINT UNSIGNED NOT NULL,
    expires_at DATETIME NOT NULL,
    KEY idx_loyalty_tier_grace_expiry (expires_at, customer_id),
    CONSTRAINT fk_loyalty_tier_grace_customer FOREIGN KEY (customer_id) REFERENCES users (id),
    CONSTRAINT fk_loyalty_tier_grace_tier FOREIGN KEY (tier_id) REFERENCES customer_loyalty_tiers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO customer_point_rules
    (activity_key, title, description, source_type, points, is_active, sort_order, created_at)
VALUES
    ('installment_on_time_reward', 'پاداش خوش‌حسابی قسط', 'برای تسویهٔ کامل و معتبر قسط تا پایان روز سررسید.', 'system', 0, 0, 35, NOW());

INSERT INTO customer_point_rule_versions
    (rule_id, activity_key, activity_title, description, source_type, points, is_active, recorded_by, recorded_at)
SELECT r.id, r.activity_key, r.title, r.description, r.source_type, r.points, r.is_active, NULL, NOW()
FROM customer_point_rules r
WHERE r.activity_key = 'installment_on_time_reward'
  AND NOT EXISTS (SELECT 1 FROM customer_point_rule_versions v WHERE v.rule_id = r.id);
