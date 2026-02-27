<?php $this->extend('layouts/main'); ?>
<?php $this->section('content'); ?>

<?php
$isEdit = !empty($invoice);
$action = $isEdit ? site_url('sales/invoices/' . $invoice['id']) : site_url('sales/invoices');
$invNum = (string) old('invoice_number', $isEdit ? ($invoice['invoice_number'] ?? '') : ($invoiceNumber ?? ''));

$tdsTcsValue = (string) old('tds_tcs', $isEdit ? ($invoice['tds_tcs'] ?? 'tds') : 'tds');
if (! in_array($tdsTcsValue, ['tds', 'tcs'], true)) {
    $tdsTcsValue = 'tds';
}

$formItems = old('items');
if (! is_array($formItems)) {
    $formItems = $items ?? [];
}
$formItems = array_values(array_filter((array) $formItems, static fn($row) => is_array($row)));

$catalogItems = array_values(array_filter(array_map(static function ($row) {
    if (! is_array($row)) {
        return null;
    }
    $id = (int) ($row['id'] ?? 0);
    $name = trim((string) ($row['name'] ?? ''));
    if ($id <= 0 || $name === '') {
        return null;
    }
    return [
        'id' => $id,
        'name' => $name,
        'sku' => trim((string) ($row['sku'] ?? '')),
        'unit' => trim((string) ($row['unit'] ?? '')),
        'sales_rate' => (float) ($row['sales_rate'] ?? 0),
        'tax_rate' => (float) ($row['tax_rate'] ?? 0),
    ];
}, (array) ($inventoryItems ?? []))));
?>

