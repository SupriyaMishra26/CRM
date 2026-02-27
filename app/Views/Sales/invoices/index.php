<?php $this->extend('layouts/main'); ?>
<?php $this->section('content'); ?>

<div class="inv-page">

  <!-- ── Page Header ───────────────────────────────────────────────────── -->
  <div class="inv-page-header">
    <div class="inv-page-title">
      <h4>All Invoices</h4>
    </div>
    <div class="inv-page-actions">
      <a href="<?= site_url('sales/invoices/new') ?>" class="btn btn-primary btn-sm">
        <i class="fas fa-plus"></i> New
      </a>
    </div>
  </div>

  <!-- ── Payment Summary Cards (same as Zoho Books) ────────────────────── -->
  <div class="inv-summary-bar">
    <div class="inv-summary-card">
      <div class="inv-sum-label">Total Outstanding Receivables</div>
      <div class="inv-sum-value text-dark">
        ₹<?= number_format($summary['total_outstanding'], 2) ?>
      </div>
    </div>
    <div class="inv-summary-divider"></div>
    <div class="inv-summary-card">
      <div class="inv-sum-label">Due Today</div>
      <div class="inv-sum-value <?= $summary['due_today'] > 0 ? 'text-danger' : 'text-muted' ?>">
        ₹<?= number_format($summary['due_today'], 2) ?>
      </div>
    </div>
    <div class="inv-summary-divider"></div>
    <div class="inv-summary-card">
      <div class="inv-sum-label">Due Within 30 Days</div>
      <div class="inv-sum-value text-dark">
        ₹<?= number_format($summary['due_within_30'], 2) ?>
      </div>
    </div>
    <div class="inv-summary-divider"></div>
    <div class="inv-summary-card">
      <div class="inv-sum-label">Overdue Invoice</div>
      <div class="inv-sum-value text-danger">
        ₹<?= number_format($summary['overdue'], 2) ?>
      </div>
    </div>
    <div class="inv-summary-divider"></div>
    <div class="inv-summary-card">
      <div class="inv-sum-label">Average No. of Days for Getting Paid</div>
      <div class="inv-sum-value text-dark">
        <?= $summary['avg_days_paid'] ?? 0 ?> Days
      </div>
    </div>
  </div>

  <!-- ── Flash Messages ────────────────────────────────────────────────── -->
  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= session()->getFlashdata('success') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <?= session()->getFlashdata('error') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- ── Filter Bar ─────────────────────────────────────────────────────── -->
  <div class="inv-filter-bar">
    <form method="GET" action="<?= site_url('sales/invoices') ?>" class="d-flex gap-2 align-items-center flex-wrap">
      <input type="text" name="search" class="form-control form-control-sm"
             placeholder="Search invoices..." value="<?= esc($filters['search'] ?? '') ?>"
             style="width:220px;">
      <select name="status" class="form-select form-select-sm" style="width:160px;">
        <option value="">All Status</option>
        <option value="draft"   <?= ($filters['status'] ?? '') === 'draft'   ? 'selected' : '' ?>>Draft</option>
        <option value="sent"    <?= ($filters['status'] ?? '') === 'sent'    ? 'selected' : '' ?>>Sent</option>
        <option value="overdue" <?= ($filters['status'] ?? '') === 'overdue' ? 'selected' : '' ?>>Overdue</option>
        <option value="paid"    <?= ($filters['status'] ?? '') === 'paid'    ? 'selected' : '' ?>>Paid</option>
        <option value="void"    <?= ($filters['status'] ?? '') === 'void'    ? 'selected' : '' ?>>Void</option>
      </select>
      <select name="branch" class="form-select form-select-sm" style="width:150px;">
        <option value="">All Branches</option>
        <?php foreach ($branches as $b): ?>
          <option value="<?= esc($b) ?>" <?= ($filters['branch'] ?? '') === $b ? 'selected' : '' ?>>
            <?= esc($b) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <input type="date" name="date_from" class="form-control form-control-sm" style="width:140px;"
             value="<?= esc($filters['date_from'] ?? '') ?>">
      <span class="text-muted small">to</span>
      <input type="date" name="date_to"   class="form-control form-control-sm" style="width:140px;"
             value="<?= esc($filters['date_to'] ?? '') ?>">
      <button type="submit" class="btn btn-sm btn-secondary">Filter</button>
      <a href="<?= site_url('sales/invoices') ?>" class="btn btn-sm btn-outline-secondary">Clear</a>
    </form>
  </div>

  <!-- ── Invoice Table ─────────────────────────────────────────────────── -->
  <div class="inv-table-wrapper">
    <table class="table inv-table">
      <thead>
        <tr>
          <th style="width:30px;"><input type="checkbox" id="selectAll"></th>
          <th>DATE</th>
          <th>INVOICE#</th>
          <th>ORDER NUMBER</th>
          <th>CUSTOMER NAME</th>
          <th>STATUS</th>
          <th>DUE DATE</th>
          <th class="text-end">AMOUNT</th>
          <th class="text-end">BALANCE DUE</th>
          <th>BRANCH</th>
          <th style="width:40px;"></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($invoices)): ?>
          <tr>
            <td colspan="11" class="text-center text-muted py-4">No invoices found.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($invoices as $inv): ?>
            <tr class="inv-row">
              <td><input type="checkbox" name="inv_ids[]" value="<?= $inv['id'] ?>"></td>
              <td class="inv-date"><?= date('d/m/Y', strtotime($inv['invoice_date'])) ?></td>
              <td>
                <a href="<?= site_url('sales/invoices/' . $inv['id']) ?>" class="inv-number-link">
                  <?= esc($inv['invoice_number']) ?>
                </a>
              </td>
              <td class="text-muted small"><?= esc($inv['order_number'] ?? '-') ?></td>
              <td><?= esc($inv['customer_name']) ?></td>
              <td>
                <?php
                  $sl = strtolower($inv['status_label']);
                  $badgeClass = 'badge-secondary';
                  if (str_contains($sl, 'overdue'))    $badgeClass = 'inv-badge-overdue';
                  elseif (str_contains($sl, 'paid'))   $badgeClass = 'inv-badge-paid';
                  elseif (str_contains($sl, 'due in')) $badgeClass = 'inv-badge-due';
                  elseif ($sl === 'draft')              $badgeClass = 'inv-badge-draft';
                  elseif ($sl === 'sent')               $badgeClass = 'inv-badge-sent';
                  elseif ($sl === 'due today')          $badgeClass = 'inv-badge-today';
                ?>
                <span class="inv-status-badge <?= $badgeClass ?>">
                  <?= esc($inv['status_label']) ?>
                </span>
              </td>
              <td><?= $inv['due_date'] ? date('d/m/Y', strtotime($inv['due_date'])) : '-' ?></td>
              <td class="text-end">₹<?= number_format($inv['total_amount'], 2) ?></td>
              <td class="text-end">₹<?= number_format($inv['balance_due'], 2) ?></td>
              <td><?= esc($inv['branch']) ?></td>
              <td>
                <div class="dropdown">
                  <button class="btn btn-link btn-sm p-0" data-bs-toggle="dropdown">
                    <i class="fas fa-ellipsis-v text-muted"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                      <a class="dropdown-item" href="<?= site_url('sales/invoices/' . $inv['id']) ?>">
                        <i class="fas fa-eye me-2"></i>View
                      </a>
                    </li>
                    <li>
                      <a class="dropdown-item" href="<?= site_url('sales/invoices/' . $inv['id'] . '/edit') ?>">
                        <i class="fas fa-edit me-2"></i>Edit
                      </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                      <form method="POST" action="<?= site_url('sales/invoices/' . $inv['id'] . '/delete') ?>"
                            onsubmit="return confirm('Delete this invoice?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="dropdown-item text-danger">
                          <i class="fas fa-trash me-2"></i>Delete
                        </button>
                      </form>
                    </li>
                  </ul>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div><!-- /inv-table-wrapper -->

