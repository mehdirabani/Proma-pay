<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$read = static function (string $path) use ($root): string {
    $full = $root . '/' . $path;
    if (!is_file($full)) throw new RuntimeException('Missing file: ' . $path);
    return (string) file_get_contents($full);
};
$assert = static function (bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
};

$collections = $read('app/views/collections/index.php');
$fileManager = $read('app/views/file-manager/index.php');
$assert(strpos($collections, 'name="route" value="collections"') !== false,
    'Collections GET filters must submit their route with the filter values.');
$assert(strpos($fileManager, 'name="route" value="file-manager"') !== false,
    'File manager GET filters must submit their route with the filter values.');
$getRouteForms = [
    'app/views/collections/performance.php' => 'collections/performance',
    'app/views/legal/costs.php' => 'legal/costs',
    'app/views/legal/lawyer-payments.php' => 'legal/lawyerPayments',
    'app/views/merchant-portal/index.php' => 'merchant-portal',
    'app/views/portal/history.php' => 'portal/history',
    'app/views/profile-reviews/index.php' => 'profile-reviews',
];
foreach ($getRouteForms as $path => $route) {
    $view = $read($path);
    $assert(strpos($view, 'name="route" value="' . $route . '"') !== false,
        $path . ' GET forms must preserve the route while submitting filters.');
}
$viewIterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/views', FilesystemIterator::SKIP_DOTS));
foreach ($viewIterator as $file) {
    if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') continue;
    $view = (string) file_get_contents($file->getPathname());
    preg_match_all('~<form\b[^>]*>.*?</form>~is', $view, $forms);
    foreach ($forms[0] as $form) {
        preg_match('~^<form\b[^>]*>~is', $form, $openingMatch);
        $opening = (string) ($openingMatch[0] ?? '');
        if (preg_match('~\bmethod\s*=\s*["\']get["\']~i', $opening)
            && strpos($opening, 'url(') !== false) {
            $assert(strpos($form, 'name="route"') !== false,
                'GET form in ' . $file->getPathname() . ' must keep its route in the submitted query.');
        }
    }
}

$contracts = $read('app/views/contracts/index.php');
$assert(strpos($contracts, 'proma-contracts-empty-state') !== false
    && substr_count($contracts, 'پاک‌کردن جستجو') >= 2,
    'Card and list views must provide a clear, searchable empty state.');
$assert(strpos($contracts, 'e($contractSearch)') !== false
    && strpos($contracts, "'view' => $viewMode") !== false,
    'Empty-state search text must be escaped and clearing must preserve the current view.');

$authViews = [
    'app/views/auth/login.php' => ['login-identifier', 'login-password'],
    'app/views/auth/register.php' => ['register-full-name', 'register-national-id', 'register-mobile', 'register-email'],
    'app/views/auth/forgot_password.php' => ['forgot-identifier'],
    'app/views/auth/reset_password.php' => ['reset-code', 'reset-password', 'reset-password-confirmation'],
    'app/views/auth/upgrade_password.php' => ['customer-new-password', 'customer-new-password-confirmation'],
];
foreach ($authViews as $path => $ids) {
    $view = $read($path);
    foreach ($ids as $id) {
        $assert(strpos($view, 'id="' . $id . '"') !== false
            && strpos($view, 'for="' . $id . '"') !== false,
            $path . ' must pair each visible authentication field with its label.');
    }
    $assert(strpos($view, 'data-auth-error') !== false,
        $path . ' must expose server errors for announcement and focus.');
    $assert(strpos($view, '<h1 class="proma-auth-title"') !== false,
        $path . ' must start with a semantic page heading.');
}
$login = $read('app/views/auth/login.php');
$reset = $read('app/views/auth/reset_password.php');
$assert(strpos($login, 'disabled') === false,
    'The login page must not present an unexplained disabled security checkbox.');
$assert(substr_count($login . $reset, 'data-password-toggle') === 2
    && strpos($login . $reset, 'aria-pressed="false"') !== false,
    'Login and reset password visibility controls must be semantic and stateful.');
