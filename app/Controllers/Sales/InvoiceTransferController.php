<?php

namespace App\Controllers\Sales;

use App\Controllers\BaseController;
use App\Models\Sales\InvoiceModel;
use App\Services\Sales\InvoiceCreateService;

class InvoiceTransferController extends BaseController
{
    private InvoiceModel $invoiceModel;
    private InvoiceCreateService $invoiceCreateService;
    private $db;

    public function __construct()
    {
        $this->db = db_connect();
        $this->invoiceModel = new InvoiceModel();
        $this->invoiceCreateService = new InvoiceCreateService($this->invoiceModel);
    }

    public function importInvoices()
    {
        return $this->handleImport('invoice');
    }

    public function importRecurring()
    {
        return $this->handleImport('recurring');
    }

    public function importDebitNotes()
    {
        return $this->handleImport('debit_note');
    }

    public function importCreditNotes()
    {
        return $this->handleImport('credit_note');
    }

    public function importBills()
    {
        return $this->handleImport('bill');
    }

    public function importRecurringBills()
    {
        return $this->handleImport('recurring_bill');
    }

    public function importVendorCredits()
    {
        return $this->handleImport('vendor_credit');
    }

    public function exportInvoices()
    {
        $filters = [
            'transaction_type' => 'invoice',
            'status'      => $this->request->getGet('status'),
            'customer_id' => $this->request->getGet('customer_id'),
            'branch'      => $this->request->getGet('branch'),
            'search'      => $this->request->getGet('search'),
            'date_from'   => $this->request->getGet('date_from'),
            'date_to'     => $this->request->getGet('date_to'),
            'sort_by'     => $this->request->getGet('sort_by') ?: 'date',
            'sort_dir'    => strtolower((string) $this->request->getGet('sort_dir')) === 'asc' ? 'asc' : 'desc',
        ];
        $rows = $this->invoiceModel->getInvoiceList(array_filter($filters, static function ($value) {
            return $value !== null && $value !== '';
        }));

        $headers = [
            'Invoice#',
            'Invoice Date',
            'Due Date',
            'Customer Name',
            'Order Number',
            'Status',
            'Payment Terms',
            'Accounts Receivable',
            'Total Amount',
            'Balance Due',
            'Branch',
            'Subject',
        ];

        $csvRows = [];
        foreach ($rows as $row) {
            $csvRows[] = [
                (string) ($row['invoice_number'] ?? ''),
                (string) ($row['invoice_date'] ?? ''),
                (string) ($row['due_date'] ?? ''),
                (string) ($row['customer_name'] ?? ''),
                (string) ($row['order_number'] ?? ''),
                (string) ($row['status'] ?? ''),
                (string) ($row['payment_terms'] ?? ''),
                (string) ($row['accounts_receivable'] ?? ''),
                $this->formatCsvNumber($row['total_amount'] ?? 0),
                $this->formatCsvNumber($row['balance_due'] ?? 0),
                (string) ($row['branch'] ?? ''),
                (string) ($row['subject'] ?? ''),
            ];
        }

        return $this->csvResponse($headers, $csvRows, 'invoices_export_' . date('Ymd_His') . '.csv');
    }

    public function exportCreditNotes()
    {
        $filters = [
            'transaction_type' => 'credit_note',
            'status'      => $this->request->getGet('status'),
            'customer_id' => $this->request->getGet('customer_id'),
            'branch'      => $this->request->getGet('branch'),
            'search'      => $this->request->getGet('search'),
            'date_from'   => $this->request->getGet('date_from'),
            'date_to'     => $this->request->getGet('date_to'),
            'sort_by'     => $this->request->getGet('sort_by') ?: 'date',
            'sort_dir'    => strtolower((string) $this->request->getGet('sort_dir')) === 'asc' ? 'asc' : 'desc',
        ];
        $rows = $this->invoiceModel->getInvoiceList(array_filter($filters, static function ($value) {
            return $value !== null && $value !== '';
        }));

        $headers = [
            'Credit Note#',
            'Credit Note Date',
            'Customer Name',
            'Reference#',
            'Reason',
            'Status',
            'Total Amount',
            'Balance Due',
            'Branch',
            'Subject',
        ];

        $csvRows = [];
        foreach ($rows as $row) {
            $csvRows[] = [
                (string) ($row['invoice_number'] ?? ''),
                (string) ($row['invoice_date'] ?? ''),
                (string) ($row['customer_name'] ?? ''),
                (string) ($row['reference_number'] ?? ''),
                (string) ($row['reason'] ?? ''),
                (string) ($row['status'] ?? ''),
                $this->formatCsvNumber($row['total_amount'] ?? 0),
                $this->formatCsvNumber($row['balance_due'] ?? 0),
                (string) ($row['branch'] ?? ''),
                (string) ($row['subject'] ?? ''),
            ];
        }

        return $this->csvResponse($headers, $csvRows, 'credit_notes_export_' . date('Ymd_His') . '.csv');
    }

    public function exportDebitNotes()
    {
        $filters = [
            'transaction_type' => 'debit_note',
            'status'      => $this->request->getGet('status'),
            'customer_id' => $this->request->getGet('customer_id'),
            'branch'      => $this->request->getGet('branch'),
            'search'      => $this->request->getGet('search'),
            'date_from'   => $this->request->getGet('date_from'),
            'date_to'     => $this->request->getGet('date_to'),
            'sort_by'     => $this->request->getGet('sort_by') ?: 'date',
            'sort_dir'    => strtolower((string) $this->request->getGet('sort_dir')) === 'asc' ? 'asc' : 'desc',
        ];
        $rows = $this->invoiceModel->getInvoiceList(array_filter($filters, static function ($value) {
            return $value !== null && $value !== '';
        }));

        $headers = [
            'Debit Note#',
            'Debit Note Date',
            'Due Date',
            'Customer Name',
            'Order Number',
            'Reference#',
            'Reason',
            'Status',
            'Payment Terms',
            'Accounts Receivable',
            'Total Amount',
            'Balance Due',
            'Branch',
            'Subject',
        ];

        $csvRows = [];
        foreach ($rows as $row) {
            $csvRows[] = [
                (string) ($row['invoice_number'] ?? ''),
                (string) ($row['invoice_date'] ?? ''),
                (string) ($row['due_date'] ?? ''),
                (string) ($row['customer_name'] ?? ''),
                (string) ($row['order_number'] ?? ''),
                (string) ($row['reference_number'] ?? ''),
                (string) ($row['reason'] ?? ''),
                (string) ($row['status'] ?? ''),
                (string) ($row['payment_terms'] ?? ''),
                (string) ($row['accounts_receivable'] ?? ''),
                $this->formatCsvNumber($row['total_amount'] ?? 0),
                $this->formatCsvNumber($row['balance_due'] ?? 0),
                (string) ($row['branch'] ?? ''),
                (string) ($row['subject'] ?? ''),
            ];
        }

        return $this->csvResponse($headers, $csvRows, 'debit_notes_export_' . date('Ymd_His') . '.csv');
    }

    public function exportRecurring()
    {
        if (! $this->db->tableExists('recurring_invoice_templates')) {
            return redirect()->to('/sales/invoices')->with('error', 'Recurring templates table not found.');
        }

        $fieldDefs = $this->fieldDefinitions('recurring');
        $headers = array_map(static fn(array $def): string => (string) ($def['label'] ?? ''), $fieldDefs);
        $fieldKeys = array_map(static fn(array $def): string => (string) ($def['key'] ?? ''), $fieldDefs);

        $selectColumns = $this->selectExistingRecurringColumns([
            'profile_name',
            'customer_name',
            'order_number',
            'payment_terms',
            'accounts_receivable',
            'salesperson_name',
            'subject',
            'customer_notes',
            'terms_conditions',
            'discount_type',
            'discount_value',
            'tds_tcs_label',
            'tds_tcs_amount',
            'adjustment_label',
            'adjustment_amount',
            'schedule_interval',
            'schedule_unit',
            'start_on',
            'end_on',
            'never_expires',
            'status',
            'next_run_at',
            'branch',
            'line_items',
        ]);

        $rows = $this->db->table('recurring_invoice_templates')
            ->select(implode(', ', $selectColumns))
            ->where('deleted_at', null)
            ->where('transaction_type', 'invoice')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $csvRows = [];
        foreach ($rows as $row) {
            $lineItems = json_decode((string) ($row['line_items'] ?? ''), true);
            $firstItem = is_array($lineItems) && isset($lineItems[0]) && is_array($lineItems[0]) ? $lineItems[0] : [];

            $itemQty = $this->toNumber($firstItem['quantity'] ?? 1);
            $itemRate = $this->toNumber($firstItem['rate'] ?? 0);
            $itemAmount = $this->toNumber($firstItem['amount'] ?? ($itemQty * $itemRate));
            $lineTotal = is_array($lineItems)
                ? array_reduce($lineItems, function (float $carry, $item): float {
                    if (! is_array($item)) {
                        return $carry;
                    }
                    $qty = $this->toNumber($item['quantity'] ?? 1);
                    $rate = $this->toNumber($item['rate'] ?? 0);
                    $amount = $this->toNumber($item['amount'] ?? ($qty * $rate));
                    return $carry + $amount;
                }, 0.0)
                : $itemAmount;

            $discountType = strtolower(trim((string) ($row['discount_type'] ?? 'percentage')));
            $discountValue = $this->toNumber($row['discount_value'] ?? 0);
            $discountAmount = $discountType === 'percentage'
                ? ($lineTotal * $discountValue / 100)
                : $discountValue;
            $adjustmentAmount = $this->toNumber($row['adjustment_amount'] ?? 0);
            $tdsAmount = $this->toNumber($row['tds_tcs_amount'] ?? 0);
            $totalAmount = $lineTotal - $discountAmount + $adjustmentAmount + $tdsAmount;

            $mapped = [
                'profile_name' => (string) ($row['profile_name'] ?? ''),
                'order_number' => (string) ($row['order_number'] ?? ''),
                'start_on' => (string) ($row['start_on'] ?? ''),
                'end_on' => (string) ($row['end_on'] ?? ''),
                'repeat_unit' => (string) ($row['schedule_unit'] ?? 'month'),
                'repeat_interval' => (string) ($row['schedule_interval'] ?? '1'),
                'customer_notes' => (string) ($row['customer_notes'] ?? ''),
                'terms_conditions' => (string) ($row['terms_conditions'] ?? ''),
                'branch' => (string) ($row['branch'] ?? ''),
                'payment_terms' => (string) ($row['payment_terms'] ?? ''),
                'payment_terms_label' => (string) ($row['payment_terms'] ?? ''),
                'template_name' => 'Recurring Invoice',
                'salesperson_name' => (string) ($row['salesperson_name'] ?? ''),
                'adjustment' => $this->formatCsvNumber($adjustmentAmount),
                'adjustment_description' => (string) ($row['adjustment_label'] ?? ''),
                'discount_type' => $discountType,
                'is_discount_before_tax' => 'No',
                'entity_discount_percent' => $discountType === 'percentage' ? $this->formatCsvNumber($discountValue) : '',
                'entity_discount_amount' => $discountType === 'amount' ? $this->formatCsvNumber($discountValue) : $this->formatCsvNumber($discountAmount),
                'total_amount' => $this->formatCsvNumber($totalAmount),
                'place_of_supply' => '',

                'customer_name' => (string) ($row['customer_name'] ?? ''),
                'customer_number' => '',

                'tds_name' => (string) ($row['tds_tcs_label'] ?? ''),
                'tds_amount' => $this->formatCsvNumber($tdsAmount),

                'item_price' => $this->formatCsvNumber($itemRate),
                'account' => (string) ($firstItem['account'] ?? ($firstItem['account_name'] ?? '')),
                'usage_unit' => (string) ($firstItem['usage_unit'] ?? ($firstItem['unit'] ?? '')),
                'item_desc' => (string) ($firstItem['description'] ?? ''),
                'item_name' => (string) ($firstItem['item_name'] ?? ''),
                'hsn_sac' => (string) ($firstItem['hsn_sac'] ?? ''),
                'quantity' => $this->formatCsvNumber($itemQty),
                'item_discount' => (string) ($firstItem['discount'] ?? ''),
                'item_discount_amount' => (string) ($firstItem['discount_amount'] ?? ''),
                'item_tax' => (string) ($firstItem['tax_name'] ?? ''),
                'item_tax_type' => (string) ($firstItem['tax_type'] ?? ''),
                'item_tax_percent' => (string) ($firstItem['tax_percent'] ?? ''),
                'item_tax_exemption_reason' => (string) ($firstItem['tax_exemption_reason'] ?? ''),
                'item_type' => (string) ($firstItem['item_type'] ?? ''),
                'supply_type' => (string) ($firstItem['supply_type'] ?? ''),
            ];

            $csvRow = [];
            foreach ($fieldKeys as $fieldKey) {
                $csvRow[] = array_key_exists($fieldKey, $mapped) ? (string) $mapped[$fieldKey] : '';
            }
            $csvRows[] = $csvRow;
        }

        return $this->csvResponse($headers, $csvRows, 'recurring_invoices_export_' . date('Ymd_His') . '.csv');
    }

