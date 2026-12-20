<?php

final class ServiceRequestsController extends Controller
{
    public function index(): void
    {
        $this->requireRole('customer');
        header('Cache-Control: no-store');
        $this->render('service-requests/center', [
            'title' => 'مرکز خدمات',
            'available' => ServiceRequest::available(),
        ]);
    }

    public function mine(): void
    {
        $this->requireRole('customer');
        $this->renderList(false);
    }

    public function queue(): void
    {
        $this->requireRole('admin');
        $this->renderList(true);
    }

    public function create(): void
    {
        $this->requireRole('customer');
        $this->requireAvailable();
        $this->renderForm(bin2hex(random_bytes(16)));
    }

    public function store(): void
    {
        $this->requireRole('customer');
        $this->onlyPost();
        $this->requireAvailable();
        $key = $_POST['submission_key'] ?? null;
        $subject = $_POST['subject'] ?? null;
        $message = $_POST['message'] ?? null;
        try {
            $reference = ServiceRequest::submit((int) Auth::id(), $key, $subject, $message);
        } catch (HttpException $error) {
            if ($error->status() !== 422) {
                throw $error;
            }
            http_response_code(422);
            $this->renderForm(
                is_string($key) && preg_match('/\A[0-9a-f]{32}\z/', $key) ? $key : bin2hex(random_bytes(16)),
                is_string($subject) ? mb_substr($subject, 0, 160) : '',
                is_string($message) ? mb_substr($message, 0, 3000) : '',
                $error->getMessage()
            );
            return;
        }
        set_flash('success', 'درخواست پشتیبانی ثبت شد.');
        redirect('service-requests/show/' . $reference);
    }

    public function show(string $reference): void
    {
        $admin = $this->requireParticipantRole();
        $this->requireAvailable();
        $data = ServiceRequest::detail($reference, $admin ? null : (int) Auth::id(), $this->cursor('after'));
        $this->render('service-requests/show', $data + ['title' => 'جزئیات درخواست', 'admin' => $admin]);
    }

    public function update(string $reference): void
    {
        $admin = $this->requireParticipantRole();
        $this->onlyPost();
        $this->requireAvailable();
        $target = $_POST['status'] ?? null;
        ServiceRequest::transition(
            $reference,
            (int) Auth::id(),
            $admin,
            $target,
            $_POST['event'] ?? null,
            $_POST['message'] ?? null
        );
        if ($target === 'archived') {
            set_flash('success', 'درخواست از فهرست حذف و بایگانی شد.');
            redirect($admin ? 'service-requests/queue' : 'service-requests/mine');
        }
        set_flash('success', 'تغییر درخواست ثبت شد.');
        redirect('service-requests/show/' . $reference);
    }

    private function renderList(bool $admin): void
    {
        $this->requireAvailable();
        $status = $_GET['status'] ?? '';
        $reference = $_GET['reference'] ?? '';
        if (!is_string($status) || ($status !== '' && !isset(ServiceRequest::LABELS[$status]))
            || !is_string($reference) || strlen($reference) > 40) {
            throw new HttpException(422, 'فیلتر درخواست معتبر نیست.');
        }
        $reference = strtolower(trim($reference));
        if ($reference !== '' && !preg_match('/\A[0-9a-f]{24}\z/', $reference)) {
            throw new HttpException(422, 'شمارهٔ پیگیری را کامل وارد کنید.');
        }
        $data = ServiceRequest::listing($admin ? null : (int) Auth::id(), $this->cursor('before'), $status, $reference);
        $this->render('service-requests/list', $data + [
            'title' => $admin ? 'صف درخواست‌های پشتیبانی' : 'درخواست‌های من',
            'admin' => $admin,
            'filters' => array_filter(['status' => $status, 'reference' => $reference]),
        ]);
    }

    private function renderForm(string $key, string $subject = '', string $message = '', string $error = ''): void
    {
        $this->render('service-requests/create', compact('key', 'subject', 'message', 'error') + ['title' => 'ثبت درخواست پشتیبانی']);
    }

    private function requireParticipantRole(): bool
    {
        $this->requireRole(['customer', 'admin']);
        return Auth::role() === 'admin';
    }

    private function requireAvailable(): void
    {
        header('Cache-Control: no-store');
        if (!ServiceRequest::available()) {
            throw new HttpException(503, 'مرکز خدمات موقتاً در دسترس نیست.');
        }
    }

    private function cursor(string $key): int
    {
        $value = $_GET[$key] ?? '';
        if (!is_string($value) || ($value !== '' && !ctype_digit($value))) {
            throw new HttpException(422, 'شماره صفحه معتبر نیست.');
        }
        return (int) $value;
    }
}
