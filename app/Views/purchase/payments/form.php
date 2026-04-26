<?php $this->extend('layouts/main'); ?>
<?php $this->section('content'); ?>

<?php
$vendors = is_array($vendors ?? null) ? $vendors : [];
$branches = is_array($branches ?? null) ? $branches : [];
$paymentModes = is_array($paymentModes ?? null) ? $paymentModes : [];
$paidThrough = is_array($paidThrough ?? null) ? $paidThrough : [];
$openBills = is_array($openBills ?? null) ? $openBills : [];
$payment = is_array($payment ?? null) ? $payment : [];
$allocations = is_array($allocations ?? null) ? $allocations : [];
$selectedVendorId = (int) ($selectedVendorId ?? ($payment['vendor_id'] ?? 0));
$currentType = strtolower((string) ($payment['payment_type'] ?? 'bill_payment'));
$currentStatus = strtolower((string) ($payment['status'] ?? 'paid'));
$currentAction = $currentStatus === 'draft' ? 'draft' : 'paid';
?>

<div class="payment-form-card">
  <div class="payment-form-head">
    <h2><?= isset($payment['id']) ? 'Edit Payment Made' : 'New Payment Made' ?></h2>
    <a href="<?= site_url('purchase/payments') ?>" class="payment-form-close">&times;</a>
  </div>

  <div class="payment-tabs">
    <button type="button" class="payment-tab <?= $currentType !== 'vendor_advance' ? 'active' : '' ?>" data-payment-tab="bill">Bill Payment</button>
    <button type="button" class="payment-tab <?= $currentType === 'vendor_advance' ? 'active' : '' ?>" data-payment-tab="advance">Vendor Advance</button>
  </div>

  <form method="post" enctype="multipart/form-data" action="<?= esc((string) ($formAction ?? site_url('purchase/payments')), 'attr') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="payment_type" id="payment_type" value="<?= $currentType === 'vendor_advance' ? 'vendor_advance' : 'bill_payment' ?>">
    <input type="hidden" name="action" id="payment_action" value="<?= esc($currentAction, 'attr') ?>">

    <div class="payment-form-grid">
      <div class="payment-field">
        <label>Vendor Name <span class="text-red-600">*</span></label>
        <div class="vendor-select-row">
          <select name="vendor_id" id="vendor_id" class="payment-input" required>
            <option value="">Select a Vendor</option>
            <?php foreach ($vendors as $vendor): ?>
              <?php $vendorId = (int) ($vendor['id'] ?? 0); ?>
              <?php if ($vendorId <= 0) { continue; } ?>
              <option value="<?= $vendorId ?>" <?= $vendorId === $selectedVendorId ? 'selected' : '' ?>>
                <?= esc((string) ($vendor['display_name'] ?? $vendor['name'] ?? 'Vendor')) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button type="button" class="vendor-add-btn" data-open-modal="vendor_modal">+ Add New</button>
        </div>
      </div>
      <div class="payment-field">
        <label>Branch</label>
        <select name="branch" class="payment-input">
          <?php foreach ($branches as $branch): ?>
            <?php $selected = ((string) ($payment['branch'] ?? '') === (string) $branch) ? 'selected' : ''; ?>
            <option value="<?= esc((string) $branch, 'attr') ?>" <?= $selected ?>><?= esc((string) $branch) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="payment-field">
        <label>Payment #</label>
        <div class="payment-number-row">
          <input type="text" name="payment_number" class="payment-input" placeholder="Auto-generated" value="<?= esc((string) ($payment['payment_number'] ?? ''), 'attr') ?>">
          <button type="button" class="icon-btn" data-open-modal="payment_number_modal" aria-label="Configure payment number">
            <span class="gear">&#9881;</span>
          </button>
        </div>
      </div>
      <div class="payment-field">
        <label>Payment Made (INR) <span class="text-red-600">*</span></label>
        <input type="number" name="amount" id="payment_amount" class="payment-input" step="0.01" required value="<?= esc((string) ($payment['amount'] ?? ''), 'attr') ?>">
      </div>
      <div class="payment-field">
        <label>Bank Charges (if any)</label>
        <input type="number" name="bank_charges" class="payment-input" step="0.01" value="<?= esc((string) ($payment['bank_charges'] ?? ''), 'attr') ?>">
      </div>
    </div>

    <div class="payment-banner">
      <span>Initiate payments for your bills directly by integrating with partner banks.</span>
      <a href="#" class="link">Set Up Now</a>
    </div>

    <div id="advance_fields" class="payment-advance-section <?= $currentType === 'vendor_advance' ? '' : 'hidden' ?>">
      <div class="payment-form-grid">
        <div class="payment-field">
          <label>GST Treatment</label>
          <input type="text" name="gst_treatment" class="payment-input" value="<?= esc((string) ($payment['gst_treatment'] ?? ''), 'attr') ?>">
        </div>
        <div class="payment-field">
          <label>Source of Supply</label>
          <input type="text" name="source_of_supply" class="payment-input" value="<?= esc((string) ($payment['source_of_supply'] ?? ''), 'attr') ?>">
        </div>
        <div class="payment-field">
          <label>Destination of Supply</label>
          <input type="text" name="destination_of_supply" class="payment-input" value="<?= esc((string) ($payment['destination_of_supply'] ?? ''), 'attr') ?>">
        </div>
        <div class="payment-field">
          <label>Description of Supply</label>
          <textarea name="description_of_supply" class="payment-input" rows="2"><?= esc((string) ($payment['description_of_supply'] ?? '')) ?></textarea>
        </div>
      </div>

      <div class="payment-form-grid">
        <div class="payment-field">
          <label>Reverse Charge</label>
          <label class="inline"><input type="checkbox" id="reverse_charge_toggle" name="reverse_charge" value="1" <?= ! empty($payment['reverse_charge']) ? 'checked' : '' ?>> This transaction is applicable for reverse charge</label>
        </div>
        <div class="payment-field" id="tax_group_field">
          <label>Tax</label>
          <select name="tax_group" class="payment-input">
            <option value="">Select a Tax Group</option>
            <?php foreach (($taxGroups ?? []) as $tax): ?>
              <?php $selected = ((string) ($payment['tax_group'] ?? '') === (string) $tax) ? 'selected' : ''; ?>
              <option value="<?= esc((string) $tax, 'attr') ?>" <?= $selected ?>><?= esc((string) $tax) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="payment-field">
          <label>TDS</label>
          <select name="tds_tax" class="payment-input">
            <option value="">Select a Tax</option>
            <?php foreach (($tdsOptions ?? []) as $tds): ?>
              <?php $selected = ((string) ($payment['tds_tax'] ?? '') === (string) $tds) ? 'selected' : ''; ?>
              <option value="<?= esc((string) $tds, 'attr') ?>" <?= $selected ?>><?= esc((string) $tds) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="payment-field">
          <label>Deposit To</label>
          <select name="deposit_to" class="payment-input">
            <option value="">Select an account</option>
            <?php foreach (($depositToOptions ?? []) as $option): ?>
              <?php $selected = ((string) ($payment['deposit_to'] ?? '') === (string) $option) ? 'selected' : ''; ?>
              <option value="<?= esc((string) $option, 'attr') ?>" <?= $selected ?>><?= esc((string) $option) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>

    <div class="payment-form-grid">
      <div class="payment-field">
        <label>Payment Date <span class="text-red-600">*</span></label>
        <input type="date" name="payment_date" class="payment-input" value="<?= esc((string) ($payment['payment_date'] ?? date('Y-m-d')), 'attr') ?>" required>
      </div>
      <div class="payment-field">
        <label>Payment Mode</label>
        <select name="payment_mode" id="payment_mode" class="payment-input">
          <?php foreach ($paymentModes as $mode): ?>
            <?php $selected = ((string) ($payment['payment_mode'] ?? '') === (string) $mode) ? 'selected' : ''; ?>
            <option value="<?= esc((string) $mode, 'attr') ?>" <?= $selected ?>><?= esc((string) $mode) ?></option>
          <?php endforeach; ?>
          <option value="" disabled>----------</option>
          <option value="__configure__">+ Configure Payment Modes</option>
        </select>
      </div>
      <div class="payment-field">
        <label>Paid Through</label>
        <select name="paid_through" class="payment-input">
          <?php foreach ($paidThrough as $account): ?>
            <?php if (is_array($account) && isset($account['label'], $account['options']) && is_array($account['options'])): ?>
              <optgroup label="<?= esc((string) $account['label']) ?>">
                <?php foreach ($account['options'] as $option): ?>
                  <?php $selected = ((string) ($payment['paid_through'] ?? '') === (string) $option) ? 'selected' : ''; ?>
                  <option value="<?= esc((string) $option, 'attr') ?>" <?= $selected ?>><?= esc((string) $option) ?></option>
                <?php endforeach; ?>
              </optgroup>
            <?php else: ?>
              <?php $selected = ((string) ($payment['paid_through'] ?? '') === (string) $account) ? 'selected' : ''; ?>
              <option value="<?= esc((string) $account, 'attr') ?>" <?= $selected ?>><?= esc((string) $account) ?></option>
            <?php endif; ?>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="payment-field">
        <label>Reference #</label>
        <input type="text" name="reference_number" class="payment-input" value="<?= esc((string) ($payment['reference_number'] ?? ''), 'attr') ?>">
      </div>
    </div>

    <div class="payment-bills-section <?= $currentType === 'vendor_advance' ? 'hidden' : '' ?>" id="bill_payment_section">
      <div class="payment-bills-head">
        <strong>Bills</strong>
        <button type="button" id="clear_allocations" class="link">Clear Applied Amount</button>
      </div>
      <div class="payment-bills-table">
        <table>
          <thead>
            <tr>
              <th>Date</th>
              <th>Bill #</th>
              <th>PO #</th>
              <th>Branch</th>
              <th>Bill Amount</th>
              <th>Amount Due</th>
              <th>Payment Made on</th>
              <th>Payment</th>
            </tr>
          </thead>
          <tbody id="bill_rows">
            <?php if ($openBills === []): ?>
              <tr>
                <td colspan="8" class="empty">There are no bills for this vendor.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($openBills as $bill): ?>
                <?php
                  $billId = (int) ($bill['id'] ?? 0);
                  $vendorId = (int) ($bill['customer_id'] ?? 0);
                  $billDate = ! empty($bill['invoice_date']) ? date('d/m/Y', strtotime((string) $bill['invoice_date'])) : '-';
                ?>
                <tr data-vendor-id="<?= $vendorId ?>">
                  <td><?= esc($billDate) ?></td>
                  <td><?= esc((string) ($bill['invoice_number'] ?? '-')) ?></td>
                  <td><?= esc((string) ($bill['order_number'] ?? '-')) ?></td>
                  <td><?= esc((string) ($bill['branch'] ?? '-')) ?></td>
                  <td class="text-right">Rs.<?= number_format((float) ($bill['total_amount'] ?? 0), 2) ?></td>
                  <td class="text-right">Rs.<?= number_format((float) ($bill['balance_due'] ?? 0), 2) ?></td>
                  <td><?= esc($billDate) ?></td>
                  <td>
                    <input type="number" name="allocations[<?= $billId ?>]" class="payment-alloc-input" min="0" step="0.01" data-max="<?= esc((string) ($bill['balance_due'] ?? 0), 'attr') ?>" value="<?= esc((string) ($bill['applied_amount'] ?? ''), 'attr') ?>">
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="payment-summary">
      <div>
        <div>Amount Paid:</div>
        <strong id="summary_paid">Rs.0.00</strong>
      </div>
      <div>
        <div>Amount used for Payments:</div>
        <strong id="summary_used">Rs.0.00</strong>
      </div>
      <div>
        <div>Amount Refunded:</div>
        <strong id="summary_refunded" data-refund="<?= esc((string) ($payment['refund_amount'] ?? 0), 'attr') ?>">Rs.0.00</strong>
      </div>
      <div class="warning">
        <div>Amount in Excess:</div>
        <strong id="summary_excess">Rs.0.00</strong>
      </div>
    </div>

    <div class="payment-notes">
      <label>Notes (Internal use. Not visible to vendor)</label>
      <textarea name="notes" rows="3"><?= esc((string) ($payment['notes'] ?? '')) ?></textarea>
    </div>

    <div class="payment-attachments">
      <label>Attachments</label>
      <input type="file" name="attachments[]" multiple>
      <p>You can upload a maximum of 5 files, 5MB each.</p>
    </div>

    <div class="payment-actions">
      <button type="submit" class="btn-secondary" data-action="draft">Save as Draft</button>
      <button type="submit" class="btn-primary" data-action="paid">Save as Paid</button>
      <a href="<?= site_url('purchase/payments') ?>" class="btn-light">Cancel</a>
    </div>
  </form>
