<?php

namespace App\Models\Sales;

use CodeIgniter\Model;

class InvoiceItemModel extends Model
{
    protected $table            = 'invoice_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'invoice_id', 'item_id',   'item_name', 'description',
        'quantity',   'unit',      'rate',
        'tax_id',     'tax_name',  'tax_percent', 'tax_amount',
        'amount',     'sort_order',
    ];

    protected $useTimestamps = false;

    // ── Save all items for an invoice (delete old + insert fresh) ─────────────
    public function syncItems(int $invoiceId, array $items): void
    {
        $this->where('invoice_id', $invoiceId)->delete();

        foreach ($items as $idx => $row) {
            if (empty($row['item_name'])) continue;

            $qty        = (float) ($row['quantity']    ?? 1);
            $rate       = (float) ($row['rate']        ?? 0);
            $taxPercent = (float) ($row['tax_percent'] ?? 0);
            $amount     = round($qty * $rate, 2);
            $taxAmount  = round($amount * $taxPercent / 100, 2);

            $this->insert([
                'invoice_id'  => $invoiceId,
                'item_id'     => $row['item_id']   ?? null,
                'item_name'   => $row['item_name'],
                'description' => $row['description'] ?? null,
                'quantity'    => $qty,
                'unit'        => $row['unit']       ?? null,
                'rate'        => $rate,
                'tax_id'      => $row['tax_id']     ?? null,
                'tax_name'    => $row['tax_name']   ?? null,
                'tax_percent' => $taxPercent,
                'tax_amount'  => $taxAmount,
                'amount'      => $amount,
                'sort_order'  => $idx,
            ]);
        }
    }
}