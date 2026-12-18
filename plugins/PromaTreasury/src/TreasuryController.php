<?php

declare(strict_types=1);

namespace Proma\Plugins\Treasury;

use DateTimeImmutable;
use InvalidArgumentException;
use Throwable;

final class TreasuryController extends \Controller
{
    private const ROUTE = 'plugin/treasury';

    public function index(): void
    {
        $today = date('Y-m-d');
        $reserve = 0;
        $purchase = null;
        $statement = null;
        $capital = null;
        $page = 1;
        $error = null;
        try {
            $input = self::strings($_POST);
            if (\is_post()) {
                $this->onlyPost();
            }
            $reserve = TreasuryService::money($input['reserve'] ?? '0', true);
            $page = max(1, min(10000, (int) ($_GET['page'] ?? 1)));
            if (!empty($input['purchase_amount']) || !empty($input['purchase_date'])) {
                $date = TreasuryService::date($input['purchase_date'] ?? '');
                $end = (new DateTimeImmutable($today))->modify('+' . (TreasuryForecast::DAYS - 1) . ' days')->format('Y-m-d');
                if ($date < $today || $date > $end) {
                    throw new InvalidArgumentException('تاریخ خرید باید در افق ۱۳ هفته باشد.');
                }
                $purchase = ['date' => $date, 'amount' => TreasuryService::money($input['purchase_amount'] ?? '')];
            }
            if (!empty($input['statement_account'])) {
                $statement = ['id' => (int) $input['statement_account'], 'amount' => TreasuryService::money($input['statement_amount'] ?? '', true)];
            }
            if (isset($input['capital_inventory'])) {
                $capital = [
                    'inventory' => TreasuryService::money($input['capital_inventory'], true),
                    'receivables' => TreasuryService::money($input['capital_receivables'] ?? '', true),
                    'other_assets' => TreasuryService::money($input['capital_other_assets'] ?? '', true),
                    'liabilities' => TreasuryService::money($input['capital_liabilities'] ?? '', true),
                ];
            }
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
        }

        $data = TreasuryService::dashboard($today, $reserve, $purchase, true, $page);
        $data['statementDifference'] = null;
        if ($statement) {
            $matched = array_column($data['accounts'], 'balance', 'id');
            if (isset($matched[$statement['id']])) {
                $data['statementDifference'] = TreasuryForecast::add((int) $matched[$statement['id']], -$statement['amount']);
            } else {
                $error = 'حساب معتبر برای تطبیق انتخاب کنید.';
            }
        }
        $data['workingCapital'] = $capital && $data['accounts'] ? TreasuryForecast::add(
            $data['opening'],
            $capital['inventory'] + $capital['receivables'] + $capital['other_assets'] - $capital['liabilities']
        ) : null;
        $this->render('plugin:proma-treasury/dashboard', $data + [
            'title' => 'مرکز مدیریت نقدینگی',
            'canManage' => \PluginManager::can('plugin.proma-treasury.manage'),
            'today' => $today,
            'reserve' => $reserve,
            'purchase' => $purchase,
            'page' => $page,
            'inputError' => $error,
        ]);
    }

    public function account(): void { $this->write('account'); }
    public function movement(): void { $this->write('movement'); }
    public function reverse(): void { $this->write('reverse'); }
    public function plan(): void { $this->write('plan'); }
    public function cancelPlan(): void { $this->write('cancelPlan'); }
    public function snapshot(): void { $this->write('snapshot'); }

    private function write(string $operation): void
    {
        $this->onlyPost();
        \PluginManager::requirePermission('plugin.proma-treasury.view');
        \PluginManager::requirePermission('plugin.proma-treasury.manage');
        try {
            TreasuryService::$operation(self::strings($_POST), (int) \Auth::id());
            \set_flash('success', 'عملیات خزانه‌داری ثبت شد.');
        } catch (InvalidArgumentException $error) {
            \set_flash('error', $error->getMessage());
        } catch (Throwable $error) {
            \ErrorHandler::log('treasury_action', $error, 500);
            \set_flash('error', 'عملیات ثبت نشد. دوباره تلاش کنید.');
        }
        \redirect(self::ROUTE);
    }

    private static function strings(array $input): array
    {
        return array_filter($input, 'is_string');
    }
}