    public function exportRecurringBills()
    {
        if (! $this->db->tableExists('recurring_invoice_templates')) {
            return redirect()->to('/purchase/bills')->with('error', 'Recurring templates table not found.');
        }

        $fieldDefs = $this->fieldDefinitions('recurring_bill');
        $headers = array_map(static fn(array $def): string => (string) ($def['label'] ?? ''), $fieldDefs);
        $fieldKeys = array_map(static fn(array $def): string => (string) ($def['key'] ?? ''), $fieldDefs);

        $selectColumns = $this->selectExistingRecurringColumns([
            'profile_name',
            'customer_name',
            'order_number',
            'payment_terms',
            'accounts_receivable',
            'salesperson_name',
            'subject',
            'customer_notes',
            'terms_conditions',
            'discount_type',
            'discount_value',
            'tds_tcs_label',
            'tds_tcs_amount',
            'adjustment_label',
            'adjustment_amount',
            'schedule_interval',
            'schedule_unit',
            'start_on',
            'end_on',
            'never_expires',
            'status',
            'next_run_at',
            'branch',
            'line_items',
        ]);

        $rows = $this->db->table('recurring_invoice_templates')
            ->select(implode(', ', $selectColumns))
            ->where('deleted_at', null)
            ->where('transaction_type', 'bill')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $csvRows = [];
        foreach ($rows as $row) {
            $lineItems = json_decode((string) ($row['line_items'] ?? ''), true);
            $firstItem = is_array($lineItems) && isset($lineItems[0]) && is_array($lineItems[0]) ? $lineItems[0] : [];

            $itemQty = $this->toNumber($firstItem['quantity'] ?? 1);
            $itemRate = $this->toNumber($firstItem['rate'] ?? 0);
            $itemAmount = $this->toNumber($firstItem['amount'] ?? ($itemQty * $itemRate));
            $lineTotal = is_array($lineItems)
                ? array_reduce($lineItems, function (float $carry, $item): float {
                    if (! is_array($item)) {
                        return $carry;
                    }
                    $qty = $this->toNumber($item['quantity'] ?? 1);
                    $rate = $this->toNumber($item['rate'] ?? 0);
                    $amount = $this->toNumber($item['amount'] ?? ($qty * $rate));
                    return $carry + $amount;
                }, 0.0)
                : $itemAmount;

            $discountType = strtolower(trim((string) ($row['discount_type'] ?? 'percentage')));
            $discountValue = $this->toNumber($row['discount_value'] ?? 0);
            $discountAmount = $discountType === 'percentage'
                ? ($lineTotal * $discountValue / 100)
                : $discountValue;
            $adjustmentAmount = $this->toNumber($row['adjustment_amount'] ?? 0);
            $tdsAmount = $this->toNumber($row['tds_tcs_amount'] ?? 0);
            $totalAmount = $lineTotal - $discountAmount + $adjustmentAmount + $tdsAmount;

            $mapped = [
                'profile_name' => (string) ($row['profile_name'] ?? ''),
                'order_number' => (string) ($row['order_number'] ?? ''),
                'start_on' => (string) ($row['start_on'] ?? ''),
                'end_on' => (string) ($row['end_on'] ?? ''),
                'repeat_unit' => (string) ($row['schedule_unit'] ?? 'month'),
                'repeat_interval' => (string) ($row['schedule_interval'] ?? '1'),
                'customer_notes' => (string) ($row['customer_notes'] ?? ''),
                'terms_conditions' => (string) ($row['terms_conditions'] ?? ''),
                'branch' => (string) ($row['branch'] ?? ''),
                'payment_terms' => (string) ($row['payment_terms'] ?? ''),
                'payment_terms_label' => (string) ($row['payment_terms'] ?? ''),
                'template_name' => 'Recurring Bill',
                'salesperson_name' => (string) ($row['salesperson_name'] ?? ''),
                'adjustment' => (string) ($row['adjustment_amount'] ?? ''),
                'adjustment_description' => (string) ($row['adjustment_label'] ?? ''),
                'discount_type' => (string) ($row['discount_type'] ?? ''),
                'entity_discount_percent' => $this->formatCsvNumber($row['discount_value'] ?? 0),
                'entity_discount_amount' => $this->formatCsvNumber($discountAmount),
                'total_amount' => $this->formatCsvNumber($totalAmount),
                'customer_name' => (string) ($row['customer_name'] ?? ''),
                'item_name' => (string) ($firstItem['item_name'] ?? ''),
                'item_desc' => (string) ($firstItem['description'] ?? ''),
                'quantity' => $this->formatCsvNumber($itemQty),
                'item_price' => $this->formatCsvNumber($itemRate),
                'account' => (string) ($firstItem['account'] ?? ''),
            ];

            $csvRows[] = $this->mapToExportRow($fieldKeys, $mapped);
        }

        return $this->csvResponse($headers, $csvRows, 'recurring_bills_export_' . date('Ymd_His') . '.csv');
    }

    public function exportBills()
    {
        $filters = [
            'transaction_type' => 'bill',
            'status'      => $this->request->getGet('status'),
            'customer_id' => $this->request->getGet('customer_id'),
            'branch'      => $this->request->getGet('branch'),
            'search'      => $this->request->getGet('search'),
            'date_from'   => $this->request->getGet('date_from'),
            'date_to'     => $this->request->getGet('date_to'),
            'sort_by'     => $this->request->getGet('sort_by') ?: 'date',
            'sort_dir'    => strtolower((string) $this->request->getGet('sort_dir')) === 'asc' ? 'asc' : 'desc',
        ];
        $rows = $this->invoiceModel->getInvoiceList(array_filter($filters, static function ($value) {
            return $value !== null && $value !== '';
        }));

        $headers = [
            'Bill#',
            'Bill Date',
            'Due Date',
            'Vendor Name',
            'Order Number',
            'Status',
            'Payment Terms',
            'Total Amount',
            'Balance Due',
            'Branch',
            'Subject',
        ];

        $csvRows = [];
        foreach ($rows as $row) {
            $csvRows[] = [
                (string) ($row['invoice_number'] ?? ''),
                (string) ($row['invoice_date'] ?? ''),
                (string) ($row['due_date'] ?? ''),
                (string) ($row['customer_name'] ?? ''),
                (string) ($row['order_number'] ?? ''),
                (string) ($row['status'] ?? ''),
                (string) ($row['payment_terms'] ?? ''),
                $this->formatCsvNumber($row['total_amount'] ?? 0),
                $this->formatCsvNumber($row['balance_due'] ?? 0),
                (string) ($row['branch'] ?? ''),
                (string) ($row['subject'] ?? ''),
            ];
        }

        return $this->csvResponse($headers, $csvRows, 'bills_export_' . date('Ymd_His') . '.csv');
    }

    public function exportVendorCredits()
    {
        $filters = [
            'transaction_type' => 'vendor_credit',
            'status'      => $this->request->getGet('status'),
            'customer_id' => $this->request->getGet('customer_id'),
            'branch'      => $this->request->getGet('branch'),
            'search'      => $this->request->getGet('search'),
            'date_from'   => $this->request->getGet('date_from'),
            'date_to'     => $this->request->getGet('date_to'),
            'sort_by'     => $this->request->getGet('sort_by') ?: 'date',
            'sort_dir'    => strtolower((string) $this->request->getGet('sort_dir')) === 'asc' ? 'asc' : 'desc',
        ];
        $rows = $this->invoiceModel->getInvoiceList(array_filter($filters, static function ($value) {
            return $value !== null && $value !== '';
        }));

        $headers = [
            'Vendor Credit#',
            'Vendor Credit Date',
            'Vendor Name',
            'Reference#',
            'Reason',
            'Status',
            'Total Amount',
            'Balance Due',
            'Branch',
            'Subject',
        ];

        $csvRows = [];
        foreach ($rows as $row) {
            $csvRows[] = [
                (string) ($row['invoice_number'] ?? ''),
                (string) ($row['invoice_date'] ?? ''),
                (string) ($row['customer_name'] ?? ''),
                (string) ($row['reference_number'] ?? ''),
                (string) ($row['reason'] ?? ''),
                (string) ($row['status'] ?? ''),
                $this->formatCsvNumber($row['total_amount'] ?? 0),
                $this->formatCsvNumber($row['balance_due'] ?? 0),
                (string) ($row['branch'] ?? ''),
                (string) ($row['subject'] ?? ''),
            ];
        }

        return $this->csvResponse($headers, $csvRows, 'vendor_credits_export_' . date('Ymd_His') . '.csv');
    }

    public function exportCurrentView()
    {
        return $this->exportInvoices();
    }

    public function exportEwayBill()
    {
        $filters = [
            'status'      => $this->request->getGet('status'),
            'customer_id' => $this->request->getGet('customer_id'),
            'branch'      => $this->request->getGet('branch'),
            'search'      => $this->request->getGet('search'),
            'date_from'   => $this->request->getGet('date_from'),
            'date_to'     => $this->request->getGet('date_to'),
            'sort_by'     => $this->request->getGet('sort_by') ?: 'date',
            'sort_dir'    => strtolower((string) $this->request->getGet('sort_dir')) === 'asc' ? 'asc' : 'desc',
        ];
        $rows = $this->invoiceModel->getInvoiceList(array_filter($filters, static function ($value) {
            return $value !== null && $value !== '';
        }));

        $headers = [
            'Invoice#',
            'Invoice Date',
            'Customer Name',
            'Branch',
            'Status',
            'Total Amount',
            'E-Way Bill Number',
        ];

        $csvRows = [];
        foreach ($rows as $row) {
            $csvRows[] = [
                (string) ($row['invoice_number'] ?? ''),
                (string) ($row['invoice_date'] ?? ''),
                (string) ($row['customer_name'] ?? ''),
                (string) ($row['branch'] ?? ''),
                (string) ($row['status'] ?? ''),
                $this->formatCsvNumber($row['total_amount'] ?? 0),
                '',
            ];
        }

        return $this->csvResponse($headers, $csvRows, 'eway_bill_export_' . date('Ymd_His') . '.csv');
    }

    public function sampleInvoices()
    {
        $headers = [
            'Invoice Number', 'Invoice Date', 'Quote Number', 'Invoice Status', 'Due Date', 'Expected Payment Date',
            'Subject', 'Notes', 'Terms & Conditions', 'Branch', 'GST Treatment', 'GST Identification Number (GSTIN)',
            'Currency Code', 'Exchange Rate', 'PurchaseOrder', 'Template Name', 'PayPal', 'Authorize.Net', 'Google Checkout',
            'Payflow Pro', 'Stripe', 'Paytm', '2Checkout', 'Braintree', 'Forte', 'WorldPay', 'Payments Pro', 'Square',
            'WePay', 'Razorpay', 'ICICI EazyPay', 'GoCardless', 'Partial Payments', 'Sales person', 'Adjustment',
            'Adjustment Description', 'Discount Type', 'Is Discount Before Tax', 'Entity Discount Percent',
            'Entity Discount Amount', 'Total', 'Payment Terms', 'Payment Terms Label', 'Attachment IDs',
            'Sales Order Number', 'Place of Supply', 'Accounts Receivable', 'Balance Due',
            'Customer Name', 'Customer Number', 'Salutation', 'First Name', 'Last Name', 'Email', 'Legal Name',
            'Is Export Without LUT/Bond', 'Tax Collected From Customer', 'Is Inclusive Tax', 'Reverse Charge Tax Name', 'Reverse Charge Tax Rate', 'Reverse Charge Tax Type',
            'Item Type', 'TDS Name', 'TDS Percentage', 'TDS Section Code', 'TDS Amount', 'Item TDS Name',
            'Item TDS Percentage', 'Item TDS Section Code', 'TCS Tax Name', 'TCS Percentage',
            'Nature Of Collection', 'TCS Amount', 'Shipping Charge', 'Shipping Charge Tax Name',
            'Shipping Charge Tax Type', 'Shipping Charge Tax %', 'Shipping Charge Tax Exemption Code',
            'Shipping Charge SAC Code', 'Item Price', 'Account', 'Usage unit', 'Item Desc', 'Item Name',
            'HSN/SAC', 'Quantity', 'Kit Combo Item Name', 'Discount', 'Discount Amount', 'Expense Reference ID',
            'Project Name', 'Item Tax', 'Item Tax Type', 'Item Tax %', 'Item Tax Exemption Reason', 'Supply Type',
            'Billing Attention', 'Billing Address', 'Billing Street2', 'Billing City', 'Billing State', 'Billing Country',
            'Billing Code', 'Billing Phone', 'Shipping Attention', 'Shipping Address', 'Shipping Street2', 'Shipping City',
            'Shipping State', 'Shipping Country', 'Shipping Code', 'Shipping Phone',
        ];
        $rows = [
            [
                'INV-0001', date('Y-m-d'), '', 'draft', date('Y-m-d', strtotime('+30 days')), '',
                'Imported invoice sample', 'Sample import notes', 'Standard terms & conditions', 'Head Office', 'business_gst', '22AAAAA0000A1Z5',
                'INR', '1', 'PO-001', 'Tax Invoice', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'John',
                '0', '', 'percentage', 'Yes', '0', '0', '12500.00', 'Net 30', 'Net 30', '', 'SO-001', 'Uttar Pradesh', 'Accounts Receivable', '12500.00',
                'Zylker Inc', 'CUST-001', 'Mr', 'John', 'Doe', 'john@example.com', 'Zylker Inc',
                'No', 'No', 'No', '', '', '', 'goods', '', '', '', '', '', '', '',
                '', '', '', '', '', '', '', '',
                '12500.00', 'Sales', 'Nos', 'Sample item from import', 'Demo Product',
                '9988', '1', '', '0', '0', '', '', '18%', 'gst', '18%', '', 'B2B',
                'John Doe', '221B Baker Street', '', 'Noida', 'Uttar Pradesh', 'India',
                '201301', '9999999999', 'John Doe', '221B Baker Street', '', 'Noida',
                'Uttar Pradesh', 'India', '201301', '9999999999',
            ],
        ];
        return $this->csvResponse($headers, $rows, 'invoice_import_sample.csv');
    }

