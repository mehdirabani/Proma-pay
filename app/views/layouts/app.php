<?php
$user = Auth::user();
$settings = Settings::allKeyed();
$route = trim(urldecode((string) ($_GET['route'] ?? 'dashboard')), '/');
$usesServiceWorkspace = $route === 'service-requests' || str_starts_with($route, 'service-requests/');
$unreadNotifications = Notification::unreadCount(Auth::id());
$unreadMessages = Chat::unreadCount(Auth::id());
$pendingIdentityReviews = 0;
$pendingReceiptReviews = 0;
$pendingProfileReviews = 0;
if (Auth::role() === 'admin') {
    $pendingIdentityReviews = IdentityDocument::pendingCount();
    $pendingReceiptReviews = PaymentReceipt::pendingCount();
    $pendingProfileReviews = ProfileRequest::countByStatus('pending');
}
$pendingReviewCount = $pendingIdentityReviews + $pendingReceiptReviews + $pendingProfileReviews;
$notifications = Notification::latest(Auth::id(), 6);
$latestNotificationId = Notification::latestId(Auth::id());
$notificationSoundEnabled = (int) ($settings['notifications_sound_enabled'] ?? 1);
$notificationSoundVolume = max(0, min(1, (float) ($settings['notifications_sound_volume'] ?? '0.45')));
$notificationTone = static function ($type) {
    $map = [
        'payment' => 'success',
        'payment_receipt' => 'warning',
        'legal' => 'danger',
        'chat' => 'info',
        'calendar' => 'primary',
        'identity' => 'warning',
    ];
    return $map[$type] ?? 'primary';
};
$systemName = $settings['system_name'] ?? app_config('app_name', 'پروما');
$logoText = $settings['logo_text'] ?? $systemName;
$logoPath = trim((string) ($settings['logo_path'] ?? ''));
$logoIconPath = trim((string) ($settings['logo_icon_path'] ?? ''));
$faviconPath = trim((string) ($settings['favicon_path'] ?? ''));
$appIconPath = $logoIconPath ?: $faviconPath;
$compactLogoPath = $logoIconPath ?: $logoPath;
$logoInitial = mb_substr($logoText ?: $systemName, 0, 1, 'UTF-8') ?: 'پ';
$renderFullLogo = static function () use ($logoPath, $logoIconPath, $logoText, $logoInitial) {
    ob_start();
    if ($logoPath !== '') {
        ?><img class="proma-uploaded-logo" src="<?= e(asset_url($logoPath)) ?>" alt="<?= e($logoText) ?>"><?php
    } else {
        if ($logoIconPath !== '') {
            ?><img class="proma-uploaded-logo sm" src="<?= e(asset_url($logoIconPath)) ?>" alt="<?= e($logoText) ?>"><?php
        } else {
            ?><span class="proma-logo-mark"><?= e($logoInitial) ?></span><?php
        }
        ?><span><?= e($logoText) ?></span><?php
    }
    return trim(ob_get_clean());
};
$renderCompactLogo = static function () use ($compactLogoPath, $logoText, $logoInitial) {
    ob_start();
    if ($compactLogoPath !== '') {
        ?><img class="proma-uploaded-logo sm" src="<?= e(asset_url($compactLogoPath)) ?>" alt="<?= e($logoText) ?>"><?php
    } else {
        ?><span class="proma-logo-mark sm"><?= e($logoInitial) ?></span><?php
    }
    return trim(ob_get_clean());
};
$footerText = $settings['footer_text'] ?? 'پروما پی سامانه جامع پرداخت';
$sprite = template_asset_url('svg/icon-sprite.svg');
$needsContractTemplateEditor = $route === 'settings/contracts/template'
    || (str_starts_with($route, 'settings/contracts') && (($section ?? '') === 'template'));
$needsCharts = in_array($route, ['dashboard', 'customers', 'contracts', 'risk/portfolio', 'risk/portfolioDetail'], true)
    || str_starts_with($route, 'plugin/accounting');
$needsRichEditor = str_starts_with($route, 'contracts/show/')
    || $needsContractTemplateEditor
    || $route === 'plugin/repair/settings'
    || ($route === 'settings' && (($_GET['tab'] ?? '') === 'contracts'));
