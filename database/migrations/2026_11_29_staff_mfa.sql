CREATE TABLE IF NOT EXISTS user_mfa_factors (
    user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    secret_ciphertext TEXT NOT NULL,
    recovery_codes_json TEXT NOT NULL,
    last_used_step BIGINT NULL,
    enabled_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    KEY idx_user_mfa_enabled (enabled_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
