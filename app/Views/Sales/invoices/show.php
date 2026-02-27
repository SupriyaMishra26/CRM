<?php $this->extend('layouts/main'); ?>
<?php $this->section('content'); ?>

<?php
  $today = date('Y-m-d');
  $dueDate = $invoice['due_date'] ?? '';
  $status = $invoice['status'];

  // Compute display status label
  if ($status === 'paid') {
    $statusLabel = 'Paid'; $statusClass = 'inv-badge-paid';
  } elseif ($status === 'void') {
    $statusLabel = 'Void'; $statusClass = 'inv-badge-draft';
  } elseif ($status === 'draft') {
    $statusLabel = 'Draft'; $statusClass = 'inv-badge-draft';
  } elseif ($dueDate && $dueDate < $today) {
    $days = (int) abs((strtotime($today) - strtotime($dueDate)) / 86400);
    $statusLabel = 'Overdue by ' . $days . ' day' . ($days > 1 ? 's' : '');
    $statusClass = 'inv-badge-overdue';
  } elseif ($dueDate === $today) {
    $statusLabel = 'Due Today'; $statusClass = 'inv-badge-today';
  } else {
    $days = $dueDate ? (int) ceil((strtotime($dueDate) - strtotime($today)) / 86400) : 0;
    $statusLabel = 'Due in ' . $days . ' day' . ($days > 1 ? 's' : '');
    $statusClass = 'inv-badge-due';
  }
?>

<div class="inv-show-page">

  <!-- ── Header ───────────────────────────────────────────────────────────── -->
  <div class="inv-show-header">
    <div class="d-flex align-items-center gap-3">
      <a href="<?= site_url('sales/invoices') ?>" class="inv-back-link">
        <i class="fas fa-arrow-left"></i> All Invoices
      </a>
      <h5 class="mb-0">Invoice #<?= esc($invoice['invoice_number']) ?></h5>
      <span class="inv-status-badge <?= $statusClass ?>"><?= esc($statusLabel) ?></span>
    </div>
    <div class="d-flex gap-2">
      <?php if ($invoice['status'] !== 'paid' && $invoice['status'] !== 'void'): ?>
        <a href="<?= site_url('sales/invoices/' . $invoice['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary">
          <i class="fas fa-edit me-1"></i> Edit
        </a>
      <?php endif; ?>
      <form method="POST" action="<?= site_url('sales/invoices/' . $invoice['id'] . '/delete') ?>"
            onsubmit="return confirm('Delete this invoice?')" class="d-inline">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-sm btn-outline-danger">
          <i class="fas fa-trash me-1"></i> Delete
        </button>
      </form>
    </div>
  </div>

  <!-- ── Invoice Body ─────────────────────────────────────────────────────── -->
  <div class="inv-show-card">

    <!-- Meta Row -->
    <div class="row mb-4">
      <div class="col-md-6">
        <h6 class="text-muted mb-1 small text-uppercase">Customer</h6>
        <div class="fw-semibold"><?= esc($invoice['customer_name']) ?></div>
        <?php if ($invoice['order_number']): ?>
          <div class="text-muted small mt-1">Order: <?= esc($invoice['order_number']) ?></div>
        <?php endif; ?>
      </div>
      <div class="col-md-6 text-md-end">
        <div class="mb-1">
          <span class="text-muted small">Invoice Date:</span>
          <strong class="ms-2"><?= date('d M Y', strtotime($invoice['invoice_date'])) ?></strong>
        </div>
        <?php if ($invoice['due_date']): ?>
        <div class="mb-1">
          <span class="text-muted small">Due Date:</span>
          <strong class="ms-2"><?= date('d M Y', strtotime($invoice['due_date'])) ?></strong>
        </div>
        <?php endif; ?>
        <div class="mb-1">
          <span class="text-muted small">Branch:</span>
          <strong class="ms-2"><?= esc($invoice['branch']) ?></strong>
        </div>
        <?php if ($invoice['salesperson_name']): ?>
        <div>
          <span class="text-muted small">Salesperson:</span>
          <strong class="ms-2"><?= esc($invoice['salesperson_name']) ?></strong>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($invoice['subject']): ?>
    <div class="mb-3">
      <div class="text-muted small text-uppercase mb-1">Subject</div>
      <div><?= esc($invoice['subject']) ?></div>
    </div>
    <?php endif; ?>

    <!-- Item Table -->
    <div class="inv-show-items">
      <table class="table inv-show-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Item Details</th>
            <th class="text-center">Qty</th>
            <th class="text-end">Rate</th>
            <th class="text-center">Tax</th>
            <th class="text-end">Tax Amount</th>
            <th class="text-end">Amount</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($invoice['items'] as $idx => $item): ?>
          <tr>
            <td class="text-muted"><?= $idx + 1 ?></td>
            <td>
              <div class="fw-semibold"><?= esc($item['item_name']) ?></div>
              <?php if ($item['description']): ?>
                <div class="text-muted small"><?= esc($item['description']) ?></div>
              <?php endif; ?>
            </td>
            <td class="text-center"><?= esc($item['quantity']) ?></td>
            <td class="text-end">₹<?= number_format($item['rate'], 2) ?></td>
            <td class="text-center">
              <?= $item['tax_name'] ? esc($item['tax_name']) . ' (' . $item['tax_percent'] . '%)' : '-' ?>
            </td>
            <td class="text-end">₹<?= number_format($item['tax_amount'], 2) ?></td>
            <td class="text-end fw-semibold">₹<?= number_format($item['amount'], 2) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($invoice['items'])): ?>
          <tr><td colspan="7" class="text-center text-muted">No items.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Totals -->
    <div class="row justify-content-end">
      <div class="col-md-4">
        <table class="inv-totals-table mt-3">
          <tr>
            <td class="text-muted">Sub Total</td>
            <td class="text-end">₹<?= number_format($invoice['sub_total'], 2) ?></td>
          </tr>
          <?php if ($invoice['discount_amount'] > 0): ?>
          <tr>
            <td class="text-muted">Discount
              (<?= $invoice['discount_type'] === 'percentage'
                    ? $invoice['discount_value'] . '%'
                    : '₹' . number_format($invoice['discount_value'], 2) ?>)
            </td>
            <td class="text-end text-danger">- ₹<?= number_format($invoice['discount_amount'], 2) ?></td>
          </tr>
          <?php endif; ?>
          <?php if ($invoice['tds_tcs_amount'] != 0): ?>
          <tr>
            <td class="text-muted"><?= strtoupper($invoice['tds_tcs']) ?> (<?= esc($invoice['tds_tcs_label']) ?>)</td>
            <td class="text-end">- ₹<?= number_format($invoice['tds_tcs_amount'], 2) ?></td>
          </tr>
          <?php endif; ?>
          <?php if ($invoice['adjustment_amount'] != 0): ?>
          <tr>
            <td class="text-muted"><?= esc($invoice['adjustment_label'] ?? 'Adjustment') ?></td>
            <td class="text-end">₹<?= number_format($invoice['adjustment_amount'], 2) ?></td>
          </tr>
          <?php endif; ?>
          <tr class="inv-grand-total-row">
            <td class="fw-bold">Total (₹)</td>
            <td class="text-end fw-bold fs-5">₹<?= number_format($invoice['total_amount'], 2) ?></td>
          </tr>
          <tr>
            <td class="text-muted">Balance Due</td>
            <td class="text-end fw-semibold text-primary">₹<?= number_format($invoice['balance_due'], 2) ?></td>
          </tr>
        </table>
      </div>
    </div>

    <!-- Notes + T&C -->
    <div class="row mt-4">
      <?php if ($invoice['customer_notes']): ?>
      <div class="col-md-6">
        <div class="text-muted small text-uppercase mb-1">Customer Notes</div>
        <div class="small"><?= nl2br(esc($invoice['customer_notes'])) ?></div>
      </div>
      <?php endif; ?>
      <?php if ($invoice['terms_conditions']): ?>
      <div class="col-md-6">
        <div class="text-muted small text-uppercase mb-1">Terms &amp; Conditions</div>
        <div class="small"><?= nl2br(esc($invoice['terms_conditions'])) ?></div>
      </div>
      <?php endif; ?>
    </div>

  </div><!-- /inv-show-card -->