</div><!-- /inv-page -->

<!-- ── Page CSS ──────────────────────────────────────────────────────────── -->
<style>
.inv-page { padding: 20px 24px; }

/* Header */
.inv-page-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; }
.inv-page-header h4 { font-size:18px; font-weight:600; margin:0; }

/* Summary bar */
.inv-summary-bar {
  display: flex;
  align-items: stretch;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  margin-bottom: 16px;
  overflow: hidden;
}
.inv-summary-card {
  flex: 1;
  padding: 14px 20px;
}
.inv-summary-divider {
  width: 1px;
  background: #e5e7eb;
  margin: 8px 0;
}
.inv-sum-label { font-size: 11px; color: #6b7280; text-transform: uppercase; letter-spacing: .4px; margin-bottom: 4px; }
.inv-sum-value { font-size: 18px; font-weight: 600; }

/* Filter bar */
.inv-filter-bar { margin-bottom: 12px; }

/* Table */
.inv-table-wrapper { background:#fff; border:1px solid #e5e7eb; border-radius:8px; overflow:hidden; }
.inv-table { margin:0; font-size:13px; }
.inv-table thead th { background:#f9fafb; color:#6b7280; font-size:11px; font-weight:600;
  text-transform:uppercase; letter-spacing:.4px; border-bottom:1px solid #e5e7eb; padding:10px 12px; }
.inv-table tbody td { padding:10px 12px; vertical-align:middle; border-bottom:1px solid #f3f4f6; }
.inv-row:hover { background:#fafafa; }
.inv-number-link { color:#4f7cff; font-weight:500; text-decoration:none; }
.inv-number-link:hover { text-decoration:underline; }

/* Status badges */
.inv-status-badge { font-size:11px; font-weight:500; padding:3px 8px; border-radius:12px; white-space:nowrap; }
.inv-badge-overdue { background:#fff0f0; color:#e53e3e; }
.inv-badge-paid    { background:#f0fdf4; color:#16a34a; }
.inv-badge-due     { background:#eff6ff; color:#2563eb; }
.inv-badge-draft   { background:#f3f4f6; color:#6b7280; }
.inv-badge-sent    { background:#fffbeb; color:#d97706; }
.inv-badge-today   { background:#fff7ed; color:#ea580c; }
</style>

<script>
// Select All checkbox
document.getElementById('selectAll')?.addEventListener('change', function() {
  document.querySelectorAll('input[name="inv_ids[]"]').forEach(cb => cb.checked = this.checked);
});
</script>

<?php $this->endSection(); ?>