<?php

declare(strict_types=1);

namespace Proma\Plugins\Collateral;

final class CollateralServiceProvider implements \PluginServiceProviderInterface
{
    public function register(\PluginManager $manager, array $manifest)
    {
        require_once __DIR__ . '/CollateralService.php';
        require_once __DIR__ . '/CollateralController.php';

        foreach ($manifest['routes'] as $route) {
            $manager->registerRoute($manifest['id'], $route['path'], $route['handler'], [
                'method' => $route['method'],
                'permission' => $route['permission'],
                'auth' => true,
            ]);
        }
        $manager->registerMenu($manifest['id'], [
            'route' => 'plugin/collateral',
            'label' => 'مرکز تضامین',
            'icon' => 'archive',
            'roles' => ['admin'],
            'permission' => 'plugin.proma-collateral.view',
        ]);
    }

    public function boot(\PluginManager $manager, array $manifest) {}
    public function install(\PluginManager $manager, array $manifest) {}
    public function activate(\PluginManager $manager, array $manifest) {}
    public function deactivate(\PluginManager $manager, array $manifest) {}
    public function update(\PluginManager $manager, array $manifest) {}
    public function uninstall(\PluginManager $manager, array $manifest, $purge = false) {}

    public function healthCheck(\PluginManager $manager, array $manifest)
    {
        \Model::fetch('SELECT id FROM plugin_collateral_items LIMIT 1');
        \Model::fetch('SELECT id FROM plugin_collateral_events LIMIT 1');
        return true;
    }
}