$appJs = $read('assets/js/app.js');
$legacyLoginJs = $read('html/RTL/assets/js/login.js');
$legacyScriptJs = $read('html/RTL/assets/js/script.js');
$assert(strpos($legacyLoginJs . $legacyScriptJs, 'login[password]') === false
    && strpos($appJs, "input.type = input.type === 'password' ? 'text' : 'password'") !== false
    && strpos($appJs, "button.setAttribute('aria-pressed'") !== false,
    'Password visibility must use the actual controlled field without the old selector.');
$assert(strpos($appJs, "document.addEventListener('submit'") !== false
    && strpos($appJs, "document.querySelector('[data-auth-error]')") !== false,
    'Auth errors must receive focus and visible passwords must be hidden on form submission.');

$editorJs = $read('assets/js/contract-template-editor.js');
$assert(strpos($editorJs, "button.setAttribute('aria-label', label)") !== false
    && strpos($editorJs, "button.setAttribute('aria-pressed'") !== false
    && strpos($editorJs, 'new MutationObserver(syncToolbarAccessibility)') !== false
    && strpos($editorJs, "button.type = 'button'") !== false,
    'Quill toolbar buttons must have names, keyboard-safe types, and announced active states.');

$pluginTargets = [
    ['PromaAccounting', 'plugin/accounting/dashboard'],
    ['PromaAccounting', 'plugin/accounting/help'],
    ['PromaAffiliate', 'plugin/affiliate/admin'],
    ['PromaRepair', 'plugin/repair/dashboard'],
    ['PromaSignConnect', 'plugin/sign-connect/settings/{section}', 'plugin/sign-connect/settings/overview'],
];
$sameRoute = static function (string $pattern, string $route): bool {
    $patternParts = explode('/', trim($pattern, '/'));
    $routeParts = explode('/', trim($route, '/'));
    if (count($patternParts) !== count($routeParts)) return false;
    foreach ($patternParts as $index => $part) {
        if (preg_match('/^\{[A-Za-z0-9_]+\}$/', $part)) continue;
        if ($part !== $routeParts[$index]) return false;
    }
    return true;
};
foreach ($pluginTargets as $target) {
    [$folder, $route] = $target;
    $requestedRoute = $target[2] ?? $route;
    $manifest = json_decode($read('plugins/' . $folder . '/plugin.json'), true);
    $assert(is_array($manifest), $folder . ' must have a valid manifest.');
    $definition = null;
    foreach (($manifest['routes'] ?? []) as $candidate) {
        if (($candidate['path'] ?? '') === $route) {
            $definition = $candidate;
            break;
        }
    }
    $assert(is_array($definition) && $sameRoute($route, $requestedRoute),
        $requestedRoute . ' must be claimed by the plugin manifest.');
    $handler = explode('@', (string) ($definition['handler'] ?? ''), 2);
    $assert(count($handler) === 2, $requestedRoute . ' must have a controller handler.');
    $className = substr(strrchr('\\' . $handler[0], '\\'), 1);
    $src = $root . '/plugins/' . $folder . '/src';
    $controllerFile = null;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getFilename() === $className . '.php') {
            $controllerFile = $file->getPathname();
            break;
        }
    }
    $assert($controllerFile !== null, $requestedRoute . ' controller file must exist.');
    $controllerSource = (string) file_get_contents($controllerFile);
    $assert((bool) preg_match('/\bfunction\s+' . preg_quote($handler[1], '/') . '\s*\(/', $controllerSource),
        $requestedRoute . ' controller method must exist.');
}
$pluginManager = $read('app/core/PluginManager.php');
$assert(strpos($pluginManager, 'public function menus()') !== false
    && strpos($pluginManager, 'return $active[$pluginId];') !== false
    && strpos($pluginManager, 'self::requirePermission($options[\'permission\'])') !== false,
    'Plugin navigation and routes must continue to enforce active state and permission checks.');

$robots = $read('robots.txt');
$htaccess = $read('.htaccess');
$assert(strpos($robots, "User-agent: *") !== false && strpos($robots, 'Disallow: /') !== false,
    'Private application crawl policy must be valid plain-text robots content.');
