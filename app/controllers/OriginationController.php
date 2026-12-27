<?php

final class OriginationController extends Controller
{
    public function index(): void
    {
        $this->requireRole('admin');
        $cursor = filter_var($_GET['before'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $available = SchemaGuard::tableExists('merchant_api_order_requests');
        $requests = $available ? MerchantApiGatewayRepository::pendingOriginationRequests($cursor ?: null) : [];
        $next = count($requests) > 25 ? (int) $requests[24]['id'] : null;

        $this->render('origination/index', [
            'title' => 'مرکز مدیریت درخواست و اعطای اعتبار',
            'requests' => array_slice($requests, 0, 25),
            'next' => $next,
            'cursor' => $cursor,
            'available' => $available,
        ]);
    }
}
