<?php

class DashboardController extends Controller
{
    public function index()
    {
        Auth::requireLogin();
        $role = Auth::role();
        $pluginLanding = PluginManager::roleLandingRoute($role);
        if ($pluginLanding !== null) {
            redirect($pluginLanding);
        }
        if ($role === 'admin') {
            $this->admin();
            return;
        }
        if ($role === 'operator') {
            $this->operator();
            return;
        }
        if ($role === 'lawyer') {
            $this->lawyer();
            return;
        }
        if ($role === 'customer') {
            $this->customer();
            return;
        }
        ErrorHandler::abort(403);
    }

    protected function admin()
    {
        Payment::ensureCorrectionSchema();

        $portfolioReport = PortfolioRiskAnalyticsService::report();
        $portfolioKpis = $portfolioReport['summary'];
        $receivedMonth = $portfolioKpis['current_month_cash'];
        $dueMonth = $portfolioKpis['current_month_due'];
        $outstanding = $portfolioKpis['outstanding_principal'];
        $overdueAmount = $portfolioKpis['overdue_principal'];
        $pendingPayment = Model::fetch(
            "SELECT COUNT(*) AS total, COALESCE(SUM(amount),0) AS amount
             FROM payments
             WHERE status = 'pending'"
        ) ?: ['total' => 0, 'amount' => 0];
        $pendingReceipts = PaymentReceipt::pendingCount();
        $pendingIdentity = IdentityDocument::pendingCount();
        $pendingLegalCosts = 0;
        try {
            if (LegalCaseCostService::tableAvailable()) {
                $pendingLegalCosts = (int) ((Model::fetch("SELECT COUNT(*) AS total FROM legal_case_costs WHERE approval_status = 'pending_approval' AND reversed_at IS NULL")['total'] ?? 0));
            }
        } catch (Throwable $ignored) {
            $pendingLegalCosts = 0;
        }

        $kpis = [
            'customers' => $this->countValue("SELECT COUNT(*) AS total FROM users WHERE role = 'customer' AND status = 'active'"),
            'contracts' => $this->countValue("SELECT COUNT(*) AS total FROM contracts WHERE status = 'active'"),
            'contracts_total' => $this->countValue('SELECT COUNT(*) AS total FROM contracts'),
            'installments_total' => $this->countValue('SELECT COUNT(*) AS total FROM installments'),
            'overdue' => $portfolioKpis['overdue_installments'],
            'due_today' => $portfolioKpis['due_today'],
            'due_week' => $portfolioKpis['due_week'],
            'received' => $receivedMonth,
            'due_month' => $dueMonth,
            'outstanding' => $outstanding,
            'overdue_amount' => $overdueAmount,
            'pending_payments' => (int) $pendingPayment['total'],
            'pending_payment_amount' => (float) $pendingPayment['amount'],
            'pending_receipts' => $pendingReceipts,
            'pending_identity' => $pendingIdentity,
            'pending_reviews' => $pendingReceipts + $pendingIdentity,
            'legal_open' => $this->countValue("SELECT COUNT(*) AS total FROM legal_cases WHERE status NOT IN ('closed', 'archived') AND archived_at IS NULL"),
            'pending_legal_referrals' => LegalReferralRequestService::pendingCount(),
            'pending_legal_costs' => $pendingLegalCosts,
            'collection_rate' => $portfolioKpis['current_month_cohort_rate'],
            'cohort_collected' => $portfolioKpis['current_month_cohort_collected'],
            'cohort_obligation' => $portfolioKpis['current_month_cohort_obligation'],
            'overdue_share' => $portfolioKpis['overdue_share'],
            'scheduled_inflow_30_days' => $portfolioKpis['scheduled_inflow_30_days'],
            'calculation_review_rows' => $portfolioKpis['calculation_review_rows'],
        ];

        $paymentTrend = [
            'labels' => array_column($portfolioReport['trend'], 'label'),
            'data' => array_column($portfolioReport['trend'], 'cash_amount'),
        ];
        $installmentStatus = $this->statusChart(
            Model::fetchAll('SELECT status, COUNT(*) AS total FROM installments GROUP BY status ORDER BY total DESC'),
            [
                'paid' => '#54ba4a',
                'partial' => '#16c7f9',
                'pending' => '#ffaa05',
                'overdue' => '#fc4438',
                'cancelled' => '#8b8d98',
            ]
        );
        $contractStatus = $this->statusChart(
            Model::fetchAll('SELECT status, COUNT(*) AS total FROM contracts GROUP BY status ORDER BY total DESC'),
            [
                'active' => '#7366ff',
                'closed' => '#54ba4a',
                'referred' => '#ffaa05',
                'inactive' => '#8b8d98',
                'cancelled' => '#8b8d98',
            ]
        );
        $agingByKey = [];
        foreach ($portfolioReport['aging'] as $bucket) $agingByKey[$bucket['key']] = (int) $bucket['installments'];
        $overdueBuckets = [
            'labels' => ['امروز', '۱ تا ۷ روز', '۸ تا ۳۰ روز', 'بیش از ۳۰ روز'],
            'data' => [
                $kpis['due_today'], $agingByKey['1-7'] ?? 0, $agingByKey['8-30'] ?? 0,
                ($agingByKey['31-60'] ?? 0) + ($agingByKey['61-90'] ?? 0) + ($agingByKey['90+'] ?? 0),
            ],
        ];
        $upcoming = Model::fetchAll(
            "SELECT i.*, c.contract_number, u.full_name AS customer_name, u.mobile
             FROM installments i
             JOIN contracts c ON c.id = i.contract_id
             JOIN users u ON u.id = c.customer_id
              WHERE c.status != 'cancelled' AND i.status NOT IN ('paid', 'cancelled')
             AND i.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 14 DAY)
             ORDER BY i.due_date ASC, i.id ASC
             LIMIT 8"
        );
        $recentPayments = Model::fetchAll(
            "SELECT p.*, c.contract_number, u.full_name AS customer_name, i.installment_number
             FROM payments p
             JOIN contracts c ON c.id = p.contract_id
             JOIN users u ON u.id = c.customer_id
             LEFT JOIN installments i ON i.id = p.installment_id
              WHERE p.status = 'paid' AND COALESCE(p.is_corrected, 0) = 0
                AND COALESCE(p.payment_type, 'installment') = 'installment'
             ORDER BY COALESCE(p.payment_date, DATE(p.paid_at), DATE(p.created_at)) DESC, p.id DESC
             LIMIT 7"
        );
        $riskCustomers = $portfolioReport['risk_customers'];
        $operatorLoad = Model::fetchAll(
            "SELECT op.full_name, COUNT(DISTINCT c.id) AS contracts,
             COUNT(i.id) AS overdue_count
             FROM users op
             LEFT JOIN contracts c ON c.assigned_operator_id = op.id
              LEFT JOIN installments i ON i.contract_id = c.id AND i.status NOT IN ('paid', 'cancelled') AND i.due_date < CURDATE()
             WHERE op.role = 'operator'
             GROUP BY op.id, op.full_name
             ORDER BY overdue_count DESC, contracts DESC
            LIMIT 5"
        );
        $dashboardWidgets = (array) PluginManager::filter('dashboard.admin.widgets', [], [
            'admin_id' => (int) Auth::id(),
            'kpis' => $kpis,
        ]);

