<?php $this->extend('layouts/main'); ?>
<?php $this->section('content'); ?>

<?php
$payment = is_array($payment ?? null) ? $payment : [];
$payments = is_array($payments ?? null) ? $payments : [];
$allocations = is_array($allocations ?? null) ? $allocations : [];
$attachments = is_array($attachments ?? null) ? $attachments : [];

$paymentId = (int) ($payment['id'] ?? 0);
$status = strtolower((string) ($payment['status'] ?? 'draft'));
$statusLabel = strtoupper($status !== '' ? $status : 'DRAFT');
$statusClass = match ($status) {
    'paid' => 'status-paid',
    'void' => 'status-void',
    'refunded' => 'status-refunded',
    'draft' => 'status-draft',
    default => 'status-open',
};

$paymentNumber = (string) ($payment['payment_number'] ?? '-');
$paymentDate = ! empty($payment['payment_date']) ? date('d/m/Y', strtotime((string) $payment['payment_date'])) : '-';
$vendorName = (string) ($payment['vendor_name'] ?? '-');
$branch = (string) ($payment['branch'] ?? '-');
$paymentMode = (string) ($payment['payment_mode'] ?? '-');
$paidThrough = (string) ($payment['paid_through'] ?? '-');
$reference = (string) ($payment['reference_number'] ?? '-');
$amount = (float) ($payment['amount'] ?? 0);
$unusedAmount = (float) ($payment['unused_amount'] ?? 0);
$refundAmount = (float) ($payment['refund_amount'] ?? 0);

$pdfUrl = (string) ($pdfUrl ?? site_url('purchase/payments/' . $paymentId . '/pdf?inline=1'));
$pdfDownloadUrl = site_url('purchase/payments/' . $paymentId . '/pdf');
?>