$assert(strpos($htaccess, 'RewriteRule ^sitemap\\.xml$ - [R=404,L,NC]') !== false
    && !is_file($root . '/sitemap.xml'),
    'A private application must return a real 404 and must not publish a fabricated sitemap.');
foreach (['app/views/layouts/auth.php', 'app/views/layouts/public.php', 'app/views/layouts/app.php'] as $path) {
    $assert(strpos($read($path), 'noindex, nofollow, noarchive') !== false,
        $path . ' must keep application pages out of search results.');
}

$chatController = $read('app/controllers/ChatController.php');
$methodBody = static function (string $source, string $method, string $nextMethod): string {
    $start = strpos($source, 'public function ' . $method . '(');
    $end = strpos($source, 'public function ' . $nextMethod . '(', $start === false ? 0 : $start + 1);
    if ($start === false || $end === false) return '';
    return substr($source, $start, $end - $start);
};
$chatIndex = $methodBody($chatController, 'index', 'send');
$chatFetch = $methodBody($chatController, 'fetch', 'markRead');
$chatMarkRead = $methodBody($chatController, 'markRead', 'attachment');
$chatView = $read('app/views/chat/index.php');
$assert($chatIndex !== '' && strpos($chatIndex, 'Chat::markRead(') === false
    && strpos($chatIndex, 'Chat::markChannelRead(') === false
    && $chatFetch !== '' && strpos($chatFetch, 'Chat::markRead(') === false
    && strpos($chatFetch, 'Chat::markChannelRead(') === false,
    'Chat GET page and fetch endpoints must not change read state.');
$assert(strpos($chatMarkRead, '$this->onlyPost();') !== false
    && strpos($chatMarkRead, 'Chat::allowed(') !== false
    && strpos($chatMarkRead, 'Chat::canViewChannel(') !== false,
    'Chat read-state updates must use POST, CSRF, and conversation access checks.');
$assert(strpos($chatView, 'data-chat-read-form') !== false
    && strpos($chatView, 'action="<?= e(url(\'chat/markRead\')) ?>"') !== false,
    'The chat view must expose the dedicated read-state endpoint.');
$chatJs = substr($appJs, strpos($appJs, 'const markRead = function () {'));
$chatJs = substr($chatJs, 0, strpos($chatJs, 'const poll = function (signal) {'));
$assert(strpos($chatJs, "method: 'POST'") !== false
    && strpos($appJs, "chatForm.getAttribute('data-mark-read-url')") !== false,
    'The chat client must submit read state through the dedicated POST endpoint.');

$contractsController = $read('app/controllers/ContractsController.php');
$contractModel = $read('app/models/Contract.php');
$contractIndex = $methodBody($contractsController, 'index', 'export');
$contractExport = $methodBody($contractsController, 'export', 'cancellationSummary');
$contractReferLegal = $methodBody($contractsController, 'referLegal', 'generateDocument');
$contractPaymentGroup = $methodBody($contractsController, 'paymentGroup', 'bulkInstallmentAction');
$contractSearch = $methodBody($contractsController, 'search', 'booklet');
$contractBooklet = $methodBody($contractsController, 'booklet', 'delete');
$contractShow = $methodBody($contractsController, 'show', 'changeInstallment');
$contractLegalAttachment = $methodBody($contractsController, 'legalAttachment', 'referLegal');
$contractPrint = $methodBody($contractsController, 'printDocument', 'printDocumentVersion');
$contractPrintVersion = $methodBody($contractsController, 'printDocumentVersion', 'preview');
$contractCanViewLegalCosts = $methodBody($contractsController, 'canViewLegalCosts', 'canEditLegalCosts');
$contractCanViewFinancialSummary = $methodBody($contractsController, 'canViewFinancialSummary', 'canUpdateLegalLog');
$contractAccessHelpers = substr($contractsController, strpos($contractsController, 'protected function authorizeContractAccess'));
$contractIndexView = $read('app/views/contracts/index.php');
$contractAmendmentView = $read('app/views/contracts/_amendment_workspace.php');
$contractShowView = $read('app/views/contracts/show.php');
$bookletView = $read('app/views/contracts/booklet.php');
$contactDirectory = $methodBody($contractModel, 'contactDirectoryForContracts', 'search');
$assert(strpos($contractIndex, "'operator_id' => \$readOnly ? (int) Auth::id() : null") !== false
    && strpos($contractModel, "'c.assigned_operator_id = ?'") !== false,
    'Operator contract lists must apply an assigned-contract scope in the query.');