    public function sampleRecurring()
    {
        $headers = [
            'Recurring Invoice Name', 'Order Number', 'Start Date', 'End Date', 'Recurrence Frequency', 'Repeat Every',
            'Notes', 'Terms & Conditions', 'Branch', 'GST Treatment', 'GST Identification Number (GSTIN)',
            'Currency Code', 'Exchange Rate', 'Payments Due', 'Payment Terms Label', 'Template Name', 'Sales person',
            'Adjustment', 'Adjustment Description', 'Discount Type', 'Is Discount Before Tax', 'Entity Discount Percent',
            'Entity Discount Amount', 'Total', 'PayPal', 'Authorize.Net', 'Google Checkout', 'Payflow Pro', 'Stripe',
            '2Checkout', 'Forte', 'WorldPay', 'Payments Pro', 'Braintree', 'Square', 'WePay', 'Razorpay',
            'GoCardless', 'Place of Supply',
            'Customer Name', 'Customer Number',
            'TDS Name', 'TDS Percentage', 'TDS Section Code', 'TDS Amount', 'Item TDS Name',
            'Item TDS Percentage', 'Item TDS Section Code',
            'Is Export Without LUT/Bond', 'Tax Collected From Customer', 'Is Inclusive Tax', 'Reverse Charge Tax Name',
            'Reverse Charge Tax Rate', 'Reverse Charge Tax Type',
            'Shipping Charge', 'Shipping Charge Tax Name', 'Shipping Charge Tax Type', 'Shipping Charge Tax %',
            'Shipping Charge Tax Exemption Code', 'Shipping Charge SAC Code',
            'Item Price', 'Account', 'Usage unit', 'Item Desc', 'Item Name', 'HSN/SAC', 'Quantity', 'Discount',
            'Discount Amount', 'Item Tax', 'Item Tax Type', 'Item Tax %', 'Item Tax Exemption Reason', 'Item Type',
            'Supply Type',
        ];
        $rows = [
            [
                'Monthly Subscription', 'SO-R-001', date('Y-m-d'), date('Y-m-d', strtotime('+1 year')), 'month', '1',
                'Imported recurring notes', 'Recurring terms', 'Head Office', 'business_gst', '22AAAAA0000A1Z5',
                'INR', '1', 'Due on Receipt', 'Due on Receipt', 'Recurring Invoice', 'John',
                '0', '', 'percentage', 'Yes', '0', '0', '2500',
                '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'Uttar Pradesh',
                'Zylker Inc', 'CUST-001',
                '', '', '', '', '', '', '',
                'No', 'No', 'No', '', '', '',
                '', '', '', '', '', '',
                '2500', 'Sales', 'Nos', 'Imported recurring item', 'Recurring Service', '9988', '1', '0',
                '0', '18%', 'gst', '18%', '', 'service', 'B2B',
            ],
        ];
        return $this->csvResponse($headers, $rows, 'sample_recurring_profiles.csv');
    }

    public function sampleDebitNotes()
    {
        $headers = [
            'Debit Note Number', 'Debit Note Date', 'Due Date', 'Expected Payment Date', 'Customer Name', 'Customer Number',
            'Reference#', 'Order Number', 'Reason', 'Debit Note Status', 'Payment Terms', 'Payment Terms Label',
            'Accounts Receivable', 'Branch', 'Subject', 'Notes', 'Terms & Conditions', 'GST Treatment',
            'GST Identification Number (GSTIN)', 'Currency Code', 'Exchange Rate', 'Adjustment',
            'Adjustment Description', 'Discount Type', 'Entity Discount Percent', 'Entity Discount Amount',
            'Total', 'Balance Due', 'Sales person', 'Place of Supply',
            'Item Name', 'Item Desc', 'Quantity', 'Item Price', 'Account', 'Item Tax', 'Item Tax Type', 'Item Tax %',
            'Usage unit', 'HSN/SAC', 'Discount', 'Discount Amount', 'Supply Type',
            'Billing Attention', 'Billing Address', 'Billing City', 'Billing State', 'Billing Country', 'Billing Code',
            'Shipping Attention', 'Shipping Address', 'Shipping City', 'Shipping State', 'Shipping Country', 'Shipping Code',
        ];
        $rows = [
            [
                'DBN-0001', date('Y-m-d'), date('Y-m-d', strtotime('+15 days')), date('Y-m-d', strtotime('+15 days')), 'Zylker Inc', 'CUST-001',
                'REF-DBN-001', 'DBN-SO-001', 'Rate Adjustment', 'open', 'Net 15', 'Net 15',
                'Accounts Receivable', 'Head Office', 'Imported debit note sample', 'Imported from CSV',
                'Standard debit note terms', 'business_gst', '22AAAAA0000A1Z5', 'INR', '1', '0',
                '', 'percentage', '0', '0', '2500.00', '2500.00', 'John', 'Uttar Pradesh',
                'Consulting Service', 'Imported debit line', '1', '2500.00', 'Sales', 'GST 18%', 'gst', '18%',
                'Nos', '9988', '0', '0', 'B2B',
                'John Doe', 'A-12, Sector 10', 'Noida', 'Uttar Pradesh', 'India', '201301',
                'John Doe', 'A-12, Sector 10', 'Noida', 'Uttar Pradesh', 'India', '201301',
            ],
        ];
        return $this->csvResponse($headers, $rows, 'debit_note_import_sample.csv');
    }

    public function sampleCreditNotes()
    {
        $headers = ['invoice_number', 'invoice_date', 'customer_name', 'reference_number', 'reason', 'status', 'total_amount', 'balance_due', 'branch', 'subject'];
        $rows = [
            ['CN-00001', date('Y-m-d'), 'Zylker Inc', 'REF-001', 'Price correction', 'open', '1200.00', '1200.00', 'Head Office', 'Imported credit note sample'],
        ];
        return $this->csvResponse($headers, $rows, 'credit_note_import_sample.csv');
    }

    public function sampleBills()
    {
        $headers = ['bill_number', 'bill_date', 'vendor_name', 'order_number', 'status', 'payment_terms', 'total_amount', 'balance_due', 'branch', 'subject'];
        $rows = [
            ['BL-00001', date('Y-m-d'), 'Acme Supplies', 'PO-1001', 'open', 'Net 30', '2500.00', '2500.00', 'Head Office', 'Imported bill sample'],
        ];
        return $this->csvResponse($headers, $rows, 'bill_import_sample.csv');
    }

    public function sampleRecurringBills()
    {
        $fieldDefs = $this->fieldDefinitions('recurring_bill');
        $headers = array_map(static fn(array $def): string => (string) ($def['label'] ?? ''), $fieldDefs);
        $sample = [
            'profile_name' => 'Recurring - Acme Supplies',
            'order_number' => 'PO-1001',
            'start_on' => date('Y-m-d'),
            'end_on' => '',
            'repeat_unit' => 'month',
            'repeat_interval' => '1',
            'customer_notes' => 'Imported recurring bill notes',
            'terms_conditions' => 'Standard recurring bill terms',
            'branch' => 'Head Office',
            'gst_treatment' => 'business_gst',
            'gstin' => '22AAAAA0000A1Z5',
            'currency_code' => 'INR',
            'exchange_rate' => '1',
            'payment_terms' => 'Due on Receipt',
            'payment_terms_label' => 'Due on Receipt',
            'template_name' => 'Recurring Bill',
            'salesperson_name' => 'John',
            'adjustment' => '0',
            'adjustment_description' => '',
            'discount_type' => 'percentage',
            'is_discount_before_tax' => 'Yes',
            'entity_discount_percent' => '0',
            'entity_discount_amount' => '0',
            'total_amount' => '2500.00',
            'paypal' => '',
            'authorize_net' => '',
            'google_checkout' => '',
            'payflow_pro' => '',
            'stripe' => '',
            'two_checkout' => '',
            'forte' => '',
            'worldpay' => '',
            'payments_pro' => '',
            'braintree' => '',
            'square' => '',
            'wepay' => '',
            'razorpay' => '',
            'gocardless' => '',
            'place_of_supply' => 'Uttar Pradesh',
            'customer_name' => 'Acme Supplies',
            'customer_number' => 'VEND-001',
            'tds_name' => '',
            'tds_percentage' => '',
            'tds_section_code' => '',
            'tds_amount' => '',
            'item_tds_name' => '',
            'item_tds_percentage' => '',
            'item_tds_section_code' => '',
            'is_export_without_lut_bond' => 'No',
            'tax_collected_from_customer' => 'No',
            'is_inclusive_tax' => 'No',
            'reverse_charge_tax_name' => '',
            'reverse_charge_tax_rate' => '',
            'reverse_charge_tax_type' => '',
            'shipping_charge' => '',
            'shipping_charge_tax_name' => '',
            'shipping_charge_tax_type' => '',
            'shipping_charge_tax_percent' => '',
            'shipping_charge_tax_exemption_code' => '',
            'shipping_charge_sac_code' => '',
            'item_price' => '2500.00',
            'account' => 'Purchases',
            'usage_unit' => 'Nos',
            'item_desc' => 'Office supplies recurring',
            'item_name' => 'Office Supplies',
            'hsn_sac' => '9988',
            'quantity' => '1',
            'item_discount' => '0',
            'item_discount_amount' => '0',
            'item_tax' => 'GST 18%',
            'item_tax_type' => 'gst',
            'item_tax_percent' => '18%',
            'item_tax_exemption_reason' => '',
            'item_type' => 'goods',
            'supply_type' => 'B2B',
        ];
        $rows = [
            array_map(static fn(array $def): string => (string) ($sample[$def['key']] ?? ''), $fieldDefs),
        ];
        return $this->csvResponse($headers, $rows, 'recurring_bill_import_sample.csv');
    }

    public function sampleVendorCredits()
    {
        $fieldDefs = $this->fieldDefinitions('vendor_credit');
        $headers = array_map(static fn(array $def): string => (string) ($def['label'] ?? ''), $fieldDefs);
        $sample = [
            'invoice_number' => 'VC-00001',
            'invoice_date' => date('Y-m-d'),
            'customer_name' => 'Acme Supplies',
            'reference_number' => 'REF-101',
            'reason' => 'Price correction',
            'status' => 'open',
            'total_amount' => '1200.00',
            'balance_due' => '1200.00',
            'branch' => 'Head Office',
            'subject' => 'Imported vendor credit sample',
            'customer_notes' => 'Credit against returned supplies',
            'terms_conditions' => 'Standard vendor credit terms',
        ];
        $rows = [
            array_map(static fn(array $def): string => (string) ($sample[$def['key']] ?? ''), $fieldDefs),
        ];
        return $this->csvResponse($headers, $rows, 'vendor_credit_import_sample.csv');
    }