        $this->render('dashboard/admin', [
            'title' => 'داشبورد مدیریت',
            'dashboardWidgets' => $dashboardWidgets,
            'kpis' => $kpis,
            'chartLabels' => $paymentTrend['labels'],
            'chartData' => $paymentTrend['data'],
            'installmentStatus' => $installmentStatus,
            'contractStatus' => $contractStatus,
            'overdueBuckets' => $overdueBuckets,
            'upcoming' => $upcoming,
            'recentPayments' => $recentPayments,
            'riskCustomers' => $riskCustomers,
            'operatorLoad' => $operatorLoad,
            'overdue' => Installment::overdue(null, null, null, 8),
        ]);
    }

    protected function countValue($sql, array $params = [])
    {
        $row = Model::fetch($sql, $params);
        return (int) ($row['total'] ?? 0);
    }

    protected function sumValue($sql, array $params = [])
    {
        $row = Model::fetch($sql, $params);
        return (float) ($row['total'] ?? 0);
    }

    protected function paymentTrend()
    {
        $start = new DateTime('first day of this month');
        $start->modify('-5 months');
        $rows = Model::fetchAll(
            "SELECT DATE_FORMAT(COALESCE(payment_date, DATE(paid_at), DATE(created_at)), '%Y-%m') AS month_key,
             COALESCE(SUM(amount),0) AS total
             FROM payments
             WHERE status = 'paid' AND COALESCE(is_corrected, 0) = 0
               AND COALESCE(payment_type, 'installment') = 'installment'
               AND COALESCE(payment_date, DATE(paid_at), DATE(created_at)) >= ?
             GROUP BY month_key
             ORDER BY month_key",
            [$start->format('Y-m-01')]
        );
        $totals = [];
        foreach ($rows as $row) {
            $totals[$row['month_key']] = (float) $row['total'];
        }

        $labels = [];
        $data = [];
        for ($i = 0; $i < 6; $i++) {
            $date = (clone $start)->modify('+' . $i . ' months');
            $key = $date->format('Y-m');
            $labels[] = mb_substr(jdate($date->format('Y-m-01')), 0, 7, 'UTF-8');
            $data[] = $totals[$key] ?? 0;
        }

        return ['labels' => $labels, 'data' => $data];
    }

    protected function statusChart(array $rows, array $colors)
    {
        $labels = [];
        $data = [];
        $chartColors = [];
        foreach ($rows as $row) {
            $status = $row['status'];
            $labels[] = status_label($status);
            $data[] = (int) $row['total'];
            $chartColors[] = $colors[$status] ?? '#8b8d98';
        }
        return [
            'labels' => $labels,
            'data' => $data,
            'colors' => $chartColors,
        ];
    }

    protected function operator()
    {
        $contracts = Contract::all(['operator_id' => Auth::id()]);
        $calls = OperatorCall::all(Auth::id());
        $overdue = Installment::overdue(null, null, Auth::id(), 100);
        $today = date('Y-m-d');
        $metrics = [
            'contracts' => count($contracts),
            'active_contracts' => count(array_filter($contracts, static fn ($item) => ($item['status'] ?? '') === 'active')),
            'overdue' => count($overdue),
            'today' => count(array_filter($overdue, static fn ($item) => ($item['due_date'] ?? '') === $today)),
            'calls' => count($calls),
            'followups' => count(array_filter($calls, static fn ($item) => !empty($item['next_followup_date']) && $item['next_followup_date'] >= $today)),
        ];
        $this->render('dashboard/operator', [
            'title' => 'داشبورد اپراتور',
            'accountingBalance' => $this->accountingBalance(),
            'contracts' => $contracts,
            'calls' => $calls,
            'overdue' => $overdue,
            'metrics' => $metrics,
        ]);
    }

    protected function lawyer()
    {
        $cases = LegalCase::all(['lawyer_id' => Auth::id()]);
        $eligible = LegalCase::eligibleContracts();
        $metrics = [
            'cases' => count($cases),
            'open_cases' => count(array_filter($cases, static fn ($item) => ($item['status'] ?? '') !== 'closed')),
            'eligible' => count($eligible),
            'expenses' => array_sum(array_map(static fn ($item) => (float) ($item['expense_amount'] ?? 0), $cases)),
        ];
        $this->render('dashboard/lawyer', [
            'title' => 'داشبورد وکیل',
            'accountingBalance' => $this->accountingBalance(),
            'cases' => $cases,
            'eligible' => $eligible,
            'metrics' => $metrics,
        ]);
    }

    protected function customer()
    {
        $customerId = Auth::id();
        $contracts = Contract::all(['customer_id' => $customerId]);
        $installments = Installment::all(['customer_id' => $customerId]);
        $customerWidgets = PluginManager::filter('dashboard.customer.widgets', [], ['customer_id' => (int) $customerId]);
        $customerWidgets = is_array($customerWidgets) ? $customerWidgets : [];
        $loyaltyProfile = CustomerLoyalty::profile((int) $customerId, 6);
        $activeInstallments = array_filter($installments, static fn ($item) => !in_array(($item['status'] ?? ''), ['paid', 'cancelled'], true));
        $this->render('dashboard/customer', [
            'title' => 'داشبورد مشتری',
            'banners' => PortalBanner::activeForCustomer(),
            'contracts' => $contracts,
            'installments' => $installments,
            'payments' => Payment::recentForCustomer($customerId, 9),
            'medals' => $loyaltyProfile['medals'] ?? [],
            'loyaltyProfile' => $loyaltyProfile,
            'socialLinks' => configured_social_links(Settings::allKeyed()),
            'customerWidgets' => $customerWidgets,
            'metrics' => [
                'contracts' => count($contracts),
                'installments' => count($installments),
                'open_installments' => count($activeInstallments),
                'overdue' => count(array_filter($activeInstallments, static fn ($item) => ($item['status'] ?? '') === 'overdue')),
                'payable' => array_sum(array_map(static fn ($item) => (float) ($item['payable'] ?? 0), $activeInstallments)),
            ],
            'givenGuarantees' => Contract::guaranteedForCustomer((int) $customerId, '', 1, 6)['items'],
            'receivedGuarantees' => Model::fetchAll(
                "SELECT c.contract_number, c.id AS contract_id, u.full_name
                 FROM contracts c
                 JOIN contract_guarantors cg ON cg.contract_id = c.id
                 JOIN users u ON u.id = cg.guarantor_id
                 WHERE c.customer_id = ?
                 ORDER BY c.id DESC, u.full_name",
                [$customerId]
            ),
        ]);
    }

    /** Return the signed balance for the current user without making dashboards depend on the plugin. */
    protected function accountingBalance()
    {
        if (!class_exists('PluginManager') || !PluginManager::isActive('proma-accounting') || !class_exists('Proma\\Plugins\\Accounting\\Services\\AccountBalanceService')) {
            return null;
        }
        try {
            return \Proma\Plugins\Accounting\Services\AccountBalanceService::snapshot((int) Auth::id());
        } catch (\Throwable $e) {
            if (class_exists('ErrorHandler')) {
                ErrorHandler::log('dashboard_accounting_balance', $e, 503);
            }
            return null;
        }
    }

}