$assert(strpos($contractExport, '$this->requireRole(\'admin\')') !== false
    && strpos($contractPaymentGroup, '$this->requireRole(\'admin\')') !== false,
    'Contract export and manual payment registration must remain admin-only.');
$assert(strpos($contractSearch, "'operator_id' => Auth::role() === 'operator' ? (int) Auth::id() : null") !== false
    && strpos($contractSearch, 'if ($includeNationalId)') !== false
    && strpos($contractModel, "if (!empty(\$filters['operator_id']))") !== false,
    'Operator contract search must be scoped and must not return customer national IDs.');
$assert(strpos($contractAccessHelpers, 'assertOperatorContractScope($contract)') !== false
    && strpos($contractAccessHelpers, "ErrorHandler::abort(404)") !== false
    && strpos($contractBooklet, 'assertOperatorContractScope($contract)') !== false
    && strpos($contractReferLegal, 'authorizeContractAccess($contract)') !== false,
    'Contract detail, print helpers, booklet, and legal referral must enforce operator record scope.');
$assert(strpos($contractIndex, "'contractContacts' => Contract::contactDirectoryForContracts(\$contractIds, !\$readOnly)") !== false
    && strpos($contractIndex, "'contractGuarantors' => \$readOnly ? [] : Contract::guarantorsForContracts(\$contractIds)") !== false
    && strpos($contactDirectory, 'if (!$includeGuarantors)') !== false,
    'Operator contract lists must not preload guarantor identity or contact data.');
$assert(strpos($contractIndexView, "if (!\$readOnly): ?><th scope=\"col\">سود</th>") !== false
    && strpos($contractIndexView, "if (!\$readOnly): ?><td><?= percent_label(\$contract['monthly_interest_rate'])") !== false
    && strpos($contractIndexView, "if (!\$readOnly): ?><td><?= \$guarantors") !== false
    && strpos($contractIndexView, "if (!\$readOnly): ?><a class=\"proma-icon-button success\"") !== false,
    'Operator contract list must hide internal profit, guarantor names, and contract-print links.');
$assert(strpos($contractIndexView, "\$contactButtonLabel = \$readOnly ? 'تماس با مشتری' : 'تماس با مشتری و ضامن‌ها'") !== false
    && strpos($contractIndexView, 'title="<?= e($contactButtonLabel) ?>"') !== false,
    'Contract contact controls must describe whether guarantor contacts are included.');
$assert(strpos($contractShow, "\$canViewContractDocument = !\$isOperator") !== false
    && strpos($contractShow, "\$canViewAmendmentWorkspace = !\$isOperator") !== false
    && strpos($contractShow, "'items' => \$isOperator ? []") !== false
    && strpos($contractShow, "'guarantees' => \$isOperator ? []") !== false
    && strpos($contractShow, "'guarantors' => \$isOperator ? []") !== false
    && strpos($contractShow, "'canViewAmendmentWorkspace' => \$canViewAmendmentWorkspace") !== false,
    'Operator contract details must omit guarantor data, product/guarantee identifiers, internal document bodies, and financial amendment history.');
$assert(strpos($contractBooklet, 'assertOperatorContractScope($contract)') !== false
    && strpos($contractBooklet, "Auth::role() === 'operator' ? [] : Contract::guarantors") !== false
    && strpos($bookletView, "if (!\$isOperator): ?><div><span>کد ملی</span>") !== false
    && strpos($bookletView, "if (!\$isOperator): ?><div><small>کد ملی</small>") !== false
    && strpos($bookletView, "\$contract['national_id']") !== false,
    'Operator booklet access must stay on assigned contracts while omitting national ID and guarantor identity.');
