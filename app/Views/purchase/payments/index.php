<?php $this->extend('layouts/main'); ?>
<?php $this->section('content'); ?>

<?php
$filters = is_array($filters ?? null) ? $filters : [];
$statusOptions = is_array($statusOptions ?? null) ? $statusOptions : [];
$currentStatus = (string) ($filters['status'] ?? 'all');
if ($currentStatus === '') {
    $currentStatus = 'all';
}
$currentLabel = (string) ($statusOptions[$currentStatus] ?? 'All Payments');
$currentSortBy = (string) ($filters['sort_by'] ?? 'payment_date');
$currentSortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
$sortOptions = [
    'payment_date' => 'Date',
    'payment_number' => 'Payment #',
    'reference_number' => 'Reference#',
    'vendor_name' => 'Vendor Name',
    'payment_mode' => 'Mode',
    'amount' => 'Amount',
    'unused_amount' => 'Unused Amount',
    'created_time' => 'Created Time',
];
$buildSortUrl = static function (string $key) use ($filters, $currentSortBy, $currentSortDir): string {
    $params = array_filter($filters, static fn ($value) => $value !== '' && $value !== null);
    $params['sort_by'] = $key;
    $params['sort_dir'] = ($currentSortBy === $key && $currentSortDir === 'asc') ? 'desc' : 'asc';
    return site_url('purchase/payments') . '?' . http_build_query($params);
};
$buildStatusUrl = static function (string $status) use ($filters): string {
    $params = array_filter($filters, static fn ($value) => $value !== '' && $value !== null);
    $params['status'] = $status;
    return site_url('purchase/payments') . '?' . http_build_query($params);
};
?>

<div class="inv-detail-page">
  <div class="payment-index-card">
    <div class="payment-index-header">
      <div class="payment-filter-wrap">
        <button type="button" id="payment_status_btn" class="payment-status-btn">
          <span><?= esc($currentLabel) ?></span>
          <span class="inv-left-caret">&#9662;</span>
        </button>
        <div id="payment_status_menu" class="payment-status-menu hidden">
          <?php foreach ($statusOptions as $key => $label): ?>
            <a href="<?= esc($buildStatusUrl((string) $key), 'attr') ?>" class="payment-status-item <?= $currentStatus === (string) $key ? 'active' : '' ?>">
              <?= esc((string) $label) ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="payment-header-actions">
        <a href="<?= site_url('purchase/payments/new') ?>" class="payment-new-btn">+ New</a>
        <button type="button" id="payment_menu_btn" class="inv-left-icon-btn" aria-label="Payment options">
          <span class="inv-kebab-dots" aria-hidden="true"><span></span><span></span><span></span></span>
        </button>
        <div id="payment_menu" class="payment-menu hidden">
          <div class="payment-menu-item has-submenu">
            <span class="payment-menu-label"><span class="payment-menu-icon">&#8597;</span><span>Sort by</span></span>
            <span class="payment-submenu-caret">&#9656;</span>
            <div class="payment-submenu">
              <?php foreach ($sortOptions as $key => $label): ?>
                <a href="<?= esc($buildSortUrl($key), 'attr') ?>" class="payment-menu-item <?= $currentSortBy === $key ? 'active' : '' ?>">
                  <?= esc($label) ?>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="payment-menu-item has-submenu">
            <span class="payment-menu-label"><span class="payment-menu-icon">&#8681;</span><span>Import</span></span>
            <span class="payment-submenu-caret">&#9656;</span>
            <div class="payment-submenu">
              <a href="<?= site_url('purchase/payments/import') ?>" class="payment-menu-item">Import Payments</a>
            </div>
          </div>
          <div class="payment-menu-item has-submenu">
            <span class="payment-menu-label"><span class="payment-menu-icon">&#8679;</span><span>Export</span></span>
            <span class="payment-submenu-caret">&#9656;</span>
            <div class="payment-submenu">
              <a href="<?= site_url('purchase/payments/export') ?>" class="payment-menu-item">Export Payments</a>
              <a href="<?= site_url('purchase/payments/export/current-view') ?>" class="payment-menu-item">Export Current View</a>
            </div>
          </div>
          <a href="<?= site_url('purchase/payments?status=all') ?>" class="payment-menu-item">Refresh List</a>
          <a href="<?= site_url('purchase/payments/new') ?>" class="payment-menu-item">Record Payment</a>
        </div>
      </div>
    </div>

    <form method="get" action="<?= site_url('purchase/payments') ?>" class="payment-search-row">
      <input type="hidden" name="status" value="<?= esc($currentStatus) ?>">
      <input type="hidden" name="type" value="<?= esc((string) ($filters['type'] ?? '')) ?>">
      <input type="hidden" name="sort_by" value="<?= esc($currentSortBy) ?>">
      <input type="hidden" name="sort_dir" value="<?= esc($currentSortDir) ?>">
      <input type="text" name="search" placeholder="Search in Payments Made" value="<?= esc((string) ($filters['search'] ?? '')) ?>">
      <button type="submit">Go</button>
    </form>

    <div class="payment-table-wrap">
      <table class="payment-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Payment #</th>
            <th>Reference #</th>
            <th>Vendor Name</th>
            <th>Bill #</th>
            <th>Mode</th>
            <th class="text-right">Amount</th>
            <th class="text-right">Unused Amount</th>
          </tr>
        </thead>
        <tbody>
          <?php if (($payments ?? []) === []): ?>
            <tr>
              <td colspan="8" class="empty">No payments found.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($payments as $payment): ?>
              <?php
                $id = (int) ($payment['id'] ?? 0);
                $dateText = ! empty($payment['payment_date']) ? date('d/m/Y', strtotime((string) $payment['payment_date'])) : '-';
              ?>
              <tr>
                <td><?= esc($dateText) ?></td>
                <td>
                  <a href="<?= site_url('purchase/payments/' . $id) ?>" class="link"><?= esc((string) ($payment['payment_number'] ?? '-')) ?></a>
                </td>
                <td><?= esc((string) ($payment['reference_number'] ?? '-')) ?></td>
                <td><?= esc((string) ($payment['vendor_name'] ?? '-')) ?></td>
                <td><?= esc((string) ($payment['bill_numbers'] ?? '-')) ?></td>
                <td><?= esc((string) ($payment['payment_mode'] ?? '-')) ?></td>
                <td class="text-right">Rs.<?= number_format((float) ($payment['amount'] ?? 0), 2) ?></td>
                <td class="text-right">Rs.<?= number_format((float) ($payment['unused_amount'] ?? 0), 2) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<style>