<div class="payment-show-page">
  <aside class="payment-show-list">
    <div class="payment-show-list-head">
      <span>All Payments</span>
    </div>
    <div class="payment-show-items">
      <?php if ($payments === []): ?>
        <div class="payment-empty">No payments found.</div>
      <?php else: ?>
        <?php foreach ($payments as $row): ?>
          <?php
            $rowId = (int) ($row['id'] ?? 0);
            $rowActive = $rowId === $paymentId ? 'active' : '';
            $rowDate = ! empty($row['payment_date']) ? date('d/m/Y', strtotime((string) $row['payment_date'])) : '-';
            $rowStatus = strtoupper((string) ($row['status'] ?? ''));
            $rowAmount = number_format((float) ($row['amount'] ?? 0), 2);
          ?>
          <a href="<?= site_url('purchase/payments/' . $rowId) ?>" class="payment-show-item <?= $rowActive ?>">
            <div class="payment-item-main">
              <div class="payment-item-name"><?= esc((string) ($row['vendor_name'] ?? '-')) ?></div>
              <div class="payment-item-meta"><?= esc((string) ($row['payment_number'] ?? '-')) ?> - <?= esc($rowDate) ?></div>
            </div>
            <div class="payment-item-right">
              <div class="payment-item-amount">Rs.<?= $rowAmount ?></div>
              <div class="payment-item-status"><?= esc($rowStatus) ?></div>
            </div>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </aside>

  <section class="payment-show-content">
    <div class="payment-show-header">
      <div>
        <div class="payment-show-branch">Branch: <?= esc($branch) ?></div>
        <h2>Payment #<?= esc($paymentNumber) ?></h2>
        <span class="payment-status-pill <?= $statusClass ?>"><?= esc($statusLabel) ?></span>
      </div>
      <div class="payment-show-actions">
        <a href="<?= site_url('purchase/payments/' . $paymentId . '/edit') ?>" class="btn-outline">Edit</a>
        <a href="<?= esc($pdfUrl, 'attr') ?>" target="_blank" class="btn-outline">PDF / Print</a>
        <a href="<?= esc($pdfDownloadUrl, 'attr') ?>" class="btn-outline">Download PDF</a>
        <div class="payment-more">
          <button type="button" id="payment_more_btn" class="btn-icon" aria-label="More actions">
            <span class="kebab"><span></span><span></span><span></span></span>
          </button>
          <div id="payment_more_menu" class="payment-more-menu hidden">
            <?php if ($status === 'paid'): ?>
              <button type="button" class="menu-item" data-open-modal="refund_modal">Refund</button>
            <?php endif; ?>
            <?php if ($status !== 'void'): ?>
              <form method="post" action="<?= site_url('purchase/payments/' . $paymentId . '/void') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="menu-item">Void</button>
              </form>
            <?php endif; ?>
            <a href="#payment-journal" class="menu-item">View Journal</a>
            <form method="post" action="<?= site_url('purchase/payments/' . $paymentId . '/delete') ?>">
              <?= csrf_field() ?>
              <button type="submit" class="menu-item danger">Delete</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="payment-show-meta">
      <div><span>Vendor:</span> <?= esc($vendorName) ?></div>
      <div><span>Payment Date:</span> <?= esc($paymentDate) ?></div>
      <div><span>Mode:</span> <?= esc($paymentMode) ?></div>
      <div><span>Paid Through:</span> <?= esc($paidThrough) ?></div>
      <div><span>Reference #:</span> <?= esc($reference) ?></div>
      <div><span>Amount Paid:</span> Rs.<?= number_format($amount, 2) ?></div>
      <div><span>Unused Amount:</span> Rs.<?= number_format($unusedAmount, 2) ?></div>
      <?php if ($refundAmount > 0): ?>
        <div><span>Refunded:</span> Rs.<?= number_format($refundAmount, 2) ?></div>
      <?php endif; ?>
    </div>

    <div class="payment-show-body">
      <div class="payment-show-preview">
        <iframe src="<?= esc($pdfUrl, 'attr') ?>" title="Payment PDF Preview" loading="lazy"></iframe>
      </div>

      <div class="payment-show-side">
        <h3>Applied Bills</h3>
        <div class="payment-alloc-table">
          <table>
            <thead>
              <tr>
                <th>Bill #</th>
                <th>Date</th>
                <th class="text-right">Amount Due</th>
                <th class="text-right">Applied</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($allocations === []): ?>
                <tr><td colspan="4" class="empty">No allocations for this payment.</td></tr>
              <?php else: ?>
                <?php foreach ($allocations as $allocation): ?>
                  <tr>
                    <td><?= esc((string) ($allocation['bill_number'] ?? '-')) ?></td>
                    <td><?= esc(! empty($allocation['bill_date']) ? date('d/m/Y', strtotime((string) $allocation['bill_date'])) : '-') ?></td>
                    <td class="text-right">Rs.<?= number_format((float) ($allocation['amount_due'] ?? 0), 2) ?></td>
                    <td class="text-right">Rs.<?= number_format((float) ($allocation['amount_applied'] ?? 0), 2) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <h3>Notes</h3>
        <div class="payment-notes-box">
          <?= esc((string) ($payment['notes'] ?? '')) ?: 'No notes provided.' ?>
        </div>

        <h3>Attachments</h3>
        <div class="payment-attachments-box">
          <?php if ($attachments === []): ?>
            <div class="empty">No attachments uploaded.</div>
          <?php else: ?>
            <?php foreach ($attachments as $index => $file): ?>
              <a href="<?= site_url('purchase/payments/' . $paymentId . '/attachments/' . $index) ?>" class="attachment-link">
                <?= esc((string) ($file['name'] ?? ('Attachment ' . ($index + 1)))) ?>
              </a>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <h3 id="payment-journal">Journal</h3>
        <div class="payment-journal">
          <table>
            <thead>
              <tr>
                <th>Account</th>
                <th>Branch</th>
                <th class="text-right">Debit</th>
                <th class="text-right">Credit</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>Accounts Payable</td>
                <td><?= esc($branch) ?></td>
                <td class="text-right">Rs.<?= number_format($amount, 2) ?></td>
                <td class="text-right">Rs.0.00</td>
              </tr>
              <tr>
                <td><?= esc($paidThrough !== '' ? $paidThrough : 'Cash') ?></td>
                <td><?= esc($branch) ?></td>
                <td class="text-right">Rs.0.00</td>
                <td class="text-right">Rs.<?= number_format($amount, 2) ?></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>
