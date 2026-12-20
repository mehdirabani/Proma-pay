SET @loyalty_tier_benefits_column_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'customer_loyalty_tiers'
      AND COLUMN_NAME = 'benefits'
);
SET @loyalty_tier_benefits_sql := IF(
    @loyalty_tier_benefits_column_exists = 0,
    'ALTER TABLE customer_loyalty_tiers ADD COLUMN benefits VARCHAR(500) NULL AFTER description',
    'SELECT 1'
);
PREPARE loyalty_tier_benefits_stmt FROM @loyalty_tier_benefits_sql;
EXECUTE loyalty_tier_benefits_stmt;
DEALLOCATE PREPARE loyalty_tier_benefits_stmt;