</div>

<!-- Configure Payment Number Modal -->
<div id="payment_number_modal" class="modal hidden">
  <div class="modal-card">
    <div class="modal-head">
      <h4>Configure Payment Number Preferences</h4>
      <button type="button" class="modal-close" data-close-modal="payment_number_modal">&times;</button>
    </div>
    <div class="modal-body">
      <div class="modal-row">
        <div>
          <div class="text-xs text-gray-500">Branch</div>
          <div class="text-sm font-semibold">Head Office</div>
        </div>
        <div>
          <div class="text-xs text-gray-500">Associated Series</div>
          <div class="text-sm font-semibold">Default Transaction Series</div>
        </div>
      </div>
      <p class="text-xs text-gray-500">Auto-generating payment numbers can save your time. Would you like to change your current setting?</p>
      <label class="radio-row"><input type="radio" name="payment_number_mode" checked> Auto-generate payment numbers</label>
      <div class="inline-grid">
        <div>
          <label>Prefix</label>
          <input type="text" value="PM-">
        </div>
        <div>
          <label>Next Number</label>
          <input type="text" value="0706">
        </div>
      </div>
      <label class="radio-row"><input type="radio" name="payment_number_mode"> Add payment number manually for this payment</label>
    </div>
    <div class="modal-actions">
      <button type="button" class="btn-primary" data-close-modal="payment_number_modal">Save</button>
      <button type="button" class="btn-secondary" data-close-modal="payment_number_modal">Cancel</button>
    </div>
  </div>