</div>

<div id="refund_modal" class="modal hidden">
  <div class="modal-card">
    <div class="modal-head">
      <h4>Refund Payment</h4>
      <button type="button" class="modal-close" data-close-modal="refund_modal">&times;</button>
    </div>
    <form method="post" action="<?= site_url('purchase/payments/' . $paymentId . '/refund') ?>">
      <?= csrf_field() ?>
      <div class="modal-body">
        <label>Refund Amount</label>
        <input type="number" name="refund_amount" step="0.01" class="payment-input" required>
        <label>Reason</label>
        <textarea name="refund_reason" rows="3"></textarea>
      </div>
      <div class="modal-actions">
        <button type="submit" class="btn-primary">Refund</button>
        <button type="button" class="btn-secondary" data-close-modal="refund_modal">Cancel</button>
      </div>
    </form>
  </div>
</div>

<style>
.payment-show-page { display: flex; gap: 16px; padding: 12px; }
.payment-show-list { width: 280px; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; overflow: hidden; display: flex; flex-direction: column; }
.payment-show-list-head { padding: 10px 12px; border-bottom: 1px solid #e5e7eb; font-weight: 600; font-size: 14px; color: #111827; }
.payment-show-items { overflow-y: auto; max-height: calc(100vh - 180px); }
.payment-show-item { display: flex; justify-content: space-between; gap: 8px; padding: 10px 12px; text-decoration: none; color: #111827; border-bottom: 1px solid #f1f5f9; }
.payment-show-item.active { background: #eff6ff; }
.payment-item-name { font-weight: 600; font-size: 13px; }
.payment-item-meta { font-size: 12px; color: #6b7280; margin-top: 2px; }
.payment-item-right { text-align: right; font-size: 12px; color: #374151; }
.payment-item-status { font-size: 11px; margin-top: 2px; color: #6b7280; }
.payment-show-content { flex: 1; min-width: 0; }
.payment-show-header { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 12px; }
.payment-show-branch { color: #6b7280; font-size: 12px; }
.payment-status-pill { display: inline-block; padding: 3px 8px; border-radius: 999px; font-size: 11px; margin-top: 6px; }
.status-paid { background: #dcfce7; color: #166534; }
.status-void { background: #fee2e2; color: #991b1b; }
.status-refunded { background: #fef3c7; color: #92400e; }
.status-draft { background: #e5e7eb; color: #374151; }
.status-open { background: #dbeafe; color: #1d4ed8; }
.payment-show-actions { display: flex; align-items: center; gap: 8px; }
.btn-outline { border: 1px solid #d1d5db; border-radius: 6px; padding: 6px 10px; text-decoration: none; color: #111827; font-size: 12px; background: #fff; }
.btn-icon { border: 1px solid #d1d5db; background: #fff; padding: 6px; border-radius: 6px; }
.kebab { display: inline-flex; flex-direction: column; gap: 3px; }
.kebab span { width: 4px; height: 4px; border-radius: 50%; background: #6b7280; display: block; }
.payment-more { position: relative; }
.payment-more-menu { position: absolute; right: 0; top: 36px; min-width: 160px; background: #fff; border: 1px solid #d1d5db; border-radius: 8px; box-shadow: 0 12px 24px rgba(15,23,42,.12); z-index: 40; padding: 6px 0; }
.payment-more-menu.hidden { display: none; }
.hidden { display: none; }
.payment-more-menu .menu-item { width: 100%; text-align: left; padding: 6px 12px; font-size: 13px; border: none; background: transparent; cursor: pointer; color: #374151; }
.payment-more-menu .menu-item:hover { background: #f3f4f6; }
.payment-more-menu .menu-item.danger { color: #b91c1c; }
.payment-show-meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 8px; padding: 12px; background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 10px; font-size: 12px; margin-bottom: 12px; }
.payment-show-meta span { color: #6b7280; margin-right: 4px; }
.payment-show-body { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: 16px; }
.payment-show-preview { border: 1px solid #e5e7eb; border-radius: 10px; overflow: hidden; background: #fff; min-height: 400px; }
.payment-show-preview iframe { width: 100%; height: 700px; border: none; }
.payment-show-side { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px; display: flex; flex-direction: column; gap: 12px; }
.payment-show-side h3 { font-size: 13px; margin: 0; }
.payment-alloc-table table, .payment-journal table { width: 100%; border-collapse: collapse; font-size: 12px; }
.payment-alloc-table th, .payment-alloc-table td, .payment-journal th, .payment-journal td { padding: 6px; border-bottom: 1px solid #f1f5f9; }
.payment-alloc-table th, .payment-journal th { text-align: left; color: #6b7280; font-weight: 600; }
.payment-alloc-table td.empty { text-align: center; color: #6b7280; }
.payment-notes-box { font-size: 12px; color: #374151; }
.payment-attachments-box { display: flex; flex-direction: column; gap: 6px; font-size: 12px; }
.attachment-link { text-decoration: none; color: #2563eb; }
.payment-journal .text-right, .payment-alloc-table .text-right { text-align: right; }
.empty { color: #6b7280; font-size: 12px; }

.modal { position: fixed; inset: 0; background: rgba(15,23,42,.45); display: flex; align-items: center; justify-content: center; z-index: 100; }
.modal.hidden { display: none; }
.modal-card { background: #fff; width: 420px; border-radius: 10px; padding: 16px; }
.modal-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.modal-close { background: none; border: none; font-size: 20px; color: #6b7280; }
.modal-body { display: flex; flex-direction: column; gap: 8px; font-size: 12px; }
.modal-body input, .modal-body textarea { border: 1px solid #d1d5db; border-radius: 6px; padding: 6px; }
.modal-actions { display: flex; gap: 8px; margin-top: 12px; }
.btn-primary { background: #16a34a; color: #fff; padding: 6px 12px; border-radius: 6px; border: none; }
.btn-secondary { background: #e5e7eb; color: #111827; padding: 6px 12px; border-radius: 6px; border: none; }

@media (max-width: 1100px) {
  .payment-show-body { grid-template-columns: 1fr; }
  .payment-show-preview iframe { height: 520px; }
}
@media (max-width: 900px) {
  .payment-show-page { flex-direction: column; }
  .payment-show-list { width: 100%; }
}
</style>

<script>
const moreBtn = document.getElementById('payment_more_btn');
const moreMenu = document.getElementById('payment_more_menu');
const modals = document.querySelectorAll('.modal');

moreBtn?.addEventListener('click', () => {
  moreMenu?.classList.toggle('hidden');
});

document.addEventListener('click', (event) => {
  if (moreMenu && !moreMenu.contains(event.target) && !moreBtn?.contains(event.target)) {
    moreMenu.classList.add('hidden');
  }
});

document.querySelectorAll('[data-open-modal]').forEach((btn) => {
  btn.addEventListener('click', () => {
    const target = btn.getAttribute('data-open-modal');
    const modal = target ? document.getElementById(target) : null;
    modal?.classList.remove('hidden');
    moreMenu?.classList.add('hidden');
  });
});
document.querySelectorAll('[data-close-modal]').forEach((btn) => {
  btn.addEventListener('click', () => {
    const target = btn.getAttribute('data-close-modal');
    const modal = target ? document.getElementById(target) : null;
    modal?.classList.add('hidden');
  });
});
modals.forEach((modal) => {
  modal.addEventListener('click', (event) => {
    if (event.target === modal) {
      modal.classList.add('hidden');
    }
  });
});
</script>

<?php $this->endSection(); ?>