$assert(strpos($contractShowView, "\$isOperator = Auth::role() === 'operator'") !== false
    && strpos($contractShowView, "\$isInternalViewer = Auth::role() !== 'customer'") !== false
    && strpos($contractShowView, 'if (!$isOperator): ?>') !== false,
    'The contract view must preserve legal referral UI scope and suppress sensitive guarantee details for operators.');
$assert(strpos($contractPrint, 'assertOperatorContractDocumentAccess()') !== false
    && strpos($contractPrintVersion, 'assertOperatorContractDocumentAccess()') !== false
    && strpos($contractShowView, "if (\$canViewContractDocument): ?><button type=\"button\" data-contract-tab-open=\"files\"") !== false
    && strpos($contractShowView, "if (\$canViewAmendmentWorkspace) require __DIR__ . '/_amendment_workspace.php'") !== false
    && strpos($contractAmendmentView, 'terms[monthly_interest_rate]') !== false,
    'Operator must be denied direct contract-document print/version routes and must not render document or amendment tabs.');
$assert(strpos($contractShow, "\$canViewLegalDetails = in_array(Auth::role(), ['admin', 'lawyer'], true)") !== false
    && strpos($contractShow, '$legalCaseForReferral = $isOperator ? LegalCase::latestForContract($contractId)') !== false
    && strpos($contractShow, "'canViewLegalDetails' => \$canViewLegalDetails") !== false
    && strpos($contractShowView, 'if ($canViewLegalDetails): ?>') !== false
    && strpos($contractLegalAttachment, "if (Auth::role() === 'operator')") !== false
    && strpos($contractCanViewLegalCosts, "\$role === 'operator'") === false,
    'Operator must not receive legal case details or private legal attachments without an implemented legal permission.');
$assert(strpos($contractCanViewFinancialSummary, "\$user['role'] ?? '') === 'operator'") !== false
    && strpos($contractCanViewFinancialSummary, 'return false;') !== false,
    'Operator department-manager status must not grant the full internal financial summary.');

$overdueController = $read('app/controllers/OverdueController.php');
$operatorController = $read('app/controllers/OperatorController.php');
$operatorLegalReferral = $methodBody($operatorController, 'referLegal', 'authorizedContract');
$overdueLegalReferral = $methodBody($overdueController, 'sendLawyer', 'followup');
$contractLegalReferral = $methodBody($contractsController, 'referLegal', 'generateDocument');
$assert(strpos($operatorLegalReferral, 'LegalCase::latestForContract') !== false
    && strpos($operatorLegalReferral, "'closed'") !== false
    && strpos($overdueLegalReferral, 'LegalCase::latestForContract') !== false
    && strpos($overdueLegalReferral, "Auth::role() === 'admin' ? (\$_POST['lawyer_id'] ?? null) : null") !== false
    && strpos($contractLegalReferral, "Auth::role() === 'admin' && !empty(\$_POST['lawyer_id'])") !== false,
    'Legal referral routes must reject open cases and prevent operator-assigned lawyer selection.');
$assert(strpos($overdueController, "'lawyers' => Auth::role() === 'admin' ? User::all('lawyer') : []") !== false
    && strpos($overdueController, "if (Auth::role() === 'operator') \$criteria->lawyerId = null") !== false
    && strpos($operatorView = $read('app/views/operator/index.php'), "if (empty(\$contract['legal_case_count']))") !== false
    && strpos($overdueView = $read('app/views/overdue/index.php'), "if (Auth::role() === 'admin'): ?><label>وکیل مسئول") !== false,
    'Operator collection screens and filters must not expose lawyer directory or assign a legal case to a selected lawyer.');