</div>

<!-- Configure Payment Modes Modal -->
<div id="payment_mode_modal" class="modal hidden">
  <div class="modal-card modal-card-wide">
    <div class="modal-head">
      <h4>Payment Mode</h4>
      <button type="button" class="modal-close" data-close-modal="payment_mode_modal">&times;</button>
    </div>
    <div class="modal-body">
      <div class="mode-row">
        <input type="text" value="Bank Remittance">
        <span class="mode-default">Mark as Default</span>
      </div>
      <div class="mode-row">
        <input type="text" value="Bank Transfer">
        <span class="mode-badge">Default</span>
      </div>
      <div class="mode-row"><input type="text" value="Cash"></div>
      <div class="mode-row"><input type="text" value="Cheque"></div>
      <div class="mode-row"><input type="text" value="Credit Card"></div>
      <div class="mode-row"><input type="text" value="Credit Note"></div>
      <div class="mode-row"><input type="text" value="Gift Card"></div>
      <div class="mode-row"><input type="text" value="KOTAKPAYOUT"></div>
      <div class="mode-row"><input type="text" value="Rounding"></div>
      <div class="mode-row"><input type="text" value="Srikant_UPI"></div>
      <div class="mode-row"><input type="text" value="TDS"></div>
      <div class="mode-row"><input type="text" value="UPI"></div>
      <button type="button" class="link mt-2">+ Add New</button>
    </div>
    <div class="modal-actions">
      <button type="button" class="btn-primary" data-close-modal="payment_mode_modal">Save</button>
      <button type="button" class="btn-secondary" data-close-modal="payment_mode_modal">Cancel</button>
    </div>
  </div>
