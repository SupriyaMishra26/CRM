<?php $this->extend('layouts/main'); ?>
<?php $this->section('content'); ?>

<?php
$preferences = is_array($preferences ?? null) ? $preferences : [];
$checked = static function (string $key, int $default = 0) use ($preferences): string {
    $value = old($key, (string) ((int) ($preferences[$key] ?? $default)));
    return (string) $value === '1' ? 'checked' : '';
};
$orderMode = (string) old('invoice_order_number_mode', (string) ($preferences['invoice_order_number_mode'] ?? 'sales_order_number'));
$qrType = (string) old('invoice_qr_type', (string) ($preferences['invoice_qr_type'] ?? 'upi_id'));
$upiId = (string) old('invoice_qr_upi_id', (string) ($preferences['invoice_qr_upi_id'] ?? ''));
$upiConfirm = (string) old('invoice_qr_upi_id_confirm', $upiId);
$qrDescription = (string) old('invoice_qr_description', (string) ($preferences['invoice_qr_description'] ?? 'Scan to Pay'));
$defaultTerms = (string) old('default_terms', (string) ($preferences['default_terms'] ?? ''));
$customFieldsRaw = $preferences['custom_fields_json'] ?? null;
$customFields = [];
if (is_string($customFieldsRaw)) {
    $decoded = json_decode($customFieldsRaw, true);
    if (is_array($decoded)) {
        $customFields = $decoded;
    }
} elseif (is_array($customFieldsRaw)) {
    $customFields = $customFieldsRaw;
}
if (! is_array($customFields)) {
    $customFields = [];
}
$customFields = array_values(array_filter($customFields, static function ($field): bool {
    return is_array($field);
}));
foreach ($customFields as $index => $field) {
    $label = trim((string) ($field['label'] ?? ''));
    $key = trim((string) ($field['key'] ?? ''));
    $type = strtolower(trim((string) ($field['type'] ?? 'text')));
    if (! in_array($type, ['text', 'textarea', 'number', 'date', 'select'], true)) {
        $type = 'text';
    }
    $required = (int) ($field['required'] ?? 0) === 1;
    $optionsRaw = $field['options'] ?? [];
    if (is_string($optionsRaw)) {
        $optionsRaw = preg_split('/\s*,\s*/', trim($optionsRaw)) ?: [];
    }
    $options = [];
    foreach ((array) $optionsRaw as $option) {
        $option = trim((string) $option);
        if ($option !== '') {
            $options[] = $option;
        }
    }
    $customFields[$index] = [
        'label' => $label,
        'key' => $key,
        'type' => $type,
        'required' => $required,
        'options' => $options,
    ];
}
$approvalSettings = is_array($approvalSettings ?? null) ? $approvalSettings : [];
$approverUsers = is_array($approverUsers ?? null) ? $approverUsers : [];
$parseIds = static function ($raw): array {
    if ($raw === null) {
        return [];
    }
    if (is_string($raw)) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $raw = $decoded;
        } else {
            $raw = preg_split('/\s*,\s*/', trim($raw)) ?: [];
        }
    }
    if (! is_array($raw)) {
        return [];
    }
    $ids = [];
    foreach ($raw as $value) {
        $id = (int) $value;
        if ($id > 0) {
            $ids[$id] = $id;
        }
    }
    return array_values($ids);
};
$approvalEnabledValue = (string) old('invoice_approval_enabled', (string) ((int) ($preferences['invoice_approval_enabled'] ?? ($approvalSettings['enabled'] ?? 0))));
$approvalTypeValue = (string) old('invoice_approval_type', (string) ($preferences['invoice_approval_type'] ?? ($approvalSettings['type'] ?? 'simple')));
if (! in_array($approvalTypeValue, ['simple', 'multi_level'], true)) {
    $approvalTypeValue = 'simple';
}
$simpleApproverValues = $parseIds(old('invoice_approval_simple_approver_ids', $preferences['invoice_approval_simple_approver_ids'] ?? ($approvalSettings['simple_approver_ids'] ?? [])));
$oldLevels = old('invoice_approval_levels');
if (is_array($oldLevels)) {
    $approvalLevelRows = [];
    foreach ($oldLevels as $entry) {
        $rowIds = $parseIds($entry);
        if ($rowIds !== []) {
            $approvalLevelRows[] = $rowIds;
        }
    }
} else {
    $approvalLevelRows = [];
    foreach ((array) ($approvalSettings['levels'] ?? []) as $entry) {
        $rowIds = $parseIds($entry['approver_ids'] ?? []);
        if ($rowIds !== []) {
            $approvalLevelRows[] = $rowIds;
        }
    }
}
if ($approvalLevelRows === []) {
    $approvalLevelRows = [[]];
}
?>

