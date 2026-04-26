<?php

namespace App\Controllers\Purchase;

use App\Controllers\BaseController;
use App\Models\Purchase\VendorModel;
use App\Models\Purchase\VendorPaymentModel;
use App\Models\Purchase\VendorPaymentAllocationModel;
use App\Models\Sales\InvoiceModel;
use App\Services\Purchase\VendorPaymentPdfService;

class PaymentController extends BaseController
{
    private VendorModel $vendorModel;
    private VendorPaymentModel $paymentModel;
    private VendorPaymentAllocationModel $allocationModel;
    private InvoiceModel $invoiceModel;
    private VendorPaymentPdfService $pdfService;

    public function __construct()
    {
        $this->vendorModel = new VendorModel();
        $this->paymentModel = new VendorPaymentModel();
        $this->allocationModel = new VendorPaymentAllocationModel();
        $this->invoiceModel = new InvoiceModel();
        $this->pdfService = new VendorPaymentPdfService();
    }

    public function index()
    {
        $filters = [
            'status' => trim((string) $this->request->getGet('status')),
            'search' => trim((string) $this->request->getGet('search')),
            'type'   => trim((string) $this->request->getGet('type')),
        ];

        $payments = $this->fetchPayments($filters);
        foreach ($payments as $index => $payment) {
            $paymentId = (int) ($payment['id'] ?? 0);
            if ($paymentId <= 0) {
                $payments[$index]['bill_numbers'] = '-';
                continue;
            }
            $allocations = $this->allocationModel->getByPaymentId($paymentId);
            $billNumbers = [];
            foreach ($allocations as $allocation) {
                $billNo = trim((string) ($allocation['bill_number'] ?? ''));
                if ($billNo !== '') {
                    $billNumbers[$billNo] = $billNo;
                }
            }
            $payments[$index]['bill_numbers'] = $billNumbers !== [] ? implode(', ', array_values($billNumbers)) : '-';
        }

        return view('purchase/payments/index', [
            'title'       => 'Payments Made',
            'payments'    => $payments,
            'filters'     => $filters,
            'statusOptions' => $this->statusOptions(),
            'active_menu' => 'purchase',
        ]);
    }

    public function create()
    {
        $vendorId = (int) $this->request->getGet('vendor_id');
        $vendors = $this->vendorModel->orderBy('name', 'ASC')->findAll();
        $openBills = $this->fetchOpenBills($vendorId > 0 ? $vendorId : null);

        return view('purchase/payments/form', [
            'title'        => 'New Payment Made',
            'payment'      => null,
            'allocations'  => [],
            'vendors'      => $vendors,
            'branches'     => $this->getBranches(),
            'paymentModes' => $this->getPaymentModes(),
            'paidThrough'  => $this->getPaidThroughAccounts(),
            'taxGroups'    => $this->getTaxGroups(),
            'tdsOptions'   => $this->getTdsOptions(),
            'depositToOptions' => $this->getDepositToOptions(),
            'openBills'    => $openBills,
            'selectedVendorId' => $vendorId,
            'formAction'   => site_url('purchase/payments'),
            'active_menu'  => 'purchase',
        ]);
    }