</div>

<!-- New Vendor Modal -->
<div id="vendor_modal" class="modal hidden">
  <div class="modal-card modal-card-wide">
    <div class="modal-head">
      <h4>New Vendor</h4>
      <button type="button" class="modal-close" data-close-modal="vendor_modal">&times;</button>
    </div>
    <div class="modal-body vendor-modal-body">
      <div class="vendor-grid">
        <div class="payment-field">
          <label>Primary Contact</label>
          <div class="triple">
            <input type="text" placeholder="Salutation">
            <input type="text" placeholder="First Name">
            <input type="text" placeholder="Last Name">
          </div>
        </div>
        <div class="payment-field">
          <label>Company Name</label>
          <input type="text">
        </div>
        <div class="payment-field">
          <label>Display Name <span class="text-red-600">*</span></label>
          <input type="text" placeholder="Select or type to add">
        </div>
        <div class="payment-field">
          <label>Email Address</label>
          <input type="email">
        </div>
        <div class="payment-field">
          <label>Vendor Number <span class="text-red-600">*</span></label>
          <div class="payment-number-row">
            <input type="text" value="VEN-MTPL00175">
            <button type="button" class="icon-btn" data-open-modal="vendor_number_modal" aria-label="Configure vendor number">
              <span class="gear">&#9881;</span>
            </button>
          </div>
        </div>
        <div class="payment-field">
          <label>Phone</label>
          <div class="triple">
            <input type="text" value="+91" class="small">
            <input type="text" placeholder="Work Phone">
            <input type="text" placeholder="Mobile">
          </div>
        </div>
      </div>
      <div class="vendor-grid">
        <div class="payment-field">
          <label>GST Treatment <span class="text-red-600">*</span></label>
          <input type="text" placeholder="Select a GST treatment">
        </div>
        <div class="payment-field">
          <label>Source of Supply <span class="text-red-600">*</span></label>
          <input type="text">
        </div>
        <div class="payment-field">
          <label>PAN</label>
          <input type="text">
        </div>
        <div class="payment-field">
          <label>MSME Registered?</label>
          <label class="inline"><input type="checkbox"> This vendor is MSME registered</label>
        </div>
        <div class="payment-field">
          <label>Currency</label>
          <input type="text" value="INR - Indian Rupee">
        </div>
        <div class="payment-field">
          <label>Opening Balance</label>
          <div class="triple">
            <input type="text" value="Head Office">
            <input type="text" value="INR" class="small">
            <input type="text" placeholder="0.00">
          </div>
        </div>
        <div class="payment-field">
          <label>Payment Terms</label>
          <input type="text" value="Due on Receipt">
        </div>
        <div class="payment-field">
          <label>TDS</label>
          <input type="text" placeholder="Select a Tax">
        </div>
        <div class="payment-field">
          <label>Documents</label>
          <input type="file">
        </div>
        <div class="payment-field">
          <label>Website URL</label>
          <input type="text" placeholder="ex: www.zylker.com">
        </div>
        <div class="payment-field">
          <label>Department</label>
          <input type="text">
        </div>
        <div class="payment-field">
          <label>Designation</label>
          <input type="text">
        </div>
        <div class="payment-field">
          <label>X</label>
          <input type="text" placeholder="https://x.com/">
        </div>
        <div class="payment-field">
          <label>Skype Name/Number</label>
          <input type="text">
        </div>
        <div class="payment-field">
          <label>Facebook</label>
          <input type="text" placeholder="http://www.facebook.com/">
        </div>
      </div>
    </div>
    <div class="modal-actions">
      <button type="button" class="btn-primary" data-close-modal="vendor_modal">Save</button>
      <button type="button" class="btn-secondary" data-close-modal="vendor_modal">Cancel</button>
    </div>
  </div>
