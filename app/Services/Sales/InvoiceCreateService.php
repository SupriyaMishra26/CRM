<?php

namespace App\Services\Sales;

use App\Models\Sales\InvoiceItemModel;
use App\Models\Sales\InvoiceModel;

class InvoiceCreateService
{
    private InvoiceModel $invoiceModel;
    private InvoiceItemModel $itemModel;

    public function __construct(?InvoiceModel $invoiceModel = null, ?InvoiceItemModel $itemModel = null)
    {
        $this->invoiceModel = $invoiceModel ?? new InvoiceModel();
        $this->itemModel = $itemModel ?? new InvoiceItemModel();
    }

    /**
     * @param array<string, mixed> $invoiceData
     * @param array<int, array<string, mixed>> $items
     */
    public function createInvoice(array $invoiceData, array $items): int
    {
        $invoiceDate = trim((string) ($invoiceData['invoice_date'] ?? ''));
        if ($invoiceDate === '') {
            $invoiceDate = date('Y-m-d');
            $invoiceData['invoice_date'] = $invoiceDate;
        }

        $transactionType = strtolower(trim((string) ($invoiceData['transaction_type'] ?? 'invoice')));
        if (! in_array($transactionType, ['invoice', 'credit_note', 'debit_note', 'bill', 'vendor_credit'], true)) {
            $transactionType = 'invoice';
        }
        $invoiceData['transaction_type'] = $transactionType;

        $invoiceNumber = trim((string) ($invoiceData['invoice_number'] ?? ''));
        if ($invoiceNumber === '') {
            $invoiceData['invoice_number'] = $this->invoiceModel->generateDocumentNumber($transactionType);
        }

        $dueDate = trim((string) ($invoiceData['due_date'] ?? ''));
        if ($dueDate === '') {
            $invoiceData['due_date'] = in_array($transactionType, ['credit_note', 'vendor_credit'], true)
                ? null
                : $this->computeDueDate($invoiceDate, (string) ($invoiceData['payment_terms'] ?? ''));
        }

        $invoiceId = (int) $this->invoiceModel->insert($invoiceData);
        if ($invoiceId <= 0) {
            throw new \RuntimeException('Unable to create invoice.');
        }

        $this->itemModel->syncItems($invoiceId, $items);
        $this->invoiceModel->recalcTotals($invoiceId);

        return $invoiceId;
    }

    public function computeDueDate(string $invoiceDate, string $terms): string
    {
        $invoiceDate = trim($invoiceDate);
        if ($invoiceDate === '') {
            $invoiceDate = date('Y-m-d');
        }

        $normalized = strtolower(trim($terms));
        if ($normalized === 'due end of the month') {
            return date('Y-m-t', strtotime($invoiceDate));
        }
        if ($normalized === 'due end of next month') {
            return date('Y-m-t', strtotime($invoiceDate . ' +1 month'));
        }
        if ($normalized === 'custom') {
            return $invoiceDate;
        }

        $map = [
            'net 15' => 15,
            'net 30' => 30,
            'net 45' => 45,
            'net 60' => 60,
            'due on receipt' => 0,
        ];
        $days = $map[$normalized] ?? 30;

        return date('Y-m-d', strtotime($invoiceDate . ' +' . $days . ' days'));
    }
}
