SET @early_reward_column_exists := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'installments'
    AND COLUMN_NAME = 'early_reward_enabled'
);
SET @early_reward_sql := IF(
  @early_reward_column_exists = 0,
  'ALTER TABLE installments ADD COLUMN early_reward_enabled TINYINT(1) DEFAULT NULL AFTER is_custom',
  'SELECT 1'
);
PREPARE early_reward_stmt FROM @early_reward_sql;
EXECUTE early_reward_stmt;
DEALLOCATE PREPARE early_reward_stmt;
