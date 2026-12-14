<?php

class OperatorController extends Controller
{
    public function index()
    {
        $this->requireRole(['admin', 'operator']);
        $operatorId = Auth::role() === 'operator' ? Auth::id() : null;
        $contracts = Contract::all($operatorId ? ['operator_id' => $operatorId] : []);
        $contractContacts = Contract::contactDirectoryForContracts(array_column($contracts, 'id'));
        $this->render('operator/index', [
            'title' => 'پنل اپراتور',
            'contracts' => $contracts,
            'contractContacts' => $contractContacts,
            'calls' => OperatorCall::all($operatorId),
            'canReferLegal' => Auth::role() === 'admin' || Settings::get('legal_operator_referral_enabled', '0') === '1',
        ]);
    }

    public function call()
    {
        $this->requireRole(['admin', 'operator']);
        $this->onlyPost();
        try {
            $contract = $this->authorizedContract((int) ($_POST['contract_id'] ?? 0));
            $input = $_POST;
            $input['contract_id'] = (int) $contract['id'];
            $input['action_type'] = $input['action_type'] ?? 'customer_call';
            $input['contact_target'] = $input['contact_target'] ?? 'customer';
            CollectionCommandCenter::recordFollowup($input, (int) Auth::id(), (string) Auth::role());
            set_flash('success', 'گزارش پیگیری در تاریخچهٔ واحد ثبت شد.');
        } catch (Throwable $e) {
            set_flash('error', $e instanceof InvalidArgumentException ? $e->getMessage() : 'ثبت پیگیری انجام نشد.');
        }
        redirect('operator');
    }

    public function referLegal()
    {
        $this->requireRole(['admin', 'operator']);
        $this->onlyPost();
        try {
            $contract = $this->authorizedContract((int) ($_POST['contract_id'] ?? 0));
            if (LegalCase::hasActiveForContract((int) $contract['id'])) {
                throw new InvalidArgumentException('این قرارداد پروندهٔ حقوقی فعال دارد.');
            }
            if (Auth::role() === 'operator') {
                $request = LegalReferralRequestService::submit(
                    (int) $contract['id'],
                    (string) ($_POST['reason'] ?? 'ارجاع اپراتور'),
                    (string) ($_POST['notes'] ?? ''),
                    (int) Auth::id()
                );
                set_flash('success', !empty($request['already_pending']) ? 'درخواست این قرارداد از قبل در صف تأیید مدیر است.' : 'درخواست ارجاع برای تأیید مدیر ارسال شد.');
            } else {
                LegalCase::createCase(null, (int) $contract['id'], (string) ($_POST['notes'] ?? ''), (string) ($_POST['reason'] ?? 'ارجاع مدیر'));
                set_flash('success', 'پرونده برای واحد حقوقی ثبت شد.');
            }
        } catch (Throwable $e) {
            set_flash('error', $e instanceof InvalidArgumentException ? $e->getMessage() : 'ارجاع حقوقی انجام نشد.');
        }
        redirect('operator');
    }

    protected function authorizedContract($contractId)
    {
        $contract = Contract::find((int) $contractId);
        if (!$contract) {
            throw new InvalidArgumentException('قرارداد پیدا نشد.');
        }
        if (Auth::role() === 'operator' && (int) ($contract['assigned_operator_id'] ?? 0) !== (int) Auth::id()) {
            throw new InvalidArgumentException('این قرارداد به شما ارجاع نشده است.');
        }
        return $contract;
    }
}