    private function handleImport(string $type)
    {
        $type = strtolower(trim($type));
        if (! in_array($type, ['invoice', 'recurring', 'debit_note', 'credit_note', 'bill', 'recurring_bill', 'vendor_credit'], true)) {
            $type = 'invoice';
        }
        $sessionKey = $this->sessionKey($type);
        $context = session()->get($sessionKey);
        $step = 'configure';
        $errorMessage = '';
        $previewRows = [];
        $previewTotals = ['total' => 0, 'ready' => 0, 'invalid' => 0];
        $headers = [];
        $mapping = [];
        $fieldDefs = $this->fieldDefinitions($type);

        if (strtoupper($this->request->getMethod()) === 'POST') {
            $action = (string) $this->request->getPost('action');
            if ($action === 'upload_config') {
                $postedOptions = [
                    'character_encoding' => $this->sanitizeEncoding((string) $this->request->getPost('character_encoding')),
                    'file_delimiter' => (string) $this->request->getPost('file_delimiter'),
                    'auto_generate_invoice_numbers' => $this->request->getPost('auto_generate_invoice_numbers') ? '1' : '0',
                    'link_sales_orders' => $this->request->getPost('link_sales_orders') ? '1' : '0',
                    'link_purchase_orders' => $this->request->getPost('link_purchase_orders') ? '1' : '0',
                    'map_customer_addresses' => $this->request->getPost('map_customer_addresses') ? '1' : '0',
                    'default_date_field_level' => $this->request->getPost('default_date_field_level') ? '1' : '0',
                    'default_date_format' => $this->sanitizeDateFormat((string) $this->request->getPost('default_date_format')),
                    'default_decimal_field_level' => $this->request->getPost('default_decimal_field_level') ? '1' : '0',
                    'decimal_format' => $this->sanitizeDecimalFormat((string) $this->request->getPost('decimal_format')),
                ];
                $file = $this->request->getFile('import_file');
                $noNewFile = (! $file) || ((int) $file->getError() === UPLOAD_ERR_NO_FILE);

                // If a file is already selected in session and user clicks Next without replacing it,
                // continue to map step with existing context.
                if ($noNewFile && is_array($context) && ! empty($context['file_path'])) {
                    $context['options'] = array_merge((array) ($context['options'] ?? []), $postedOptions);
                    session()->set($sessionKey, $context);
                    $step = 'map';
                } else {
                    if (is_array($context)) {
                        $this->cleanupContextFile($context);
                    }
                    [$context, $errorMessage] = $this->handleImportUpload($type);
                    if ($errorMessage === '' && is_array($context)) {
                        $context['options'] = array_merge((array) ($context['options'] ?? []), $postedOptions);
                        session()->set($sessionKey, $context);
                        $step = 'map';
                    } else {
                        $step = 'configure';
                    }
                }
            } elseif ($action === 'map_preview') {
                if (! is_array($context)) {
                    $step = 'configure';
                    $errorMessage = 'Import session expired. Please upload file again.';
                } else {
                    $postedOptions = [
                        'default_date_field_level' => $this->request->getPost('default_date_field_level') ? '1' : '0',
                        'default_date_format' => $this->sanitizeDateFormat((string) $this->request->getPost('default_date_format')),
                        'default_decimal_field_level' => $this->request->getPost('default_decimal_field_level') ? '1' : '0',
                        'decimal_format' => $this->sanitizeDecimalFormat((string) $this->request->getPost('decimal_format')),
                    ];
                    $context['options'] = array_merge((array) ($context['options'] ?? []), $postedOptions);

                    $headers = (array) ($context['headers'] ?? []);
                    $mapping = $this->normalizeMapping((array) $this->request->getPost('field_map'), $headers, $fieldDefs);
                    $mappingErrors = $this->validateMapping($mapping, $fieldDefs);
                    if ($mappingErrors !== []) {
                        $step = 'map';
                        $errorMessage = implode(' ', $mappingErrors);
                    } else {
                        $postedFieldDateFormats = (array) $this->request->getPost('field_date_format');
                        $fieldDateFormats = [];
                        foreach ($postedFieldDateFormats as $fieldKey => $fmt) {
                            $fmt = trim((string) $fmt);
                            if ($fmt !== '') {
                                $fieldDateFormats[(string) $fieldKey] = $fmt;
                            }
                        }
                        if ((string) $this->request->getPost('save_mapping') === '1') {
                            $this->saveMappingTemplate($type, $mapping, $headers);
                            $context['save_mapping'] = '1';
                        } else {
                            $context['save_mapping'] = '0';
                        }
                        [$previewRows, $previewTotals] = $this->buildPreview($context, $mapping, $type, 120);
                        $context['mapping'] = $mapping;
                        $context['field_date_formats'] = $fieldDateFormats;
                        $context['preview_totals'] = $previewTotals;
                        session()->set($sessionKey, $context);
                        $step = 'preview';
                    }
                }
            } elseif ($action === 'commit_import') {
                if (! is_array($context)) {
                    return redirect()->to($this->importBaseUrl($type))
                        ->with('error', 'Import session expired. Please upload file again.');
                }
                $headers = (array) ($context['headers'] ?? []);
                $mapping = (array) ($context['mapping'] ?? []);
                if ($mapping === []) {
                    $mapping = $this->normalizeMapping((array) $this->request->getPost('field_map'), $headers, $fieldDefs);
                }
                $mappingErrors = $this->validateMapping($mapping, $fieldDefs);
                if ($mappingErrors !== []) {
                    $step = 'map';
                    $errorMessage = implode(' ', $mappingErrors);
                } else {
                    [$imported, $skipped, $errors] = $this->commitImport($type, $context, $mapping);
                    $this->cleanupContextFile($context);
                    session()->remove($sessionKey);

                    if ($imported === 0 && $errors !== []) {
                        return redirect()->to($this->importBaseUrl($type))
                            ->with('error', 'Import failed: ' . implode(' | ', array_slice($errors, 0, 3)));
                    }

                    $message = 'Import complete: ' . $imported . ' imported';
                    if ($skipped > 0) {
                        $message .= ', ' . $skipped . ' skipped';
                    }
                    if ($errors !== []) {
                        $message .= '. Warnings: ' . implode(' | ', array_slice($errors, 0, 2));
                    }

                    return redirect()->to($this->listBaseUrl($type))->with('success', $message . '.');
                }
            }
        } else {
            $requestedStep = strtolower((string) $this->request->getGet('step'));
            if ($requestedStep === 'map' && is_array($context)) {
                $step = 'map';
            } elseif ($requestedStep === 'preview' && is_array($context) && isset($context['mapping'])) {
                $step = 'preview';
                $mapping = (array) $context['mapping'];
                [$previewRows, $previewTotals] = $this->buildPreview($context, $mapping, $type, 120);
            }
        }

        if (is_array($context)) {
            $headers = (array) ($context['headers'] ?? []);
            if ($mapping === []) {
                $mapping = (array) ($context['mapping'] ?? $this->autoMapHeaders($headers, $fieldDefs));
            }
            if ($step === 'preview' && $previewRows === []) {
                [$previewRows, $previewTotals] = $this->buildPreview($context, $mapping, $type, 120);
            }
        }

        return view('sales/invoices/import', [
            'title' => match ($type) {
                'recurring' => 'Recurring Invoices Import',
                'recurring_bill' => 'Recurring Bills Import',
                'debit_note' => 'Debit Notes Import',
                'credit_note' => 'Credit Notes Import',
                'bill' => 'Bills Import',
                'vendor_credit' => 'Vendor Credits Import',
                default => 'Invoices Import',
            },
            'active_menu' => in_array($type, ['bill', 'recurring_bill', 'vendor_credit'], true) ? 'purchase' : 'invoices',
            'importType' => $type,
            'importTitle' => match ($type) {
                'recurring' => 'Recurring Invoices',
                'recurring_bill' => 'Recurring Bills',
                'debit_note' => 'Debit Notes',
                'credit_note' => 'Credit Notes',
                'bill' => 'Bills',
                'vendor_credit' => 'Vendor Credits',
                default => 'Invoices',
            },
            'step' => $step,
            'headers' => $headers,
            'mapping' => $mapping,
            'fieldDefs' => $fieldDefs,
            'previewRows' => $previewRows,
            'previewTotals' => $previewTotals,
            'context' => is_array($context) ? $context : [],
            'importError' => $errorMessage,
            'baseUrl' => $this->importBaseUrl($type),
            'listUrl' => $this->listBaseUrl($type),
            'sampleCsvUrl' => match ($type) {
                'recurring' => site_url('sales/invoices/recurring/import/sample'),
                'recurring_bill' => site_url('purchase/bills/recurring/import/sample'),
                'debit_note' => site_url('sales/debit-notes/import/sample'),
                'credit_note' => site_url('sales/credit-notes/import/sample'),
                'bill' => site_url('purchase/bills/import/sample'),
                'vendor_credit' => site_url('purchase/vendor-credits/import/sample'),
                default => site_url('sales/invoices/import/sample'),
            },
        ]);
    }

    private function handleImportUpload(string $type): array
    {
        $file = $this->request->getFile('import_file');
        if (! $file || ! $file->isValid()) {
            return [null, 'Please choose a file to import.'];
        }

        $maxSize = in_array($type, ['bill', 'recurring_bill', 'vendor_credit'], true) ? 25 : 10;
        if ($file->getSizeByUnit('mb') > $maxSize) {
            return [null, 'File size must be ' . $maxSize . 'MB or less.'];
        }

        $ext = strtolower((string) $file->getClientExtension());
        if (! in_array($ext, ['csv', 'tsv', 'xls'], true)) {
            return [null, 'Only CSV, TSV, and XLS files are allowed.'];
        }

        $encoding = $this->sanitizeEncoding((string) $this->request->getPost('character_encoding'));
        $delimiter = $this->resolveDelimiter((string) $this->request->getPost('file_delimiter'));

        $dir = WRITEPATH . 'uploads/imports';
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $tempName = $file->getRandomName();
        $file->move($dir, $tempName, true);
        $path = $dir . DIRECTORY_SEPARATOR . $tempName;

        [$headers, $rows, $error] = $this->readDelimitedFile($path, $delimiter, $encoding, 12);
        if ($error !== '') {
            @unlink($path);
            return [null, $error];
        }

        if ($headers === []) {
            @unlink($path);
            return [null, 'Could not read file headers. Please check delimiter and file format.'];
        }

        $fieldDefs = $this->fieldDefinitions($type);
        $autoMapping = $this->autoMapHeaders($headers, $fieldDefs);
        $savedMapping = $this->loadSavedMapping($type);
        if ($savedMapping !== []) {
            $autoMapping = $this->applySavedMapping($savedMapping, $headers, $autoMapping);
        }

        $options = [
            'character_encoding' => $encoding,
            'file_delimiter' => $this->normalizeDelimiterKey($delimiter),
            'auto_generate_invoice_numbers' => $this->request->getPost('auto_generate_invoice_numbers') ? '1' : '0',
            'link_sales_orders' => $this->request->getPost('link_sales_orders') ? '1' : '0',
            'link_purchase_orders' => $this->request->getPost('link_purchase_orders') ? '1' : '0',
            'map_customer_addresses' => $this->request->getPost('map_customer_addresses') ? '1' : '0',
            'default_date_field_level' => $this->request->getPost('default_date_field_level') ? '1' : '0',
            'default_date_format' => $this->sanitizeDateFormat((string) $this->request->getPost('default_date_format')),
            'default_decimal_field_level' => $this->request->getPost('default_decimal_field_level') ? '1' : '0',
            'decimal_format' => $this->sanitizeDecimalFormat((string) $this->request->getPost('decimal_format')),
        ];

        return [[
            'type' => $type,
            'file_path' => $path,
            'original_name' => (string) $file->getClientName(),
            'delimiter' => $delimiter,
            'encoding' => $encoding,
            'headers' => $headers,
            'sample_rows' => $rows,
            'mapping' => $autoMapping,
            'saved_mapping_loaded' => $savedMapping !== [],
            'options' => $options,
        ], ''];
    }

    private function buildPreview(array $context, array $mapping, string $type, int $limit = 100): array
    {
        [$headers, $rows, $error] = $this->readDelimitedFile(
            (string) ($context['file_path'] ?? ''),
            (string) ($context['delimiter'] ?? ','),
            (string) ($context['encoding'] ?? 'UTF-8'),
            $limit
        );

        if ($error !== '') {
            return [[], ['total' => 0, 'ready' => 0, 'invalid' => 0]];
        }

        $preview = [];
        $ready = 0;
        $invalid = 0;
        $rowNumber = 1;
        foreach ($rows as $row) {
            $mapped = $this->mapRow($row, $mapping, $headers);
            $errors = $this->validateMappedRow($mapped, $type, $context);
            if ($this->isMappedRowEmpty($mapped)) {
                $rowNumber++;
                continue;
            }
            if ($errors === []) {
                $ready++;
            } else {
                $invalid++;
            }
            $preview[] = [
                'row_number' => $rowNumber,
                'mapped' => $mapped,
                'errors' => $errors,
            ];
            $rowNumber++;
        }

        return [$preview, ['total' => count($preview), 'ready' => $ready, 'invalid' => $invalid]];
    }

