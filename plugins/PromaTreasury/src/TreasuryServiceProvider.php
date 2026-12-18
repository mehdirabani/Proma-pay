<?php

namespace Proma\Plugins\Treasury;

final class TreasuryServiceProvider implements \PluginServiceProviderInterface
{
    public function register(\PluginManager $manager, array $manifest)
    {
        require_once __DIR__ . '/TreasuryForecast.php';
        require_once __DIR__ . '/TreasuryService.php';
        require_once __DIR__ . '/TreasuryController.php';

        foreach ($manifest['routes'] as $route) {
            $manager->registerRoute($manifest['id'], $route['path'], $route['handler'], [
                'method' => $route['method'],
                'permission' => $route['permission'],
                'auth' => true,
            ]);
        }
        $manager->registerMenu($manifest['id'], [
            'route' => 'plugin/treasury',
            'label' => 'خزانه‌داری',
            'icon' => 'credit-card',
            'roles' => ['admin', 'operator'],
            'permission' => 'plugin.proma-treasury.view',
        ]);
    }

    public function boot(\PluginManager $manager, array $manifest) {}
    public function install(\PluginManager $manager, array $manifest) {}
    public function activate(\PluginManager $manager, array $manifest) {}
    public function deactivate(\PluginManager $manager, array $manifest) {}
    public function update(\PluginManager $manager, array $manifest) {}

    public function uninstall(\PluginManager $manager, array $manifest, $purge = false)
    {
        // Preserve the treasury history when uninstalling.
    }

    public function healthCheck(\PluginManager $manager, array $manifest)
    {
        foreach (['accounts', 'movements', 'plans', 'snapshots'] as $table) {
            \Model::fetch("SELECT id FROM plugin_treasury_{$table} LIMIT 1");
        }
        return true;
    }
}