<div class="max-w-5xl mx-auto px-3 py-4">
  <div class="flex items-center justify-between mb-4">
    <h2 class="text-xl font-semibold text-gray-800">Invoice Preferences</h2>
    <a href="<?= site_url('sales/invoices') ?>" class="text-sm text-blue-600 hover:underline">Back to Invoices</a>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="mb-3 rounded border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-700">
      <?= esc((string) session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>
  <?php if (session()->getFlashdata('error')): ?>
    <div class="mb-3 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
      <?= esc((string) session()->getFlashdata('error')) ?>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= site_url('sales/invoices/preferences') ?>" class="space-y-5">
    <?= csrf_field() ?>

    <div class="bg-white border border-gray-200 rounded-lg p-4 space-y-4">
      <label class="inline-flex items-center gap-2 text-sm text-gray-700">
        <input type="checkbox" name="allow_edit_sent_invoice" value="1" <?= $checked('allow_edit_sent_invoice', 1) ?>>
        <span>Allow editing of Sent Invoice?</span>
      </label>

      <label class="inline-flex items-center gap-2 text-sm text-gray-700">
        <input type="checkbox" name="show_expense_receipts_in_pdf" value="1" <?= $checked('show_expense_receipts_in_pdf', 0) ?>>
        <span>Associate and display expense receipts in Invoice PDF</span>
      </label>

      <div>
        <h3 class="text-sm font-semibold text-gray-800 mb-2">Invoice Order Number</h3>
        <label class="flex items-center gap-2 text-sm text-gray-700 mb-1">
          <input type="radio" name="invoice_order_number_mode" value="sales_order_number" <?= $orderMode === 'sales_order_number' ? 'checked' : '' ?>>
          <span>Use Sales Order Number</span>
        </label>
        <label class="flex items-center gap-2 text-sm text-gray-700">
          <input type="radio" name="invoice_order_number_mode" value="sales_order_reference_number" <?= $orderMode === 'sales_order_reference_number' ? 'checked' : '' ?>>
          <span>Use Sales Order Reference Number</span>
        </label>
      </div>
    </div>

    <div id="invoice_payments_section" class="bg-white border border-gray-200 rounded-lg p-4 space-y-3">
      <h3 class="text-sm font-semibold text-gray-800">Payments</h3>
      <label class="inline-flex items-center gap-2 text-sm text-gray-700">
        <input type="checkbox" name="notify_customer_online_payment" value="1" <?= $checked('notify_customer_online_payment', 1) ?>>
        <span>Get notified when customers pay online</span>
      </label>
      <label class="inline-flex items-center gap-2 text-sm text-gray-700 block">
        <input type="checkbox" name="include_payment_receipt_with_thank_you" value="1" <?= $checked('include_payment_receipt_with_thank_you', 1) ?>>
        <span>Include payment receipt along with thank you note</span>
      </label>
      <label class="inline-flex items-center gap-2 text-sm text-gray-700 block">
        <input type="checkbox" name="automate_thank_you_on_online_payment" value="1" <?= $checked('automate_thank_you_on_online_payment', 1) ?>>
        <span>Automate thank you note to customer on online payment</span>
      </label>
    </div>

    <div class="bg-white border border-gray-200 rounded-lg p-4 space-y-4">
      <div class="flex items-center justify-between gap-4">
        <h3 class="text-sm font-semibold text-gray-800">Transaction Approvals (Invoices)</h3>
        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
          <input type="checkbox" id="invoice_approval_enabled" name="invoice_approval_enabled" value="1" <?= $approvalEnabledValue === '1' ? 'checked' : '' ?>>
          <span>Enable Approval</span>
        </label>
      </div>
      <p class="text-xs text-gray-500">When enabled, invoices move from Draft to Pending Approval using Save and Submit.</p>

      <div id="invoice_approval_fields" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Approval Type</label>
          <div class="flex flex-wrap gap-4">
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
              <input type="radio" name="invoice_approval_type" value="simple" <?= $approvalTypeValue === 'simple' ? 'checked' : '' ?>>
              <span>Simple Approval</span>
            </label>
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
              <input type="radio" name="invoice_approval_type" value="multi_level" <?= $approvalTypeValue === 'multi_level' ? 'checked' : '' ?>>
              <span>Multi-Level Approval</span>
            </label>
          </div>
        </div>

        <div id="simple_approval_box">
          <label class="block text-sm font-medium text-gray-700 mb-1">Approvers (optional)</label>
          <select name="invoice_approval_simple_approver_ids[]" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" multiple size="6">
            <?php foreach ($approverUsers as $user): ?>
              <?php $uid = (int) ($user['id'] ?? 0); ?>
              <?php if ($uid <= 0) { continue; } ?>
              <option value="<?= $uid ?>" <?= in_array($uid, $simpleApproverValues, true) ? 'selected' : '' ?>>
                <?= esc((string) ($user['name'] ?? ('User #' . $uid))) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <p class="text-xs text-gray-500 mt-1">If no approver is selected, any user with approval access can approve.</p>
        </div>

        <div id="multi_approval_box">
          <div class="flex items-center justify-between">
            <label class="block text-sm font-medium text-gray-700 mb-0">Approval Levels</label>
            <button type="button" id="add_approval_level_btn" class="px-2 py-1 rounded border border-gray-300 text-xs text-gray-700 hover:bg-gray-50">Add Level</button>
          </div>
          <div id="approval_levels_container" class="space-y-2">
            <?php foreach ($approvalLevelRows as $index => $rowIds): ?>
              <div class="approval-level-row border border-gray-200 rounded p-2">
                <div class="flex items-center justify-between mb-1">
                  <strong class="text-xs text-gray-700">Level <?= (int) $index + 1 ?></strong>
                  <button type="button" class="remove-approval-level px-2 py-1 rounded border border-gray-300 text-[11px] text-gray-600 hover:bg-gray-50">Remove</button>
                </div>
                <select name="invoice_approval_levels[<?= (int) $index ?>][]" class="w-full border border-gray-300 rounded px-2 py-2 text-sm" multiple size="5">
                  <?php foreach ($approverUsers as $user): ?>
                    <?php $uid = (int) ($user['id'] ?? 0); ?>
                    <?php if ($uid <= 0) { continue; } ?>
                    <option value="<?= $uid ?>" <?= in_array($uid, $rowIds, true) ? 'selected' : '' ?>>
                      <?= esc((string) ($user['name'] ?? ('User #' . $uid))) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            <?php endforeach; ?>
          </div>
          <p class="text-xs text-gray-500 mt-1">Invoice moves level by level. Each level can contain one or more approvers. Maximum 10 levels.</p>
        </div>
      </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-lg p-4 space-y-4">
      <div class="flex items-center justify-between gap-4">
        <h3 class="text-sm font-semibold text-gray-800">Invoice QR Code</h3>
        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
          <span>Enabled</span>
          <input type="checkbox" id="invoice_qr_enabled" name="invoice_qr_enabled" value="1" <?= $checked('invoice_qr_enabled', 0) ?>>
        </label>
      </div>
      <p class="text-xs text-gray-500">Enable and configure the QR code to display in invoice PDFs.</p>

      <div id="invoice_qr_fields" class="space-y-3">
        <div>
          <label class="block text-sm text-gray-700 mb-1">QR Code Type</label>
          <select name="invoice_qr_type" class="w-full md:w-80 border border-gray-300 rounded px-3 py-2 text-sm">
            <option value="upi_id" <?= $qrType === 'upi_id' ? 'selected' : '' ?>>UPI ID</option>
          </select>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-sm text-gray-700 mb-1">Enter UPI ID</label>
            <input type="text" name="invoice_qr_upi_id" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" value="<?= esc($upiId) ?>" placeholder="name@bank">
          </div>
          <div>
            <label class="block text-sm text-gray-700 mb-1">Confirm UPI ID</label>
            <input type="text" name="invoice_qr_upi_id_confirm" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" value="<?= esc($upiConfirm) ?>" placeholder="name@bank">
          </div>
        </div>
        <div>
          <label class="block text-sm text-gray-700 mb-1">QR Code Description</label>
          <textarea name="invoice_qr_description" rows="2" class="w-full border border-gray-300 rounded px-3 py-2 text-sm"><?= esc($qrDescription) ?></textarea>
        </div>
      </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-lg p-4 space-y-3">
      <h3 class="text-sm font-semibold text-gray-800">Zero-Value Line Items</h3>
      <label class="inline-flex items-center gap-2 text-sm text-gray-700">
        <input type="checkbox" name="hide_zero_value_line_items" value="1" <?= $checked('hide_zero_value_line_items', 0) ?>>
        <span>Hide zero-value line items in invoice PDF</span>
      </label>
      <p class="text-xs text-gray-500">When enabled, zero-value lines will be hidden in generated PDFs (except total-zero documents).</p>
    </div>

    <div id="invoice_custom_fields_section" class="bg-white border border-gray-200 rounded-lg p-4 space-y-4">
      <div class="flex items-start justify-between gap-4">
        <div>
          <h3 class="text-sm font-semibold text-gray-800">Custom Fields</h3>
          <p class="text-xs text-gray-500">Add fields to capture extra invoice details. These will also appear in PDFs.</p>
        </div>
        <button type="button" id="add_custom_field_btn" class="px-3 py-1.5 rounded border border-gray-300 text-sm text-gray-700 hover:bg-gray-50">
          Add Field
        </button>
      </div>
      <div id="custom_fields_container" class="space-y-3" data-next-index="<?= count($customFields) ?>">
        <?php if ($customFields === []): ?>
          <div id="custom_fields_empty" class="text-xs text-gray-500">No custom fields yet.</div>
        <?php endif; ?>
        <?php foreach ($customFields as $index => $field): ?>
          <?php
            $fieldLabel = (string) ($field['label'] ?? '');
            $fieldKey = (string) ($field['key'] ?? '');
            $fieldType = (string) ($field['type'] ?? 'text');
            $fieldRequired = ! empty($field['required']);
            $fieldOptions = (array) ($field['options'] ?? []);
          ?>
          <div class="custom-field-row border border-gray-200 rounded-md p-3">
            <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
              <div class="md:col-span-2">
                <label class="block text-xs text-gray-500 mb-1">Label</label>
                <input type="text" name="custom_fields[<?= (int) $index ?>][label]" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" value="<?= esc($fieldLabel) ?>" placeholder="Field label">
              </div>
              <div>
                <label class="block text-xs text-gray-500 mb-1">Key</label>
                <input type="text" name="custom_fields[<?= (int) $index ?>][key]" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" value="<?= esc($fieldKey) ?>" placeholder="auto_key">
              </div>
              <div>
                <label class="block text-xs text-gray-500 mb-1">Type</label>
                <select name="custom_fields[<?= (int) $index ?>][type]" class="custom-field-type w-full border border-gray-300 rounded px-2 py-2 text-sm">
                  <option value="text" <?= $fieldType === 'text' ? 'selected' : '' ?>>Text</option>
                  <option value="textarea" <?= $fieldType === 'textarea' ? 'selected' : '' ?>>Textarea</option>
                  <option value="number" <?= $fieldType === 'number' ? 'selected' : '' ?>>Number</option>
                  <option value="date" <?= $fieldType === 'date' ? 'selected' : '' ?>>Date</option>
                  <option value="select" <?= $fieldType === 'select' ? 'selected' : '' ?>>Dropdown</option>
                </select>
              </div>
              <div>
                <label class="block text-xs text-gray-500 mb-1">Required</label>
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 mt-2">
                  <input type="checkbox" name="custom_fields[<?= (int) $index ?>][required]" value="1" <?= $fieldRequired ? 'checked' : '' ?>>
                  <span>Required</span>
                </label>
              </div>
              <div class="md:col-span-6 custom-field-options-wrap">
                <label class="block text-xs text-gray-500 mb-1">Options (comma separated)</label>
                <input type="text" name="custom_fields[<?= (int) $index ?>][options]" class="custom-field-options w-full border border-gray-300 rounded px-3 py-2 text-sm" value="<?= esc(implode(', ', $fieldOptions)) ?>" placeholder="Option 1, Option 2">
              </div>
              <div class="md:col-span-6 flex justify-end">
                <button type="button" class="remove-custom-field px-2 py-1 text-xs text-red-600 border border-red-200 rounded hover:bg-red-50">Remove</button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-lg p-4">
      <label class="block text-sm font-semibold text-gray-800 mb-2">Terms &amp; Conditions</label>
      <textarea name="default_terms" rows="7" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" placeholder="Default terms for new invoices"><?= esc($defaultTerms) ?></textarea>
    </div>

    <div class="flex items-center justify-end gap-2">
      <a href="<?= site_url('sales/invoices') ?>" class="px-4 py-2 border border-gray-300 rounded text-sm text-gray-700 hover:bg-gray-50">Cancel</a>
      <button type="submit" class="px-4 py-2 rounded bg-green-600 text-white text-sm hover:bg-green-700">Save</button>
    </div>
  </form>
</div>

<script>
const invoiceQrEnabled = document.getElementById('invoice_qr_enabled');
const invoiceQrFields = document.getElementById('invoice_qr_fields');
const invoiceApprovalEnabled = document.getElementById('invoice_approval_enabled');
const invoiceApprovalFields = document.getElementById('invoice_approval_fields');
const approvalTypeInputs = Array.from(document.querySelectorAll('input[name="invoice_approval_type"]'));
const simpleApprovalBox = document.getElementById('simple_approval_box');
const multiApprovalBox = document.getElementById('multi_approval_box');
const approvalLevelsContainer = document.getElementById('approval_levels_container');
const addApprovalLevelBtn = document.getElementById('add_approval_level_btn');
const maxApprovalLevels = 10;
const customFieldsContainer = document.getElementById('custom_fields_container');
const addCustomFieldBtn = document.getElementById('add_custom_field_btn');
let customFieldIndex = Number(customFieldsContainer?.dataset.nextIndex || 0);

const approvalUsers = <?= json_encode(array_values(array_map(static function ($user): array {
    return [
        'id' => (int) ($user['id'] ?? 0),
        'name' => (string) ($user['name'] ?? ''),
    ];
}, $approverUsers)), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

function syncInvoiceQrFields() {
  if (!invoiceQrEnabled || !invoiceQrFields) {
    return;
  }
  invoiceQrFields.classList.toggle('opacity-50', !invoiceQrEnabled.checked);
  invoiceQrFields.querySelectorAll('input,select,textarea').forEach((node) => {
    node.disabled = !invoiceQrEnabled.checked;
  });
}

function getApprovalType() {
  const active = approvalTypeInputs.find((node) => node.checked);
  return active ? String(active.value || 'simple') : 'simple';
}

function renderApprovalLevelOptions(selectedIds = []) {
  const selected = new Set((Array.isArray(selectedIds) ? selectedIds : []).map((id) => Number(id)));
  return approvalUsers
    .filter((user) => Number(user.id || 0) > 0)
    .map((user) => {
      const id = Number(user.id);
      const name = String(user.name || ('User #' + id))
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
      const isSelected = selected.has(id) ? ' selected' : '';
      return `<option value="${id}"${isSelected}>${name}</option>`;
    })
    .join('');
}

function buildCustomFieldRow(index) {
  const idx = Number(index);
  return `
    <div class="custom-field-row border border-gray-200 rounded-md p-3">
      <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
        <div class="md:col-span-2">
          <label class="block text-xs text-gray-500 mb-1">Label</label>
          <input type="text" name="custom_fields[${idx}][label]" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" placeholder="Field label">
        </div>
        <div>
          <label class="block text-xs text-gray-500 mb-1">Key</label>
          <input type="text" name="custom_fields[${idx}][key]" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" placeholder="auto_key">
        </div>
        <div>
          <label class="block text-xs text-gray-500 mb-1">Type</label>
          <select name="custom_fields[${idx}][type]" class="custom-field-type w-full border border-gray-300 rounded px-2 py-2 text-sm">
            <option value="text">Text</option>
            <option value="textarea">Textarea</option>
            <option value="number">Number</option>
            <option value="date">Date</option>
            <option value="select">Dropdown</option>
          </select>
        </div>
        <div>
          <label class="block text-xs text-gray-500 mb-1">Required</label>
          <label class="inline-flex items-center gap-2 text-sm text-gray-700 mt-2">
            <input type="checkbox" name="custom_fields[${idx}][required]" value="1">
            <span>Required</span>
          </label>
        </div>
        <div class="md:col-span-6 custom-field-options-wrap">
          <label class="block text-xs text-gray-500 mb-1">Options (comma separated)</label>
          <input type="text" name="custom_fields[${idx}][options]" class="custom-field-options w-full border border-gray-300 rounded px-3 py-2 text-sm" placeholder="Option 1, Option 2">
        </div>
        <div class="md:col-span-6 flex justify-end">
          <button type="button" class="remove-custom-field px-2 py-1 text-xs text-red-600 border border-red-200 rounded hover:bg-red-50">Remove</button>
        </div>
      </div>
    </div>
  `;
}

function syncCustomFieldOptions(row) {
  if (!row) {
    return;
  }
  const type = row.querySelector('.custom-field-type')?.value || 'text';
  const optionsWrap = row.querySelector('.custom-field-options-wrap');
  const optionsInput = row.querySelector('.custom-field-options');
  const isSelect = type === 'select';
  if (optionsInput) {
    optionsInput.disabled = !isSelect;
  }
  if (optionsWrap) {
    optionsWrap.classList.toggle('opacity-50', !isSelect);
  }
}

function bindCustomFieldRows() {
  if (!customFieldsContainer) {
    return;
  }
  customFieldsContainer.querySelectorAll('.custom-field-row').forEach((row) => syncCustomFieldOptions(row));
}

addCustomFieldBtn?.addEventListener('click', () => {
  if (!customFieldsContainer) {
    return;
  }
  const empty = document.getElementById('custom_fields_empty');
  if (empty) {
    empty.remove();
  }
  const markup = buildCustomFieldRow(customFieldIndex);
  customFieldsContainer.insertAdjacentHTML('beforeend', markup);
  const rows = customFieldsContainer.querySelectorAll('.custom-field-row');
  const row = rows[rows.length - 1];
  syncCustomFieldOptions(row);
  customFieldIndex += 1;
});

customFieldsContainer?.addEventListener('change', (event) => {
  const target = event.target;
  if (target instanceof HTMLSelectElement && target.classList.contains('custom-field-type')) {
    syncCustomFieldOptions(target.closest('.custom-field-row'));
  }
});

customFieldsContainer?.addEventListener('click', (event) => {
  const target = event.target;
  if (target instanceof HTMLElement && target.classList.contains('remove-custom-field')) {
    const row = target.closest('.custom-field-row');
    row?.remove();
    if (customFieldsContainer.querySelectorAll('.custom-field-row').length === 0) {
      customFieldsContainer.insertAdjacentHTML('beforeend', '<div id="custom_fields_empty" class="text-xs text-gray-500">No custom fields yet.</div>');
    }
  }
});

function reindexApprovalRows() {
  if (!approvalLevelsContainer) {
    return;
  }
  const rows = Array.from(approvalLevelsContainer.querySelectorAll('.approval-level-row'));
  rows.forEach((row, index) => {
    const title = row.querySelector('strong');
    if (title) {
      title.textContent = `Level ${index + 1}`;
    }
    const select = row.querySelector('select');
    if (select) {
      select.setAttribute('name', `invoice_approval_levels[${index}][]`);
    }
  });
}

function appendApprovalLevelRow(selectedIds = []) {
  if (!approvalLevelsContainer) {
    return;
  }
  const currentRows = approvalLevelsContainer.querySelectorAll('.approval-level-row').length;
  if (currentRows >= maxApprovalLevels) {
    return;
  }
  const wrapper = document.createElement('div');
  wrapper.className = 'approval-level-row border border-gray-200 rounded p-2';
  wrapper.innerHTML = `
    <div class="flex items-center justify-between mb-1">
      <strong class="text-xs text-gray-700">Level 1</strong>
      <button type="button" class="remove-approval-level px-2 py-1 rounded border border-gray-300 text-[11px] text-gray-600 hover:bg-gray-50">Remove</button>
    </div>
    <select class="w-full border border-gray-300 rounded px-2 py-2 text-sm" multiple size="5">
      ${renderApprovalLevelOptions(selectedIds)}
    </select>
  `;
  approvalLevelsContainer.appendChild(wrapper);
  reindexApprovalRows();
}

function ensureAtLeastOneApprovalLevelRow() {
  if (!approvalLevelsContainer) {
    return;
  }
  if (approvalLevelsContainer.querySelectorAll('.approval-level-row').length === 0) {
    appendApprovalLevelRow([]);
  } else {
    reindexApprovalRows();
  }
}

function syncApprovalAddButtonState() {
  if (!addApprovalLevelBtn || !approvalLevelsContainer) {
    return;
  }
  const rowsCount = approvalLevelsContainer.querySelectorAll('.approval-level-row').length;
  const disable = rowsCount >= maxApprovalLevels;
  addApprovalLevelBtn.disabled = disable;
  addApprovalLevelBtn.classList.toggle('opacity-50', disable);
  addApprovalLevelBtn.classList.toggle('cursor-not-allowed', disable);
}

function syncApprovalFields() {
  if (!invoiceApprovalEnabled || !invoiceApprovalFields) {
    return;
  }
  const enabled = invoiceApprovalEnabled.checked;
  const type = getApprovalType();

  invoiceApprovalFields.classList.toggle('opacity-50', !enabled);
  invoiceApprovalFields.querySelectorAll('input,select,textarea,button').forEach((node) => {
    const keepEnabled = node === invoiceApprovalEnabled
      || (node instanceof HTMLElement && node.closest('#invoice_approval_fields') === null);
    if (!keepEnabled) {
      node.disabled = !enabled;
    }
  });

  if (simpleApprovalBox) {
    simpleApprovalBox.classList.toggle('hidden', type !== 'simple');
  }
  if (multiApprovalBox) {
    multiApprovalBox.classList.toggle('hidden', type !== 'multi_level');
  }
  if (enabled && type === 'multi_level') {
    ensureAtLeastOneApprovalLevelRow();
  }
  syncApprovalAddButtonState();
}

invoiceQrEnabled?.addEventListener('change', syncInvoiceQrFields);
invoiceApprovalEnabled?.addEventListener('change', syncApprovalFields);
approvalTypeInputs.forEach((input) => input.addEventListener('change', syncApprovalFields));
addApprovalLevelBtn?.addEventListener('click', function () {
  appendApprovalLevelRow([]);
  syncApprovalAddButtonState();
  syncApprovalFields();
});
approvalLevelsContainer?.addEventListener('click', function (event) {
  const button = event.target instanceof Element ? event.target.closest('.remove-approval-level') : null;
  if (!button) {
    return;
  }
  const row = button.closest('.approval-level-row');
  row?.remove();
  ensureAtLeastOneApprovalLevelRow();
  syncApprovalAddButtonState();
});

syncInvoiceQrFields();
syncApprovalFields();
syncApprovalAddButtonState();
bindCustomFieldRows();
</script>

<?php $this->endSection(); ?>
