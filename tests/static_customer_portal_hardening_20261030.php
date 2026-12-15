<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$read = static function (string $path) use ($root): string {
    $value = file_get_contents($root . '/' . $path);
    if ($value === false) throw new RuntimeException('Missing file: ' . $path);
    return $value;
};
$assert = static function (bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
};

$contract = $read('app/models/Contract.php');
$portal = $read('app/controllers/PortalController.php');
$dashboard = $read('app/controllers/DashboardController.php');
$history = $read('app/views/portal/history.php');
$guaranteed = $read('app/views/portal/guaranteed.php');
$profile = $read('app/controllers/ProfileController.php');
$loginPolicy = $read('docs/security/CUSTOMER_LOGIN_POLICY.md');
$user = $read('app/models/User.php');

$guarantorStart = strpos($contract, 'public static function guaranteedForCustomer(');
$guarantorEnd = $guarantorStart === false ? false : strpos($contract, 'protected static function listWhere(', $guarantorStart);
$guarantorMethod = $guarantorStart !== false && $guarantorEnd !== false
    ? substr($contract, $guarantorStart, $guarantorEnd - $guarantorStart)
    : '';

$assert($guarantorMethod !== '' && strpos($guarantorMethod, 'cg.guarantor_id = ?') !== false, 'Guarantor listing is not scoped to the authenticated guarantor id.');
$assert(strpos($guarantorMethod, 'SELECT c.contract_number, c.status') !== false, 'Guarantor listing does not return only the minimum contract identity fields.');
$assert(strpos($guarantorMethod, 'c.contract_number LIKE ? ESCAPE') !== false, 'Guarantor search is not restricted to contract numbers.');
$assert(strpos($dashboard, "'givenGuarantees' => Contract::guaranteedForCustomer((int) $customerId, '', 1, 6)['items']") !== false, 'Customer dashboard still uses the general contract listing for guaranteed contracts.');
$assert(strpos($portal, "'givenGuarantees' => Contract::guaranteedForCustomer((int) Auth::id(), '', 1, 6)['items']") !== false, 'Customer contracts view still uses the general contract listing for guaranteed contracts.');
$assert(strpos($portal, 'SELECT c.contract_number, c.id AS contract_id, u.full_name, u.mobile') === false, 'Customer-owned contract view still fetches unnecessary guarantor contact identifiers.');
$assert(strpos($dashboard, 'SELECT c.contract_number, c.id AS contract_id, u.full_name, u.mobile') === false, 'Customer dashboard still fetches unnecessary guarantor contact identifiers.');
$assert(strpos($portal, "'portal/guaranteed'") !== false && strpos($portal, "Contract::guaranteedForCustomer(") !== false, 'Customer guarantee page does not use the restricted guarantor query.');
$assert(strpos($guaranteed, 'name="route" value="portal/guaranteed"') !== false && strpos($guaranteed, 'action="<?= e(url()) ?>"') !== false, 'Guarantee search form does not submit an explicit route from the application root.');
$assert(strpos($guaranteed, 'customer_name') === false && strpos($guaranteed, 'national_id') === false && strpos($guaranteed, 'mobile') === false, 'Guarantee page renders the contract owner’s personal identifiers.');
$assert(strpos($guaranteed, 'outstanding') === false && strpos($guaranteed, 'timeline') === false && strpos($guaranteed, 'contracts/show/') === false, 'Guarantee page exposes owner financial history or a contract detail link.');
$assert(strpos($guaranteed, 'دریافت فهرست ضمانت‌ها انجام نشد') !== false && strpos($guaranteed, 'ضمانتی برای حساب شما ثبت نشده است') !== false, 'Guarantee error and no-record states are not distinguished.');
$assert(strpos($history, 'action="<?= e(url()) ?>"') !== false && strpos($history, 'name="route" value="portal/history"') !== false, 'Purchase history filter does not submit its route explicitly from the application root.');
$assert(strpos($history, "url('portal/history', ['q' => $query ?: null, 'status' => $statusFilter ?: null, 'page' =>") !== false, 'Purchase history pagination does not preserve the active filters and route.');
$assert(strpos($profile, "Auth::role() === 'customer' && (int) $id !== (int) Auth::id()") !== false, 'Customer avatar file route does not enforce self-only access.');
$assert(strpos($user, 'substr($mobile, -4)') !== false && strpos($loginPolicy, 'رمز اولیه مشتری چهار رقم آخر شماره موبایل ثبت‌شده است.') !== false, 'The explicitly selected last-four-mobile initial customer password policy is not preserved in code and policy.');

echo "STATIC_CUSTOMER_PORTAL_HARDENING_20261030_OK\n";