$collectionController = $read('app/controllers/CollectionsController.php');
$collectionTimelineController = $methodBody($collectionController, 'timeline', 'runAutomation');
$collectionModel = $read('app/models/CollectionCommandCenter.php');
$collectionTimelineMethod = $methodBody($collectionModel, 'timeline', 'countOverdue');
$collectionTimelineView = $read('app/views/collections/timeline.php');
$overdueController = $read('app/controllers/OverdueController.php');
$overdueExport = $methodBody($overdueController, 'export', 'discount');
$overdueView = $read('app/views/overdue/index.php');
$assert(strpos($collectionTimelineController, "Auth::role() === 'admin'") !== false
    && strpos($collectionTimelineMethod, 'if ($includeLegalDetails)') !== false
    && strpos($collectionTimelineMethod, 'array_intersect_key($financialSummary') !== false
    && strpos($collectionTimelineView, "Auth::role() === 'admin'") !== false,
    'Operator collection timelines must omit legal case logs, ledger entries, and legal-cost summary details.');
$assert(strpos($overdueExport, "\$includeLegalDetails = Auth::role() === 'admin'") !== false
    && strpos($overdueExport, "\$row['total_penalty']") !== false
    && strpos($overdueView, "if (!\$isOperator): ?><small>هزینه حقوقی") !== false
    && strpos($overdueView, "if (!\$isOperator): ?>") !== false,
    'Operator overdue summaries and exports must omit legal-cost and case-detail breakdowns.');
$profileController = $read('app/controllers/ProfileController.php');
$profileAvatarFile = $methodBody($profileController, 'avatarFile', 'uploadIdentity');
$assert(strpos($profileAvatarFile, "Auth::role() === 'operator'") !== false
    && strpos($profileAvatarFile, 'assigned_operator_id = ?') !== false
    && strpos($profileAvatarFile, 'ErrorHandler::abort(404)') !== false,
    'Operators may retrieve only their own or an assigned customer avatar by direct file route.');

$calendarController = $read('app/controllers/CalendarController.php');
$calendarStore = $methodBody($calendarController, 'store', 'delete');
$calendarDelete = $methodBody($calendarController, 'delete', 'requestedJalaliMonth');
$calendarView = $read('app/views/calendar/index.php');
$assert(strpos($calendarStore, "Auth::role() === 'admin'") !== false
    && strpos($calendarStore, "(int) Auth::id()") !== false
    && strpos($calendarView, "if (Auth::role() === 'admin'): ?><label class=\"full\">کاربر مرتبط") !== false,
    'Only administrators may assign calendar events to another user; operator-created events must target their own account.');
$assert(strpos($calendarDelete, 'SELECT id, user_id, assigned_user_id, created_by FROM events') !== false
    && strpos($calendarDelete, 'if (Auth::role() !== \'admin\' && !$ownsEvent)') !== false
    && strpos($calendarDelete, 'Event::deleteEvent((int) $id)') !== false,
    'Calendar event deletion must enforce owner/creator scope in the backend.');

$usersController = $read('app/controllers/UsersController.php');
$userSearch = $methodBody($usersController, 'search', 'medalStore');
$chatModel = $read('app/models/Chat.php');
$chatContacts = $methodBody($chatModel, 'contactsFor', 'channelsFor');
$chatAllowed = $methodBody($chatModel, 'allowed', 'customerUnits');
$chatControllerIndex = $methodBody($chatController, 'index', 'send');
$assert(strpos($userSearch, "Auth::role() === 'operator'") !== false
    && strpos($userSearch, 'Chat::contactsFor(Auth::id())') !== false
    && strpos($userSearch, "'national_id' => ''") !== false,
    'Operator user search must use authorized chat contacts and omit national IDs and phone directory fields.');
$assert(strpos($chatContacts, "\$user['role'] === 'operator'") !== false
    && strpos($chatContacts, 'operatorAssignedCustomers') !== false
    && strpos($chatContacts, 'operatorExistingStaffContacts') !== false
    && strpos($chatAllowed, 'operatorHasAssignedCustomer') !== false
    && strpos($chatAllowed, 'hasDirectConversation') !== false
    && strpos($chatAllowed, 'return self::hasDirectConversation((int) $senderId, (int) $receiverId)') !== false,
    'Operator chat contacts and direct-message access must follow assigned customer scope or an existing staff conversation.');