    public function edit(int $id)
    {
        $payment = $this->paymentModel->find($id);
        if (! is_array($payment)) {
            return redirect()->to(site_url('purchase/payments'))->with('error', 'Payment not found.');
        }

        $vendorId = (int) ($payment['vendor_id'] ?? 0);
        $vendors = $this->vendorModel->orderBy('name', 'ASC')->findAll();
        $allocations = $this->allocationModel->getByPaymentId($id);
        $allocationMap = [];
        foreach ($allocations as $allocation) {
            $allocationMap[(int) ($allocation['bill_id'] ?? 0)] = (float) ($allocation['amount_applied'] ?? 0);
        }

        $openBills = $this->fetchOpenBills($vendorId > 0 ? $vendorId : null);
        $existingBillIds = [];
        foreach ($openBills as $index => $bill) {
            $billId = (int) ($bill['id'] ?? 0);
            $existingBillIds[$billId] = true;
            if (isset($allocationMap[$billId])) {
                $openBills[$index]['applied_amount'] = $allocationMap[$billId];
            }
        }
        foreach ($allocations as $allocation) {
            $billId = (int) ($allocation['bill_id'] ?? 0);
            if ($billId <= 0 || isset($existingBillIds[$billId])) {
                continue;
            }
            $openBills[] = [
                'id' => $billId,
                'customer_id' => $vendorId,
                'invoice_number' => $allocation['bill_number'] ?? '',
                'invoice_date' => $allocation['bill_date'] ?? null,
                'order_number' => '',
                'branch' => $payment['branch'] ?? '',
                'total_amount' => $allocation['amount_due'] ?? 0,
                'balance_due' => $allocation['amount_due'] ?? 0,
                'applied_amount' => $allocation['amount_applied'] ?? 0,
            ];
        }

        return view('purchase/payments/form', [
            'title'        => 'Edit Payment Made',
            'payment'      => $payment,
            'allocations'  => $allocations,
            'vendors'      => $vendors,
            'branches'     => $this->getBranches(),
            'paymentModes' => $this->getPaymentModes(),
            'paidThrough'  => $this->getPaidThroughAccounts(),
            'taxGroups'    => $this->getTaxGroups(),
            'tdsOptions'   => $this->getTdsOptions(),
            'depositToOptions' => $this->getDepositToOptions(),
            'openBills'    => $openBills,
            'selectedVendorId' => $vendorId,
            'formAction'   => site_url('purchase/payments/' . $id),
            'active_menu'  => 'purchase',
        ]);
    }

    public function store()
    {
        $action = strtolower(trim((string) $this->request->getPost('action')));
        if (! in_array($action, ['draft', 'paid'], true)) {
            $action = 'paid';
        }

        $vendorId = (int) $this->request->getPost('vendor_id');
        $vendor = $vendorId > 0 ? $this->vendorModel->find($vendorId) : null;
        if (! is_array($vendor)) {
            return redirect()->back()->withInput()->with('error', 'Vendor is required.');
        }

        $amount = (float) $this->request->getPost('amount');
        if ($amount <= 0) {
            return redirect()->back()->withInput()->with('error', 'Payment amount must be greater than zero.');
        }

        $paymentNumber = trim((string) $this->request->getPost('payment_number'));
        if ($paymentNumber === '') {
            $paymentNumber = $this->nextPaymentNumber();
        }

        $paymentType = strtolower(trim((string) $this->request->getPost('payment_type')));
        if (! in_array($paymentType, ['bill_payment', 'vendor_advance'], true)) {
            $paymentType = 'bill_payment';
        }

        $paymentDate = trim((string) $this->request->getPost('payment_date'));
        if ($paymentDate === '') {
            $paymentDate = date('Y-m-d');
        }

        $allocations = [];
        $appliedTotal = 0.0;

        if ($paymentType === 'bill_payment') {
            $rawAllocations = $this->request->getPost('allocations');
            if (is_array($rawAllocations)) {
                foreach ($rawAllocations as $billIdRaw => $amountRaw) {
                    $billId = (int) $billIdRaw;
                    $applyAmount = (float) $amountRaw;
                    if ($billId <= 0 || $applyAmount <= 0) {
                        continue;
                    }

                    $bill = $this->invoiceModel->find($billId);
                    if (! is_array($bill) || (string) ($bill['transaction_type'] ?? '') !== 'bill') {
                        continue;
                    }

                    $balanceDue = (float) ($bill['balance_due'] ?? 0);
                    if ($balanceDue <= 0) {
                        continue;
                    }

                    $applyAmount = min($applyAmount, $balanceDue);
                    $appliedTotal += $applyAmount;

                    $allocations[] = [
                        'bill_id'        => $billId,
                        'bill_number'    => (string) ($bill['invoice_number'] ?? ''),
                        'bill_date'      => $bill['invoice_date'] ?? null,
                        'amount_due'     => $balanceDue,
                        'amount_applied' => $applyAmount,
                    ];
                }
            }
        }

        $unusedAmount = max(0, $amount - $appliedTotal);

        $paymentId = (int) $this->paymentModel->insert([
            'vendor_id'        => $vendorId,
            'vendor_name'      => (string) ($vendor['display_name'] ?? $vendor['name'] ?? ''),
            'branch'           => trim((string) $this->request->getPost('branch')),
            'payment_number'   => $paymentNumber,
            'payment_date'     => $paymentDate,
            'payment_mode'     => trim((string) $this->request->getPost('payment_mode')),
            'paid_through'     => trim((string) $this->request->getPost('paid_through')),
            'reference_number' => trim((string) $this->request->getPost('reference_number')),
            'payment_type'     => $paymentType,
            'gst_treatment'    => trim((string) $this->request->getPost('gst_treatment')),
            'source_of_supply' => trim((string) $this->request->getPost('source_of_supply')),
            'destination_of_supply' => trim((string) $this->request->getPost('destination_of_supply')),
            'description_of_supply' => trim((string) $this->request->getPost('description_of_supply')),
            'reverse_charge'   => $this->request->getPost('reverse_charge') ? 1 : 0,
            'tax_group'        => trim((string) $this->request->getPost('tax_group')),
            'tds_tax'          => trim((string) $this->request->getPost('tds_tax')),
            'deposit_to'       => trim((string) $this->request->getPost('deposit_to')),
            'amount'           => $amount,
            'bank_charges'     => (float) $this->request->getPost('bank_charges'),
            'unused_amount'    => $unusedAmount,
            'status'           => $action === 'draft' ? 'draft' : 'paid',
            'notes'            => trim((string) $this->request->getPost('notes')),
        ], true);

        if ($paymentId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Unable to save payment.');
        }

        $attachments = $this->storeAttachments($paymentId, []);
        if ($attachments !== []) {
            $this->paymentModel->update($paymentId, [
                'attachments_json' => json_encode($attachments),
            ]);
        }

        foreach ($allocations as $allocation) {
            $this->allocationModel->insert([
                'vendor_payment_id' => $paymentId,
                'bill_id'           => $allocation['bill_id'],
                'bill_number'       => $allocation['bill_number'],
                'bill_date'         => $allocation['bill_date'],
                'amount_due'        => $allocation['amount_due'],
                'amount_applied'    => $allocation['amount_applied'],
                'created_at'        => date('Y-m-d H:i:s'),
            ]);

            $bill = $this->invoiceModel->find((int) $allocation['bill_id']);
            if (is_array($bill)) {
                $balanceDue = max(0, (float) ($bill['balance_due'] ?? 0) - (float) $allocation['amount_applied']);
                $status = $balanceDue <= 0.01 ? 'paid' : 'partially_paid';
                $this->invoiceModel->update((int) $allocation['bill_id'], [
                    'balance_due' => $balanceDue,
                    'status'      => $status,
                ]);
            }
        }

        return redirect()->to(site_url('purchase/payments/' . $paymentId))
            ->with('success', 'Payment saved successfully.');
    }