</div>

<!-- Configure Vendor Number Modal -->
<div id="vendor_number_modal" class="modal hidden">
  <div class="modal-card">
    <div class="modal-head">
      <h4>Configure Vendor Numbers Preferences</h4>
      <button type="button" class="modal-close" data-close-modal="vendor_number_modal">&times;</button>
    </div>
    <div class="modal-body">
      <p class="text-xs text-gray-500">Vendor numbers will be auto-generated based on the preferences below. For each new vendor that is created, the number after the prefix will be incremented by 1.</p>
      <div class="inline-grid">
        <div>
          <label>Prefix</label>
          <input type="text" value="VEN-MTPL">
        </div>
        <div>
          <label>Next Number</label>
          <input type="text" value="00176">
        </div>
      </div>
      <div class="note-box">
        Note: If you want to change only this vendor's number without affecting the current series, you can edit it directly from the Vendor Number field after closing this popup.
      </div>
    </div>
    <div class="modal-actions">
      <button type="button" class="btn-primary" data-close-modal="vendor_number_modal">Save</button>
      <button type="button" class="btn-secondary" data-close-modal="vendor_number_modal">Cancel</button>
    </div>
  </div>
</div>

<style>
.payment-form-card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 16px;
}
.payment-form-head { display: flex; justify-content: space-between; align-items: center; }
.payment-form-head h2 { font-size: 18px; font-weight: 600; }
.payment-form-close { text-decoration: none; font-size: 20px; color: #6b7280; }
.payment-tabs { display: flex; gap: 12px; margin-top: 10px; border-bottom: 1px solid #e5e7eb; }
.payment-tab { padding: 8px 12px; border: none; background: transparent; font-weight: 600; color: #6b7280; }
.payment-tab.active { color: #1d4ed8; border-bottom: 2px solid #1d4ed8; }
.payment-form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; margin-top: 12px; }
.payment-field label { font-size: 12px; color: #374151; display: block; margin-bottom: 4px; }
.payment-input { width: 100%; border: 1px solid #d1d5db; border-radius: 6px; padding: 6px 8px; }
.payment-banner { margin-top: 12px; background: #fef3c7; border: 1px solid #fde68a; padding: 8px 10px; border-radius: 8px; font-size: 12px; color: #92400e; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
.payment-banner .link { color: #1d4ed8; text-decoration: none; font-weight: 600; }
.payment-bills-section { margin-top: 16px; }
.payment-bills-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; font-size: 13px; color: #374151; }
.payment-bills-table { border: 1px solid #e5e7eb; border-radius: 8px; overflow-x: auto; }
.payment-bills-table table { width: 100%; border-collapse: collapse; font-size: 12px; }
.payment-bills-table th, .payment-bills-table td { padding: 8px; border-bottom: 1px solid #f1f5f9; }
.payment-bills-table th { text-align: left; color: #6b7280; font-weight: 600; }
.payment-bills-table td.empty { text-align: center; color: #6b7280; }
.payment-alloc-input { width: 100px; border: 1px solid #d1d5db; border-radius: 6px; padding: 4px 6px; }
.payment-summary { margin-top: 14px; display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; background: #fef3c7; border: 1px solid #fde68a; padding: 12px; border-radius: 10px; font-size: 12px; }
.payment-summary strong { font-size: 14px; }
.payment-summary .warning { color: #b45309; }
.payment-notes { margin-top: 12px; }
.payment-notes textarea { width: 100%; border: 1px solid #d1d5db; border-radius: 6px; padding: 8px; }
.payment-attachments { margin-top: 10px; font-size: 12px; color: #6b7280; }
.payment-actions { margin-top: 16px; display: flex; gap: 8px; align-items: center; }
.btn-primary { background: #16a34a; color: #fff; padding: 6px 14px; border-radius: 6px; border: none; }
.btn-secondary { background: #e5e7eb; color: #111827; padding: 6px 14px; border-radius: 6px; border: none; }
.btn-light { color: #6b7280; text-decoration: none; padding: 6px 10px; }
.text-right { text-align: right; }
.hidden { display: none; }
.vendor-select-row { display: flex; gap: 8px; align-items: center; }
.vendor-add-btn { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; padding: 6px 10px; border-radius: 6px; font-size: 12px; white-space: nowrap; }
.payment-number-row { display: flex; gap: 6px; align-items: center; }
.icon-btn { width: 32px; height: 32px; border: 1px solid #d1d5db; border-radius: 6px; background: #fff; display: inline-flex; align-items: center; justify-content: center; }
.icon-btn .gear { font-size: 14px; }
.modal-card-wide { width: 640px; max-width: 90vw; }
.modal-row { display: flex; justify-content: space-between; gap: 16px; margin-bottom: 8px; }
.radio-row { display: flex; gap: 8px; align-items: center; font-size: 12px; margin: 8px 0; }
.inline-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 10px; margin: 8px 0; }
.inline-grid input { width: 100%; border: 1px solid #d1d5db; border-radius: 6px; padding: 6px; }
.inline-grid label { font-size: 11px; color: #6b7280; display: block; margin-bottom: 4px; }
.mode-row { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
.mode-row input { flex: 1; border: 1px solid #d1d5db; border-radius: 6px; padding: 6px; }
.mode-badge { background: #dcfce7; color: #166534; font-size: 10px; padding: 2px 6px; border-radius: 999px; }
.mode-default { font-size: 10px; color: #6b7280; }
.vendor-modal-body { max-height: 65vh; overflow: auto; }
.vendor-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 12px; margin-bottom: 12px; }
.vendor-grid .triple { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
.vendor-grid input { border: 1px solid #d1d5db; border-radius: 6px; padding: 6px; width: 100%; }
.vendor-grid .small { max-width: 80px; }
.vendor-grid .inline { font-size: 12px; color: #6b7280; }
.payment-advance-section { margin-top: 12px; }
#tax_group_field.hidden { display: none; }
.note-box { background: #fef3c7; border: 1px solid #fde68a; padding: 8px; border-radius: 8px; font-size: 11px; color: #92400e; }
.modal { position: fixed; inset: 0; background: rgba(15,23,42,.45); display: flex; align-items: center; justify-content: center; z-index: 100; }
.modal.hidden { display: none; }
.modal-card { background: #fff; width: 420px; border-radius: 10px; padding: 16px; }
.modal-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.modal-close { background: none; border: none; font-size: 20px; color: #6b7280; }
.modal-body { display: flex; flex-direction: column; gap: 8px; font-size: 12px; }
.modal-body input, .modal-body textarea { border: 1px solid #d1d5db; border-radius: 6px; padding: 6px; }
.modal-actions { display: flex; gap: 8px; margin-top: 12px; }
</style>

<script>
const tabs = Array.from(document.querySelectorAll('.payment-tab'));
const paymentTypeInput = document.getElementById('payment_type');
const billSection = document.getElementById('bill_payment_section');
const vendorSelect = document.getElementById('vendor_id');
const billRows = document.getElementById('bill_rows');
const paymentAmount = document.getElementById('payment_amount');
const summaryPaid = document.getElementById('summary_paid');
const summaryUsed = document.getElementById('summary_used');
const summaryRefunded = document.getElementById('summary_refunded');
const summaryExcess = document.getElementById('summary_excess');
const clearAllocations = document.getElementById('clear_allocations');
const paymentModeSelect = document.getElementById('payment_mode');
let lastPaymentMode = paymentModeSelect?.value || '';
const advanceFields = document.getElementById('advance_fields');
const reverseChargeToggle = document.getElementById('reverse_charge_toggle');
const taxGroupField = document.getElementById('tax_group_field');

function formatMoney(value) {
  const number = Number(value || 0);
  return `Rs.${number.toFixed(2)}`;
}

function updateTotals() {
  const amount = Number(paymentAmount?.value || 0);
  let used = 0;
  document.querySelectorAll('.payment-alloc-input').forEach((input) => {
    if (input.closest('tr')?.classList.contains('hidden')) {
      return;
    }
    const val = Number(input.value || 0);
    used += val;
  });
  const excess = Math.max(0, amount - used);
  summaryPaid.textContent = formatMoney(amount);
  summaryUsed.textContent = formatMoney(used);
  const refunded = Number(summaryRefunded?.dataset?.refund || 0);
  if (summaryRefunded) {
    summaryRefunded.textContent = formatMoney(refunded);
  }
  summaryExcess.textContent = formatMoney(excess);
}

function filterBills() {
  const vendorId = Number(vendorSelect?.value || 0);
  let visible = 0;
  billRows?.querySelectorAll('tr').forEach((row) => {
    if (row.querySelector('.empty')) {
      row.classList.add('hidden');
      return;
    }
    const rowVendor = Number(row.getAttribute('data-vendor-id') || 0);
    const show = vendorId === 0 || rowVendor === vendorId;
    row.classList.toggle('hidden', !show);
    if (show) {
      visible += 1;
    }
  });
  if (billRows && visible === 0) {
    if (!billRows.querySelector('.empty')) {
      const empty = document.createElement('tr');
      empty.innerHTML = '<td colspan="8" class="empty">There are no bills for this vendor.</td>';
      billRows.appendChild(empty);
    }
  } else {
    billRows?.querySelectorAll('.empty').forEach((row) => row.remove());
  }
  updateTotals();
}

tabs.forEach((tab) => {
  tab.addEventListener('click', () => {
    tabs.forEach((item) => item.classList.remove('active'));
    tab.classList.add('active');
    const mode = tab.getAttribute('data-payment-tab') || 'bill';
    paymentTypeInput.value = mode === 'advance' ? 'vendor_advance' : 'bill_payment';
    billSection?.classList.toggle('hidden', mode === 'advance');
    advanceFields?.classList.toggle('hidden', mode !== 'advance');
    updateTotals();
  });
});

vendorSelect?.addEventListener('change', filterBills);
paymentAmount?.addEventListener('input', updateTotals);
document.querySelectorAll('.payment-alloc-input').forEach((input) => input.addEventListener('input', updateTotals));
clearAllocations?.addEventListener('click', () => {
  document.querySelectorAll('.payment-alloc-input').forEach((input) => { input.value = ''; });
  updateTotals();
});

document.querySelectorAll('[data-action]').forEach((btn) => {
  btn.addEventListener('click', (event) => {
    const action = btn.getAttribute('data-action');
    if (action) {
      document.getElementById('payment_action').value = action;
    }
  });
});

// Modal handlers
document.querySelectorAll('[data-open-modal]').forEach((btn) => {
  btn.addEventListener('click', () => {
    const target = btn.getAttribute('data-open-modal');
    const modal = target ? document.getElementById(target) : null;
    modal?.classList.remove('hidden');
  });
});
document.querySelectorAll('[data-close-modal]').forEach((btn) => {
  btn.addEventListener('click', () => {
    const target = btn.getAttribute('data-close-modal');
    const modal = target ? document.getElementById(target) : null;
    modal?.classList.add('hidden');
  });
});
document.querySelectorAll('.modal').forEach((modal) => {
  modal.addEventListener('click', (event) => {
    if (event.target === modal) {
      modal.classList.add('hidden');
    }
  });
});

paymentModeSelect?.addEventListener('change', (event) => {
  const value = paymentModeSelect.value;
  if (value === '__configure__') {
    const modal = document.getElementById('payment_mode_modal');
    modal?.classList.remove('hidden');
    if (lastPaymentMode !== '') {
      paymentModeSelect.value = lastPaymentMode;
    }
  } else {
    lastPaymentMode = value;
  }
});

const toggleTaxGroup = () => {
  if (!taxGroupField) return;
  const show = !!reverseChargeToggle?.checked;
  taxGroupField.classList.toggle('hidden', !show);
};
reverseChargeToggle?.addEventListener('change', toggleTaxGroup);

filterBills();
updateTotals();
toggleTaxGroup();
</script>

<?php $this->endSection(); ?>