$assert(strpos($chatControllerIndex, "Auth::role() === 'operator'") !== false
    && strpos($chatControllerIndex, 'id, full_name, department, role') !== false,
    'Operator chat profiles must not expose internal contact phone or email.');

$legalController = $read('app/controllers/LegalController.php');
$legalModel = $read('app/models/LegalCase.php');
$lawyerController = $read('app/controllers/LawyerController.php');
$lawyerView = $read('app/views/lawyer/index.php');
$legalCostsView = $read('app/views/legal/costs.php');
$legalIndexView = $read('app/views/legal/index.php');
$legalCostsController = $methodBody($legalController, 'costs', 'approveCost');
$legalCaseModelUpdate = $methodBody($legalModel, 'updateCase', 'deleteCase');
$legalMutationGuard = $methodBody($legalModel, 'canMutate', 'overdueCountForCase');
$allowedStatusStart = strpos($legalCaseModelUpdate, '$allowedUpdateStatuses = [');
$allowedStatusEnd = $allowedStatusStart === false ? false : strpos($legalCaseModelUpdate, ';', $allowedStatusStart);
$allowedUpdateStatuses = $allowedStatusStart !== false && $allowedStatusEnd !== false
    ? substr($legalCaseModelUpdate, $allowedStatusStart, $allowedStatusEnd - $allowedStatusStart)
    : '';
$assert(strpos($legalMutationGuard, "'archived'") !== false
    && strpos($legalMutationGuard, "archived_at") !== false
    && strpos($legalMutationGuard, 'self::canAccess($case, $user)') !== false,
    'Archived legal cases must be read-only while regular case access remains assignment-scoped.');
$assert(strpos($legalIndexView, 'LegalCase::canMutate($case, Auth::user())') !== false
    && strpos($legalIndexView, 'if ($caseWritable)') !== false
    && strpos($legalIndexView, 'if (!$isLawyer && $caseWritable)') !== false,
    'Archived legal cases must not show quick-update, edit, or archive controls.');
$assert($allowedUpdateStatuses !== ''
    && strpos($allowedUpdateStatuses, "'external_submission_confirmed'") === false
    && strpos($allowedUpdateStatuses, "'archived'") === false
    && strpos($lawyerController, 'array_intersect_key($_POST, array_flip($allowedFields))') !== false
    && strpos($lawyerController, "'expense_amount'") === false
    && strpos($lawyerView, 'name="expense_amount"') === false
    && strpos($lawyerView, 'name="expense_reason"') === false,
    'Lawyer case updates must not write legacy expenses, external-confirmation status, or archive state.');
$assert(strpos($legalModel, 'requested_by') !== false
    && strpos($legalModel, 'hash_equals') !== false
    && strpos($legalModel, 'AuditLog::record') !== false,
    'Self-initiated case retries must bind the request key to the actor, contract, payload, and audit transaction.');
$assert(strpos($legalCostsController, 'COUNT(*) AS total') !== false
    && strpos($legalCostsController, 'LIMIT {$perPage} OFFSET {$offset}') !== false
    && strpos($legalCostsView, '<input type="hidden" name="route" value="legal/costs">') !== false
    && strpos($legalCostsView, 'render_pagination($pagination, $costsPageUrl)') !== false
    && strpos($legalCostsView, "'company_payment' => \$companyPayment") !== false,
    'Legal cost filtering must preserve route and active filters across paginated results.');
$legalCostsService = $read('app/helpers/LegalCaseCostService.php');
$legalSummaryService = $read('app/helpers/ContractLegalCostSummaryService.php');
$contractShowMethod = $methodBody($contractsController, 'show', 'changeInstallment');
$contractLogWrite = $methodBody($contractsController, 'storeLegalLog', 'updateLegalLog');
$contractAccessHelpers = substr($contractsController, strpos($contractsController, 'protected function authorizeContractAccess'));
$assert(strpos($contractShowMethod, 'LegalCase::forContract($contractId, $lawyerCaseScope)') !== false
    && strpos($contractShowMethod, 'LegalCaseLog::forContract($contractId, $legalLogCaseScope)') !== false
    && strpos($contractShowMethod, 'ContractLegalCostSummaryService::forContract($contractId, $legalCostCaseScope)') !== false
    && strpos($legalCostsService, '$legalCaseId') !== false
    && strpos($legalSummaryService, '$legalCaseId') !== false,
    'Lawyer contract details, logs, and cost summaries must be limited to the assigned case.');