    public function update(int $id)
    {
        $payment = $this->paymentModel->find($id);
        if (! is_array($payment)) {
            return redirect()->to(site_url('purchase/payments'))->with('error', 'Payment not found.');
        }

        $action = strtolower(trim((string) $this->request->getPost('action')));
        if (! in_array($action, ['draft', 'paid'], true)) {
            $action = 'paid';
        }

        $vendorId = (int) $this->request->getPost('vendor_id');
        $vendor = $vendorId > 0 ? $this->vendorModel->find($vendorId) : null;
        if (! is_array($vendor)) {
            return redirect()->back()->withInput()->with('error', 'Vendor is required.');
        }

        $amount = (float) $this->request->getPost('amount');
        if ($amount <= 0) {
            return redirect()->back()->withInput()->with('error', 'Payment amount must be greater than zero.');
        }

        $paymentNumber = trim((string) $this->request->getPost('payment_number'));
        if ($paymentNumber === '') {
            $paymentNumber = (string) ($payment['payment_number'] ?? $this->nextPaymentNumber());
        }

        $paymentType = strtolower(trim((string) $this->request->getPost('payment_type')));
        if (! in_array($paymentType, ['bill_payment', 'vendor_advance'], true)) {
            $paymentType = 'bill_payment';
        }

        $paymentDate = trim((string) $this->request->getPost('payment_date'));
        if ($paymentDate === '') {
            $paymentDate = date('Y-m-d');
        }

        $this->rollbackAllocations($id);

        $allocations = [];
        $appliedTotal = 0.0;

        if ($paymentType === 'bill_payment') {
            $rawAllocations = $this->request->getPost('allocations');
            if (is_array($rawAllocations)) {
                foreach ($rawAllocations as $billIdRaw => $amountRaw) {
                    $billId = (int) $billIdRaw;
                    $applyAmount = (float) $amountRaw;
                    if ($billId <= 0 || $applyAmount <= 0) {
                        continue;
                    }

                    $bill = $this->invoiceModel->find($billId);
                    if (! is_array($bill) || (string) ($bill['transaction_type'] ?? '') !== 'bill') {
                        continue;
                    }

                    $balanceDue = (float) ($bill['balance_due'] ?? 0);
                    if ($balanceDue <= 0) {
                        continue;
                    }

                    $applyAmount = min($applyAmount, $balanceDue);
                    $appliedTotal += $applyAmount;

                    $allocations[] = [
                        'bill_id'        => $billId,
                        'bill_number'    => (string) ($bill['invoice_number'] ?? ''),
                        'bill_date'      => $bill['invoice_date'] ?? null,
                        'amount_due'     => $balanceDue,
                        'amount_applied' => $applyAmount,
                    ];
                }
            }
        }

        $unusedAmount = max(0, $amount - $appliedTotal);

        $this->paymentModel->update($id, [
            'vendor_id'        => $vendorId,
            'vendor_name'      => (string) ($vendor['display_name'] ?? $vendor['name'] ?? ''),
            'branch'           => trim((string) $this->request->getPost('branch')),
            'payment_number'   => $paymentNumber,
            'payment_date'     => $paymentDate,
            'payment_mode'     => trim((string) $this->request->getPost('payment_mode')),
            'paid_through'     => trim((string) $this->request->getPost('paid_through')),
            'reference_number' => trim((string) $this->request->getPost('reference_number')),
            'payment_type'     => $paymentType,
            'gst_treatment'    => trim((string) $this->request->getPost('gst_treatment')),
            'source_of_supply' => trim((string) $this->request->getPost('source_of_supply')),
            'destination_of_supply' => trim((string) $this->request->getPost('destination_of_supply')),
            'description_of_supply' => trim((string) $this->request->getPost('description_of_supply')),
            'reverse_charge'   => $this->request->getPost('reverse_charge') ? 1 : 0,
            'tax_group'        => trim((string) $this->request->getPost('tax_group')),
            'tds_tax'          => trim((string) $this->request->getPost('tds_tax')),
            'deposit_to'       => trim((string) $this->request->getPost('deposit_to')),
            'amount'           => $amount,
            'bank_charges'     => (float) $this->request->getPost('bank_charges'),
            'unused_amount'    => $unusedAmount,
            'status'           => $action === 'draft' ? 'draft' : 'paid',
            'notes'            => trim((string) $this->request->getPost('notes')),
        ]);

        $existingAttachments = $this->decodeAttachments($payment['attachments_json'] ?? null);
        $mergedAttachments = $this->storeAttachments($id, $existingAttachments);
        if ($mergedAttachments !== $existingAttachments) {
            $this->paymentModel->update($id, [
                'attachments_json' => $mergedAttachments === [] ? null : json_encode($mergedAttachments),
            ]);
        }

        foreach ($allocations as $allocation) {
            $this->allocationModel->insert([
                'vendor_payment_id' => $id,
                'bill_id'           => $allocation['bill_id'],
                'bill_number'       => $allocation['bill_number'],
                'bill_date'         => $allocation['bill_date'],
                'amount_due'        => $allocation['amount_due'],
                'amount_applied'    => $allocation['amount_applied'],
                'created_at'        => date('Y-m-d H:i:s'),
            ]);

            $bill = $this->invoiceModel->find((int) $allocation['bill_id']);
            if (is_array($bill)) {
                $balanceDue = max(0, (float) ($bill['balance_due'] ?? 0) - (float) $allocation['amount_applied']);
                $status = $balanceDue <= 0.01 ? 'paid' : 'partially_paid';
                $this->invoiceModel->update((int) $allocation['bill_id'], [
                    'balance_due' => $balanceDue,
                    'status'      => $status,
                ]);
            }
        }

        return redirect()->to(site_url('purchase/payments/' . $id))
            ->with('success', 'Payment updated successfully.');
    }

