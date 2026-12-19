<?php

declare(strict_types=1);

namespace Proma\Plugins\Collateral;

use InvalidArgumentException;
use Throwable;

final class CollateralController extends \Controller
{
    private const ROUTE = 'plugin/collateral';
    private const VIEW = 'plugin.proma-collateral.view';
    private const MANAGE = 'plugin.proma-collateral.manage';

    public function index(): void
    {
        $this->authorize();
        $this->dashboard();
    }

    public function detail(string $id): void
    {
        $this->authorize();
        $this->item($id);
    }

    public function create(): void
    {
        $this->authorize(true);
        $input = array_filter($_POST, 'is_string');
        try {
            $id = CollateralService::create($input, (int) \Auth::id());
        } catch (InvalidArgumentException $error) {
            http_response_code(422);
            $this->dashboard($input, $error->getMessage());
            return;
        } catch (Throwable $error) {
            \ErrorHandler::log('collateral_create', new \RuntimeException(get_class($error)), 500);
            \set_flash('error', 'ثبت ضمانت انجام نشد. دوباره تلاش کنید.');
            \redirect(self::ROUTE);
            return;
        }
        \set_flash('success', 'ضمانت ثبت شد.');
        \redirect(self::ROUTE . '/view/' . $id);
    }

    public function update(string $id): void
    {
        $this->authorize(true);
        $input = array_filter($_POST, 'is_string');
        try {
            CollateralService::update($id, $input, (int) \Auth::id());
        } catch (InvalidArgumentException $error) {
            http_response_code(422);
            $this->item($id, $error->getMessage());
            return;
        } catch (Throwable $error) {
            \ErrorHandler::log('collateral_update', new \RuntimeException(get_class($error)), 500);
            \set_flash('error', 'عملیات ثبت نشد. دوباره تلاش کنید.');
            \redirect(self::ROUTE);
            return;
        }
        \set_flash('success', 'گردش ضمانت ثبت شد.');
        \redirect(self::ROUTE . '/view/' . $id);
    }

    private function dashboard(array $input = [], ?string $error = null): void
    {
        $filters = [
            'all' => 'همهٔ تضامین',
            'incomplete' => 'ناقص',
            'due' => 'سررسیدها',
            'legacy' => 'اسناد قرارداد',
            'merchant' => 'چک فروشندگان',
        ];
        $requested = $_GET['queue'] ?? 'all';
        $queue = is_string($requested) && isset($filters[$requested]) ? $requested : 'all';
        $page = $this->page();
        $canManage = \PluginManager::can(self::MANAGE);
        $showForm = $canManage && ($error !== null || ($_GET['entry'] ?? null) === 'new');
        $rows = [];
        if (!$showForm) {
            $rows = in_array($queue, ['legacy', 'merchant'], true)
                ? CollateralService::sourceRows($queue, $page)
                : CollateralService::listItems($queue, $page);
        }
        $this->render('plugin:proma-collateral/dashboard', [
            'title' => 'مرکز تضامین',
            'route' => self::ROUTE,
            'canManage' => $canManage,
            'showForm' => $showForm,
            'queue' => $queue,
            'filters' => $filters,
            'rows' => array_slice($rows, 0, CollateralService::PAGE_SIZE),
            'page' => $page,
            'hasNext' => count($rows) > CollateralService::PAGE_SIZE && $page < 10000,
            'input' => $input,
            'inputError' => $error,
        ]);
    }

    private function item(string $id, ?string $error = null): void
    {
        $page = $this->page();
        $item = CollateralService::detail($id, $page);
        if (!$item) {
            \ErrorHandler::abort(404);
            return;
        }
        $this->render('plugin:proma-collateral/detail', [
            'title' => 'گردش ضمانت',
            'route' => self::ROUTE,
            'canManage' => \PluginManager::can(self::MANAGE),
            'item' => $item,
            'events' => array_slice($item['events'], 0, CollateralService::PAGE_SIZE),
            'page' => $page,
            'hasNext' => count($item['events']) > CollateralService::PAGE_SIZE && $page < 10000,
            'inputError' => $error,
        ]);
    }

    private function page(): int
    {
        $page = $_GET['page'] ?? '1';
        return is_string($page) && preg_match('/\A[1-9][0-9]{0,4}\z/', $page) ? min(10000, (int) $page) : 1;
    }

    private function authorize(bool $write = false): void
    {
        header('Cache-Control: no-store');
        if (\Auth::role() !== 'admin') {
            \ErrorHandler::abort(403);
        }
        \PluginManager::requirePermission(self::VIEW);
        if ($write) {
            \PluginManager::requirePermission(self::MANAGE);
            $this->onlyPost();
        }
    }
}
