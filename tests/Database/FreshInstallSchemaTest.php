<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$schema = str_replace("\r\n", "\n", (string) file_get_contents($root . '/database/proma-pay-install.sql'));
foreach ([
    'legal_referral_requests' => '2026_11_29_legal_referral_requests.sql',
    'user_mfa_factors' => '2026_11_29_staff_mfa.sql',
    'service_requests' => '2026_12_19_customer_service_requests.sql',
] as $table => $migration) {
    $definition = trim(str_replace("\r\n", "\n", (string) file_get_contents($root . '/database/migrations/' . $migration)));
    if (substr_count($schema, $definition) !== 1) {
        throw new RuntimeException('Canonical fresh-install schema must include the exact current definition of ' . $table);
    }
}
echo "FRESH_INSTALL_SCHEMA_CURRENT_OK\n";