    public function show(int $id)
    {
        $payment = $this->paymentModel->find($id);
        if (! is_array($payment)) {
            return redirect()->to(site_url('purchase/payments'))->with('error', 'Payment not found.');
        }

        $allocations = $this->allocationModel->getByPaymentId($id);
        $payments = $this->fetchPayments(['status' => '', 'search' => '', 'type' => '']);
        $attachments = $this->decodeAttachments($payment['attachments_json'] ?? null);

        return view('purchase/payments/show', [
            'title'       => 'Payment ' . ($payment['payment_number'] ?? ''),
            'payment'     => $payment,
            'payments'    => $payments,
            'allocations' => $allocations,
            'attachments' => $attachments,
            'pdfUrl'      => site_url('purchase/payments/' . $id . '/pdf?inline=1'),
            'active_menu' => 'purchase',
        ]);
    }

    public function downloadPdf(int $id)
    {
        $payment = $this->paymentModel->find($id);
        if (! is_array($payment)) {
            return redirect()->to(site_url('purchase/payments'))->with('error', 'Payment not found.');
        }
        $allocations = $this->allocationModel->getByPaymentId($id);
        $pdfBody = $this->pdfService->generate($payment, $allocations);

        $paymentNumber = trim((string) ($payment['payment_number'] ?? 'payment-' . $id));
        $fileName = 'payment-' . preg_replace('/[^A-Za-z0-9\\-]+/', '-', $paymentNumber) . '.pdf';
        $inline = (string) $this->request->getGet('inline') === '1';
        $disposition = $inline ? 'inline' : 'attachment';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', $disposition . '; filename="' . $fileName . '"')
            ->setBody($pdfBody);
    }