    private function commitImport(string $type, array $context, array $mapping): array
    {
        [$headers, $rows, $error] = $this->readDelimitedFile(
            (string) ($context['file_path'] ?? ''),
            (string) ($context['delimiter'] ?? ','),
            (string) ($context['encoding'] ?? 'UTF-8'),
            null
        );

        if ($error !== '') {
            return [0, 0, [$error]];
        }

        $imported = 0;
        $skipped = 0;
        $errors = [];
        $autoGenerate = (string) (($context['options']['auto_generate_invoice_numbers'] ?? '0')) === '1';

        foreach ($rows as $index => $row) {
            $mapped = $this->mapRow($row, $mapping, $headers);
            if ($this->isMappedRowEmpty($mapped)) {
                $skipped++;
                continue;
            }

            $rowErrors = $this->validateMappedRow($mapped, $type, $context);
            if ($rowErrors !== []) {
                $skipped++;
                $errors[] = 'Row ' . ($index + 1) . ': ' . implode(', ', $rowErrors);
                continue;
            }

            if (in_array($type, ['recurring', 'recurring_bill'], true)) {
                $saved = $this->insertRecurringRow($mapped, $type);
            } else {
                $saved = $this->insertInvoiceRow($mapped, $autoGenerate, $type);
            }

            if ($saved) {
                $imported++;
            } else {
                $skipped++;
                $errors[] = 'Row ' . ($index + 1) . ': failed to insert.';
            }
        }

        return [$imported, $skipped, $errors];
    }

    private function insertInvoiceRow(array $mapped, bool $autoGenerate, string $type = 'invoice'): bool
    {
        $transactionType = strtolower(trim($type));
        if (! in_array($transactionType, ['invoice', 'credit_note', 'debit_note', 'bill', 'vendor_credit'], true)) {
            $transactionType = 'invoice';
        }
        $isCreditLike = in_array($transactionType, ['credit_note', 'vendor_credit'], true);
        $isDebitNote = $transactionType === 'debit_note';
        $isBill = $transactionType === 'bill';

        $invoiceDate = $this->normalizeDate((string) ($mapped['invoice_date'] ?? ''));
        if ($invoiceDate === '') {
            $invoiceDate = date('Y-m-d');
        }

        $paymentTerms = trim((string) ($mapped['payment_terms'] ?? ''));
        $dueDate = $this->normalizeDate((string) ($mapped['due_date'] ?? ''));
        if ($isCreditLike) {
            $dueDate = null;
            $paymentTerms = '';
        } elseif ($dueDate === '') {
            $dueDate = $this->invoiceCreateService->computeDueDate($invoiceDate, $paymentTerms);
        }

        $invoiceNumber = trim((string) ($mapped['invoice_number'] ?? ''));
        if ($autoGenerate || $invoiceNumber === '' || $this->invoiceNumberExists($invoiceNumber)) {
            $invoiceNumber = $this->invoiceModel->generateDocumentNumber($transactionType);
        }

        $statusRaw = strtolower(trim((string) ($mapped['status'] ?? (($isCreditLike || $isDebitNote) ? 'open' : 'draft'))));
        $status = str_replace([' ', '-'], '_', $statusRaw);
        if ($status === 'written_off') {
            $status = 'write_off';
        }
        if (! in_array($status, [
            'draft',
            'sent',
            'overdue',
            'paid',
            'void',
            'open',
            'locked',
            'pending_approval',
            'approved',
            'customer_viewed',
            'partially_paid',
            'unpaid',
            'payment_initiated',
            'write_off',
        ], true)) {
            $status = ($isCreditLike || $isDebitNote) ? 'open' : 'draft';
        }

        $totalAmount = $this->toNumber($mapped['total_amount'] ?? 0);
        $balanceDue = $this->toNumber($mapped['balance_due'] ?? $totalAmount);
        if ($balanceDue === 0 && $totalAmount > 0) {
            $balanceDue = $totalAmount;
        }

        $data = [
            'transaction_type' => $transactionType,
            'invoice_number' => $invoiceNumber,
            'order_number' => trim((string) ($mapped['order_number'] ?? '')) ?: null,
            'reference_number' => trim((string) ($mapped['reference_number'] ?? '')) ?: null,
            'reason' => trim((string) ($mapped['reason'] ?? '')) ?: null,
            'customer_id' => null,
            'customer_name' => trim((string) ($mapped['customer_name'] ?? '')),
            'branch' => trim((string) ($mapped['branch'] ?? 'Head Office')) ?: 'Head Office',
            'salesperson_id' => null,
            'salesperson_name' => null,
            'invoice_date' => $invoiceDate,
            'due_date' => $dueDate,
            'payment_terms' => $paymentTerms !== '' ? $paymentTerms : null,
            'accounts_receivable' => ($isCreditLike || $isBill) ? null : (trim((string) ($mapped['accounts_receivable'] ?? '')) ?: null),
            'subject' => trim((string) ($mapped['subject'] ?? '')) ?: null,
            'sub_total' => $totalAmount,
            'discount_type' => 'percentage',
            'discount_value' => 0,
            'discount_amount' => 0,
            'tds_tcs' => 'none',
            'tds_tcs_label' => null,
            'tds_tcs_amount' => 0,
            'adjustment_label' => null,
            'adjustment_amount' => 0,
            'round_off_mode' => 'none',
            'round_off_amount' => 0,
            'total_amount' => $totalAmount,
            'balance_due' => $balanceDue,
            'status' => $status,
            'customer_notes' => trim((string) ($mapped['customer_notes'] ?? '')) ?: null,
            'terms_conditions' => trim((string) ($mapped['terms_conditions'] ?? '')) ?: null,
            'created_by' => session()->get('user_id'),
        ];

        return (bool) $this->invoiceModel->insert($data);
    }