$userInitial = mb_substr($user['full_name'] ?? 'ک', 0, 1, 'UTF-8');
$userAvatarKey = avatar_key_for($user['avatar_key'] ?? null, $user['id'] ?? ($user['full_name'] ?? ''));
$canViewUsers = Auth::canViewUsers();
$nav = [];
if (Auth::role() === 'admin') {
    $nav = [
        ['dashboard', 'داشبورد', 'stroke-home', 'fill-home'],
        ['customers', 'مشتریان', 'stroke-user', 'fill-user'],
        ['contracts', 'قراردادها', 'stroke-project', 'fill-project'],
        ['installments', 'اقساط', 'stroke-file', 'fill-file'],
        ['overdue', 'سررسید گذشته', 'stroke-board', 'fill-board'],
        ['collections', 'مرکز عملیات وصول', 'stroke-board', 'fill-board'],
        ['payments', 'پرداخت‌ها', 'stroke-ecommerce', 'fill-ecommerce'],
        ['service-requests/queue', 'درخواست‌های پشتیبانی', 'stroke-chat', 'fill-chat'],
        ['financial-reconciliation', 'مرکز تطبیق مالی', 'stroke-board', 'fill-board'],
        ['risk', 'ریسک اعتباری مشتری', 'stroke-user', 'fill-user'],
        ['risk/portfolio', 'تحلیل ریسک پرتفوی', 'stroke-board', 'fill-board'],
        ['origination', 'درخواست‌های اعتبار', 'stroke-board', 'fill-board'],
        ['legal', 'حقوقی و شکایت‌ها', 'stroke-file', 'fill-file', [
            ['legal', 'پرونده‌های حقوقی'],
            ['legal/referred', 'پرونده‌های ارجاع‌شده'],
            ['legal/eligible', 'واجد شرایط بررسی حقوقی'],
            ['legal/costs', 'تأیید و پرداخت هزینه‌های حقوقی'],
            ['legal/lawyerPayments', 'تسویه حساب وکلا'],
        ]],
        ['review', 'بررسی موارد ارسالی', 'stroke-task', 'fill-task'],
        ['notifications', 'اعلان‌ها', 'stroke-task', 'fill-task'],
        ['chat', 'گفت‌وگو', 'stroke-chat', 'fill-chat'],
        ['calendar', 'تقویم رویدادها', 'stroke-task', 'fill-task'],
        ['users', 'کاربران', 'stroke-user', 'fill-user'],
        ['loyalty', 'باشگاه امتیاز مشتریان', 'stroke-award', 'fill-award'],
        ['ai', 'تحلیل هوشمند', 'stroke-learning', 'fill-learning'],
        ['file-manager', 'مدیریت فایل', 'stroke-file', 'fill-file'],
        ['system-health', 'سلامت سامانه', 'stroke-board', 'fill-board'],
        ['plugins', 'پلاگین‌ها', 'stroke-others', 'fill-others'],
        ['settings', 'تنظیمات', 'stroke-others', 'fill-others', [
            ['settings', 'تنظیمات عمومی'],
            ['settings/contracts', 'تنظیمات قراردادها'],
            ['portal-banners', 'بنرهای پنل مشتری'],
        ]],
    ];
} elseif (PluginManager::roleLandingRoute(Auth::role()) !== null) {
    $nav = [
        ['dashboard', 'داشبورد', 'stroke-home', 'fill-home'],
        ['notifications', 'اعلان‌ها', 'stroke-task', 'fill-task'],
        ['chat', 'گفت‌وگو', 'stroke-chat', 'fill-chat'],
    ];
} elseif (Auth::role() === 'operator') {
    $nav = [
        ['collections', 'مرکز عملیات وصول', 'stroke-board', 'fill-board'],
        ['financial-reconciliation', 'مرکز تطبیق مالی', 'stroke-board', 'fill-board'],
        ['overdue', 'سررسید گذشته', 'stroke-board', 'fill-board'],
        ['contracts', 'قراردادها', 'stroke-project', 'fill-project'],
        ['calendar', 'تقویم رویدادها', 'stroke-task', 'fill-task'],
        ['notifications', 'اعلان‌ها', 'stroke-task', 'fill-task'],
        ['chat', 'گفت‌وگو', 'stroke-chat', 'fill-chat'],
    ];
} elseif (Auth::role() === 'lawyer') {
    $nav = [
        ['dashboard', 'داشبورد', 'stroke-home', 'fill-home'],
        ['legal', 'حقوقی و شکایت‌ها', 'stroke-file', 'fill-file', [
            ['legal', 'پرونده‌های حقوقی'],
            ['legal/referred', 'پرونده‌های ارجاع‌شده'],
            ['legal/eligible', 'واجد شرایط بررسی حقوقی'],
            ['legal/costs', 'هزینه‌های حقوقی پرونده‌های من'],
            ['legal/lawyerPayments', 'صورت‌حساب وکیل'],
        ]],
        ['calendar', 'تقویم رویدادها', 'stroke-task', 'fill-task'],
        ['notifications', 'اعلان‌ها', 'stroke-task', 'fill-task'],
        ['chat', 'گفت‌وگو', 'stroke-chat', 'fill-chat'],
    ];
    if ($canViewUsers) {
        array_splice($nav, 2, 0, [['users', 'کاربران', 'stroke-user', 'fill-user']]);
    }
} else {
    $nav = [
        ['dashboard', 'داشبورد', 'stroke-home', 'fill-home'],
        ['portal/contracts', 'قراردادها', 'stroke-project', 'fill-project'],
        ['installments/panel', 'اقساط', 'stroke-file', 'fill-file'],
        ['portal/history', 'سوابق خرید', 'stroke-ecommerce', 'fill-ecommerce'],
        ['portal/guaranteed', 'ضمانت‌ها', 'stroke-board', 'fill-board'],
        ['service-requests', 'مرکز خدمات', 'stroke-chat', 'fill-chat'],
        ['notifications', 'اعلان‌ها', 'stroke-task', 'fill-task'],
        ['calendar', 'تقویم', 'stroke-task', 'fill-task'],
        ['chat', 'گفت‌وگو', 'stroke-chat', 'fill-chat'],
    ];
}
$mobileNav = [
    'admin' => [
        ['dashboard', 'خانه', 'home'],
        ['contracts', 'قراردادها', 'file-text'],
        ['overdue', 'پیگیری', 'clock'],
        ['legal', 'حقوقی', 'briefcase'],
        ['settings', 'تنظیمات', 'settings'],
    ],
    'operator' => [
        ['dashboard', 'خانه', 'home'],
        ['overdue', 'صف تماس', 'phone-call'],
        ['contracts', 'قراردادها', 'file-text'],
        ['calendar', 'تقویم', 'calendar'],
        ['chat', 'گفت‌وگو', 'message-circle'],
    ],
    'lawyer' => [
        ['dashboard', 'خانه', 'home'],
        ['legal', 'پرونده‌های حقوقی', 'briefcase'],
        ['calendar', 'جلسات', 'calendar'],
        ['notifications', 'اعلان‌ها', 'bell'],
        ['profile', 'پروفایل', 'user'],
    ],
    'customer' => [
        ['dashboard', 'خانه', 'home'],
        ['portal/contracts', 'قراردادها', 'file-text'],
        ['installments/panel', 'اقساط', 'credit-card'],
        ['portal/history', 'سوابق', 'clock'],
        ['profile', 'حساب من', 'user'],
    ],
][Auth::role()] ?? [];
$pluginMenus = [];
$pluginPageAssets = [];
if (class_exists('PluginManager')) {
    try {
        $pluginMenus = PluginManager::boot()->menus();
        $pluginMenuGroups = [];
        foreach ($pluginMenus as $pluginMenu) {
            $allowedRoles = (array) ($pluginMenu['roles'] ?? []);
            if ($allowedRoles ? !in_array(Auth::role(), $allowedRoles, true) : Auth::role() !== 'admin') {
                continue;
            }
            if (!empty($pluginMenu['permission']) && !PluginManager::can($pluginMenu['permission'])) {
                continue;
            }
            $pluginId = (string) ($pluginMenu['plugin_id'] ?? 'plugin');
            if (!isset($pluginMenuGroups[$pluginId])) {
                $record = class_exists('PluginRegistry') ? PluginRegistry::find($pluginId) : null;
                $pluginMenuGroups[$pluginId] = [
                    'label' => trim((string) ($pluginMenu['group_label'] ?? '')) ?: trim((string) ($record['name'] ?? '')) ?: $pluginId,
                    'route' => (string) $pluginMenu['route'],
                    'children' => [],
                ];
            }
            $pluginMenuGroups[$pluginId]['children'][] = [(string) $pluginMenu['route'], (string) $pluginMenu['label']];
            if (count($mobileNav) < 5) {
                $mobileNav[] = [(string) $pluginMenu['route'], (string) $pluginMenu['label'], 'package'];
            }
        }
        foreach ($pluginMenuGroups as $pluginMenuGroup) {
            $nav[] = [$pluginMenuGroup['route'], $pluginMenuGroup['label'], 'stroke-others', 'fill-others', $pluginMenuGroup['children']];
        }
    } catch (Throwable $e) {
        $pluginMenus = [];
    }
}
if (class_exists('PluginManager')) {
    try {
        $pluginPageAssets = PluginManager::boot()->assetsForRoute($route);
    } catch (Throwable $e) {
        $pluginPageAssets = [];
    }
}
$sidebarIcon = static function (array $item, string $sprite, bool $filled = false): string {
    if ($filled) return '';
    $icons = ['dashboard' => 'grid', 'customers' => 'users', 'contracts' => 'file-text',
        'installments' => 'calendar', 'payments' => 'credit-card', 'overdue' => 'clock',
        'legal' => 'briefcase', 'lawyer' => 'briefcase', 'review' => 'check-square',
        'notifications' => 'bell', 'chat' => 'message-circle', 'calendar' => 'calendar',
        'users' => 'users', 'medals' => 'award', 'loyalty' => 'award', 'settings' => 'settings', 'ai' => 'activity',
        'file-manager' => 'folder', 'system-health' => 'activity', 'plugins' => 'package',
        'portal' => 'user', 'profile-reviews' => 'user-check'];
    $icons['financial-reconciliation'] = 'activity';
    $routeKey = explode('/', (string) ($item[0] ?? ''))[0];
    return '<i data-feather="' . e($icons[$routeKey] ?? 'layers') . '" aria-hidden="true"></i>';
};
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow, noarchive">
  <title><?= e($title ?? $systemName) ?></title>
  <link rel="manifest" href="<?= e(url('manifest')) ?>">
  <link rel="icon" href="<?= e($faviconPath ? asset_url($faviconPath) : template_asset_url('images/favicon.png')) ?>">
  <link rel="apple-touch-icon" href="<?= e($appIconPath ? asset_url($appIconPath) : template_asset_url('images/favicon.png')) ?>">
  <link rel="stylesheet" href="<?= e(template_asset_url('css/font-awesome.css')) ?>">
  <link rel="stylesheet" href="<?= e(template_asset_url('css/vendors/themify.css')) ?>">
  <link rel="stylesheet" href="<?= e(template_asset_url('css/vendors/feather-icon.css')) ?>">
  <?php if ($needsRichEditor): ?><link rel="stylesheet" href="<?= e(template_asset_url('css/vendors/quill.snow.css')) ?>">
  <link rel="stylesheet" href="<?= e(template_asset_url('css/vendors/quill.bubble.css')) ?>"><?php endif; ?>
  <link rel="stylesheet" href="<?= e(template_asset_url('css/vendors/animate.css')) ?>">
  <link rel="stylesheet" href="<?= e(template_asset_url('css/vendors/bootstrap.rtl.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(template_asset_url('css/style.css')) ?>">
  <link id="color" rel="stylesheet" href="<?= e(template_asset_url('css/color-1.css')) ?>" media="screen">
   <link rel="stylesheet" href="<?= e(template_asset_url('css/responsive.css')) ?>">
   <link rel="stylesheet" href="<?= e(asset_url('assets/css/app.css')) ?>">
   <link rel="stylesheet" href="<?= e(asset_url('assets/css/design-system/tokens.css')) ?>">
   <?php foreach ($pluginPageAssets as $pluginAsset): ?><?php if (($pluginAsset['type'] ?? '') === 'css'): ?><link rel="stylesheet" href="<?= e(asset_url($pluginAsset['path'])) ?>"><?php endif; ?><?php endforeach; ?>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/forms.css')) ?>">
  <?php if ($usesServiceWorkspace): ?><link rel="stylesheet" href="<?= e(asset_url('assets/css/components/service-requests.css')) ?>"><?php endif; ?>
  <?php if (str_starts_with($route, 'contracts/show/')): ?><link rel="stylesheet" href="<?= e(asset_url('assets/css/components/payment-report.css')) ?>"><?php endif; ?>
  <?php if (str_starts_with($route, 'financial-reconciliation')): ?><link rel="stylesheet" href="<?= e(asset_url('assets/css/components/financial-reconciliation.css')) ?>"><?php endif; ?>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/layout.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/responsive.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/panels.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/contract-settings.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/role-redesign.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/v2-system.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/mobile-first.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/v7-system.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/v7-reference-rhythm.css') . '&rhythm=6') ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/customer-experience.css') . '&customer-ui=1') ?>">
  <?php if (str_starts_with($route, 'risk/portfolio')): ?><link rel="stylesheet" href="<?= e(asset_url('assets/css/pages/portfolio-analytics.css')) ?>"><?php endif; ?>
  <?php if ($route === 'legal/costs'): ?><link rel="stylesheet" href="<?= e(asset_url('assets/css/pages/legal-costs.css')) ?>"><?php endif; ?>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/accessibility.css')) ?>">
  <?php if ($needsCharts): ?><script src="<?= e(asset_url('assets/vendor/chart.umd.min.js')) ?>" defer></script><?php endif; ?>