</div><!-- /inv-show-page -->

<style>
.inv-show-page { padding: 20px 28px; max-width: 1100px; }
.inv-show-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
.inv-back-link { color:#6b7280; font-size:13px; text-decoration:none; }
.inv-show-card { background:#fff; border:1px solid #e5e7eb; border-radius:10px; padding:32px; }

/* Item table */
.inv-show-items { border:1px solid #e5e7eb; border-radius:8px; overflow:hidden; margin:20px 0; }
.inv-show-table { margin:0; font-size:13px; }
.inv-show-table thead th { background:#f9fafb; color:#6b7280; font-size:11px; font-weight:600;
  text-transform:uppercase; letter-spacing:.4px; padding:10px 12px; border:none; }
.inv-show-table tbody td { padding:10px 12px; vertical-align:middle; border-bottom:1px solid #f3f4f6; }

/* Totals */
.inv-totals-table { width:100%; font-size:13px; }
.inv-totals-table td { padding:7px 4px; }
.inv-grand-total-row td { border-top:2px solid #e5e7eb; padding-top:10px; }

/* Status badges */
.inv-status-badge { font-size:11px; font-weight:500; padding:4px 10px; border-radius:12px; }
.inv-badge-overdue { background:#fff0f0; color:#e53e3e; }
.inv-badge-paid    { background:#f0fdf4; color:#16a34a; }
.inv-badge-due     { background:#eff6ff; color:#2563eb; }
.inv-badge-draft   { background:#f3f4f6; color:#6b7280; }
.inv-badge-today   { background:#fff7ed; color:#ea580c; }
</style>

<?php $this->endSection(); ?>