$assert(strpos($contractLogWrite, "Auth::role() === 'lawyer' ? (int) Auth::id() : null") !== false
    && strpos($contractAccessHelpers, 'LegalCase::canMutate($currentLegalCase, $user)') !== false
    && strpos($contractAccessHelpers, "(int) \$log['legal_case_id']") !== false
    && strpos($contractAccessHelpers, "\$payload['legal_case_id'] = (int) \$currentLegalCase['id']") !== false,
    'Lawyer legal-log writes must target the assigned writable case and reject foreign-case IDs.');
$assert(strpos($contractLegalAttachment, 'LegalCase::canAccess($legalCase, Auth::user())') !== false
    && strpos($contractLegalAttachment, 'X-Content-Type-Options: nosniff') !== false
    && strpos($contractLegalAttachment, 'Content-Disposition: attachment') !== false
    && strpos($contractLegalAttachment, 'Cache-Control: private, no-store') !== false,
    'Lawyer attachment downloads must require exact case assignment and use private attachment headers.');
$legalCaseLogModel = $read('app/models/LegalCaseLog.php');
$assert(strpos($legalCaseLogModel, 'پرونده بایگانی‌شده فقط قابل مشاهده است.') !== false
    && strpos($legalCaseLogModel, 'لاگ پروندهٔ بایگانی‌شده قابل تغییر نیست.') !== false
    && strpos($contractAccessHelpers, 'LegalCase::canMutate($currentLegalCase, $user)') !== false,
    'Archived legal cases and their linked logs must stay read-only for managers and lawyers.');
$legalDocuments = $read('app/helpers/LegalDocumentService.php');
$assert(strpos($legalDocuments, 'Model::begin();') !== false
    && strpos($legalDocuments, 'self::lockWritableCase') !== false
    && strpos($legalDocuments, "'internal_draft'") !== false
    && strpos($legalDocuments, 'Model::rollBack();') !== false,
    'Legal documents must remain drafts by default and persist confirmation atomically with actor checks.');
$legalEligibleView = $read('app/views/legal/eligible.php');
$contractsView = $read('app/views/contracts/show.php');
$operatorView = $read('app/views/operator/index.php');
$appJs = $read('assets/js/app.js');
$feather = $read('html/RTL/assets/js/icons/feather-icon/feather.min.js');
$lawyerDashboard = $read('app/views/dashboard/lawyer.php');
$assert(strpos($legalEligibleView, 'data-legal-case-initiation') !== false
    && strpos($legalEligibleView, 'data-legal-referral-confirm') !== false
    && strpos($contractsView, 'data-legal-referral-confirm') !== false
    && strpos($operatorView, 'data-legal-referral-confirm') !== false
    && strpos($appJs, 'form.dataset.legalConfirmSubmitted') !== false
    && strpos($lawyerDashboard, 'data-feather="scale"') === false
    && strpos($feather, 'briefcase:') !== false,
    'Legal initiation/referral must require explicit confirmation and lawyer navigation must use bundled icons.');

$policy = $read('docs/security/CUSTOMER_LOGIN_POLICY.md');
$threatModel = $read('docs/security/CUSTOMER_LOGIN_THREAT_MODEL_2026-10.md');
$assert(strpos($policy, 'scope مستقل مبتنی بر IP وجود ندارد') !== false
    && strpos($threatModel, 'CRED-03') !== false
    && strpos($threatModel, 'نیازمند تصمیم') !== false,
    'PIN and throttling risks must be documented without silently changing login policy.');

echo "AUDIT_REMEDIATIONS_20261030_OK\n";