</head>
<body class="proma-v2 proma-v2-role-<?= e(Auth::role()) ?>" data-user-id="<?= (int) Auth::id() ?>" data-notification-sound="<?= $notificationSoundEnabled ? '1' : '0' ?>" data-notification-volume="<?= e($notificationSoundVolume) ?>">
  <a class="proma-skip-link" href="#main-content">پرش به محتوای اصلی</a>
  <div class="loader-wrapper">
    <div class="loader-index"><span></span></div>
    <svg><defs></defs><filter id="goo"><feGaussianBlur in="SourceGraphic" stdDeviation="11" result="blur"></feGaussianBlur><feColorMatrix in="blur" values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 19 -9" result="goo"></feColorMatrix></filter></svg>
  </div>
  <div class="tap-top"><i data-feather="chevrons-up"></i></div>

  <div class="page-wrapper compact-wrapper proma-v2-shell" id="pageWrapper">
    <div class="page-header">
      <div class="header-wrapper row m-0">
        <form id="proma-global-search" class="form-inline search-full col" method="get" action="<?= e(url($route)) ?>" role="search" aria-label="جستجوی سامانه">
          <input type="hidden" name="route" value="<?= e($route) ?>">
          <div class="form-group w-100">
            <div class="Typeahead Typeahead--twitterUsers">
              <div class="u-posRelative">
                <input class="demo-input Typeahead-input form-control-plaintext w-100" type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="جستجو در سامانه..." aria-label="جستجو در سامانه">
                <div class="spinner-border Typeahead-spinner" role="status"><span class="sr-only">در حال بارگذاری...</span></div>
                <button class="close-search" type="button" aria-label="بستن جستجو"><i data-feather="x" aria-hidden="true"></i></button>
              </div>
              <div class="Typeahead-menu"></div>
            </div>
          </div>
        </form>

        <div class="header-logo-wrapper col-auto p-0">
          <div class="logo-wrapper">
            <a class="proma-template-logo" href="<?= e(url('dashboard')) ?>">
              <?= $renderFullLogo() ?>
            </a>
          </div>
          <button type="button" class="proma-nav-toggle" data-navigation-toggle aria-label="باز کردن منو" aria-controls="proma-navigation" aria-expanded="false"><i data-feather="menu"></i></button>
        </div>

        <div class="left-header col-xxl-5 col-xl-6 col-lg-5 col-md-4 col-sm-3 p-0">
          <div class="proma-header-context">
            <strong><?= e($systemName) ?><span> / <?= e(role_label(Auth::role())) ?></span></strong>
            <time datetime="<?= e(date('Y-m-d')) ?>"><?= e(jdate(date('Y-m-d'))) ?></time>
          </div>
        </div>

        <div class="nav-right col-xxl-7 col-xl-6 col-md-7 col-8 pull-right right-header p-0 ms-auto">
          <ul class="nav-menus">
            <li><button class="header-search" type="button" aria-label="باز کردن جستجو" aria-controls="proma-global-search" aria-expanded="false"><svg aria-hidden="true"><use href="<?= e($sprite) ?>#search"></use></svg></button></li>
            <li>
              <button class="mode" type="button" aria-label="حالت تاریک" aria-pressed="false"><svg aria-hidden="true"><use href="<?= e($sprite) ?>#moon"></use></svg></button>
            </li>
            <?php if (($user['role'] ?? '') === 'admin'): ?>
              <li class="proma-header-quick-action">
                <a class="proma-header-contract-btn" href="<?= e(url('contracts', ['open' => 'create-contract'])) ?>" title="قرارداد جدید">
                  <i data-feather="plus-circle"></i>
                  <span>قرارداد جدید</span>
                </a>
                <button class="proma-header-contract-btn" type="button" data-open-modal="header-quick-payment" title="پرداخت قسط">
                  <i data-feather="credit-card"></i>
                  <span>پرداخت قسط</span>
                </button>
              </li>
            <?php endif; ?>
            <li class="onhover-dropdown" data-notification-center data-feed-url="<?= e(url('notifications/feed')) ?>" data-read-url="<?= e(url('notifications/read')) ?>" data-open-url="<?= e(url('notifications/open/__ID__')) ?>" data-latest-id="<?= (int) $latestNotificationId ?>">
              <div class="notification-box">
                <svg><use href="<?= e($sprite) ?>#notification"></use></svg>
                <span class="badge rounded-pill badge-secondary" data-notification-badge<?= $unreadNotifications ? '' : ' hidden' ?>><?= to_persian_digits($unreadNotifications) ?></span>
              </div>
              <div class="onhover-show-div notification-dropdown proma-notification-dropdown">
                <div class="proma-notification-head"><h6>اعلان‌ها</h6></div>
                <ul data-notification-list>
                  <?php if (!$notifications): ?>
                    <li class="proma-notification-empty" data-notification-empty><p>اعلان تازه‌ای ندارید.</p></li>
                  <?php else: foreach ($notifications as $item): ?>
                    <li class="proma-dropdown-notification-item proma-dropdown-notification-item--<?= e($notificationTone($item['type'] ?? '')) ?>" data-notification-item="<?= (int) $item['id'] ?>">
                      <a href="<?= e(url('notifications/open/' . (int) $item['id'])) ?>">
                        <span class="proma-notification-time"><?= e($item['relative_time'] ?? jdatetime($item['created_at'] ?? '')) ?></span>
                        <strong><?= e($item['title']) ?></strong>
                        <small><?= e($item['body']) ?></small>
                      </a>
                    </li>
                  <?php endforeach; endif; ?>
                  <li class="proma-notification-actions" data-notification-actions>
                    <a class="proma-notification-all" href="<?= e(url('notifications')) ?>">بررسی همه</a>
                    <form method="post" action="<?= e(url('notifications/read')) ?>">
                      <?= csrf_field() ?>
                      <button class="btn btn-light btn-sm w-100" type="submit">خواندن همه</button>
                    </form>
                  </li>
                </ul>
              </div>
            </li>
            <li>
              <a class="notification-box proma-header-link" href="<?= e(url('chat')) ?>">
                <svg><use href="<?= e($sprite) ?>#stroke-chat"></use></svg>
                <?php if ($unreadMessages): ?><span class="badge rounded-pill badge-success"><?= to_persian_digits($unreadMessages) ?></span><?php endif; ?>
              </a>
            </li>
            <li class="profile-nav onhover-dropdown pe-0 py-0">
              <button class="media profile-media proma-profile-trigger" type="button" aria-haspopup="true" aria-expanded="false" aria-label="باز کردن منوی حساب کاربری">
                <span class="proma-avatar <?= e($userAvatarKey) ?>" aria-label="<?= e($user['full_name'] ?? $userInitial) ?>"><img data-avatar-image src="<?= e(user_avatar_asset_url($user ?? [])) ?>" alt="آواتار <?= e($user['full_name'] ?? $userInitial) ?>" loading="lazy"></span>
                <div class="media-body">
                  <span><?= e($user['full_name'] ?? '') ?></span>
                  <p class="mb-0"><?= e(role_label($user['role'] ?? '')) ?> <i class="middle fa fa-angle-down"></i></p>
                </div>
              </button>
              <ul class="profile-dropdown onhover-show-div">
                <li><a href="<?= e(url('profile')) ?>"><i data-feather="user"></i><span>پروفایل من</span></a></li>
                <li><a href="<?= e(url('chat')) ?>"><i data-feather="message-square"></i><span>پیام‌ها</span></a></li>
                <li>
                  <form method="post" action="<?= e(url('auth/logout')) ?>">
                    <?= csrf_field() ?>
                    <button class="dropdown-form-button" type="submit"><i data-feather="log-out"></i><span>خروج</span></button>
                  </form>
                </li>
              </ul>
            </li>
          </ul>
        </div>
      </div>
    </div>

    <div class="page-body-wrapper">
      <div class="sidebar-wrapper" id="proma-navigation" sidebar-layout="stroke-svg">
        <div>
          <div class="proma-navigation-brand">
            <a class="proma-template-logo proma-sidebar-brand" href="<?= e(url('dashboard')) ?>">
              <span class="proma-logo-full"><?= $renderFullLogo() ?></span>
              <span class="proma-logo-compact"><?= $renderCompactLogo() ?></span>
            </a>
            <button type="button" class="proma-nav-toggle" data-navigation-toggle aria-label="بستن منو" aria-controls="proma-navigation"><?= proma_icon('close') ?></button>
          </div>
          <div class="proma-navigation-role"><span class="proma-navigation-dot"></span> پنل <?= e(role_label(Auth::role())) ?></div>
          <nav class="proma-navigation-menu" aria-label="منوی اصلی">
            <div id="sidebar-menu">
              <ul class="proma-navigation-list">
                <?php
                  $activeRoute = '';
                  $navigationRoute = $route === 'profile-reviews' ? 'review' : $route;
                  foreach ($nav as $entry) {
                      foreach (array_merge([$entry], $entry[4] ?? []) as $link) {
                          $prefix = $link[0];
                          if (str_starts_with($navigationRoute, $prefix) && strlen($prefix) > strlen($activeRoute)) {
                              $activeRoute = $prefix;
                          }
                      }
                  }
                ?>
                <?php foreach ($nav as $item): ?>
                  <?php
                    $children = $item[4] ?? [];
                    $active = $activeRoute === $item[0];
                    if (!$active && $children) {
                        foreach ($children as $child) {
                            if ($activeRoute === $child[0]) {
                                $active = true;
                                break;
                            }
                        }
                    }
                  ?>
                  <li class="proma-navigation-item">
                    <?php if ($item[0] === 'chat' && $unreadMessages): ?><label class="badge badge-light-primary"><?= to_persian_digits($unreadMessages) ?></label><?php endif; ?>
                    <?php if ($item[0] === 'notifications' && $unreadNotifications): ?><label class="badge badge-light-primary"><?= to_persian_digits($unreadNotifications) ?></label><?php endif; ?>
                    <?php if ($item[0] === 'review' && $pendingReviewCount): ?><label class="badge badge-light-danger"><?= to_persian_digits($pendingReviewCount) ?></label><?php endif; ?>
                    <?php if ($children): ?>
                      <button type="button" class="proma-navigation-link <?= $active ? 'active' : '' ?>" data-navigation-group aria-expanded="<?= $active ? 'true' : 'false' ?>">
                        <?= $sidebarIcon($item, $sprite) ?>
                        <?= $sidebarIcon($item, $sprite, true) ?>
                        <span><?= e($item[1]) ?></span>
                      </button>
                      <ul class="proma-navigation-submenu"<?= $active ? '' : ' hidden' ?>>
                        <?php foreach ($children as $child): ?>
                          <?php $childActive = $activeRoute === $child[0]; ?>
                          <li><a class="<?= $childActive ? 'active' : '' ?>"<?= $childActive ? ' aria-current="page"' : '' ?> href="<?= e(url($child[0])) ?>"><?= e($child[1]) ?></a></li>
                        <?php endforeach; ?>
                      </ul>
                    <?php else: ?>
                      <a class="proma-navigation-link <?= $active ? 'active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?> href="<?= e(url($item[0])) ?>">
                        <?= $sidebarIcon($item, $sprite) ?>
                        <?= $sidebarIcon($item, $sprite, true) ?>
                        <span><?= e($item[1]) ?></span>
                      </a>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          </nav>
        </div>
      </div>

      <div class="page-body">
        <div class="container-fluid">
          <div class="page-title">
            <div class="row">
              <div class="col-6">
                <h1><?= e($title ?? '') ?></h1>
              </div>
              <div class="col-6">
                <ol class="breadcrumb">
                  <li class="breadcrumb-item"><a href="<?= e(url('dashboard')) ?>" aria-label="داشبورد"><svg class="stroke-icon" aria-hidden="true"><use href="<?= e($sprite) ?>#stroke-home"></use></svg></a></li>
                  <li class="breadcrumb-item"><?= e($systemName) ?></li>
                  <li class="breadcrumb-item active"><?= e(role_label(Auth::role())) ?></li>
                </ol>
              </div>
            </div>
          </div>
        </div>
        <div class="container-fluid">
          <main class="proma-page-content" id="main-content" tabindex="-1" data-role="<?= e(Auth::role()) ?>" data-route="<?= e($route) ?>">
            <?php if ($success = flash('success')): ?><div class="alert alert-light-success" role="status" aria-live="polite" aria-atomic="true"><?= e($success) ?></div><?php endif; ?>
            <?php if ($error = flash('error')): ?><div class="alert alert-light-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
            <?= $content ?>
          </main>
        </div>
      </div>

      <div class="proma-tour" data-tour hidden>
        <div class="proma-tour-backdrop"></div>
        <div class="proma-tour-card">
          <span class="badge badge-light-primary" data-tour-step>۱ از ۴</span>
          <h5 data-tour-title>خوش آمدید</h5>
          <p data-tour-body>در این تور کوتاه با بخش‌های اصلی پنل آشنا می‌شوید.</p>
          <div class="actions">
            <button class="btn secondary" type="button" data-tour-skip>رد کردن</button>
            <button class="btn" type="button" data-tour-next>بعدی</button>
          </div>
        </div>
      </div>

      <div class="modal proma-jalali-modal" id="proma-jalali-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="proma-jalali-title" data-jalali-modal data-system-date="<?= e(date('Y-m-d')) ?>">
        <div class="modal-content">
          <div class="modal-header">
            <h3 id="proma-jalali-title" data-jalali-title>انتخاب تاریخ شمسی</h3>
            <button class="icon-btn" type="button" data-close-modal aria-label="بستن تقویم">×</button>
          </div>
          <div class="modal-body">
            <div class="proma-jalali-toolbar">
              <button class="icon-btn" type="button" data-jalali-prev title="ماه قبل">‹</button>
              <label>سال<input data-jalali-year inputmode="numeric"></label>
              <label>ماه<select data-jalali-month></select></label>
              <button class="icon-btn" type="button" data-jalali-next title="ماه بعد">›</button>
            </div>
            <div class="proma-jalali-grid" data-jalali-grid></div>
          </div>
          <div class="modal-footer">
            <button class="btn secondary" type="button" data-jalali-today>امروز</button>
            <button class="btn secondary" type="button" data-close-modal>بستن</button>
          </div>
        </div>
      </div>

      <footer class="footer">
        <div class="container-fluid">
          <div class="row">
            <div class="col-md-12 footer-copyright text-center">
              <p class="mb-0"><?= e($footerText) ?></p>
            </div>
          </div>
        </div>
      </footer>
    </div>
  </div>

  <nav class="proma-v2-mobile-nav" aria-label="ناوبری سریع موبایل">
    <?php foreach ($mobileNav as $mobileItem): ?>
      <?php $mobileActive = $route === $mobileItem[0] || str_starts_with($route, $mobileItem[0] . '/'); ?>
      <a class="<?= $mobileActive ? 'active' : '' ?>" href="<?= e(url($mobileItem[0])) ?>"<?= $mobileActive ? ' aria-current="page"' : '' ?>>
        <i data-feather="<?= e($mobileItem[2]) ?>"></i><span><?= e($mobileItem[1]) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="modal" id="contact-directory" aria-describedby="contact-directory-help">
    <div class="modal-content proma-contact-modal">
      <div class="modal-header">
        <h3 data-contact-directory-title>فهرست تماس قرارداد</h3>
        <button class="icon-btn" type="button" data-close-modal aria-label="بستن">×</button>
      </div>
      <div class="modal-body">
        <p id="contact-directory-help" class="proma-form-help">برای تماس مستقیم از دکمهٔ «تماس» و برای کپی شماره از آیکن کپی استفاده کنید.</p>
        <div class="proma-contact-directory" data-contact-directory-body></div>
      </div>
      <div class="modal-footer"><button class="btn secondary" type="button" data-close-modal>بستن</button></div>
    </div>
  </div>

  <?php if (($user['role'] ?? '') === 'admin'): ?>
    <div class="modal" id="header-quick-payment" data-quick-payment-modal data-search-url="<?= e(url('installments/quickPaymentLookup')) ?>" data-payment-url="<?= e(rtrim(url('installments/payment'), '/') . '/') ?>" data-csrf="<?= e(Csrf::token()) ?>">
      <div class="modal-content proma-modal-lg">
        <div class="modal-header"><div><h3>پرداخت قسط</h3><p>کد ملی، شماره موبایل، نام مشتری یا شماره قرارداد را جستجو کنید.</p></div><button class="icon-btn" type="button" data-close-modal aria-label="بستن">×</button></div>
        <div class="modal-body">
          <label class="proma-quick-payment-search">جستجوی مشتری یا قرارداد<input type="search" data-quick-payment-search minlength="3" autocomplete="off" placeholder="حداقل سه نویسه"></label>
          <p class="proma-form-help" data-quick-payment-status>برای نمایش اقساط، اطلاعات قرارداد را وارد کنید.</p>
          <div class="proma-quick-payment-results" data-quick-payment-results></div>
        </div>
        <div class="modal-footer"><button class="btn secondary" type="button" data-close-modal>بستن</button></div>
      </div>
    </div>
  <?php endif; ?>

  <script src="<?= e(template_asset_url('js/jquery.min.js')) ?>"></script>
  <script src="<?= e(template_asset_url('js/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
  <script src="<?= e(template_asset_url('js/icons/feather-icon/feather.min.js')) ?>"></script>
  <script src="<?= e(template_asset_url('js/icons/feather-icon/feather-icon.js')) ?>"></script>
  <script src="<?= e(template_asset_url('js/config.js')) ?>"></script>
  <script src="<?= e(template_asset_url('js/script.js')) ?>"></script>
  <?php if ($needsRichEditor): ?><script src="<?= e(template_asset_url('js/editors/quill.js')) ?>"></script><?php endif; ?>
  <script src="<?= e(asset_url('assets/js/app.js')) ?>"></script>
  <script src="<?= e(asset_url('assets/js/v2-system.js')) ?>"></script>
  <?php if ($needsContractTemplateEditor): ?><script src="<?= e(asset_url('assets/js/contract-template-editor.js')) ?>"></script><?php endif; ?>
  <?php foreach ($pluginPageAssets as $pluginAsset): ?><?php if (($pluginAsset['type'] ?? '') === 'js'): ?><script src="<?= e(asset_url($pluginAsset['path'])) ?>"></script><?php endif; ?><?php endforeach; ?>
</body>
</html>