.payment-index-card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  padding: 14px;
}
.payment-index-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 12px;
}
.payment-filter-wrap { position: relative; }
.payment-status-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  border: none;
  background: transparent;
  font-weight: 600;
  font-size: 14px;
}
.payment-status-menu {
  position: absolute;
  top: calc(100% + 6px);
  left: 0;
  min-width: 180px;
  background: #fff;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  box-shadow: 0 12px 24px rgba(15, 23, 42, 0.12);
  z-index: 40;
  padding: 6px 0;
}
.payment-status-menu.hidden { display: none; }
.payment-status-item {
  display: block;
  padding: 6px 12px;
  font-size: 13px;
  color: #374151;
  text-decoration: none;
}
.payment-status-item:hover,
.payment-status-item.active { background: #eff6ff; color: #1d4ed8; }
.payment-header-actions { display: flex; align-items: center; gap: 8px; position: relative; }
.payment-new-btn {
  background: #16a34a;
  color: #fff;
  padding: 6px 12px;
  border-radius: 6px;
  text-decoration: none;
  font-size: 13px;
}
.payment-menu { position: absolute; top: 36px; right: 0; min-width: 160px; background: #fff; border: 1px solid #d1d5db; border-radius: 8px; box-shadow: 0 12px 24px rgba(15,23,42,.12); padding: 6px 0; z-index: 50; }
.payment-menu.hidden { display: none; }
.payment-menu-item { display: block; padding: 6px 12px; font-size: 13px; color: #374151; text-decoration: none; }
.payment-menu-item:hover { background: #f3f4f6; }
.payment-menu-item.active { background: #eff6ff; color: #1d4ed8; }
.payment-menu-item.has-submenu { position: relative; display: flex; align-items: center; justify-content: space-between; cursor: pointer; }
.payment-menu-label { display: inline-flex; align-items: center; gap: 8px; }
.payment-menu-icon { color: #64748b; font-size: 12px; }
.payment-submenu-caret { color: #94a3b8; font-size: 12px; }
.payment-submenu { position: absolute; top: 0; left: calc(100% + 4px); min-width: 180px; background: #fff; border: 1px solid #d1d5db; border-radius: 8px; box-shadow: 0 12px 24px rgba(15,23,42,.12); padding: 6px 0; display: none; z-index: 60; }
.payment-menu-item.has-submenu.open > .payment-submenu { display: block; }
.payment-search-row { display: flex; gap: 8px; margin-bottom: 12px; }
.payment-search-row input {
  flex: 1;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  padding: 6px 10px;
}
.payment-search-row button {
  background: #111827;
  color: #fff;
  border: none;
  border-radius: 6px;
  padding: 6px 14px;
}
.payment-table-wrap { overflow-x: auto; }
.payment-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.payment-table th {
  text-align: left;
  color: #6b7280;
  font-weight: 600;
  padding: 8px 10px;
  border-bottom: 1px solid #e5e7eb;
}
.payment-table td {
  padding: 8px 10px;
  border-bottom: 1px solid #f1f5f9;
}
.payment-table td.empty { text-align: center; color: #6b7280; }
.payment-table .link { color: #2563eb; text-decoration: none; }
.payment-table .link:hover { text-decoration: underline; }
.text-right { text-align: right; }
.hidden { display: none; }
</style>

<script>
const statusBtn = document.getElementById('payment_status_btn');
const statusMenu = document.getElementById('payment_status_menu');
const menuBtn = document.getElementById('payment_menu_btn');
const menu = document.getElementById('payment_menu');
const submenuItems = document.querySelectorAll('.payment-menu-item.has-submenu');

statusBtn?.addEventListener('click', () => {
  statusMenu?.classList.toggle('hidden');
});
menuBtn?.addEventListener('click', () => {
  menu?.classList.toggle('hidden');
  submenuItems.forEach((item) => item.classList.remove('open'));
});
submenuItems.forEach((item) => {
  item.addEventListener('mouseenter', () => item.classList.add('open'));
  item.addEventListener('mouseleave', () => item.classList.remove('open'));
  item.addEventListener('click', (event) => {
    const target = event.target;
    if (target instanceof HTMLElement && target.closest('.payment-submenu')) {
      return;
    }
    event.preventDefault();
    item.classList.toggle('open');
  });
});
document.addEventListener('click', (event) => {
  if (statusMenu && !statusMenu.contains(event.target) && !statusBtn?.contains(event.target)) {
    statusMenu.classList.add('hidden');
  }
  if (menu && !menu.contains(event.target) && !menuBtn?.contains(event.target)) {
    menu.classList.add('hidden');
    submenuItems.forEach((item) => item.classList.remove('open'));
  }
});
</script>

<?php $this->endSection(); ?>