    private function insertRecurringRow(array $mapped, string $type = 'recurring'): bool
    {
        if (! $this->db->tableExists('recurring_invoice_templates')) {
            return false;
        }

        $transactionType = $type === 'recurring_bill' ? 'bill' : 'invoice';

        $profileName = trim((string) ($mapped['profile_name'] ?? ''));
        $customerName = trim((string) ($mapped['customer_name'] ?? ''));
        $startOn = $this->normalizeDate((string) ($mapped['start_on'] ?? ''));
        if ($startOn === '') {
            $startOn = date('Y-m-d');
        }

        $interval = max(1, (int) $this->toNumber($mapped['repeat_interval'] ?? 1));
        $unit = strtolower(trim((string) ($mapped['repeat_unit'] ?? 'month')));
        if (! in_array($unit, ['day', 'week', 'month', 'year'], true)) {
            $unit = 'month';
        }

        $endOnInput = trim((string) ($mapped['end_on'] ?? ''));
        $endOn = $this->normalizeDate($endOnInput);
        $neverExpiresInput = trim((string) ($mapped['never_expires'] ?? ''));
        if ($neverExpiresInput === '') {
            $neverExpires = $endOn !== '' ? 0 : 1;
        } else {
            $neverExpires = $this->toBoolean($neverExpiresInput) ? 1 : 0;
        }
        if ($neverExpires === 1) {
            $endOn = null;
        } elseif ($endOn === '') {
            $endOn = null;
        }

        $nextRunAt = $startOn . ' 00:00:00';
        if ($endOn !== null && $startOn > $endOn) {
            $nextRunAt = null;
        }

        $subject = trim((string) ($mapped['subject'] ?? ''));
        $lineItems = [[
            'item_id' => null,
            'item_name' => $subject !== '' ? $subject : 'Imported Item',
            'description' => null,
            'quantity' => 1,
            'unit' => null,
            'rate' => 0,
            'tax_id' => null,
            'tax_name' => null,
            'tax_percent' => 0,
        ]];

        $data = [
            'transaction_type' => $transactionType,
            'profile_name' => $profileName !== '' ? $profileName : ('Recurring - ' . $customerName),
            'customer_id' => null,
            'customer_name' => $customerName,
            'order_number' => trim((string) ($mapped['order_number'] ?? '')) ?: null,
            'branch' => trim((string) ($mapped['branch'] ?? 'Head Office')) ?: 'Head Office',
            'salesperson_id' => null,
            'salesperson_name' => null,
            'payment_terms' => trim((string) ($mapped['payment_terms'] ?? '')) ?: null,
            'accounts_receivable' => trim((string) ($mapped['accounts_receivable'] ?? '')) ?: null,
            'subject' => $subject !== '' ? $subject : null,
            'discount_type' => 'percentage',
            'discount_value' => 0,
            'tds_tcs' => 'none',
            'tds_tcs_label' => null,
            'tds_tcs_amount' => 0,
            'adjustment_label' => null,
            'adjustment_amount' => 0,
            'round_off_mode' => 'none',
            'round_off_amount' => 0,
            'customer_notes' => trim((string) ($mapped['customer_notes'] ?? '')) ?: null,
            'terms_conditions' => trim((string) ($mapped['terms_conditions'] ?? '')) ?: null,
            'schedule_interval' => $interval,
            'schedule_unit' => $unit,
            'start_on' => $startOn,
            'end_on' => $endOn,
            'never_expires' => $neverExpires,
            'next_run_at' => $nextRunAt,
            'status' => $nextRunAt === null ? 'completed' : 'active',
            'line_items' => json_encode($lineItems, JSON_UNESCAPED_UNICODE),
            'meta_json' => json_encode(['imported' => true, 'source' => 'invoice_import'], JSON_UNESCAPED_UNICODE),
            'created_by' => session()->get('user_id'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        return (bool) $this->db->table('recurring_invoice_templates')->insert($data);
    }

    private function fieldDefinitions(string $type): array
    {
        if ($type === 'bill') {
            return $this->transformFieldDefinitions(
                $this->fieldDefinitions('invoice'),
                [
                    'Invoice' => 'Bill',
                    'Customer' => 'Vendor',
                ],
                [
                    'invoice_number' => ['bill_number', 'bill#'],
                    'invoice_date' => ['bill_date'],
                    'customer_name' => ['vendor_name'],
                    'customer_number' => ['vendor_number'],
                ]
            );
        }
        if ($type === 'recurring_bill') {
            return $this->transformFieldDefinitions(
                $this->fieldDefinitions('recurring'),
                [
                    'Recurring Invoice' => 'Recurring Bill',
                    'Invoice' => 'Bill',
                    'Customer' => 'Vendor',
                ],
                [
                    'profile_name' => ['recurring_bill_name'],
                    'customer_name' => ['vendor_name'],
                ]
            );
        }
        if ($type === 'vendor_credit') {
            return $this->transformFieldDefinitions(
                $this->fieldDefinitions('credit_note'),
                [
                    'Credit Note' => 'Vendor Credit',
                    'Customer' => 'Vendor',
                ],
                [
                    'invoice_number' => ['vendor_credit_number', 'vendor_credit#', 'vendor_note_number', 'vendor_note#'],
                    'invoice_date' => ['vendor_credit_date', 'vendor_note_date'],
                    'customer_name' => ['vendor_name'],
                ]
            );
        }

        if ($type === 'recurring') {
            return [
                // Recurring Invoice Details
                ['key' => 'profile_name', 'label' => 'Recurring Invoice Name', 'required' => true, 'section' => 'Recurring Invoice Details', 'aliases' => ['recurring_invoice_name']],
                ['key' => 'order_number', 'label' => 'Order Number', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'start_on', 'label' => 'Start Date', 'required' => true, 'section' => 'Recurring Invoice Details', 'date_field' => true, 'aliases' => ['start_date']],
                ['key' => 'end_on', 'label' => 'End Date', 'required' => false, 'section' => 'Recurring Invoice Details', 'date_field' => true, 'aliases' => ['end_date']],
                ['key' => 'repeat_unit', 'label' => 'Recurrence Frequency', 'required' => false, 'section' => 'Recurring Invoice Details', 'aliases' => ['recurrence_frequency']],
                ['key' => 'repeat_interval', 'label' => 'Repeat Every', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'customer_notes', 'label' => 'Notes', 'required' => false, 'section' => 'Recurring Invoice Details', 'aliases' => ['notes']],
                ['key' => 'terms_conditions', 'label' => 'Terms & Conditions', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'branch', 'label' => 'Branch', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'gst_treatment', 'label' => 'GST Treatment', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'gstin', 'label' => 'GST Identification Number (GSTIN)', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'currency_code', 'label' => 'Currency Code', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'exchange_rate', 'label' => 'Exchange Rate', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'payment_terms', 'label' => 'Payments Due', 'required' => false, 'section' => 'Recurring Invoice Details', 'aliases' => ['payments_due']],
                ['key' => 'payment_terms_label', 'label' => 'Payment Terms Label', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'template_name', 'label' => 'Template Name', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'salesperson_name', 'label' => 'Sales person', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'adjustment', 'label' => 'Adjustment', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'adjustment_description', 'label' => 'Adjustment Description', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'discount_type', 'label' => 'Discount Type', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'is_discount_before_tax', 'label' => 'Is Discount Before Tax', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'entity_discount_percent', 'label' => 'Entity Discount Percent', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'entity_discount_amount', 'label' => 'Entity Discount Amount', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'total_amount', 'label' => 'Total', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'paypal', 'label' => 'PayPal', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'authorize_net', 'label' => 'Authorize.Net', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'google_checkout', 'label' => 'Google Checkout', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'payflow_pro', 'label' => 'Payflow Pro', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'stripe', 'label' => 'Stripe', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'two_checkout', 'label' => '2Checkout', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'forte', 'label' => 'Forte', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'worldpay', 'label' => 'WorldPay', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'payments_pro', 'label' => 'Payments Pro', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'braintree', 'label' => 'Braintree', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'square', 'label' => 'Square', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'wepay', 'label' => 'WePay', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'razorpay', 'label' => 'Razorpay', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'gocardless', 'label' => 'GoCardless', 'required' => false, 'section' => 'Recurring Invoice Details'],
                ['key' => 'place_of_supply', 'label' => 'Place of Supply', 'required' => false, 'section' => 'Recurring Invoice Details'],

                // Contact Details
                ['key' => 'customer_name', 'label' => 'Customer Name', 'required' => true, 'section' => 'Contact Details'],
                ['key' => 'customer_number', 'label' => 'Customer Number', 'required' => false, 'section' => 'Contact Details'],

                // TDS Details
                ['key' => 'tds_name', 'label' => 'TDS Name', 'required' => false, 'section' => 'TDS Details'],
                ['key' => 'tds_percentage', 'label' => 'TDS Percentage', 'required' => false, 'section' => 'TDS Details'],
                ['key' => 'tds_section_code', 'label' => 'TDS Section Code', 'required' => false, 'section' => 'TDS Details'],
                ['key' => 'tds_amount', 'label' => 'TDS Amount', 'required' => false, 'section' => 'TDS Details'],
                ['key' => 'item_tds_name', 'label' => 'Item TDS Name', 'required' => false, 'section' => 'TDS Details'],
                ['key' => 'item_tds_percentage', 'label' => 'Item TDS Percentage', 'required' => false, 'section' => 'TDS Details'],
                ['key' => 'item_tds_section_code', 'label' => 'Item TDS Section Code', 'required' => false, 'section' => 'TDS Details'],

                // Tax Details
                ['key' => 'is_export_without_lut_bond', 'label' => 'Is Export Without LUT/Bond', 'required' => false, 'section' => 'Tax Details'],
                ['key' => 'tax_collected_from_customer', 'label' => 'Tax Collected From Customer', 'required' => false, 'section' => 'Tax Details'],
                ['key' => 'is_inclusive_tax', 'label' => 'Is Inclusive Tax', 'required' => false, 'section' => 'Tax Details'],
                ['key' => 'reverse_charge_tax_name', 'label' => 'Reverse Charge Tax Name', 'required' => false, 'section' => 'Tax Details'],
                ['key' => 'reverse_charge_tax_rate', 'label' => 'Reverse Charge Tax Rate', 'required' => false, 'section' => 'Tax Details'],
                ['key' => 'reverse_charge_tax_type', 'label' => 'Reverse Charge Tax Type', 'required' => false, 'section' => 'Tax Details'],

                // Shipping Charge Details
                ['key' => 'shipping_charge', 'label' => 'Shipping Charge', 'required' => false, 'section' => 'Shipping Charge Details'],
                ['key' => 'shipping_charge_tax_name', 'label' => 'Shipping Charge Tax Name', 'required' => false, 'section' => 'Shipping Charge Details'],
                ['key' => 'shipping_charge_tax_type', 'label' => 'Shipping Charge Tax Type', 'required' => false, 'section' => 'Shipping Charge Details'],
                ['key' => 'shipping_charge_tax_percent', 'label' => 'Shipping Charge Tax %', 'required' => false, 'section' => 'Shipping Charge Details'],
                ['key' => 'shipping_charge_tax_exemption_code', 'label' => 'Shipping Charge Tax Exemption Code', 'required' => false, 'section' => 'Shipping Charge Details'],
                ['key' => 'shipping_charge_sac_code', 'label' => 'Shipping Charge SAC Code', 'required' => false, 'section' => 'Shipping Charge Details'],

                // Item Details
                ['key' => 'item_price', 'label' => 'Item Price', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'account', 'label' => 'Account', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'usage_unit', 'label' => 'Usage unit', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'item_desc', 'label' => 'Item Desc', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'item_name', 'label' => 'Item Name', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'hsn_sac', 'label' => 'HSN/SAC', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'quantity', 'label' => 'Quantity', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'item_discount', 'label' => 'Discount', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'item_discount_amount', 'label' => 'Discount Amount', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'item_tax', 'label' => 'Item Tax', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'item_tax_type', 'label' => 'Item Tax Type', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'item_tax_percent', 'label' => 'Item Tax %', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'item_tax_exemption_reason', 'label' => 'Item Tax Exemption Reason', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'item_type', 'label' => 'Item Type', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'supply_type', 'label' => 'Supply Type', 'required' => false, 'section' => 'Item Details'],
            ];
        }

        if ($type === 'debit_note') {
            return [
                // Debit Note Details
                ['key' => 'invoice_number', 'label' => 'Debit Note Number', 'required' => false, 'section' => 'Debit Note Details', 'aliases' => ['debit_note_number', 'debit_note#']],
                ['key' => 'invoice_date', 'label' => 'Debit Note Date', 'required' => true, 'section' => 'Debit Note Details', 'date_field' => true, 'aliases' => ['debit_note_date']],
                ['key' => 'due_date', 'label' => 'Due Date', 'required' => false, 'section' => 'Debit Note Details', 'date_field' => true],
                ['key' => 'expected_payment_date', 'label' => 'Expected Payment Date', 'required' => false, 'section' => 'Debit Note Details', 'date_field' => true],
                ['key' => 'status', 'label' => 'Debit Note Status', 'required' => false, 'section' => 'Debit Note Details', 'aliases' => ['status']],
                ['key' => 'reference_number', 'label' => 'Reference#', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'order_number', 'label' => 'Order Number', 'required' => false, 'section' => 'Debit Note Details', 'aliases' => ['sales_order_number']],
                ['key' => 'reason', 'label' => 'Reason', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'subject', 'label' => 'Subject', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'customer_notes', 'label' => 'Notes', 'required' => false, 'section' => 'Debit Note Details', 'aliases' => ['customer_notes']],
                ['key' => 'terms_conditions', 'label' => 'Terms & Conditions', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'branch', 'label' => 'Branch', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'gst_treatment', 'label' => 'GST Treatment', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'gstin', 'label' => 'GST Identification Number (GSTIN)', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'currency_code', 'label' => 'Currency Code', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'exchange_rate', 'label' => 'Exchange Rate', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'payment_terms', 'label' => 'Payment Terms', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'payment_terms_label', 'label' => 'Payment Terms Label', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'accounts_receivable', 'label' => 'Accounts Receivable', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'adjustment', 'label' => 'Adjustment', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'adjustment_description', 'label' => 'Adjustment Description', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'discount_type', 'label' => 'Discount Type', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'entity_discount_percent', 'label' => 'Entity Discount Percent', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'entity_discount_amount', 'label' => 'Entity Discount Amount', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'total_amount', 'label' => 'Total', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'balance_due', 'label' => 'Balance Due', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'salesperson_name', 'label' => 'Sales person', 'required' => false, 'section' => 'Debit Note Details'],
                ['key' => 'place_of_supply', 'label' => 'Place of Supply', 'required' => false, 'section' => 'Debit Note Details'],

                // Contact Details
                ['key' => 'customer_name', 'label' => 'Customer Name', 'required' => true, 'section' => 'Contact Details'],
                ['key' => 'customer_number', 'label' => 'Customer Number', 'required' => false, 'section' => 'Contact Details'],
                ['key' => 'email', 'label' => 'Email', 'required' => false, 'section' => 'Contact Details'],
                ['key' => 'legal_name', 'label' => 'Legal Name', 'required' => false, 'section' => 'Contact Details'],

                // Tax Details
                ['key' => 'is_export_without_lut_bond', 'label' => 'Is Export Without LUT/Bond', 'required' => false, 'section' => 'Tax Details'],
                ['key' => 'tax_collected_from_customer', 'label' => 'Tax Collected From Customer', 'required' => false, 'section' => 'Tax Details'],
                ['key' => 'is_inclusive_tax', 'label' => 'Is Inclusive Tax', 'required' => false, 'section' => 'Tax Details'],
                ['key' => 'reverse_charge_tax_name', 'label' => 'Reverse Charge Tax Name', 'required' => false, 'section' => 'Tax Details'],
                ['key' => 'reverse_charge_tax_rate', 'label' => 'Reverse Charge Tax Rate', 'required' => false, 'section' => 'Tax Details'],
                ['key' => 'reverse_charge_tax_type', 'label' => 'Reverse Charge Tax Type', 'required' => false, 'section' => 'Tax Details'],
                ['key' => 'item_type', 'label' => 'Item Type', 'required' => false, 'section' => 'Tax Details'],

                // TDS Details
                ['key' => 'tds_name', 'label' => 'TDS Name', 'required' => false, 'section' => 'TDS Details'],
                ['key' => 'tds_percentage', 'label' => 'TDS Percentage', 'required' => false, 'section' => 'TDS Details'],
                ['key' => 'tds_section_code', 'label' => 'TDS Section Code', 'required' => false, 'section' => 'TDS Details'],
                ['key' => 'tds_amount', 'label' => 'TDS Amount', 'required' => false, 'section' => 'TDS Details'],

                // Shipping Charge Details
                ['key' => 'shipping_charge', 'label' => 'Shipping Charge', 'required' => false, 'section' => 'Shipping Charge Details'],
                ['key' => 'shipping_charge_tax_name', 'label' => 'Shipping Charge Tax Name', 'required' => false, 'section' => 'Shipping Charge Details'],
                ['key' => 'shipping_charge_tax_type', 'label' => 'Shipping Charge Tax Type', 'required' => false, 'section' => 'Shipping Charge Details'],
                ['key' => 'shipping_charge_tax_percent', 'label' => 'Shipping Charge Tax %', 'required' => false, 'section' => 'Shipping Charge Details'],
                ['key' => 'shipping_charge_tax_exemption_code', 'label' => 'Shipping Charge Tax Exemption Code', 'required' => false, 'section' => 'Shipping Charge Details'],
                ['key' => 'shipping_charge_sac_code', 'label' => 'Shipping Charge SAC Code', 'required' => false, 'section' => 'Shipping Charge Details'],

                // Item Details
                ['key' => 'item_name', 'label' => 'Item Name', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'item_desc', 'label' => 'Item Desc', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'quantity', 'label' => 'Quantity', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'item_price', 'label' => 'Item Price', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'account', 'label' => 'Account', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'item_tax', 'label' => 'Item Tax', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'item_tax_type', 'label' => 'Item Tax Type', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'item_tax_percent', 'label' => 'Item Tax %', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'usage_unit', 'label' => 'Usage unit', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'hsn_sac', 'label' => 'HSN/SAC', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'item_discount', 'label' => 'Discount', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'item_discount_amount', 'label' => 'Discount Amount', 'required' => false, 'section' => 'Item Details'],
                ['key' => 'supply_type', 'label' => 'Supply Type', 'required' => false, 'section' => 'Item Details'],

                // Customer Address Details
                ['key' => 'billing_attention', 'label' => 'Billing Attention', 'required' => false, 'section' => 'Customer Address Details'],
                ['key' => 'billing_address', 'label' => 'Billing Address', 'required' => false, 'section' => 'Customer Address Details'],
                ['key' => 'billing_street2', 'label' => 'Billing Street2', 'required' => false, 'section' => 'Customer Address Details'],
                ['key' => 'billing_city', 'label' => 'Billing City', 'required' => false, 'section' => 'Customer Address Details'],
                ['key' => 'billing_state', 'label' => 'Billing State', 'required' => false, 'section' => 'Customer Address Details'],
                ['key' => 'billing_country', 'label' => 'Billing Country', 'required' => false, 'section' => 'Customer Address Details'],
                ['key' => 'billing_code', 'label' => 'Billing Code', 'required' => false, 'section' => 'Customer Address Details'],
                ['key' => 'shipping_attention', 'label' => 'Shipping Attention', 'required' => false, 'section' => 'Customer Address Details'],
                ['key' => 'shipping_address', 'label' => 'Shipping Address', 'required' => false, 'section' => 'Customer Address Details'],
                ['key' => 'shipping_street2', 'label' => 'Shipping Street2', 'required' => false, 'section' => 'Customer Address Details'],
                ['key' => 'shipping_city', 'label' => 'Shipping City', 'required' => false, 'section' => 'Customer Address Details'],
                ['key' => 'shipping_state', 'label' => 'Shipping State', 'required' => false, 'section' => 'Customer Address Details'],
                ['key' => 'shipping_country', 'label' => 'Shipping Country', 'required' => false, 'section' => 'Customer Address Details'],
                ['key' => 'shipping_code', 'label' => 'Shipping Code', 'required' => false, 'section' => 'Customer Address Details'],
            ];
        }

        if ($type === 'credit_note') {
            return [
                ['key' => 'invoice_number', 'label' => 'Credit Note#', 'required' => false],
                ['key' => 'invoice_date', 'label' => 'Credit Note Date', 'required' => true],
                ['key' => 'customer_name', 'label' => 'Customer Name', 'required' => true],
                ['key' => 'reference_number', 'label' => 'Reference#', 'required' => false],
                ['key' => 'reason', 'label' => 'Reason', 'required' => false],
                ['key' => 'status', 'label' => 'Status', 'required' => false],
                ['key' => 'total_amount', 'label' => 'Total Amount', 'required' => false],
                ['key' => 'balance_due', 'label' => 'Balance Due', 'required' => false],
                ['key' => 'branch', 'label' => 'Branch', 'required' => false],
                ['key' => 'subject', 'label' => 'Subject', 'required' => false],
                ['key' => 'customer_notes', 'label' => 'Customer Notes', 'required' => false],
                ['key' => 'terms_conditions', 'label' => 'Terms & Conditions', 'required' => false],
            ];
        }

        return [
            // Invoice Details
            ['key' => 'invoice_number', 'label' => 'Invoice Number', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'invoice_date', 'label' => 'Invoice Date', 'required' => true, 'section' => 'Invoice Details', 'date_field' => true],
            ['key' => 'quote_number', 'label' => 'Quote Number', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'status', 'label' => 'Invoice Status', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'due_date', 'label' => 'Due Date', 'required' => false, 'section' => 'Invoice Details', 'date_field' => true],
            ['key' => 'expected_payment_date', 'label' => 'Expected Payment Date', 'required' => false, 'section' => 'Invoice Details', 'date_field' => true],
            ['key' => 'subject', 'label' => 'Subject', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'customer_notes', 'label' => 'Notes', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'terms_conditions', 'label' => 'Terms & Conditions', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'branch', 'label' => 'Branch', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'gst_treatment', 'label' => 'GST Treatment', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'gstin', 'label' => 'GST Identification Number (GSTIN)', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'currency_code', 'label' => 'Currency Code', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'exchange_rate', 'label' => 'Exchange Rate', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'purchase_order', 'label' => 'PurchaseOrder', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'template_name', 'label' => 'Template Name', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'paypal', 'label' => 'PayPal', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'authorize_net', 'label' => 'Authorize.Net', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'google_checkout', 'label' => 'Google Checkout', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'payflow_pro', 'label' => 'Payflow Pro', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'stripe', 'label' => 'Stripe', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'paytm', 'label' => 'Paytm', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'two_checkout', 'label' => '2Checkout', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'braintree', 'label' => 'Braintree', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'forte', 'label' => 'Forte', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'worldpay', 'label' => 'WorldPay', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'payments_pro', 'label' => 'Payments Pro', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'square', 'label' => 'Square', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'wepay', 'label' => 'WePay', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'razorpay', 'label' => 'Razorpay', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'icici_eazypay', 'label' => 'ICICI EazyPay', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'gocardless', 'label' => 'GoCardless', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'partial_payments', 'label' => 'Partial Payments', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'salesperson_name', 'label' => 'Sales person', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'adjustment', 'label' => 'Adjustment', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'adjustment_description', 'label' => 'Adjustment Description', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'discount_type', 'label' => 'Discount Type', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'is_discount_before_tax', 'label' => 'Is Discount Before Tax', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'entity_discount_percent', 'label' => 'Entity Discount Percent', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'entity_discount_amount', 'label' => 'Entity Discount Amount', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'total_amount', 'label' => 'Total', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'payment_terms', 'label' => 'Payment Terms', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'payment_terms_label', 'label' => 'Payment Terms Label', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'attachment_ids', 'label' => 'Attachment IDs', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'order_number', 'label' => 'Sales Order Number', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'place_of_supply', 'label' => 'Place of Supply', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'accounts_receivable', 'label' => 'Accounts Receivable', 'required' => false, 'section' => 'Invoice Details'],
            ['key' => 'balance_due', 'label' => 'Balance Due', 'required' => false, 'section' => 'Invoice Details'],

            // Contact Details
            ['key' => 'customer_name', 'label' => 'Customer Name', 'required' => true, 'section' => 'Contact Details'],
            ['key' => 'customer_number', 'label' => 'Customer Number', 'required' => false, 'section' => 'Contact Details'],
            ['key' => 'salutation', 'label' => 'Salutation', 'required' => false, 'section' => 'Contact Details'],
            ['key' => 'first_name', 'label' => 'First Name', 'required' => false, 'section' => 'Contact Details'],
            ['key' => 'last_name', 'label' => 'Last Name', 'required' => false, 'section' => 'Contact Details'],
            ['key' => 'email', 'label' => 'Email', 'required' => false, 'section' => 'Contact Details'],
            ['key' => 'legal_name', 'label' => 'Legal Name', 'required' => false, 'section' => 'Contact Details'],

            // Tax Details
            ['key' => 'is_export_without_lut_bond', 'label' => 'Is Export Without LUT/Bond', 'required' => false, 'section' => 'Tax Details'],
            ['key' => 'tax_collected_from_customer', 'label' => 'Tax Collected From Customer', 'required' => false, 'section' => 'Tax Details'],
            ['key' => 'is_inclusive_tax', 'label' => 'Is Inclusive Tax', 'required' => false, 'section' => 'Tax Details'],
            ['key' => 'reverse_charge_tax_name', 'label' => 'Reverse Charge Tax Name', 'required' => false, 'section' => 'Tax Details'],
            ['key' => 'reverse_charge_tax_rate', 'label' => 'Reverse Charge Tax Rate', 'required' => false, 'section' => 'Tax Details'],
            ['key' => 'reverse_charge_tax_type', 'label' => 'Reverse Charge Tax Type', 'required' => false, 'section' => 'Tax Details'],
            ['key' => 'item_type', 'label' => 'Item Type', 'required' => false, 'section' => 'Tax Details'],

            // TDS Details
            ['key' => 'tds_name', 'label' => 'TDS Name', 'required' => false, 'section' => 'TDS Details'],
            ['key' => 'tds_percentage', 'label' => 'TDS Percentage', 'required' => false, 'section' => 'TDS Details'],
            ['key' => 'tds_section_code', 'label' => 'TDS Section Code', 'required' => false, 'section' => 'TDS Details'],
            ['key' => 'tds_amount', 'label' => 'TDS Amount', 'required' => false, 'section' => 'TDS Details'],
            ['key' => 'item_tds_name', 'label' => 'Item TDS Name', 'required' => false, 'section' => 'TDS Details'],
            ['key' => 'item_tds_percentage', 'label' => 'Item TDS Percentage', 'required' => false, 'section' => 'TDS Details'],
            ['key' => 'item_tds_section_code', 'label' => 'Item TDS Section Code', 'required' => false, 'section' => 'TDS Details'],

            // TCS Details
            ['key' => 'tcs_tax_name', 'label' => 'TCS Tax Name', 'required' => false, 'section' => 'TCS Details'],
            ['key' => 'tcs_percentage', 'label' => 'TCS Percentage', 'required' => false, 'section' => 'TCS Details'],
            ['key' => 'nature_of_collection', 'label' => 'Nature Of Collection', 'required' => false, 'section' => 'TCS Details'],
            ['key' => 'tcs_amount', 'label' => 'TCS Amount', 'required' => false, 'section' => 'TCS Details'],

            // Shipping Charge Details
            ['key' => 'shipping_charge', 'label' => 'Shipping Charge', 'required' => false, 'section' => 'Shipping Charge Details'],
            ['key' => 'shipping_charge_tax_name', 'label' => 'Shipping Charge Tax Name', 'required' => false, 'section' => 'Shipping Charge Details'],
            ['key' => 'shipping_charge_tax_type', 'label' => 'Shipping Charge Tax Type', 'required' => false, 'section' => 'Shipping Charge Details'],
            ['key' => 'shipping_charge_tax_percent', 'label' => 'Shipping Charge Tax %', 'required' => false, 'section' => 'Shipping Charge Details'],
            ['key' => 'shipping_charge_tax_exemption_code', 'label' => 'Shipping Charge Tax Exemption Code', 'required' => false, 'section' => 'Shipping Charge Details'],
            ['key' => 'shipping_charge_sac_code', 'label' => 'Shipping Charge SAC Code', 'required' => false, 'section' => 'Shipping Charge Details'],

            // Item Details
            ['key' => 'item_price', 'label' => 'Item Price', 'required' => false, 'section' => 'Item Details'],
            ['key' => 'account', 'label' => 'Account', 'required' => false, 'section' => 'Item Details'],
            ['key' => 'usage_unit', 'label' => 'Usage unit', 'required' => false, 'section' => 'Item Details'],
            ['key' => 'item_desc', 'label' => 'Item Desc', 'required' => false, 'section' => 'Item Details'],
            ['key' => 'item_name', 'label' => 'Item Name', 'required' => false, 'section' => 'Item Details'],
            ['key' => 'hsn_sac', 'label' => 'HSN/SAC', 'required' => false, 'section' => 'Item Details'],
            ['key' => 'quantity', 'label' => 'Quantity', 'required' => false, 'section' => 'Item Details'],
            ['key' => 'kit_combo_item_name', 'label' => 'Kit Combo Item Name', 'required' => false, 'section' => 'Item Details'],
            ['key' => 'item_discount', 'label' => 'Discount', 'required' => false, 'section' => 'Item Details'],
            ['key' => 'item_discount_amount', 'label' => 'Discount Amount', 'required' => false, 'section' => 'Item Details'],
            ['key' => 'expense_reference_id', 'label' => 'Expense Reference ID', 'required' => false, 'section' => 'Item Details'],
            ['key' => 'project_name', 'label' => 'Project Name', 'required' => false, 'section' => 'Item Details'],
            ['key' => 'item_tax', 'label' => 'Item Tax', 'required' => false, 'section' => 'Item Details'],
            ['key' => 'item_tax_type', 'label' => 'Item Tax Type', 'required' => false, 'section' => 'Item Details'],
            ['key' => 'item_tax_percent', 'label' => 'Item Tax %', 'required' => false, 'section' => 'Item Details'],
            ['key' => 'item_tax_exemption_reason', 'label' => 'Item Tax Exemption Reason', 'required' => false, 'section' => 'Item Details'],
            ['key' => 'supply_type', 'label' => 'Supply Type', 'required' => false, 'section' => 'Item Details'],

            // Customer Address Details
            ['key' => 'billing_attention', 'label' => 'Billing Attention', 'required' => false, 'section' => 'Customer Address Details'],
            ['key' => 'billing_address', 'label' => 'Billing Address', 'required' => false, 'section' => 'Customer Address Details'],
            ['key' => 'billing_street2', 'label' => 'Billing Street2', 'required' => false, 'section' => 'Customer Address Details'],
            ['key' => 'billing_city', 'label' => 'Billing City', 'required' => false, 'section' => 'Customer Address Details'],
            ['key' => 'billing_state', 'label' => 'Billing State', 'required' => false, 'section' => 'Customer Address Details'],
            ['key' => 'billing_country', 'label' => 'Billing Country', 'required' => false, 'section' => 'Customer Address Details'],
            ['key' => 'billing_code', 'label' => 'Billing Code', 'required' => false, 'section' => 'Customer Address Details'],
            ['key' => 'billing_phone', 'label' => 'Billing Phone', 'required' => false, 'section' => 'Customer Address Details'],
            ['key' => 'shipping_attention', 'label' => 'Shipping Attention', 'required' => false, 'section' => 'Customer Address Details'],
            ['key' => 'shipping_address', 'label' => 'Shipping Address', 'required' => false, 'section' => 'Customer Address Details'],
            ['key' => 'shipping_street2', 'label' => 'Shipping Street2', 'required' => false, 'section' => 'Customer Address Details'],
            ['key' => 'shipping_city', 'label' => 'Shipping City', 'required' => false, 'section' => 'Customer Address Details'],
            ['key' => 'shipping_state', 'label' => 'Shipping State', 'required' => false, 'section' => 'Customer Address Details'],
            ['key' => 'shipping_country', 'label' => 'Shipping Country', 'required' => false, 'section' => 'Customer Address Details'],
            ['key' => 'shipping_code', 'label' => 'Shipping Code', 'required' => false, 'section' => 'Customer Address Details'],
            ['key' => 'shipping_phone', 'label' => 'Shipping Phone', 'required' => false, 'section' => 'Customer Address Details'],
        ];
    }

    private function transformFieldDefinitions(array $defs, array $labelReplacements, array $aliasMap = []): array
    {
        foreach ($defs as &$def) {
            $label = (string) ($def['label'] ?? '');
            if ($label !== '') {
                $def['label'] = str_replace(array_keys($labelReplacements), array_values($labelReplacements), $label);
            }
            if (isset($def['section'])) {
                $def['section'] = str_replace(array_keys($labelReplacements), array_values($labelReplacements), (string) $def['section']);
            }
            $key = (string) ($def['key'] ?? '');
            if ($key !== '' && isset($aliasMap[$key])) {
                $existing = isset($def['aliases']) && is_array($def['aliases']) ? $def['aliases'] : [];
                $def['aliases'] = array_values(array_unique(array_merge($existing, (array) $aliasMap[$key])));
            }
        }
        unset($def);

        return $defs;
    }

    private function validateMapping(array $mapping, array $fieldDefs): array
    {
        $errors = [];
        foreach ($fieldDefs as $def) {
            if (! empty($def['required']) && ! array_key_exists((string) $def['key'], $mapping)) {
                $errors[] = $def['label'] . ' mapping is required.';
            }
        }
        return $errors;
    }

    private function validateMappedRow(array $mapped, string $type, array $context): array
    {
        $errors = [];
        if (in_array($type, ['recurring', 'recurring_bill'], true)) {
            $partyLabel = $type === 'recurring_bill' ? 'Vendor' : 'Customer';
            $profileLabel = $type === 'recurring_bill' ? 'Recurring Bill Name' : 'Recurring Invoice Name';
            if (trim((string) ($mapped['customer_name'] ?? '')) === '') {
                $errors[] = $partyLabel . ' Name is required';
            }
            if (trim((string) ($mapped['profile_name'] ?? '')) === '') {
                $errors[] = $profileLabel . ' is required';
            }
            $startOn = $this->normalizeDate((string) ($mapped['start_on'] ?? ''));
            if ($startOn === '') {
                $errors[] = 'Start Date is invalid';
            }
        } else {
            $isCreditLike = in_array($type, ['credit_note', 'vendor_credit'], true);
            $isDebitNote = $type === 'debit_note';
            $isBill = $type === 'bill';
            $partyLabel = ($isBill || $type === 'vendor_credit') ? 'Vendor' : 'Customer';
            if (trim((string) ($mapped['customer_name'] ?? '')) === '') {
                $errors[] = $partyLabel . ' Name is required';
            }
            $invoiceDate = $this->normalizeDate((string) ($mapped['invoice_date'] ?? ''));
            if ($invoiceDate === '') {
                $errors[] = $isCreditLike
                    ? (($type === 'vendor_credit') ? 'Vendor Credit Date is invalid' : 'Credit Note Date is invalid')
                    : ($isDebitNote ? 'Debit Note Date is invalid' : ($isBill ? 'Bill Date is invalid' : 'Invoice Date is invalid'));
            }
            $invoiceNumber = trim((string) ($mapped['invoice_number'] ?? ''));
            $autoGenerate = (string) (($context['options']['auto_generate_invoice_numbers'] ?? '0')) === '1';
            if (! $autoGenerate && $invoiceNumber === '') {
                $label = $isCreditLike
                    ? (($type === 'vendor_credit') ? 'Vendor Credit#' : 'Credit Note#')
                    : ($isDebitNote ? 'Debit Note#' : ($isBill ? 'Bill#' : 'Invoice#'));
                $errors[] = $label . ' is required (or enable auto-generate)';
            }
        }
        return $errors;
    }

    private function mapRow(array $row, array $mapping, array $headers): array
    {
        $mapped = [];
        foreach ($mapping as $field => $index) {
            $mapped[$field] = isset($row[$index]) ? trim((string) $row[$index]) : '';
        }
        return $mapped;
    }

    private function isMappedRowEmpty(array $mapped): bool
    {
        foreach ($mapped as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }
        return true;
    }

    private function normalizeMapping(array $mappingInput, array $headers, array $fieldDefs): array
    {
        $mapping = [];
        foreach ($fieldDefs as $def) {
            $key = (string) $def['key'];
            if (! array_key_exists($key, $mappingInput)) {
                continue;
            }
            $idx = (int) $mappingInput[$key];
            if ($idx >= 0 && isset($headers[$idx])) {
                $mapping[$key] = $idx;
            }
        }
        return $mapping;
    }

    private function autoMapHeaders(array $headers, array $fieldDefs): array
    {
        $mapping = [];
        $normalizedHeaders = [];
        foreach ($headers as $idx => $header) {
            $normalizedHeaders[$idx] = $this->normalizeKey((string) $header);
        }

        foreach ($fieldDefs as $def) {
            $fieldKey = (string) $def['key'];
            $candidates = [
                $this->normalizeKey($fieldKey),
                $this->normalizeKey((string) ($def['label'] ?? '')),
            ];
            foreach ((array) ($def['aliases'] ?? []) as $alias) {
                $candidates[] = $this->normalizeKey((string) $alias);
            }
            $candidates = array_values(array_unique(array_filter($candidates, static fn($v) => $v !== '')));

            $matched = null;
            foreach ($candidates as $needle) {
                foreach ($normalizedHeaders as $idx => $normalizedHeader) {
                    if ($normalizedHeader === $needle) {
                        $matched = (int) $idx;
                        break 2;
                    }
                }
            }

            if ($matched === null) {
                foreach ($candidates as $needle) {
                    foreach ($normalizedHeaders as $idx => $normalizedHeader) {
                        if (str_contains($normalizedHeader, $needle) || str_contains($needle, $normalizedHeader)) {
                            $matched = (int) $idx;
                            break 2;
                        }
                    }
                }
            }

            if ($matched !== null) {
                $mapping[$fieldKey] = $matched;
            }
        }

        return $mapping;
    }

    private function readDelimitedFile(string $path, string $delimiter, string $encoding, ?int $limit): array
    {
        if ($path === '' || ! is_file($path)) {
            return [[], [], 'Uploaded file not found. Please upload again.'];
        }
        $handle = @fopen($path, 'rb');
        if (! is_resource($handle)) {
            return [[], [], 'Unable to open uploaded file.'];
        }

        $headers = fgetcsv($handle, 0, $delimiter);
        if (! is_array($headers)) {
            fclose($handle);
            return [[], [], 'Unable to parse CSV headers.'];
        }
        $headers = array_map(static fn($v) => trim((string) $v), $headers);
        $headers = $this->convertEncodingRow($headers, $encoding);

        $rows = [];
        $count = 0;
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $row = $this->convertEncodingRow(array_map(static fn($v) => trim((string) $v), $row), $encoding);
            $rows[] = $row;
            $count++;
            if ($limit !== null && $count >= $limit) {
                break;
            }
        }
        fclose($handle);

        return [$headers, $rows, ''];
    }

    private function convertEncodingRow(array $row, string $encoding): array
    {
        if ($encoding === 'UTF-8') {
            return $row;
        }
        $converted = [];
        foreach ($row as $value) {
            $converted[] = mb_convert_encoding((string) $value, 'UTF-8', $encoding);
        }
        return $converted;
    }

    private function sanitizeEncoding(string $encoding): string
    {
        $encoding = strtoupper(trim($encoding));
        return in_array($encoding, ['UTF-8', 'ISO-8859-1', 'WINDOWS-1252'], true) ? $encoding : 'UTF-8';
    }

    private function sanitizeDateFormat(string $format): string
    {
        $format = trim($format);
        $allowed = [
            'Select format at field level',
            'yyyy-MM-dd',
            'dd/MM/yyyy',
            'MM/dd/yyyy',
            'dd-MM-yyyy',
            'MM-dd-yyyy',
            'yyyy/MM/dd',
        ];
        return in_array($format, $allowed, true) ? $format : 'Select format at field level';
    }

    private function sanitizeDecimalFormat(string $format): string
    {
        $format = trim($format);
        $allowed = [
            '1234567.89',
            '1234567,89',
            '1,234,567.89',
            '1.234.567,89',
        ];
        return in_array($format, $allowed, true) ? $format : '1234567.89';
    }

    private function resolveDelimiter(string $value): string
    {
        $value = strtolower(trim($value));
        return match ($value) {
            'tab' => "\t",
            'semicolon' => ';',
            default => ',',
        };
    }

    private function normalizeDelimiterKey(string $delimiter): string
    {
        return match ($delimiter) {
            "\t" => 'tab',
            ';' => 'semicolon',
            default => 'comma',
        };
    }

    private function sessionKey(string $type): string
    {
        return 'sales_invoice_import_' . $type;
    }

    private function importBaseUrl(string $type): string
    {
        return match ($type) {
            'recurring' => site_url('sales/invoices/recurring/import'),
            'recurring_bill' => site_url('purchase/bills/recurring/import'),
            'debit_note' => site_url('sales/debit-notes/import'),
            'credit_note' => site_url('sales/credit-notes/import'),
            'bill' => site_url('purchase/bills/import'),
            'vendor_credit' => site_url('purchase/vendor-credits/import'),
            default => site_url('sales/invoices/import'),
        };
    }

    private function mappingTemplatePath(string $type): string
    {
        return WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'sales_import_mapping_' . strtolower(trim($type)) . '.json';
    }

    private function saveMappingTemplate(string $type, array $mapping, array $headers): void
    {
        $serializable = [];
        foreach ($mapping as $field => $index) {
            if (isset($headers[(int) $index])) {
                $serializable[(string) $field] = (string) $headers[(int) $index];
            }
        }

        if ($serializable === []) {
            return;
        }

        $path = $this->mappingTemplatePath($type);
        @file_put_contents($path, json_encode($serializable, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    private function loadSavedMapping(string $type): array
    {
        $path = $this->mappingTemplatePath($type);
        if (! is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return [];
        }
        return $decoded;
    }

    private function applySavedMapping(array $savedMapping, array $headers, array $fallback): array
    {
        $normalizedHeaderIndex = [];
        foreach ($headers as $idx => $header) {
            $normalized = $this->normalizeKey((string) $header);
            if ($normalized !== '' && ! isset($normalizedHeaderIndex[$normalized])) {
                $normalizedHeaderIndex[$normalized] = (int) $idx;
            }
        }

        $resolved = $fallback;
        foreach ($savedMapping as $field => $headerLabel) {
            $normalizedHeader = $this->normalizeKey((string) $headerLabel);
            if ($normalizedHeader !== '' && isset($normalizedHeaderIndex[$normalizedHeader])) {
                $resolved[(string) $field] = $normalizedHeaderIndex[$normalizedHeader];
            }
        }

        return $resolved;
    }

    private function listBaseUrl(string $type): string
    {
        return match ($type) {
            'credit_note' => site_url('sales/credit-notes'),
            'debit_note' => site_url('sales/debit-notes'),
            'bill' => site_url('purchase/bills'),
            'recurring_bill' => site_url('purchase/bills/recurring'),
            'vendor_credit' => site_url('purchase/vendor-credits'),
            default => site_url('sales/invoices'),
        };
    }

    /**
     * @param string[] $columns
     * @return string[]
     */
    private function selectExistingRecurringColumns(array $columns): array
    {
        if (! $this->db->tableExists('recurring_invoice_templates')) {
            return ['id'];
        }
        $existing = [];
        foreach ($columns as $column) {
            if ($column !== '' && $this->db->fieldExists($column, 'recurring_invoice_templates')) {
                $existing[] = $column;
            }
        }
        if ($existing === []) {
            $existing[] = 'id';
        }
        return $existing;
    }

    private function normalizeDate(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        $ts = strtotime($value);
        if ($ts === false) {
            return '';
        }
        return date('Y-m-d', $ts);
    }

    private function toNumber($value): float
    {
        $raw = preg_replace('/[^\d\.\-]/', '', (string) $value);
        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return 0.0;
        }
        return (float) $raw;
    }

    private function toBoolean($value): bool
    {
        $normalized = strtolower(trim((string) $value));
        return in_array($normalized, ['1', 'true', 'yes', 'y'], true);
    }

    private function normalizeKey(string $value): string
    {
        return preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($value))) ?? '';
    }

    private function cleanupContextFile(array $context): void
    {
        $path = (string) ($context['file_path'] ?? '');
        if ($path !== '' && is_file($path)) {
            @unlink($path);
        }
    }

    private function invoiceNumberExists(string $invoiceNumber): bool
    {
        return $this->invoiceModel
            ->where('invoice_number', $invoiceNumber)
            ->where('deleted_at', null)
            ->first() !== null;
    }

    private function formatCsvNumber($value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function csvResponse(array $headers, array $rows, string $filename)
    {
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, $headers);
        foreach ($rows as $row) {
            fputcsv($stream, $row);
        }
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody((string) $content);
    }
}