    public function void(int $id)
    {
        $payment = $this->paymentModel->find($id);
        if (! is_array($payment)) {
            return redirect()->to(site_url('purchase/payments'))->with('error', 'Payment not found.');
        }

        $this->paymentModel->update($id, ['status' => 'void']);

        return redirect()->to(site_url('purchase/payments/' . $id))->with('success', 'Payment voided.');
    }

    public function refund(int $id)
    {
        $payment = $this->paymentModel->find($id);
        if (! is_array($payment)) {
            return redirect()->to(site_url('purchase/payments'))->with('error', 'Payment not found.');
        }

        $amount = (float) $this->request->getPost('refund_amount');
        $reason = trim((string) $this->request->getPost('refund_reason'));
        if ($amount <= 0) {
            return redirect()->back()->with('error', 'Refund amount must be greater than zero.');
        }

        $this->paymentModel->update($id, [
            'status'        => 'refunded',
            'refund_amount' => $amount,
            'refund_reason' => $reason,
            'refunded_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('purchase/payments/' . $id))->with('success', 'Refund recorded.');
    }

    public function downloadAttachment(int $id, int $index)
    {
        $payment = $this->paymentModel->find($id);
        if (! is_array($payment)) {
            return redirect()->to(site_url('purchase/payments'))->with('error', 'Payment not found.');
        }
        $attachments = $this->decodeAttachments($payment['attachments_json'] ?? null);
        if (! isset($attachments[$index])) {
            return redirect()->to(site_url('purchase/payments/' . $id))->with('error', 'Attachment not found.');
        }
        $file = $attachments[$index];
        $path = trim((string) ($file['path'] ?? ''));
        if ($path === '') {
            return redirect()->to(site_url('purchase/payments/' . $id))->with('error', 'Attachment not available.');
        }
        $absolute = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
        if (! is_file($absolute)) {
            return redirect()->to(site_url('purchase/payments/' . $id))->with('error', 'Attachment missing.');
        }
        $downloadName = (string) ($file['name'] ?? basename($absolute));

        return $this->response->download($absolute, null)->setFileName($downloadName);
    }

    public function delete(int $id)
    {
        $this->paymentModel->delete($id);
        return redirect()->to(site_url('purchase/payments'))->with('success', 'Payment deleted.');
    }

    private function fetchPayments(array $filters): array
    {
        $builder = $this->paymentModel->builder();
        $status = (string) ($filters['status'] ?? '');
        $type = (string) ($filters['type'] ?? '');

        if ($type === '' && in_array($status, ['advance', 'bill'], true)) {
            $type = $status;
            $status = '';
        }

        if ($status !== '' && $status !== 'all') {
            $builder->where('status', $status);
        }

        if ($type === 'advance') {
            $builder->where('payment_type', 'vendor_advance');
        } elseif ($type === 'bill') {
            $builder->where('payment_type', 'bill_payment');
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('payment_number', $search)
                ->orLike('vendor_name', $search)
                ->orLike('reference_number', $search)
                ->groupEnd();
        }

        $sortBy = (string) ($filters['sort_by'] ?? '');
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc'));
        $sortDir = in_array($sortDir, ['asc', 'desc'], true) ? $sortDir : 'desc';
        $sortMap = [
            'payment_date' => 'payment_date',
            'payment_number' => 'payment_number',
            'reference_number' => 'reference_number',
            'vendor_name' => 'vendor_name',
            'mode' => 'payment_mode',
            'amount' => 'amount',
            'unused_amount' => 'unused_amount',
            'created_time' => 'created_at',
        ];

        if ($sortBy !== '' && isset($sortMap[$sortBy])) {
            $builder->orderBy($sortMap[$sortBy], $sortDir);
        } else {
            $builder->orderBy('payment_date', 'DESC');
        }

        return $builder->orderBy('id', 'DESC')->get()->getResultArray();
    }

    private function fetchOpenBills(?int $vendorId): array
    {
        $builder = $this->invoiceModel->builder();
        $builder->where('transaction_type', 'bill')
            ->where('deleted_at', null)
            ->whereNotIn('status', ['paid', 'void']);
        if ($vendorId !== null && $vendorId > 0) {
            $builder->where('customer_id', $vendorId);
        }

        return $builder->orderBy('invoice_date', 'DESC')->get()->getResultArray();
    }

    private function statusOptions(): array
    {
        return [
            'all' => 'All Payments',
            'draft' => 'Draft',
            'paid' => 'Paid',
            'void' => 'Void',
            'advance' => 'Advance Payments',
            'bill' => 'Bill Payments',
        ];
    }

    private function getBranches(): array
    {
        return ['Head Office', 'Himalaya', 'Branch 3'];
    }

    private function getPaymentModes(): array
    {
        return [
            'Bank Remittance',
            'Bank Transfer',
            'Cash',
            'Cheque',
            'Credit Card',
            'Credit Note',
            'Gift Card',
            'KOTAKPAYOUT',
            'Rounding',
            'Srikant_UPI',
            'TDS',
            'UPI',
        ];
    }

    private function getPaidThroughAccounts(): array
    {
        return [
            ['label' => 'Bank', 'options' => [
                'Current Accounts (do not use this account)',
                'HDFC bank -0650',
                'Microhub Indusind Bank-2015',
                'MICROHUB Kotak Bank -6499',
                'Resident Fixed Deposits',
                'Zoho Payroll - Bank Account',
            ]],
            ['label' => 'Cash', 'options' => [
                'Cash',
                'Petty Cash',
                'Undeposited Funds',
            ]],
            ['label' => 'Other Current Liability', 'options' => [
                'Audit Fee Payable',
                '[ Payroll-004 ] Deductions Payable',
                'Employee Reimbursements',
                'Expenses Payable',
                'GST Payable - Output CGST',
                'GST Payable - Output IGST',
                'GST Payable - Output SGST',
                '[ Payroll-006 ] Hold Salary Payable',
                '[ Payroll-005 ] Net Salary Payable',
                'PANCHIKA SINGH LOAN',
                '[ Payroll-002 ] Payroll Tax Payable',
                'Provision for Income tax',
                '[ Payroll-001 ] Reimbursements Payable',
                '[ Payroll-003 ] Statutory Deductions Payable',
                'TDS Payable',
            ]],
            ['label' => 'Equity', 'options' => [
                'Capital Stock',
                'Distributions',
                'Dividends Paid',
                'Drawings',
                'Investments',
                'Opening Balance Offset',
                'Owner\'s Equity',
            ]],
            ['label' => 'Other Current Asset', 'options' => [
                'Employee Advance',
                'Input Tax Credits - Input CGST',
                'Input Tax Credits - Input IGST',
                'Input Tax Credits - Input SGST',
                'Reverse Charge Tax Input but not due',
                'TDS Receivable',
            ]],
        ];
    }

    private function getTaxGroups(): array
    {
        return [
            'GST0 [0%]',
            'GST5 [5%]',
            'GST12 [12%]',
            'GST18 [18%]',
            'GST28 [28%]',
        ];
    }

    private function getTdsOptions(): array
    {
        return [
            'Commission or Brokerage [2%]',
            'Commission or Brokerage (Reduced) [3.75%]',
            'Dividend [10%]',
            'Dividend (Reduced) [7.5%]',
            'Other Interest than securities [10%]',
            'Other Interest than securities (Reduced) [7.5%]',
            'Payment of contractors for Others [2%]',
            'Payment of contractors for Others (Reduced) [1.5%]',
            'Payment of contractors HUF/Indiv [1%]',
            'Payment of contractors HUF/Indiv (Reduced) [0.75%]',
            'Professional Fees [10%]',
            'Professional Fees (Reduced) [7.5%]',
            'Rent on land or furniture etc [10%]',
            'Rent on land or furniture etc (Reduced) [7.5%]',
            'Technical Fees (2%) [2%]',
        ];
    }

    private function getDepositToOptions(): array
    {
        return [
            'Advance Tax',
            'Employee Advance',
            'Prepaid Expenses',
            'TDS Receivable',
            'Reverse Charge Tax Input but not due',
            'Input Tax Credits',
            'Input IGST',
            'Input CGST',
            'Input SGST',
            'Sales to Customers (Cash)',
        ];
    }
    private function nextPaymentNumber(): string
    {
        $last = $this->paymentModel->orderBy('id', 'DESC')->first();
        $next = 1;
        if (is_array($last)) {
            $value = (string) ($last['payment_number'] ?? '');
            if (preg_match('/(\\d+)$/', $value, $matches)) {
                $next = (int) $matches[1] + 1;
            }
        }
        return 'PM-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function rollbackAllocations(int $paymentId): void
    {
        $allocations = $this->allocationModel->getByPaymentId($paymentId);
        foreach ($allocations as $allocation) {
            $billId = (int) ($allocation['bill_id'] ?? 0);
            if ($billId <= 0) {
                continue;
            }
            $bill = $this->invoiceModel->find($billId);
            if (! is_array($bill)) {
                continue;
            }
            $restore = (float) ($allocation['amount_applied'] ?? 0);
            if ($restore <= 0) {
                continue;
            }
            $currentBalance = (float) ($bill['balance_due'] ?? 0);
            $totalAmount = (float) ($bill['total_amount'] ?? 0);
            $newBalance = min($totalAmount, $currentBalance + $restore);
            $newStatus = $newBalance <= 0.01 ? 'paid' : ($newBalance >= ($totalAmount - 0.01) ? 'sent' : 'partially_paid');
            $this->invoiceModel->update($billId, [
                'balance_due' => $newBalance,
                'status'      => $newStatus,
            ]);
        }

        $this->allocationModel->where('vendor_payment_id', $paymentId)->delete();
    }

    /**
     * @param mixed $raw
     * @return array<int, array<string, mixed>>
     */
    private function decodeAttachments($raw): array
    {
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<int, array<string, mixed>> $existing
     * @return array<int, array<string, mixed>>
     */
    private function storeAttachments(int $paymentId, array $existing): array
    {
        $files = $this->request->getFileMultiple('attachments');
        if (! is_array($files) || $files === []) {
            return $existing;
        }

        $stored = $existing;
        $folder = 'uploads/vendor-payments/' . $paymentId;
        $targetDir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $folder);
        if (! is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        foreach ($files as $file) {
            if (count($stored) >= 5) {
                break;
            }
            if (! $file->isValid() || $file->hasMoved()) {
                continue;
            }
            if ($file->getSizeByUnit('mb') > 5) {
                continue;
            }
            $newName = $file->getRandomName();
            $file->move($targetDir, $newName);
            $stored[] = [
                'name' => $file->getClientName(),
                'path' => $folder . '/' . $newName,
                'size' => $file->getSize(),
                'type' => $file->getClientMimeType(),
            ];
        }

        return $stored;
    }
}