<div class="inv-form-page">
  <div class="inv-form-header">
    <div>
      <a href="<?= site_url('sales/invoices') ?>" class="inv-back-link">
        <i class="fas fa-arrow-left me-1"></i> All Invoices
      </a>
      <h5 class="mt-1 mb-0"><?= $isEdit ? 'Edit Invoice' : 'New Invoice' ?></h5>
    </div>
  </div>

  <?php if (session()->getFlashdata('errors')): ?>
    <div class="mb-4 rounded-md bg-red-50 p-4">
      <ul class="list-disc pl-5 space-y-1 text-sm text-red-700">
        <?php foreach ((array) session()->getFlashdata('errors') as $err): ?>
          <li><?= esc($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="POST" action="<?= $action ?>" id="invoiceForm" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" id="formAction" value="draft">

    <div class="inv-form-card">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
        <div class="md:col-span-2">
          <label class="block text-sm font-medium text-gray-700">
            Customer Name <span class="text-red-600">*</span>
          </label>
          <div class="relative">
            <input
              type="text"
              name="customer_name"
              id="customer_name"
              list="customersList"
              class="w-full border border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500 px-3 py-2"
              placeholder="Select or add a customer"
              required
              value="<?= esc((string) old('customer_name', $isEdit ? ($invoice['customer_name'] ?? '') : '')) ?>"
              oninput="onCustomerInput(this)">
            <datalist id="customersList">
              <?php foreach ((array) ($customers ?? []) as $c): ?>
                <option data-id="<?= esc((string) ($c['id'] ?? '')) ?>" value="<?= esc((string) ($c['name'] ?? '')) ?>"></option>
              <?php endforeach; ?>
            </datalist>
            <input
              type="hidden"
              name="customer_id"
              id="customer_id"
              value="<?= esc((string) old('customer_id', $isEdit ? ($invoice['customer_id'] ?? '') : '')) ?>">
          </div>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Branch</label>
          <?php $branchValue = (string) old('branch', $isEdit ? ($invoice['branch'] ?? '') : 'Head Office'); ?>
          <select name="branch" id="branch_select" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2">
            <?php foreach ((array) ($branches ?? []) as $b): ?>
              <option value="<?= esc((string) $b) ?>" <?= $branchValue === (string) $b ? 'selected' : '' ?>>
                <?= esc((string) $b) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <p class="mt-1 text-xs text-gray-500">
            Source of Supply: <span id="source_of_supply_label">Uttar Pradesh</span>
          </p>
        </div>
      </div>

      <hr class="inv-divider">

      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">
            Invoice# <span class="text-red-600">*</span>
          </label>
          <input
            type="text"
            name="invoice_number"
            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
            required
            value="<?= esc($invNum) ?>">
        </div>
        <div class="md:col-span-2">
          <label class="block text-sm font-medium text-gray-700">Order Number</label>
          <input
            type="text"
            name="order_number"
            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
            value="<?= esc((string) old('order_number', $isEdit ? ($invoice['order_number'] ?? '') : '')) ?>">
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">
            Invoice Date <span class="text-red-600">*</span>
          </label>
          <input
            type="date"
            name="invoice_date"
            id="invoice_date"
            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
            required
            value="<?= esc((string) old('invoice_date', $isEdit ? ($invoice['invoice_date'] ?? date('Y-m-d')) : date('Y-m-d'))) ?>">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Terms</label>
          <?php $paymentTermValue = (string) old('payment_terms', $isEdit ? ($invoice['payment_terms'] ?? '') : 'Net 45'); ?>
          <select name="payment_terms" id="payment_terms" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2">
            <?php foreach ((array) ($paymentTerms ?? []) as $pt): ?>
              <option value="<?= esc((string) $pt) ?>" <?= $paymentTermValue === (string) $pt ? 'selected' : '' ?>>
                <?= esc((string) $pt) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Due Date</label>
          <input
            type="date"
            name="due_date"
            id="due_date"
            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
            value="<?= esc((string) old('due_date', $isEdit ? ($invoice['due_date'] ?? '') : '')) ?>">
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-3">
        <div>
          <label class="block text-sm font-medium text-gray-700">Salesperson</label>
          <?php $salespersonIdValue = (string) old('salesperson_id', $isEdit ? ($invoice['salesperson_id'] ?? '') : ''); ?>
          <select
            name="salesperson_id"
            id="salesperson_id"
            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
            onchange="fillSalespersonName(this)">
            <option value="">Select or Add Salesperson</option>
            <?php foreach ((array) ($salespersons ?? []) as $sp): ?>
              <option
                value="<?= esc((string) ($sp['id'] ?? '')) ?>"
                data-name="<?= esc((string) ($sp['name'] ?? '')) ?>"
                <?= $salespersonIdValue === (string) ($sp['id'] ?? '') ? 'selected' : '' ?>>
                <?= esc((string) ($sp['name'] ?? '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <input
            type="hidden"
            name="salesperson_name"
            id="salesperson_name"
            value="<?= esc((string) old('salesperson_name', $isEdit ? ($invoice['salesperson_name'] ?? '') : '')) ?>">
        </div>
      </div>

      <div class="grid grid-cols-1 gap-4 mb-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 flex items-center gap-1">
            Subject
            <i class="fas fa-info-circle text-gray-400 text-xs" title="Let your customer know what this invoice is for"></i>
          </label>
          <input
            type="text"
            name="subject"
            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
            placeholder="Let your customer know what this invoice is for"
            value="<?= esc((string) old('subject', $isEdit ? ($invoice['subject'] ?? '') : '')) ?>">
        </div>
      </div>

      <div id="item_client_error" class="hidden mb-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700"></div>

      <div class="inv-item-section mt-4">
        <div class="inv-item-section-header">
          <span class="fw-semibold">Item Table</span>
          <div class="inv-item-actions">
            <button type="button" id="scan_item_btn" class="inv-table-action-btn">
              <i class="fas fa-qrcode"></i> Scan Item
            </button>
            <div class="relative" id="bulk_actions_wrap">
              <button type="button" id="bulk_actions_btn" class="inv-table-action-btn">
                <i class="fas fa-layer-group"></i> Bulk Actions
              </button>
              <div id="bulk_actions_menu" class="hidden inv-bulk-menu">
                <button type="button" data-bulk-action="update-lines" class="inv-bulk-menu-item">Bulk Update Line Items</button>
                <button type="button" id="bulk_toggle_additional_info" data-bulk-action="toggle-extra-info" class="inv-bulk-menu-item">Show All Additional Information</button>
                <button type="button" data-bulk-action="insert-items-bulk" class="inv-bulk-menu-item">Insert Items in Bulk</button>
              </div>
            </div>
          </div>
        </div>

        <div id="line_action_strip" class="inv-line-action-strip hidden">
          <button type="button" id="line_update_reporting_tags_btn" class="inv-line-strip-btn">Update Reporting Tags</button>
          <button type="button" id="line_update_account_btn" class="inv-line-strip-btn">Update Account</button>
          <button type="button" id="line_action_strip_close" class="inv-line-strip-close">&times;</button>
        </div>

        <table class="table inv-item-table" id="itemTable">
          <thead>
            <tr>
              <th style="width:45px">
                <input type="checkbox" id="select_all_rows" aria-label="Select all line items">
              </th>
              <th style="width:36%">ITEM DETAILS</th>
              <th style="width:13%">QUANTITY</th>
              <th style="width:14%">RATE (Rs)</th>
              <th style="width:18%">TAX</th>
              <th style="width:14%" class="text-end">AMOUNT (Rs)</th>
              <th style="width:40px;"></th>
            </tr>
          </thead>
          <tbody id="itemBody"></tbody>
        </table>

        <div class="inv-row-meta-strip">
          <button type="button" class="inv-meta-pill">
            <i class="fas fa-briefcase"></i> Select an account <i class="fas fa-caret-down"></i>
          </button>
          <button type="button" class="inv-meta-pill">
            <i class="fas fa-tag"></i> Reporting Tags <i class="fas fa-caret-down"></i>
          </button>
        </div>

        <div class="inv-item-footer-actions">
          <button type="button" class="inv-footer-btn" id="add_row_btn">
            <i class="fas fa-plus"></i> Add New Row
          </button>
          <button type="button" class="inv-footer-btn" id="bulk_add_btn">
            <i class="fas fa-list-ul"></i> Add Items in Bulk
          </button>
        </div>
      </div>

      <div class="flex justify-end mt-4">
        <div class="w-full md:w-1/2">
          <table class="inv-totals-table">
            <tr>
              <td class="inv-tot-label">Sub Total</td>
              <td class="inv-tot-value" id="displaySubTotal">0.00</td>
            </tr>
            <tr>
              <td class="inv-tot-label">Discount</td>
              <td class="inv-tot-value">
                <div class="flex items-center gap-1 justify-end">
                  <input
                    type="number"
                    name="discount_value"
                    id="discount_value"
                    class="border border-gray-300 rounded px-2 py-1 text-sm"
                    style="width:80px;"
                    min="0"
                    step="0.01"
                    value="<?= esc((string) old('discount_value', $isEdit ? ($invoice['discount_value'] ?? '0') : '0')) ?>">
                  <select
                    name="discount_type"
                    id="discount_type"
                    class="border border-gray-300 rounded px-2 py-1 text-sm"
                    style="width:64px;">
                    <?php $discountType = (string) old('discount_type', $isEdit ? ($invoice['discount_type'] ?? 'percentage') : 'percentage'); ?>
                    <option value="percentage" <?= $discountType === 'percentage' ? 'selected' : '' ?>>%</option>
                    <option value="amount" <?= $discountType === 'amount' ? 'selected' : '' ?>>Rs</option>
                  </select>
                  <span id="displayDiscount" class="ml-1">- 0.00</span>
                </div>
              </td>
            </tr>
            <tr>
              <td class="inv-tot-label">
                <div class="flex gap-3">
                  <label class="flex items-center gap-1 text-sm">
                    <input type="radio" name="tds_tcs" value="tds" <?= $tdsTcsValue === 'tds' ? 'checked' : '' ?>> TDS
                  </label>
                  <label class="flex items-center gap-1 text-sm">
                    <input type="radio" name="tds_tcs" value="tcs" <?= $tdsTcsValue === 'tcs' ? 'checked' : '' ?>> TCS
                  </label>
                </div>
              </td>
              <td class="inv-tot-value">
                <div class="flex items-center gap-1 justify-end">
                  <?php $tdsLabel = (string) old('tds_tcs_label', $isEdit ? ($invoice['tds_tcs_label'] ?? '') : ''); ?>
                  <select name="tds_tcs_label" id="tds_tcs_label" class="border border-gray-300 rounded px-2 py-1 text-sm" style="width:150px;">
                    <option value="">Select a Tax</option>
                    <?php foreach ((array) ($taxes ?? []) as $t): ?>
                      <option
                        value="<?= esc((string) ($t['name'] ?? '')) ?>"
                        data-rate="<?= esc((string) ($t['rate'] ?? '0')) ?>"
                        <?= $tdsLabel === (string) ($t['name'] ?? '') ? 'selected' : '' ?>>
                        <?= esc((string) ($t['name'] ?? '')) ?> (<?= esc((string) ($t['rate'] ?? '0')) ?>%)
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <input
                    type="hidden"
                    name="tds_tcs_amount"
                    id="tds_tcs_amount"
                    value="<?= esc((string) old('tds_tcs_amount', $isEdit ? ($invoice['tds_tcs_amount'] ?? '0') : '0')) ?>">
                  <span id="displayTdsTcs" class="ml-1">- 0.00</span>
                </div>
              </td>
            </tr>
            <tr>
              <td class="inv-tot-label">
                <input
                  type="text"
                  name="adjustment_label"
                  class="border border-gray-300 rounded px-2 py-1 text-sm"
                  placeholder="Adjustment"
                  style="width:120px;"
                  value="<?= esc((string) old('adjustment_label', $isEdit ? ($invoice['adjustment_label'] ?? '') : '')) ?>">
              </td>
              <td class="inv-tot-value">
                <div class="flex items-center gap-1 justify-end">
                  <input
                    type="number"
                    name="adjustment_amount"
                    id="adjustment_amount"
                    class="border border-gray-300 rounded px-2 py-1 text-sm"
                    style="width:100px;"
                    step="0.01"
                    value="<?= esc((string) old('adjustment_amount', $isEdit ? ($invoice['adjustment_amount'] ?? '0') : '0')) ?>">
                  <i class="fas fa-info-circle text-gray-400"></i>
                </div>
              </td>
            </tr>
            <tr class="inv-total-row">
              <td class="inv-tot-label fw-bold">Total (Rs)</td>
              <td class="inv-tot-value fw-bold" id="displayTotal">0.00</td>
            </tr>
          </table>
          <input type="hidden" name="total_amount" id="total_amount" value="<?= esc((string) old('total_amount', '0')) ?>">
          <input type="hidden" name="sub_total" id="sub_total" value="<?= esc((string) old('sub_total', '0')) ?>">
        </div>
      </div>

      <div class="grid grid-cols-1 gap-4 mt-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">Customer Notes</label>
          <textarea
            name="customer_notes"
            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
            rows="3"
            placeholder="Please ensure payment is made within 30 days."><?= esc((string) old('customer_notes', $isEdit ? ($invoice['customer_notes'] ?? '') : '')) ?></textarea>
          <p class="text-xs text-gray-500 mt-1">Will be displayed on the invoice</p>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">Terms &amp; Conditions</label>
          <textarea
            name="terms_conditions"
            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
            rows="4"
            placeholder="Enter terms & conditions"><?= esc((string) old('terms_conditions', $isEdit ? ($invoice['terms_conditions'] ?? '') : '')) ?></textarea>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Attach File(s) to Invoice</label>
          <input type="file" name="invoice_attachments[]" id="invoice_attachments" class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 text-sm" multiple>
          <p class="text-xs text-gray-500 mt-1">You can upload a maximum of 10 files, 10MB each.</p>
        </div>
      </div>

      <div class="mt-5 pt-3 border-t border-gray-200">
        <p class="text-sm text-gray-700">Want to get paid faster? <strong>VISA</strong></p>
        <p class="text-xs text-gray-500 mt-1">Configure payment gateways and receive payments online. <a href="#" class="text-blue-600 hover:underline">Set up Payment Gateway</a></p>
      </div>

      <div class="mt-6 border-t border-gray-200 pt-3">
        <p class="text-xs text-gray-500">Additional Fields: Start adding custom fields for your invoices by going to <strong>Settings &gt;&gt; Sales &gt;&gt; Invoices</strong>.</p>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-2 mt-6">
      <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700" onclick="setAction('draft')">
        Save as Draft
      </button>
      <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700" onclick="setAction('send')">
        Save and Send
      </button>
      <a href="<?= site_url('sales/invoices') ?>" class="text-gray-500 hover:text-gray-700 ml-4">Cancel</a>

      <div class="ml-auto flex items-center gap-6">
        <?php if ($isEdit): ?>
          <button type="button" class="text-gray-500 hover:text-gray-700 flex items-center gap-1">
            <i class="fas fa-sync-alt"></i> Make Recurring
          </button>
        <?php endif; ?>
        <div class="text-xs text-gray-500 text-right leading-5">
          <div>Total Amount: Rs <span id="footer_total_amount">0.00</span></div>
          <div>Total Quantity: <span id="footer_total_quantity">0.00</span></div>
        </div>
      </div>
    </div>
  </form>
</div>

<div id="bulk_items_modal" class="hidden inv-modal-wrap">
  <div class="inv-modal-overlay" data-bulk-modal-close="1"></div>
  <div class="inv-modal-card" style="max-width: 980px; height: 78vh;">
    <div class="inv-modal-header">
      <h3 class="text-xl font-medium text-gray-900">Add Items in Bulk</h3>
      <button type="button" id="bulk_modal_close_btn" class="inv-modal-close-btn">&times;</button>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 h-[calc(100%-7rem)]">
      <div class="border-r border-gray-200 p-3">
        <input type="text" id="bulk_item_search_input" placeholder="Type to search or scan the item code" class="h-10 px-3 text-sm rounded-md border border-gray-300 w-full mb-3">
        <div id="bulk_items_available_list" class="overflow-auto space-y-1 h-[calc(100%-3.4rem)]"></div>
      </div>
      <div class="p-3 flex flex-col">
        <div class="flex items-center justify-between mb-3">
          <div class="text-lg font-medium text-gray-800">
            Selected Items
            <span id="bulk_selected_count" class="ml-2 inline-flex items-center justify-center min-w-8 h-7 px-2 rounded-full border border-gray-300 text-sm">0</span>
          </div>
          <div id="bulk_selected_total_qty" class="text-sm text-gray-600">Total Quantity: 0</div>
        </div>
        <div id="bulk_items_selected_list" class="flex-1 overflow-auto"></div>
      </div>
    </div>
    <div class="inv-modal-footer">
      <button type="button" id="bulk_modal_add_items_btn" class="inv-primary-btn">Add Items</button>
      <button type="button" id="bulk_modal_cancel_btn" class="inv-secondary-btn">Cancel</button>
    </div>
  </div>
</div>

<div id="bulk_update_modal" class="hidden inv-modal-wrap">
  <div class="inv-modal-overlay" data-bulk-update-close="1"></div>
  <div class="inv-modal-card" style="max-width: 640px;">
    <div class="inv-modal-header">
      <h3 class="text-lg font-medium text-gray-900">Bulk Update Line Items</h3>
      <button type="button" id="bulk_update_modal_close_btn" class="inv-modal-close-btn">&times;</button>
    </div>
    <div class="p-5 space-y-5">
      <p class="text-sm text-gray-700">Select an account for the selected line items.</p>
      <div class="max-w-sm">
        <label for="bulk_update_account_select" class="block text-sm text-gray-700 mb-2">Choose Account</label>
        <select id="bulk_update_account_select" class="w-full h-10 rounded-md border border-gray-300 px-3 text-sm text-gray-700">
          <option value="">Select an account</option>
          <option value="Sales">Sales</option>
          <option value="Sales - Retail">Sales - Retail</option>
          <option value="Service Income">Service Income</option>
          <option value="Other Income">Other Income</option>
        </select>
      </div>
    </div>
    <div class="inv-modal-footer">
      <button type="button" id="bulk_update_apply_btn" class="inv-success-btn">Update</button>
      <button type="button" id="bulk_update_cancel_btn" class="inv-secondary-btn">Cancel</button>
    </div>
  </div>
</div>

<div id="bulk_reporting_tags_modal" class="hidden inv-modal-wrap">
  <div class="inv-modal-overlay" data-bulk-reporting-close="1"></div>
  <div class="inv-modal-card" style="max-width: 640px;">
    <div class="inv-modal-header">
      <h3 class="text-lg font-medium text-gray-900">Bulk Update Line Items</h3>
      <button type="button" id="bulk_reporting_close_btn" class="inv-modal-close-btn">&times;</button>
    </div>
    <div class="p-5">
      <p class="text-sm text-gray-600">
        There are no active reporting tags or you haven't created a reporting tag yet.
        You can create/edit reporting tags under settings.
      </p>
    </div>
    <div class="inv-modal-footer">
      <button type="button" id="bulk_reporting_update_btn" class="inv-success-btn">Update</button>
      <button type="button" id="bulk_reporting_cancel_btn" class="inv-secondary-btn">Cancel</button>
    </div>
  </div>
</div>

<style>
.inv-form-page { padding: 20px 28px; max-width: 1100px; }
.inv-back-link { color: #6b7280; font-size: 13px; text-decoration: none; }
.inv-back-link:hover { color: #374151; }
.inv-form-header { margin-bottom: 20px; }
.inv-form-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 28px 32px; }
.inv-divider { border-color: #f3f4f6; margin: 20px 0; }

.inv-item-section { border: 1px solid #e5e7eb; border-radius: 8px; overflow: visible; }
.inv-item-section-header {
  background: #f9fafb;
  padding: 10px 16px;
  border-bottom: 1px solid #e5e7eb;
  font-size: 13px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}
.inv-item-actions { display: flex; align-items: center; gap: 10px; }
.inv-table-action-btn {
  border: none;
  background: transparent;
  color: #2563eb;
  font-size: 12px;
  display: inline-flex;
  gap: 6px;
  align-items: center;
  cursor: pointer;
}
.inv-table-action-btn:hover { color: #1d4ed8; }
.inv-bulk-menu {
  position: absolute;
  right: 0;
  top: calc(100% + 6px);
  width: 230px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.12);
  padding: 6px 0;
  z-index: 40;
}
.inv-bulk-menu-item {
  width: 100%;
  border: none;
  background: transparent;
  text-align: left;
  padding: 8px 12px;
  font-size: 12px;
  color: #374151;
  cursor: pointer;
}
.inv-bulk-menu-item:hover { background: #f9fafb; }

.inv-line-action-strip {
  background: #e8eff8;
  border-bottom: 1px solid #dbe2eb;
  padding: 8px 12px;
  display: flex;
  align-items: center;
  gap: 8px;
}
.inv-line-action-strip.hidden { display: none !important; }
.inv-line-strip-btn {
  border: 1px solid #22c55e;
  background: #22c55e;
  color: #fff;
  border-radius: 4px;
  font-size: 12px;
  line-height: 1;
  padding: 7px 10px;
}
.inv-line-strip-btn:hover { background: #16a34a; border-color: #16a34a; }
.inv-line-strip-close {
  margin-left: auto;
  border: none;
  background: transparent;
  color: #3b82f6;
  width: 24px;
  height: 24px;
  border-radius: 4px;
  font-size: 20px;
  line-height: 1;
}
.inv-line-strip-close:hover { background: rgba(255, 255, 255, .5); }

.inv-item-table { margin: 0; font-size: 13px; }
.inv-item-table thead th {
  background: #f3f4f6;
  font-size: 11px;
  color: #6b7280;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: .4px;
  padding: 8px 12px;
  border: none;
}
.inv-item-table tbody td { padding: 8px 8px; vertical-align: top; border-bottom: 1px solid #f3f4f6; }
.inv-item-table .item-suggestions {
  position: absolute;
  left: 0;
  right: 0;
  top: calc(100% + 2px);
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  max-height: 220px;
  overflow-y: auto;
  z-index: 35;
}
.inv-item-table .item-suggestion-option {
  width: 100%;
  border: none;
  background: transparent;
  text-align: left;
  padding: 8px 10px;
  font-size: 12px;
  color: #374151;
}
.inv-item-table .item-suggestion-option:hover { background: #eff6ff; }
.item-delete-btn { border: none; background: none; color: #ef4444; cursor: pointer; font-size: 15px; }
.item-description.hidden { display: none; }

.row-more-wrap { position: relative; display: inline-flex; align-items: center; gap: 4px; }
.row-more-btn {
  border: none;
  background: transparent;
  color: #6b7280;
  width: 22px;
  height: 22px;
  border-radius: 4px;
  line-height: 1;
  font-size: 18px;
}
.row-more-btn:hover { background: #f3f4f6; }
.row-more-menu {
  position: absolute;
  right: 100%;
  top: -2px;
  margin-right: 6px;
  width: 170px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  box-shadow: 0 12px 24px rgba(15, 23, 42, 0.15);
  z-index: 45;
  padding: 4px 0;
}
.row-more-menu-item {
  border: none;
  background: transparent;
  width: 100%;
  text-align: left;
  padding: 7px 10px;
  font-size: 12px;
  color: #374151;
}
.row-more-menu-item:hover { background: #f9fafb; }

.inv-row-meta-strip {
  border-top: 1px solid #e5e7eb;
  padding: 8px 10px;
  display: flex;
  align-items: center;
  gap: 8px;
}
.inv-meta-pill {
  border: none;
  background: transparent;
  color: #6b7280;
  font-size: 12px;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.inv-item-footer-actions {
  border-top: 1px solid #e5e7eb;
  padding: 10px 12px;
  display: flex;
  gap: 8px;
  align-items: center;
}
.inv-footer-btn {
  border: 1px solid #bfdbfe;
  background: #eff6ff;
  color: #1d4ed8;
  border-radius: 6px;
  padding: 5px 10px;
  font-size: 12px;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.inv-footer-btn:hover { background: #dbeafe; }

.inv-totals-table { width: 100%; font-size: 13px; }
.inv-totals-table td { padding: 7px 4px; }
.inv-tot-label { color: #6b7280; width: 50%; }
.inv-tot-value { text-align: right; }
.inv-total-row td { border-top: 2px solid #e5e7eb; font-size: 15px; padding-top: 10px; }

.inv-modal-wrap { position: fixed; inset: 0; z-index: 60; }
.inv-modal-overlay { position: absolute; inset: 0; background: rgba(15, 23, 42, .34); }
.inv-modal-card {
  position: absolute;
  left: 50%;
  top: 50%;
  transform: translate(-50%, -50%);
  width: 95vw;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  box-shadow: 0 18px 44px rgba(15, 23, 42, .2);
  overflow: hidden;
}
.inv-modal-header {
  height: 56px;
  padding: 0 16px;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.inv-modal-close-btn {
  border: none;
  background: transparent;
  width: 32px;
  height: 32px;
  border-radius: 6px;
  color: #6b7280;
  font-size: 24px;
  line-height: 1;
}
.inv-modal-close-btn:hover { background: #f3f4f6; color: #ef4444; }
.inv-modal-footer {
  height: 56px;
  padding: 0 12px;
  border-top: 1px solid #e5e7eb;
  display: flex;
  align-items: center;
  gap: 8px;
}
.inv-primary-btn {
  border: 1px solid #2563eb;
  background: #2563eb;
  color: #fff;
  border-radius: 6px;
  padding: 7px 14px;
  font-size: 13px;
}
.inv-primary-btn:hover { background: #1d4ed8; }
.inv-success-btn {
  border: 1px solid #22c55e;
  background: #22c55e;
  color: #fff;
  border-radius: 6px;
  padding: 7px 14px;
  font-size: 13px;
}
.inv-success-btn:hover { background: #16a34a; border-color: #16a34a; }
.inv-secondary-btn {
  border: 1px solid #d1d5db;
  background: #fff;
  color: #374151;
  border-radius: 6px;
  padding: 7px 14px;
  font-size: 13px;
}
.inv-secondary-btn:hover { background: #f9fafb; }
</style>

<script>
const TAXES = <?= json_encode(array_values((array) ($taxes ?? [])), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const EXISTING_ITEMS = <?= json_encode($formItems, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const CATALOG_ITEMS = <?= json_encode($catalogItems, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

let rowIndex = 0;
let showAllAdditionalInfo = false;
const bulkSelectedItems = new Map();

const catalogById = new Map();
const catalogBySku = new Map();
const catalogByName = new Map();
CATALOG_ITEMS.forEach((item) => {
  const id = String(item.id || '').trim();
  if (id !== '') {
    catalogById.set(id, item);
  }
  const skuKey = normalize(item.sku || '');
  if (skuKey !== '') {
    catalogBySku.set(skuKey, item);
  }
  const nameKey = normalize(item.name || '');
  if (nameKey !== '') {
    catalogByName.set(nameKey, item);
  }
});

function escHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

function normalize(value) {
  return String(value ?? '').trim().toLowerCase();
}

function toNum(value, fallback = 0) {
  const parsed = Number.parseFloat(String(value ?? '').trim());
  return Number.isFinite(parsed) ? parsed : fallback;
}

function toMoney(value) {
  return toNum(value, 0).toFixed(2);
}

function taxOptionsHtml(selectedTaxId = '') {
  let html = '<option value="">Select a Tax</option>';
  TAXES.forEach((tax) => {
    const id = String(tax.id ?? '');
    const selected = id !== '' && id === String(selectedTaxId) ? 'selected' : '';
    html += `<option value="${escHtml(id)}" data-name="${escHtml(tax.name || '')}" data-rate="${escHtml(tax.rate || '0')}" ${selected}>${escHtml(tax.name || '')} (${escHtml(tax.rate || '0')}%)</option>`;
  });
  return html;
}

function findTaxByRate(rate) {
  const target = toNum(rate, 0).toFixed(2);
  return TAXES.find((tax) => toNum(tax.rate, 0).toFixed(2) === target) || null;
}

function rowTemplate(index) {
  return `
    <tr class="item-row" data-row-index="${index}">
      <td class="text-center align-top">
        <input type="checkbox" class="item-select-row" aria-label="Select row">
      </td>
      <td class="align-top">
        <div class="relative">
          <input type="text" name="items[${index}][item_name]" class="border border-gray-300 rounded px-2 py-1 text-sm item-name-input w-full" placeholder="Type or click to select an item." autocomplete="off">
          <input type="hidden" name="items[${index}][item_id]" class="item-id-input" value="">
          <input type="hidden" name="items[${index}][unit]" class="item-unit-input" value="">
          <input type="hidden" name="items[${index}][account]" class="item-account-input" value="">
          <div class="item-suggestions hidden"></div>
        </div>
        <textarea name="items[${index}][description]" rows="2" class="item-description mt-2 w-full border border-gray-300 rounded px-2 py-1 text-sm hidden" placeholder="Add item description (optional)"></textarea>
      </td>
      <td>
        <input type="number" name="items[${index}][quantity]" class="border border-gray-300 rounded px-2 py-1 text-sm item-qty w-full text-right" min="0" step="0.01" value="1.00">
      </td>
      <td>
        <input type="number" name="items[${index}][rate]" class="border border-gray-300 rounded px-2 py-1 text-sm item-rate w-full text-right" min="0" step="0.01" value="0.00">
      </td>
      <td>
        <select name="items[${index}][tax_id]" class="border border-gray-300 rounded px-2 py-1 text-sm item-tax w-full">
          ${taxOptionsHtml()}
        </select>
        <input type="hidden" name="items[${index}][tax_name]" class="item-tax-name" value="">
        <input type="hidden" name="items[${index}][tax_percent]" class="item-tax-percent" value="0">
      </td>
      <td class="text-end">
        <span class="item-amount fw-semibold">0.00</span>
      </td>
      <td class="text-center">
        <div class="row-more-wrap">
          <button type="button" class="row-more-btn" title="More actions">&bull;&bull;&bull;</button>
          <div class="row-more-menu hidden">
            <button type="button" class="row-more-menu-item" data-row-action="toggle-extra-info">Hide Additional Information</button>
            <button type="button" class="row-more-menu-item" data-row-action="clone">Clone</button>
            <button type="button" class="row-more-menu-item" data-row-action="insert-below">Insert New Row</button>
            <button type="button" class="row-more-menu-item" data-row-action="insert-bulk">Insert Items in Bulk</button>
            <button type="button" class="row-more-menu-item" data-row-action="insert-header">Insert New Header</button>
          </div>
          <button type="button" class="item-delete-btn" title="Remove">
            <i class="fas fa-times"></i>
          </button>
        </div>
      </td>
    </tr>
  `;
}

function syncRowTaxMeta(rowEl) {
  const taxSelect = rowEl.querySelector('.item-tax');
  const selected = taxSelect?.selectedOptions?.[0];
  rowEl.querySelector('.item-tax-name').value = selected?.dataset?.name || '';
  rowEl.querySelector('.item-tax-percent').value = selected?.dataset?.rate || '0';
}

function updateDescriptionVisibility(rowEl) {
  const textarea = rowEl.querySelector('.item-description');
  if (!textarea) {
    return;
  }
  const hasText = normalize(textarea.value) !== '';
  const forcedVisible = String(rowEl.dataset.extraInfo || '0') === '1';
  textarea.classList.toggle('hidden', !(showAllAdditionalInfo || hasText || forcedVisible));
}

function rowDataFromElement(rowEl) {
  return {
    item_id: rowEl.querySelector('.item-id-input')?.value || '',
    item_name: rowEl.querySelector('.item-name-input')?.value || '',
    unit: rowEl.querySelector('.item-unit-input')?.value || '',
    account: rowEl.querySelector('.item-account-input')?.value || '',
    description: rowEl.querySelector('.item-description')?.value || '',
    quantity: rowEl.querySelector('.item-qty')?.value || '1',
    rate: rowEl.querySelector('.item-rate')?.value || '0',
    tax_id: rowEl.querySelector('.item-tax')?.value || '',
    tax_percent: rowEl.querySelector('.item-tax-percent')?.value || '0',
  };
}

function recalcRow(rowEl) {
  syncRowTaxMeta(rowEl);
  const qty = toNum(rowEl.querySelector('.item-qty')?.value, 0);
  const rate = toNum(rowEl.querySelector('.item-rate')?.value, 0);
  const amount = qty * rate;
  rowEl.querySelector('.item-amount').textContent = amount.toFixed(2);
  recalcTotals();
}

function recalcTotals() {
  let subTotal = 0;
  let totalQuantity = 0;
  document.querySelectorAll('#itemBody .item-row').forEach((rowEl) => {
    const qty = toNum(rowEl.querySelector('.item-qty')?.value, 0);
    const rate = toNum(rowEl.querySelector('.item-rate')?.value, 0);
    const amount = qty * rate;
    subTotal += amount;
    totalQuantity += qty;
    rowEl.querySelector('.item-amount').textContent = amount.toFixed(2);
    syncRowTaxMeta(rowEl);
  });

  const discountValue = toNum(document.getElementById('discount_value')?.value, 0);
  const discountType = String(document.getElementById('discount_type')?.value || 'percentage');
  const discountAmount = discountType === 'percentage'
    ? (subTotal * discountValue / 100)
    : discountValue;

  const tdsLabel = document.getElementById('tds_tcs_label');
  const tdsRate = toNum(tdsLabel?.selectedOptions?.[0]?.dataset?.rate, 0);
  const tdsAmount = subTotal * tdsRate / 100;
  document.getElementById('tds_tcs_amount').value = tdsAmount.toFixed(2);

  const adjustment = toNum(document.getElementById('adjustment_amount')?.value, 0);
  const total = subTotal - discountAmount - tdsAmount + adjustment;

  document.getElementById('displaySubTotal').textContent = subTotal.toFixed(2);
  document.getElementById('displayDiscount').textContent = '- ' + discountAmount.toFixed(2);
  document.getElementById('displayTdsTcs').textContent = '- ' + tdsAmount.toFixed(2);
  document.getElementById('displayTotal').textContent = total.toFixed(2);
  document.getElementById('sub_total').value = subTotal.toFixed(2);
  document.getElementById('total_amount').value = total.toFixed(2);
  const footerTotalAmount = document.getElementById('footer_total_amount');
  const footerTotalQuantity = document.getElementById('footer_total_quantity');
  if (footerTotalAmount) {
    footerTotalAmount.textContent = total.toFixed(2);
  }
  if (footerTotalQuantity) {
    footerTotalQuantity.textContent = totalQuantity.toFixed(2);
  }
}

function closeAllSuggestionMenus() {
  document.querySelectorAll('.item-suggestions').forEach((menu) => menu.classList.add('hidden'));
}

function closeAllRowMoreMenus() {
  document.querySelectorAll('.row-more-menu').forEach((menu) => menu.classList.add('hidden'));
}

function renderSuggestionMenu(rowEl, queryText = '') {
  const menu = rowEl.querySelector('.item-suggestions');
  if (!menu) {
    return;
  }
  const query = normalize(queryText);
  const filtered = CATALOG_ITEMS.filter((item) => {
    if (query === '') {
      return true;
    }
    return normalize(item.name).includes(query) || normalize(item.sku).includes(query);
  }).slice(0, 40);

  if (filtered.length === 0) {
    menu.innerHTML = '<div class="px-2 py-2 text-xs text-gray-500">No items found.</div>';
    menu.classList.remove('hidden');
    return;
  }

  menu.innerHTML = filtered.map((item) => {
    return `
      <button type="button" class="item-suggestion-option" data-item-id="${escHtml(item.id)}">
        <div class="font-medium">${escHtml(item.name)}</div>
        <div class="text-[11px] text-gray-500">${escHtml(item.sku ? ('SKU: ' + item.sku) : '')}</div>
      </button>
    `;
  }).join('');
  menu.classList.remove('hidden');
}

function setRowItemFromCatalog(rowEl, item, keepRate = false) {
  if (!item) {
    return;
  }
  const itemIdInput = rowEl.querySelector('.item-id-input');
  const itemNameInput = rowEl.querySelector('.item-name-input');
  const unitInput = rowEl.querySelector('.item-unit-input');
  const rateInput = rowEl.querySelector('.item-rate');
  itemIdInput.value = String(item.id);
  itemNameInput.value = String(item.name || '');
  unitInput.value = String(item.unit || '');
  if (!keepRate) {
    rateInput.value = toMoney(item.sales_rate || 0);
  }
  const suggestedTax = findTaxByRate(item.tax_rate || 0);
  if (suggestedTax) {
    rowEl.querySelector('.item-tax').value = String(suggestedTax.id || '');
  }
  updateDescriptionVisibility(rowEl);
  recalcRow(rowEl);
}

function addItemRow(data = {}) {
  const idx = rowIndex++;
  const tbody = document.getElementById('itemBody');
  const wrapper = document.createElement('tbody');
  wrapper.innerHTML = rowTemplate(idx);
  const rowEl = wrapper.firstElementChild;
  tbody.appendChild(rowEl);

  const itemNameInput = rowEl.querySelector('.item-name-input');
  const itemIdInput = rowEl.querySelector('.item-id-input');
  const unitInput = rowEl.querySelector('.item-unit-input');
  const accountInput = rowEl.querySelector('.item-account-input');
  const qtyInput = rowEl.querySelector('.item-qty');
  const rateInput = rowEl.querySelector('.item-rate');
  const taxSelect = rowEl.querySelector('.item-tax');
  const descInput = rowEl.querySelector('.item-description');

  const initialItemId = String(data.item_id ?? '').trim();
  const initialItemName = String(data.item_name ?? '').trim();
  const initialCatalogItem = initialItemId !== '' ? catalogById.get(initialItemId) : null;

  itemIdInput.value = initialItemId;
  itemNameInput.value = initialItemName !== '' ? initialItemName : String(initialCatalogItem?.name || '');
  unitInput.value = String(data.unit ?? initialCatalogItem?.unit ?? '').trim();
  accountInput.value = String(data.account ?? '').trim();
  qtyInput.value = toMoney(data.quantity ?? 1);
  rateInput.value = toMoney(data.rate ?? initialCatalogItem?.sales_rate ?? 0);
  descInput.value = String(data.description ?? '').trim();
  rowEl.dataset.extraInfo = normalize(descInput.value) !== '' ? '1' : '0';

  let preselectedTaxId = String(data.tax_id ?? '').trim();
  if (preselectedTaxId === '') {
    const taxFromRate = findTaxByRate(data.tax_percent ?? initialCatalogItem?.tax_rate ?? 0);
    preselectedTaxId = taxFromRate ? String(taxFromRate.id) : '';
  }
  taxSelect.innerHTML = taxOptionsHtml(preselectedTaxId);

  if (initialCatalogItem && initialItemId !== '') {
    setRowItemFromCatalog(rowEl, initialCatalogItem, String(data.rate ?? '').trim() !== '');
  } else {
    recalcRow(rowEl);
  }

  itemNameInput.addEventListener('focus', function () {
    closeAllSuggestionMenus();
    renderSuggestionMenu(rowEl, itemNameInput.value);
  });

  itemNameInput.addEventListener('input', function () {
    itemIdInput.value = '';
    unitInput.value = '';
    renderSuggestionMenu(rowEl, itemNameInput.value);
  });

  itemNameInput.addEventListener('blur', function () {
    window.setTimeout(() => {
      rowEl.querySelector('.item-suggestions')?.classList.add('hidden');
    }, 120);
  });

  rowEl.querySelector('.item-suggestions').addEventListener('click', function (event) {
    const option = event.target.closest('button[data-item-id]');
    if (!option) {
      return;
    }
    const item = catalogById.get(String(option.getAttribute('data-item-id') || ''));
    if (!item) {
      return;
    }
    setRowItemFromCatalog(rowEl, item);
    rowEl.querySelector('.item-suggestions')?.classList.add('hidden');
  });

  qtyInput.addEventListener('input', () => recalcRow(rowEl));
  rateInput.addEventListener('input', () => recalcRow(rowEl));
  taxSelect.addEventListener('change', () => recalcRow(rowEl));
  descInput.addEventListener('input', () => {
    rowEl.dataset.extraInfo = normalize(descInput.value) !== '' ? '1' : '0';
    updateDescriptionVisibility(rowEl);
  });
  rowEl.querySelector('.item-select-row').addEventListener('change', updateSelectAllState);

  const moreBtn = rowEl.querySelector('.row-more-btn');
  const moreMenu = rowEl.querySelector('.row-more-menu');
  const syncMoreLabel = () => {
    const toggleBtn = moreMenu?.querySelector('[data-row-action="toggle-extra-info"]');
    if (!toggleBtn) {
      return;
    }
    const isVisible = !descInput.classList.contains('hidden');
    toggleBtn.textContent = isVisible ? 'Hide Additional Information' : 'Show Additional Information';
  };
  syncMoreLabel();

  moreBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    const willShow = moreMenu?.classList.contains('hidden');
    closeAllRowMoreMenus();
    if (willShow) {
      syncMoreLabel();
      moreMenu?.classList.remove('hidden');
    }
  });

  moreMenu?.addEventListener('click', function (event) {
    const actionBtn = event.target.closest('button[data-row-action]');
    if (!actionBtn) {
      return;
    }
    const action = String(actionBtn.getAttribute('data-row-action') || '');
    if (action === 'toggle-extra-info') {
      const currentlyVisible = !descInput.classList.contains('hidden');
      rowEl.dataset.extraInfo = currentlyVisible ? '0' : '1';
      updateDescriptionVisibility(rowEl);
      syncMoreLabel();
      return;
    }
    if (action === 'clone') {
      addItemRow(rowDataFromElement(rowEl));
      closeAllRowMoreMenus();
      return;
    }
    if (action === 'insert-below') {
      const inserted = addItemRow();
      rowEl.insertAdjacentElement('afterend', inserted);
      closeAllRowMoreMenus();
      return;
    }
    if (action === 'insert-bulk') {
      openBulkModal();
      closeAllRowMoreMenus();
      return;
    }
    if (action === 'insert-header') {
      showClientError('Insert New Header option is available in UI, backend mapping not enabled yet.');
      closeAllRowMoreMenus();
    }
  });

  rowEl.querySelector('.item-delete-btn').addEventListener('click', function () {
    rowEl.remove();
    updateSelectAllState();
    recalcTotals();
    closeAllRowMoreMenus();
  });

  updateDescriptionVisibility(rowEl);
  updateSelectAllState();
  return rowEl;
}

function getSelectedRows() {
  return Array.from(document.querySelectorAll('#itemBody .item-row')).filter((rowEl) => rowEl.querySelector('.item-select-row')?.checked);
}

function updateSelectAllState() {
  const allRows = Array.from(document.querySelectorAll('#itemBody .item-select-row'));
  const checked = allRows.filter((row) => row.checked).length;
  const selectAll = document.getElementById('select_all_rows');
  if (!selectAll) {
    return;
  }
  selectAll.checked = allRows.length > 0 && checked === allRows.length;
  selectAll.indeterminate = checked > 0 && checked < allRows.length;
}

function showClientError(message) {
  const box = document.getElementById('item_client_error');
  if (!box) {
    return;
  }
  box.textContent = String(message || '');
  box.classList.remove('hidden');
}

function hideClientError() {
  const box = document.getElementById('item_client_error');
  if (!box) {
    return;
  }
  box.textContent = '';
  box.classList.add('hidden');
}

function addOrIncrementCatalogItem(item, qty = 1) {
  if (!item) {
    return;
  }
  const existingRow = Array.from(document.querySelectorAll('#itemBody .item-row')).find((rowEl) => {
    return String(rowEl.querySelector('.item-id-input')?.value || '') === String(item.id);
  });
  if (existingRow) {
    const qtyInput = existingRow.querySelector('.item-qty');
    qtyInput.value = toMoney(toNum(qtyInput.value, 0) + toNum(qty, 1));
    recalcRow(existingRow);
    return;
  }
  const rowEl = addItemRow({
    item_id: item.id,
    item_name: item.name,
    unit: item.unit || '',
    quantity: qty,
    rate: item.sales_rate || 0,
  });
  setRowItemFromCatalog(rowEl, item);
}

function openBulkModal() {
  document.getElementById('bulk_items_modal')?.classList.remove('hidden');
  renderBulkAvailableList();
  renderBulkSelectedList();
  document.getElementById('bulk_item_search_input')?.focus();
}

function closeBulkModal(resetState = false) {
  document.getElementById('bulk_items_modal')?.classList.add('hidden');
  if (resetState) {
    bulkSelectedItems.clear();
    const searchInput = document.getElementById('bulk_item_search_input');
    if (searchInput) {
      searchInput.value = '';
    }
    renderBulkAvailableList();
    renderBulkSelectedList();
  }
}

function renderBulkAvailableList() {
  const list = document.getElementById('bulk_items_available_list');
  const searchInput = document.getElementById('bulk_item_search_input');
  if (!list) {
    return;
  }
  const query = normalize(searchInput?.value || '');
  const filtered = CATALOG_ITEMS.filter((item) => {
    if (query === '') {
      return true;
    }
    return normalize(item.name).includes(query) || normalize(item.sku).includes(query);
  });

  if (filtered.length === 0) {
    list.innerHTML = '<div class="text-xs text-gray-500 px-2 py-2">No items found.</div>';
    return;
  }

  list.innerHTML = filtered.map((item) => {
    const selected = bulkSelectedItems.has(String(item.id));
    const dotClass = selected ? 'bg-green-500 border-green-500 text-white' : 'bg-white border-gray-300 text-gray-300';
    return `
      <button type="button" data-bulk-item-id="${escHtml(item.id)}" class="w-full flex items-center justify-between rounded-md border border-gray-200 px-3 py-2 text-left hover:bg-gray-50">
        <span class="text-sm text-blue-600">${escHtml(item.name)}</span>
        <span class="text-[11px] text-gray-500 text-right">${escHtml(item.sku ? ('SKU: ' + item.sku) : '')}</span>
        <span class="inline-flex items-center justify-center h-5 w-5 rounded-full border ${dotClass}">&#10003;</span>
      </button>
    `;
  }).join('');
}

function renderBulkSelectedList() {
  const list = document.getElementById('bulk_items_selected_list');
  const countNode = document.getElementById('bulk_selected_count');
  const totalQtyNode = document.getElementById('bulk_selected_total_qty');
  if (!list || !countNode || !totalQtyNode) {
    return;
  }
  const entries = Array.from(bulkSelectedItems.entries());
  const totalQty = entries.reduce((sum, [, qty]) => sum + toNum(qty, 0), 0);
  countNode.textContent = String(entries.length);
  totalQtyNode.textContent = `Total Quantity: ${totalQty}`;

  if (entries.length === 0) {
    list.innerHTML = '<div class="h-full flex items-center justify-center text-gray-500 text-sm text-center">Select items from the left list.</div>';
    return;
  }

  list.innerHTML = entries.map(([itemId, qty]) => {
    const item = catalogById.get(String(itemId));
    if (!item) {
      return '';
    }
    return `
      <div class="flex items-center justify-between gap-2 border-b border-gray-100 py-2">
        <div class="text-sm text-gray-700">${escHtml(item.name)}</div>
        <div class="flex items-center gap-2">
          <div class="inline-flex items-center border border-blue-400 rounded-md overflow-hidden h-8">
            <button type="button" class="bulk-selected-minus h-8 w-8 text-blue-600 hover:bg-blue-50" data-bulk-item-id="${escHtml(item.id)}">-</button>
            <span class="inline-flex items-center justify-center w-10 text-sm text-gray-800">${escHtml(qty)}</span>
            <button type="button" class="bulk-selected-plus h-8 w-8 text-blue-600 hover:bg-blue-50" data-bulk-item-id="${escHtml(item.id)}">+</button>
          </div>
          <button type="button" class="bulk-selected-remove h-7 w-7 text-red-500 hover:bg-red-50 rounded" data-bulk-item-id="${escHtml(item.id)}">&times;</button>
        </div>
      </div>
    `;
  }).join('');
}

function closeBulkActionsMenu() {
  document.getElementById('bulk_actions_menu')?.classList.add('hidden');
}

function updateBulkAdditionalInfoLabel() {
  const button = document.getElementById('bulk_toggle_additional_info');
  if (!button) {
    return;
  }
  button.textContent = showAllAdditionalInfo
    ? 'Hide All Additional Information'
    : 'Show All Additional Information';
}

function openBulkUpdateModal() {
  const rows = getSelectedRows();
  if (rows.length === 0) {
    showClientError('Select at least one line item to run bulk update.');
    return;
  }
  hideClientError();
  const accountSelect = document.getElementById('bulk_update_account_select');
  if (accountSelect) {
    accountSelect.value = '';
  }
  document.getElementById('bulk_update_modal')?.classList.remove('hidden');
}

function closeBulkUpdateModal() {
  document.getElementById('bulk_update_modal')?.classList.add('hidden');
}

function applyBulkUpdate() {
  const rows = getSelectedRows();
  if (rows.length === 0) {
    showClientError('No line items selected for bulk update.');
    closeBulkUpdateModal();
    return;
  }

  const account = String(document.getElementById('bulk_update_account_select')?.value || '').trim();
  if (account === '') {
    showClientError('Please choose an account first.');
    return;
  }

  rows.forEach((rowEl) => {
    const accountInput = rowEl.querySelector('.item-account-input');
    if (accountInput) {
      accountInput.value = account;
    }
  });

  hideClientError();
  closeBulkUpdateModal();
}

function openBulkReportingTagsModal() {
  const rows = getSelectedRows();
  if (rows.length === 0) {
    showClientError('Select at least one line item to run bulk update.');
    return;
  }
  hideClientError();
  document.getElementById('bulk_reporting_tags_modal')?.classList.remove('hidden');
}

function closeBulkReportingTagsModal() {
  document.getElementById('bulk_reporting_tags_modal')?.classList.add('hidden');
}

function findCatalogByScan(text) {
  const key = normalize(text);
  if (key === '') {
    return null;
  }
  if (catalogBySku.has(key)) {
    return catalogBySku.get(key);
  }
  if (catalogByName.has(key)) {
    return catalogByName.get(key);
  }
  return CATALOG_ITEMS.find((item) => normalize(item.name).includes(key) || normalize(item.sku).includes(key)) || null;
}

function scanItemAction() {
  const token = window.prompt('Enter item barcode / SKU / name to scan');
  if (token === null) {
    return;
  }
  const item = findCatalogByScan(token);
  if (!item) {
    showClientError('Scanned item not found in item catalog.');
    return;
  }
  hideClientError();
  addOrIncrementCatalogItem(item, 1);
}

function computeDueDate(force = false) {
  const invDate = document.getElementById('invoice_date')?.value || '';
  const dueDateEl = document.getElementById('due_date');
  const terms = document.getElementById('payment_terms')?.value || '';
  if (!invDate || !dueDateEl) {
    return;
  }
  if (!force && normalize(dueDateEl.value) !== '') {
    return;
  }
  const termsMap = {
    'Net 15': 15,
    'Net 30': 30,
    'Net 45': 45,
    'Net 60': 60,
    'Due on Receipt': 0,
  };
  if (!(terms in termsMap)) {
    return;
  }
  const dateObj = new Date(invDate + 'T00:00:00');
  dateObj.setDate(dateObj.getDate() + termsMap[terms]);
  dueDateEl.value = dateObj.toISOString().slice(0, 10);
}

function onCustomerInput(input) {
  const list = document.getElementById('customersList');
  const hiddenId = document.getElementById('customer_id');
  hiddenId.value = '';
  if (!list) {
    return;
  }
  const value = String(input?.value || '').trim();
  if (value === '') {
    return;
  }
  Array.from(list.options).some((opt) => {
    if (String(opt.value || '').trim() === value) {
      hiddenId.value = String(opt.dataset.id || '');
      return true;
    }
    return false;
  });
}

function fillSalespersonName(selectEl) {
  const hiddenName = document.getElementById('salesperson_name');
  if (!hiddenName) {
    return;
  }
  hiddenName.value = String(selectEl?.selectedOptions?.[0]?.dataset?.name || '');
}

function setAction(value) {
  document.getElementById('formAction').value = value;
}

document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('invoiceForm');
  const itemBody = document.getElementById('itemBody');
  const addRowBtn = document.getElementById('add_row_btn');
  const bulkAddBtn = document.getElementById('bulk_add_btn');
  const scanItemBtn = document.getElementById('scan_item_btn');
  const selectAllRows = document.getElementById('select_all_rows');
  const bulkActionsWrap = document.getElementById('bulk_actions_wrap');
  const bulkActionsBtn = document.getElementById('bulk_actions_btn');
  const bulkActionsMenu = document.getElementById('bulk_actions_menu');
  const lineActionStrip = document.getElementById('line_action_strip');
  const lineActionStripClose = document.getElementById('line_action_strip_close');
  const lineUpdateReportingTagsBtn = document.getElementById('line_update_reporting_tags_btn');
  const lineUpdateAccountBtn = document.getElementById('line_update_account_btn');
  const branchSelect = document.getElementById('branch_select');
  const sourceOfSupplyLabel = document.getElementById('source_of_supply_label');

  // Keep strip hidden by default; it is shown only via Bulk Actions -> Bulk Update Line Items.
  lineActionStrip?.classList.add('hidden');

  if (EXISTING_ITEMS.length > 0) {
    EXISTING_ITEMS.forEach((item) => addItemRow(item));
  } else {
    addItemRow();
  }

  if (EXISTING_ITEMS.some((item) => normalize(item.description || '') !== '')) {
    showAllAdditionalInfo = true;
  }
  updateBulkAdditionalInfoLabel();
  document.querySelectorAll('#itemBody .item-row').forEach((rowEl) => updateDescriptionVisibility(rowEl));

  document.getElementById('discount_value')?.addEventListener('input', recalcTotals);
  document.getElementById('discount_type')?.addEventListener('change', recalcTotals);
  document.getElementById('adjustment_amount')?.addEventListener('input', recalcTotals);
  document.getElementById('tds_tcs_label')?.addEventListener('change', recalcTotals);
  document.querySelectorAll('input[name="tds_tcs"]').forEach((input) => input.addEventListener('change', recalcTotals));
  document.getElementById('payment_terms')?.addEventListener('change', () => computeDueDate(true));
  document.getElementById('invoice_date')?.addEventListener('change', () => computeDueDate(true));

  addRowBtn?.addEventListener('click', function () {
    hideClientError();
    addItemRow();
  });

  scanItemBtn?.addEventListener('click', function () {
    scanItemAction();
  });

  bulkAddBtn?.addEventListener('click', function () {
    hideClientError();
    openBulkModal();
  });

  bulkActionsBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    const willShow = bulkActionsMenu?.classList.contains('hidden');
    bulkActionsMenu?.classList.toggle('hidden', !willShow);
  });

  bulkActionsMenu?.addEventListener('click', function (event) {
    const btn = event.target.closest('button[data-bulk-action]');
    if (!btn) {
      return;
    }
    const action = btn.getAttribute('data-bulk-action');
    if (action === 'update-lines') {
      lineActionStrip?.classList.remove('hidden');
      closeBulkActionsMenu();
      return;
    }
    if (action === 'toggle-extra-info') {
      showAllAdditionalInfo = !showAllAdditionalInfo;
      document.querySelectorAll('#itemBody .item-row').forEach((rowEl) => updateDescriptionVisibility(rowEl));
      updateBulkAdditionalInfoLabel();
      closeBulkActionsMenu();
      return;
    }
    if (action === 'insert-items-bulk') {
      openBulkModal();
      closeBulkActionsMenu();
    }
  });

  document.addEventListener('click', function (event) {
    if (bulkActionsWrap && !bulkActionsWrap.contains(event.target)) {
      closeBulkActionsMenu();
    }
    if (!event.target.closest('.row-more-wrap')) {
      closeAllRowMoreMenus();
    }
    if (!event.target.closest('.item-row')) {
      closeAllSuggestionMenus();
    }
  });

  lineActionStripClose?.addEventListener('click', function () {
    lineActionStrip?.classList.add('hidden');
  });

  lineUpdateAccountBtn?.addEventListener('click', function () {
    openBulkUpdateModal();
  });

  lineUpdateReportingTagsBtn?.addEventListener('click', function () {
    openBulkReportingTagsModal();
  });

  const updateSourceOfSupply = () => {
    if (!branchSelect || !sourceOfSupplyLabel) {
      return;
    }
    const branch = normalize(branchSelect.value || '');
    const map = {
      'himalaya': 'Uttar Pradesh',
      'head office': 'Uttar Pradesh',
      'branch 3': 'Delhi',
    };
    sourceOfSupplyLabel.textContent = map[branch] || 'Uttar Pradesh';
  };
  branchSelect?.addEventListener('change', updateSourceOfSupply);
  updateSourceOfSupply();

  selectAllRows?.addEventListener('change', function () {
    const checked = !!selectAllRows.checked;
    document.querySelectorAll('#itemBody .item-select-row').forEach((cb) => {
      cb.checked = checked;
    });
    updateSelectAllState();
  });

  document.getElementById('bulk_item_search_input')?.addEventListener('input', renderBulkAvailableList);

  document.getElementById('bulk_items_available_list')?.addEventListener('click', function (event) {
    const button = event.target.closest('button[data-bulk-item-id]');
    if (!button) {
      return;
    }
    const itemId = String(button.getAttribute('data-bulk-item-id') || '');
    if (itemId === '') {
      return;
    }
    if (bulkSelectedItems.has(itemId)) {
      bulkSelectedItems.delete(itemId);
    } else {
      bulkSelectedItems.set(itemId, 1);
    }
    renderBulkAvailableList();
    renderBulkSelectedList();
  });

  document.getElementById('bulk_items_selected_list')?.addEventListener('click', function (event) {
    const plusBtn = event.target.closest('.bulk-selected-plus');
    const minusBtn = event.target.closest('.bulk-selected-minus');
    const removeBtn = event.target.closest('.bulk-selected-remove');
    const itemId = String((plusBtn || minusBtn || removeBtn)?.getAttribute('data-bulk-item-id') || '');
    if (itemId === '' || !bulkSelectedItems.has(itemId)) {
      return;
    }
    if (plusBtn) {
      bulkSelectedItems.set(itemId, toNum(bulkSelectedItems.get(itemId), 0) + 1);
    } else if (minusBtn) {
      const next = toNum(bulkSelectedItems.get(itemId), 0) - 1;
      if (next <= 0) {
        bulkSelectedItems.delete(itemId);
      } else {
        bulkSelectedItems.set(itemId, next);
      }
    } else if (removeBtn) {
      bulkSelectedItems.delete(itemId);
    }
    renderBulkAvailableList();
    renderBulkSelectedList();
  });

  const bulkCloseHandler = () => closeBulkModal(true);
  document.getElementById('bulk_modal_close_btn')?.addEventListener('click', bulkCloseHandler);
  document.getElementById('bulk_modal_cancel_btn')?.addEventListener('click', bulkCloseHandler);
  document.querySelectorAll('[data-bulk-modal-close="1"]').forEach((el) => el.addEventListener('click', bulkCloseHandler));

  document.getElementById('bulk_modal_add_items_btn')?.addEventListener('click', function () {
    if (bulkSelectedItems.size === 0) {
      showClientError('Please select at least one item in bulk popup.');
      return;
    }
    hideClientError();
    bulkSelectedItems.forEach((qty, itemId) => {
      const item = catalogById.get(String(itemId));
      if (item) {
        addOrIncrementCatalogItem(item, toNum(qty, 1));
      }
    });
    closeBulkModal(true);
  });

  document.getElementById('bulk_update_apply_btn')?.addEventListener('click', applyBulkUpdate);
  document.getElementById('bulk_update_modal_close_btn')?.addEventListener('click', closeBulkUpdateModal);
  document.getElementById('bulk_update_cancel_btn')?.addEventListener('click', closeBulkUpdateModal);
  document.querySelectorAll('[data-bulk-update-close="1"]').forEach((el) => el.addEventListener('click', closeBulkUpdateModal));
  document.getElementById('bulk_reporting_close_btn')?.addEventListener('click', closeBulkReportingTagsModal);
  document.getElementById('bulk_reporting_cancel_btn')?.addEventListener('click', closeBulkReportingTagsModal);
  document.getElementById('bulk_reporting_update_btn')?.addEventListener('click', closeBulkReportingTagsModal);
  document.querySelectorAll('[data-bulk-reporting-close="1"]').forEach((el) => el.addEventListener('click', closeBulkReportingTagsModal));

  form?.addEventListener('submit', function (event) {
    hideClientError();
    const rows = Array.from(itemBody.querySelectorAll('.item-row'));
    const validRows = rows.filter((rowEl) => {
      const itemId = normalize(rowEl.querySelector('.item-id-input')?.value || '');
      const itemName = normalize(rowEl.querySelector('.item-name-input')?.value || '');
      return itemId !== '' || itemName !== '';
    });
    if (validRows.length === 0) {
      event.preventDefault();
      showClientError('Add at least one invoice line item before saving.');
      return;
    }
    const invalidQtyRow = validRows.find((rowEl) => toNum(rowEl.querySelector('.item-qty')?.value, 0) <= 0);
    if (invalidQtyRow) {
      event.preventDefault();
      showClientError('Each selected line item must have quantity greater than zero.');
      return;
    }
  });

  const customerInput = document.getElementById('customer_name');
  if (customerInput && customerInput.value) {
    onCustomerInput(customerInput);
  }
  const salespersonSelect = document.getElementById('salesperson_id');
  if (salespersonSelect && salespersonSelect.value !== '') {
    fillSalespersonName(salespersonSelect);
  }

  recalcTotals();
  computeDueDate(false);
});
</script>

<?php $this->endSection(); ?>
