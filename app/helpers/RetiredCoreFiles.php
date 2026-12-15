<?php

/**
 * Paths that may be removed by a Core update after retired modules and the
 * old root-level WooCommerce source tree were moved out of the Core package.
 * Keep this list narrow: update manifests may not delete arbitrary runtime files.
 */
final class RetiredCoreFiles
{
    /** Exact former paths only; custom files in these folders stay untouched. */
    public static function relocations(): array
    {
        static $paths;
        return $paths ??= require dirname(__DIR__, 2) . '/config/relocated-core-files.php';
    }

    private const PREFIXES = [
        'laravel/',
        'wordpress-plugins/',
    ];

    private const FILES = [
        'controllers/EcommerceController.php',
        'models/Ecommerce.php',
        'views/ecommerce/add-product.php',
        'views/ecommerce/cart.php',
        'views/ecommerce/checkout.php',
        'views/ecommerce/installment-request.php',
        'views/ecommerce/landing.php',
        'views/ecommerce/my-orders.php',
        'views/ecommerce/orders.php',
        'views/ecommerce/payment.php',
        'views/ecommerce/product.php',
        'views/ecommerce/products.php',
        'views/ecommerce/shop.php',
        'database/migrations/2026_07_10_ecommerce_module.sql',
        'database/migrations/2026_07_11_ecommerce_feature_flags.sql',
        'database/migrations/2026_07_11_ecommerce_order_review_fields.sql',
    ];

    public static function allows($path)
    {
        $path = str_replace('\\', '/', (string) $path);
        if ($path === '' || $path[0] === '/' || preg_match('/^[a-z]:/i', $path)) {
            return false;
        }
        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.' || $part === '..') {
                return false;
            }
        }

        if (isset(self::relocations()[$path])) {
            return true;
        }

        foreach (self::PREFIXES as $prefix) {
            if (strpos($path, $prefix) === 0) {
                return true;
            }
        }
        foreach (self::FILES as $file) {
            if ($path === $file) {
                return true;
            }
        }
        return false;
    }

    /** Return the deepest directory that may be pruned after a retired file is removed. */
    public static function pruneBoundary($path)
    {
        $path = strtolower(str_replace('\\', '/', (string) $path));
        foreach (self::relocations() as $oldPath => $newPath) {
            if (strtolower($oldPath) === $path) {
                return explode('/', $oldPath, 2)[0];
            }
        }
        if (strpos($path, 'laravel/') === 0) {
            return 'laravel';
        }
        if (strpos($path, 'wordpress-plugins/') === 0) {
            return 'wordpress-plugins';
        }
        if (strpos($path, 'views/ecommerce/') === 0) {
            return 'views/ecommerce';
        }
        return null;
    }
}
