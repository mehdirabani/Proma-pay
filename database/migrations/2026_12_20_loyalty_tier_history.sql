CREATE TABLE IF NOT EXISTS customer_loyalty_tier_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id BIGINT UNSIGNED NOT NULL,
    from_tier_id BIGINT UNSIGNED NULL,
    from_tier_title VARCHAR(100) NULL,
    to_tier_id BIGINT UNSIGNED NULL,
    to_tier_title VARCHAR(100) NULL,
    points_at_change BIGINT UNSIGNED NOT NULL,
    event_type VARCHAR(16) NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_loyalty_tier_history_customer (customer_id, id),
    CONSTRAINT fk_loyalty_tier_history_customer FOREIGN KEY (customer_id) REFERENCES users (id),
    CONSTRAINT fk_loyalty_tier_history_from FOREIGN KEY (from_tier_id) REFERENCES customer_loyalty_tiers (id),
    CONSTRAINT fk_loyalty_tier_history_to FOREIGN KEY (to_tier_id) REFERENCES customer_loyalty_tiers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO customer_loyalty_tier_history
    (customer_id, to_tier_id, to_tier_title, points_at_change, event_type, created_at)
SELECT balance.customer_id, tier.id, tier.title, balance.points, 'baseline', NOW()
FROM (
    SELECT customer_id, SUM(points) AS points
    FROM customer_point_ledger
    GROUP BY customer_id
    HAVING SUM(points) > 0
) AS balance
JOIN users AS customer ON customer.id = balance.customer_id AND customer.role = 'customer'
JOIN customer_loyalty_tiers AS tier ON tier.id = (
    SELECT eligible.id
    FROM customer_loyalty_tiers AS eligible
    WHERE eligible.is_active = 1 AND eligible.min_points <= balance.points
    ORDER BY eligible.min_points DESC, eligible.sort_order DESC, eligible.id DESC
    LIMIT 1
)
WHERE NOT EXISTS (
    SELECT 1 FROM customer_loyalty_tier_history AS history WHERE history.customer_id = balance.customer_id
);
