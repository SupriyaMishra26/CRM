<?php $this->extend('layouts/main'); ?>
<?php $this->section('content'); ?>

<?php
$isEdit = isset($isEdit) ? (bool) $isEdit : !empty($invoice);
$isRecurringMode = isset($isRecurring) ? (bool) $isRecurring : false;
$docType = strtolower(trim((string) ($docType ?? 'invoice')));
if (! in_array($docType, ['invoice', 'credit_note', 'debit_note', 'bill', 'vendor_credit'], true)) {
    $docType = 'invoice';
}
$docConfig = array_merge([
    'type' => $docType,
    'route_base' => 'sales/invoices',
    'list_url' => '/sales/invoices',
    'singular' => 'Invoice',
    'plural' => 'Invoices',
    'number_label' => 'Invoice#',
    'date_label' => 'Invoice Date',
    'show_reason' => false,
    'show_reference' => false,
    'show_order_number' => true,
    'show_terms_due' => true,
    'show_accounts_receivable' => true,
    'subject_entity' => 'invoice',
    'customer_notes_hint' => 'Will be displayed on the invoice',
    'attachment_label' => 'Attach File(s) to Invoice',
    'send_button_label' => 'Save and Send',
    'allow_make_recurring' => true,
    'party_label' => 'Customer',
    'party_label_plural' => 'Customers',
    'party_picker_placeholder' => 'Select or add a customer',
    'notes_label' => 'Customer Notes',
], (array) ($docConfig ?? []));
if ($isRecurringMode && ! in_array($docType, ['invoice', 'bill'], true)) {
    $docType = 'invoice';
}
$isPurchaseContext = in_array($docType, ['bill', 'vendor_credit'], true);
$listUrl = (string) ($docConfig['list_url'] ?? '/sales/invoices');
$routeBase = (string) ($docConfig['route_base'] ?? 'sales/invoices');
$action = isset($formAction) && is_string($formAction) && $formAction !== ''
    ? $formAction
    : ($isEdit ? site_url($routeBase . '/' . $invoice['id']) : site_url($routeBase));
$invNum = (string) old('invoice_number', $isEdit ? ($invoice['invoice_number'] ?? '') : ($invoiceNumber ?? ''));
if ($isRecurringMode) {
    $invNum = '';
}
$recurringProfile = array_merge([
    'profile_name'    => '',
    'repeat_interval' => 1,
    'repeat_unit'     => 'month',
    'start_on'        => date('Y-m-d'),
    'end_on'          => '',
    'never_expires'   => 1,
], (array) ($recurringProfile ?? []));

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
        'hsn_sac' => trim((string) ($row['hsn_sac'] ?? ($row['hsn_code'] ?? ''))),
    ];
}, (array) ($inventoryItems ?? []))));

$customerOptions = array_values(array_filter(array_map(static function ($row) {
    if (! is_array($row)) {
        return null;
    }
    $id = (int) ($row['id'] ?? 0);
    $name = trim((string) ($row['name'] ?? ''));
    if ($name === '') {
        return null;
    }
    return [
        'id' => $id,
        'name' => $name,
    ];
}, (array) ($customers ?? []))));

$accountGroups = [
    ['label' => 'Other Current Asset', 'options' => ['Advance Tax', 'Employee Advance', 'Prepaid Expenses', 'TDS Receivable']],
    ['label' => 'Fixed Asset', 'options' => ['Furniture and Equipment']],
    ['label' => 'Other Current Liability', 'options' => ['Employee Reimbursements', 'Opening Balance Adjustments', 'TDS Payable', 'Unearned Revenue']],
    ['label' => 'Non Current Liability', 'options' => ['Construction Loans', 'Mortgages']],
    ['label' => 'Equity', 'options' => ['Capital Stock', 'Distributions', 'Dividends Paid', 'Drawings', 'Investments', 'Opening Balance Offset', "Owner's Equity"]],
    ['label' => 'Income', 'options' => ['Discount', 'General Income', 'Interest Income', 'Late Fee Income', 'Other Charges', 'Sales', 'Shipping Charge']],
    ['label' => 'Expense', 'options' => ['Advertising And Marketing', 'Automobile Expense', 'Bad Debt', 'Bank Fees and Charges', 'Consultant Expense', 'Contract Assets', 'Credit Card Charges', 'Depreciation And Amortisation', 'Depreciation Expense', 'IT and Internet Expenses', 'Janitorial Expense', 'Lodging', 'Meals and Entertainment', 'Merchandise', 'Office Supplies', 'Other Expenses', 'Postage', 'Printing and Stationery', 'Purchase Discounts', 'Raw Materials And Consumables', 'Rent Expense', 'Repairs and Maintenance', 'Salaries and Employee Wages', 'Telephone Expense', 'Transportation Expense', 'Travel Expense', 'Uncategorized']],
    ['label' => 'Cost Of Goods Sold', 'options' => ['Cost of Goods Sold', 'Job Costing', 'Labor', 'Materials', 'Subcontractor']],
];

$accountsReceivableValue = (string) old('accounts_receivable', $isEdit ? ($invoice['accounts_receivable'] ?? '') : '');
$roundOffModeValue = (string) old('round_off_mode', $isEdit ? ($invoice['round_off_mode'] ?? 'none') : 'none');
if (! in_array($roundOffModeValue, ['none', 'nearest_whole'], true)) {
    $roundOffModeValue = 'none';
}
$roundOffAmountValue = (string) old('round_off_amount', $isEdit ? (string) ($invoice['round_off_amount'] ?? '0') : '0');
$invoicePreferences = is_array($invoicePreferences ?? null) ? $invoicePreferences : [];
$customFieldDefinitions = is_array($customFieldDefinitions ?? null) ? $customFieldDefinitions : [];
$customFieldValues = is_array($customFieldValues ?? null) ? $customFieldValues : [];
$customFieldOld = old('custom_fields');
if (is_array($customFieldOld)) {
    foreach ($customFieldOld as $key => $value) {
        if (is_string($key)) {
            $customFieldValues[$key] = is_array($value) ? implode(', ', $value) : $value;
        }
    }
}
$defaultTermsText = (string) ($invoicePreferences['default_terms'] ?? '');
$customerNumberPrefix = trim((string) ($invoicePreferences[$isPurchaseContext ? 'vendor_number_prefix' : 'customer_number_prefix'] ?? ($isPurchaseContext ? 'VEN-MTPL' : 'CUS-MTPL')));
if ($customerNumberPrefix === '') {
    $customerNumberPrefix = $isPurchaseContext ? 'VEN-MTPL' : 'CUS-MTPL';
}
$customerNumberNext = (int) ($invoicePreferences[$isPurchaseContext ? 'vendor_number_next' : 'customer_number_next'] ?? 1);
if ($customerNumberNext < 1) {
    $customerNumberNext = 1;
}
$customerNumberPadLength = $isPurchaseContext ? 5 : 4;
$defaultCustomerNumber = $customerNumberPrefix . str_pad((string) $customerNumberNext, $customerNumberPadLength, '0', STR_PAD_LEFT);
$partyLabel = (string) ($docConfig['party_label'] ?? 'Customer');
$partyLabelPlural = (string) ($docConfig['party_label_plural'] ?? ($partyLabel . 's'));
$partyPlaceholder = (string) ($docConfig['party_picker_placeholder'] ?? ('Select or add a ' . strtolower($partyLabel)));
$notesLabel = (string) ($docConfig['notes_label'] ?? 'Customer Notes');

$isCreditNoteMode = (! $isRecurringMode) && $docType === 'credit_note';
$isCreditLike = (! $isRecurringMode) && in_array($docType, ['credit_note', 'vendor_credit'], true);
$showRoundOffPreference = ($isRecurringMode || ($docType === 'debit_note')) && ! $isCreditLike;
$showInlineAccountColumn = $isCreditLike;
$showInlineHsnEditor = $isRecurringMode && ! $isCreditLike;
$showRowSelection = ! $isRecurringMode;
$showLineDiscountColumn = (! $showInlineAccountColumn) && (! $isRecurringMode);
$creditNoteNumberPrefix = 'CN-';
$creditNoteNumberNext = '00001';
$creditNoteNumberMode = 'auto';
if ($isCreditNoteMode) {
    $creditNoteNumberPrefix = 'CN-';
    if (preg_match('/^([A-Za-z\\-]+)(\\d+)$/', $invNum, $matches)) {
        $creditNoteNumberPrefix = $matches[1];
        $creditNoteNumberNext = str_pad((string) $matches[2], 5, '0', STR_PAD_LEFT);
    } else {
        $creditNoteNumberNext = '00001';
    }
}
$approvalSettings = is_array($approvalSettings ?? null) ? $approvalSettings : [];
$approvalEnabledForInvoice = (
    ! $isRecurringMode
    && $docType === 'invoice'
    && (int) ($approvalSettings['enabled'] ?? 0) === 1
    && ! empty($approvalSettings['configured'])
);
?>

<div class="inv-form-page">
  <div class="inv-form-header">
    <div>
      <a href="<?= esc(site_url(ltrim($listUrl, '/')), 'attr') ?>" class="inv-back-link">
        <i class="fas fa-arrow-left me-1"></i> All <?= esc((string) ($docConfig['plural'] ?? 'Invoices')) ?>
      </a>
      <h5 class="mt-1 mb-0">
        <?php if ($isRecurringMode): ?>
          New Recurring Invoice
        <?php else: ?>
          <?= $isEdit ? ('Edit ' . esc((string) ($docConfig['singular'] ?? 'Invoice'))) : ('New ' . esc((string) ($docConfig['singular'] ?? 'Invoice'))) ?>
        <?php endif; ?>
      </h5>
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
    <input type="hidden" name="is_recurring" value="<?= $isRecurringMode ? '1' : '0' ?>">
    <input type="hidden" name="transaction_type" value="<?= esc($docType) ?>">

    <div class="inv-form-card">
      <?php if ($isRecurringMode): ?>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4 p-3 rounded-md border border-blue-100 bg-blue-50/40">
          <div>
            <label class="block text-sm font-medium text-gray-700">Profile Name <span class="text-red-600">*</span></label>
            <input
              type="text"
              name="profile_name"
              class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
              required
              value="<?= esc((string) old('profile_name', $recurringProfile['profile_name'])) ?>">
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700">Repeat Every</label>
            <div class="mt-1 flex items-center gap-2">
              <input
                type="number"
                name="repeat_interval"
                min="1"
                step="1"
                class="block w-20 border border-gray-300 rounded-md shadow-sm px-3 py-2"
                value="<?= esc((string) old('repeat_interval', (string) $recurringProfile['repeat_interval'])) ?>">
              <?php $repeatUnitValue = strtolower((string) old('repeat_unit', (string) $recurringProfile['repeat_unit'])); ?>
              <select name="repeat_unit" class="inv-select-caret block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2">
                <option value="day" <?= $repeatUnitValue === 'day' ? 'selected' : '' ?>>Day</option>
                <option value="week" <?= $repeatUnitValue === 'week' ? 'selected' : '' ?>>Week</option>
                <option value="month" <?= $repeatUnitValue === 'month' ? 'selected' : '' ?>>Month</option>
                <option value="year" <?= $repeatUnitValue === 'year' ? 'selected' : '' ?>>Year</option>
              </select>
            </div>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
            <div>
              <label class="block text-sm font-medium text-gray-700">Start On</label>
              <input
                type="date"
                name="start_on"
                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
                value="<?= esc((string) old('start_on', (string) $recurringProfile['start_on'])) ?>">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">End On</label>
              <input
                type="date"
                name="end_on"
                id="recurring_end_on"
                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
                value="<?= esc((string) old('end_on', (string) $recurringProfile['end_on'])) ?>">
            </div>
            <?php $neverExpires = (string) old('never_expires', (string) $recurringProfile['never_expires']) === '1'; ?>
            <div class="md:col-span-2">
              <label class="inline-flex items-center gap-2 mt-1 text-sm text-gray-700">
                <input type="checkbox" name="never_expires" id="recurring_never_expires" value="1" <?= $neverExpires ? 'checked' : '' ?>>
                Never Expires
              </label>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
        <div class="md:col-span-2">
          <label class="block text-sm font-medium text-gray-700">
            <?= esc($partyLabel) ?> Name <span class="text-red-600">*</span>
          </label>
          <div class="inv-customer-picker" id="customer_picker_wrap">
            <div class="relative">
              <input
                type="search"
                name="customer_name"
                id="customer_name"
                autocomplete="off"
                class="w-full border border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500 px-3 py-2 pr-16"
                placeholder="<?= esc($partyPlaceholder, 'attr') ?>"
                required
                value="<?= esc((string) old('customer_name', $isEdit ? ($invoice['customer_name'] ?? '') : '')) ?>">
              <button type="button" id="customer_picker_toggle_btn" class="inv-customer-picker-toggle" aria-label="Toggle <?= esc(strtolower($partyLabel)) ?> dropdown">
                <i class="fas fa-angle-down"></i>
              </button>
              <button type="button" id="customer_picker_search_btn" class="inv-customer-picker-search" aria-label="Search <?= esc(strtolower($partyLabel)) ?>">
                <i class="fas fa-search text-white"></i>
              </button>
              <input
                type="hidden"
                name="customer_id"
                id="customer_id"
                value="<?= esc((string) old('customer_id', $isEdit ? ($invoice['customer_id'] ?? '') : '')) ?>">
            </div>
            <div id="customer_picker_dropdown" class="hidden inv-customer-picker-menu">
              <div class="inv-customer-picker-menu-search">
                <i class="fas fa-search text-white bg-blue-500 rounded-full p-1"></i>
                <input type="search" id="customer_picker_search_input" placeholder="Search">
              </div>
              <div id="customer_picker_list" class="inv-customer-picker-list"></div>
              <button type="button" id="customer_picker_new_btn" class="inv-customer-picker-new">
                <i class="fas fa-plus-circle"></i> New <?= esc($partyLabel) ?>
              </button>
            </div>
          </div>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Branch</label>
          <?php $branchValue = (string) old('branch', $isEdit ? ($invoice['branch'] ?? '') : 'Head Office'); ?>
          <select name="branch" id="branch_select" class="inv-select-caret mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2">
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
        <?php if (! $isRecurringMode && ! empty($docConfig['show_reason'])): ?>
        <?php $reasonValue = (string) old('reason', $isEdit ? ($invoice['reason'] ?? '') : ''); ?>
        <div>
          <label class="block text-sm font-medium text-gray-700">Reason</label>
          <select name="reason" id="reason" class="inv-select-caret mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2">
            <option value="">Select reason</option>
            <option value="Sales Return" <?= $reasonValue === 'Sales Return' ? 'selected' : '' ?>>Sales Return</option>
            <option value="Post Sale Discount" <?= $reasonValue === 'Post Sale Discount' ? 'selected' : '' ?>>Post Sale Discount</option>
            <option value="Correction" <?= $reasonValue === 'Correction' ? 'selected' : '' ?>>Correction</option>
            <option value="Others" <?= $reasonValue === 'Others' ? 'selected' : '' ?>>Others</option>
          </select>
        </div>
        <?php endif; ?>
      </div>

      <hr class="inv-divider">

      <?php
        $showOrderField = $isRecurringMode || ! empty($docConfig['show_order_number']);
        $showReferenceField = (! $isRecurringMode) && ! empty($docConfig['show_reference']);
      ?>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
        <?php if (! $isRecurringMode): ?>
        <div>
          <label class="block text-sm font-medium text-gray-700">
            <?= esc((string) ($docConfig['number_label'] ?? 'Invoice#')) ?> <span class="text-red-600">*</span>
          </label>
          <div class="mt-1 flex items-center gap-2">
            <input
              type="text"
              name="invoice_number"
              class="block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
              required
              value="<?= esc($invNum) ?>">
            <?php if ($isCreditLike): ?>
              <?php if ($docType === 'vendor_credit'): ?>
                <button type="button" id="credit_note_number_config_btn" class="inv-config-btn credit-note-config-trigger" aria-label="Configure Vendor Credit Number Preferences" title="Configure Vendor Credit Number Preferences">
                  Configure
                </button>
              <?php else: ?>
                <button type="button" id="credit_note_number_config_btn" class="inv-gear-btn credit-note-config-trigger" aria-label="Configure Credit Note Number Preferences" title="Configure Credit Note Number Preferences">
                  <i class="fas fa-cog"></i>
                </button>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
        <?php else: ?>
        <input type="hidden" name="invoice_number" value="">
        <?php endif; ?>

        <?php if ($showOrderField): ?>
        <div class="<?= $isRecurringMode ? 'md:col-span-3' : (($showReferenceField || ! $isRecurringMode) ? 'md:col-span-2' : 'md:col-span-3') ?>">
          <label class="block text-sm font-medium text-gray-700">Order Number</label>
          <input
            type="text"
            name="order_number"
            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
            value="<?= esc((string) old('order_number', $isEdit ? ($invoice['order_number'] ?? '') : '')) ?>">
        </div>
        <?php endif; ?>

        <?php if ($showReferenceField): ?>
        <div>
          <label class="block text-sm font-medium text-gray-700">Reference#</label>
          <input
            type="text"
            name="reference_number"
            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
            value="<?= esc((string) old('reference_number', $isEdit ? ($invoice['reference_number'] ?? '') : '')) ?>">
        </div>
        <?php endif; ?>
      </div>

      <?php
        $showTermsDue = $isRecurringMode || ! empty($docConfig['show_terms_due']);
        $showAccountsField = $isRecurringMode || ! empty($docConfig['show_accounts_receivable']);
        if ($isRecurringMode) {
            $dateGridClass = 'md:grid-cols-2';
        } else {
            $visibleCount = 1 + ($showTermsDue ? 2 : 0) + ($showAccountsField ? 1 : 0);
            $dateGridClass = 'md:grid-cols-' . max(1, min(4, $visibleCount));
        }
      ?>
      <div class="grid grid-cols-1 <?= $dateGridClass ?> gap-4 mb-4">
        <?php if (!$isRecurringMode): ?>
        <div>
          <label class="block text-sm font-medium text-gray-700">
            <?= esc((string) ($docConfig['date_label'] ?? 'Invoice Date')) ?> <span class="text-red-600">*</span>
          </label>
          <input
            type="date"
            name="invoice_date"
            id="invoice_date"
            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
            required
            value="<?= esc((string) old('invoice_date', $isEdit ? ($invoice['invoice_date'] ?? date('Y-m-d')) : date('Y-m-d'))) ?>">
        </div>
        <?php endif; ?>
        <?php if ($showTermsDue): ?>
        <div>
          <label class="block text-sm font-medium text-gray-700">Terms</label>
          <?php $paymentTermValue = (string) old('payment_terms', $isEdit ? ($invoice['payment_terms'] ?? '') : 'Net 45'); ?>
          <select name="payment_terms" id="payment_terms" class="inv-select-caret mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2">
            <?php
              $termDaysMap = [
                'Due end of next month' => 'EONM',
                'Due end of the month' => 'EOM',
                'Due on Receipt' => '0',
                'Net 15' => '15',
                'Net 30' => '30',
                'Net 45' => '45',
                'Net 60' => '60',
                'Custom' => 'CUSTOM',
              ];
              $baseTerms = ['Due end of next month', 'Due end of the month', 'Due on Receipt', 'Net 15', 'Net 30', 'Net 45', 'Net 60', 'Custom'];
            ?>
            <?php foreach ($baseTerms as $pt): ?>
              <option value="<?= esc($pt) ?>" data-days="<?= esc($termDaysMap[$pt] ?? '') ?>" <?= $paymentTermValue === $pt ? 'selected' : '' ?>>
                <?= esc($pt) ?>
              </option>
            <?php endforeach; ?>
            <option value="__configure_terms__">Configure Terms</option>
          </select>
          <button type="button" id="configure_terms_btn" class="inv-link-btn mt-1">Configure Terms</button>
        </div>
        <?php if (!$isRecurringMode): ?>
        <div>
          <label class="block text-sm font-medium text-gray-700">Due Date</label>
          <input
            type="date"
            name="due_date"
            id="due_date"
            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
            value="<?= esc((string) old('due_date', $isEdit ? ($invoice['due_date'] ?? '') : '')) ?>">
        </div>
        <?php endif; ?>
        <?php endif; ?>
        <?php if ($showAccountsField): ?>
        <div>
          <label class="block text-sm font-medium text-gray-700">
            Accounts Receivable
            <i class="fas fa-info-circle text-gray-400 text-xs" title="Select receivable account"></i>
          </label>
          <select name="accounts_receivable" id="accounts_receivable" class="inv-select-caret mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2">
            <option value="">Select an account</option>
            <option value="Accounts Receivable" <?= $accountsReceivableValue === 'Accounts Receivable' ? 'selected' : '' ?>>Accounts Receivable</option>
            <option value="Sundry Debtors" <?= $accountsReceivableValue === 'Sundry Debtors' ? 'selected' : '' ?>>Sundry Debtors</option>
          </select>
        </div>
        <?php endif; ?>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-3">
        <div>
          <label class="block text-sm font-medium text-gray-700">Salesperson</label>
          <?php $salespersonIdValue = (string) old('salesperson_id', $isEdit ? ($invoice['salesperson_id'] ?? '') : ''); ?>
          <select
            name="salesperson_id"
            id="salesperson_id"
            class="inv-select-caret mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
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
          <?php $subjectEntity = (string) ($docConfig['subject_entity'] ?? 'invoice'); ?>
          <label class="block text-sm font-medium text-gray-700 flex items-center gap-1">
            Subject
            <i class="fas fa-info-circle text-gray-400 text-xs" title="Let your <?= esc(strtolower($partyLabel)) ?> know what this <?= esc($subjectEntity) ?> is for"></i>
          </label>
          <input
            type="text"
            name="subject"
            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
            placeholder="Let your <?= esc(strtolower($partyLabel)) ?> know what this <?= esc($subjectEntity) ?> is for"
            value="<?= esc((string) old('subject', $isEdit ? ($invoice['subject'] ?? '') : '')) ?>">
        </div>
      </div>

      <div id="item_client_error" class="hidden mb-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700"></div>

      <div class="inv-item-section mt-4">
        <div class="inv-item-section-header">
          <span class="fw-semibold">Item Table</span>
          <div class="inv-item-actions">
            <button type="button" id="add_new_item_quick_btn" class="inv-table-action-btn">
              <i class="fas fa-plus-circle"></i> Add New Item
            </button>
            <button type="button" id="scan_item_btn" class="inv-table-action-btn">
              <i class="fas fa-qrcode"></i> Scan Item
            </button>
            <div class="relative" id="bulk_actions_wrap">
              <button type="button" id="bulk_actions_btn" class="inv-table-action-btn">
                <i class="fas fa-layer-group"></i> Bulk Actions <i class="fas fa-caret-down"></i>
              </button>
              <div id="bulk_actions_menu" class="hidden inv-bulk-menu">
                <button type="button" data-bulk-action="update-lines" class="inv-bulk-menu-item">Bulk Update Line Items</button>
                <button type="button" id="bulk_toggle_additional_info" data-bulk-action="toggle-extra-info" class="inv-bulk-menu-item">Show All Additional Information</button>
                <button type="button" data-bulk-action="insert-items-bulk" class="inv-bulk-menu-item">Insert Items in Bulk</button>
                <button type="button" data-bulk-action="insert-header" class="inv-bulk-menu-item">Insert New Header</button>
              </div>
            </div>
          </div>
        </div>

        <div id="line_action_strip" class="inv-line-action-strip hidden">
          <button type="button" id="line_update_reporting_tags_btn" class="inv-line-strip-btn">Update Reporting Tags</button>
          <button type="button" id="line_update_account_btn" class="inv-line-strip-btn">Update Account</button>
          <button type="button" id="line_action_strip_close" class="inv-line-strip-close">&times;</button>
        </div>

        <div class="inv-item-table-wrap">
          <table class="table inv-item-table" id="itemTable">
            <thead>
              <tr>
                <?php if ($showRowSelection): ?>
                  <th style="width:45px">
                    <input type="checkbox" id="select_all_rows" aria-label="Select all line items">
                  </th>
                <?php endif; ?>
                <th style="width:36%">ITEM DETAILS</th>
                <th style="width:11%">QUANTITY</th>
                <th style="width:12%">RATE (Rs)</th>
                <?php if ($showInlineAccountColumn): ?>
                  <th style="width:13%">ACCOUNT</th>
                <?php elseif ($showLineDiscountColumn): ?>
                  <th style="width:11%">DISCOUNT</th>
                <?php endif; ?>
                <th style="width:12%">TAX</th>
                <th style="width:12%" class="text-end">AMOUNT (Rs)</th>
                <th style="width:40px;"></th>
              </tr>
            </thead>
            <tbody id="itemBody"></tbody>
          </table>
        </div>

        <div class="inv-row-meta-strip <?= $isRecurringMode ? 'hidden' : '' ?>" id="row_meta_strip">
          <?php if ($isRecurringMode): ?>
            <div class="inv-meta-wrap" id="row_sales_wrap">
              <span class="inv-meta-pill inv-meta-pill-static">
                <i class="fas fa-briefcase"></i> Sales
              </span>
            </div>
          <?php else: ?>
            <div class="inv-meta-wrap" id="row_account_wrap">
              <button type="button" id="row_account_btn" class="inv-meta-pill">
                <i class="fas fa-briefcase"></i> Select an account <i class="fas fa-caret-down"></i>
              </button>
              <div id="row_account_menu" class="hidden inv-meta-menu inv-meta-menu-accounts"></div>
            </div>
            <div class="inv-meta-wrap" id="row_discount_wrap">
              <button type="button" id="row_discount_btn" class="inv-meta-pill">
                <i class="fas fa-percent"></i> Discount <i class="fas fa-caret-down"></i>
              </button>
              <div id="row_discount_menu" class="hidden inv-meta-menu inv-meta-menu-accounts"></div>
            </div>
          <?php endif; ?>
          <div class="inv-meta-wrap" id="row_reporting_tags_wrap">
            <button type="button" id="row_reporting_tags_btn" class="inv-meta-pill">
              <i class="fas fa-tag"></i> Reporting Tags <i class="fas fa-caret-down"></i>
            </button>
          </div>
        </div>

        <div class="inv-item-footer-actions">
          <div class="inv-add-row-split" id="add_row_split">
            <button type="button" class="inv-footer-btn" id="add_row_btn">
              <span class="inv-plus-icon" aria-hidden="true">+</span>
              <span>Add New Row</span>
            </button>
            <button type="button" class="inv-footer-btn inv-footer-btn-slim" id="add_row_more_btn" aria-label="Row options">
              <span class="inv-caret-icon" aria-hidden="true">&#9662;</span>
            </button>
            <div id="add_row_menu" class="hidden inv-add-row-menu">
              <button type="button" class="inv-add-row-menu-item" data-add-row-action="header">Add New Header</button>
            </div>
          </div>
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
                    class="inv-select-caret inv-select-caret-sm border border-gray-300 rounded px-2 py-1 text-sm"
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
                  <select name="tds_tcs_label" id="tds_tcs_label" class="inv-select-caret border border-gray-300 rounded px-2 py-1 text-sm" style="width:220px;">
                    <option value="">Select a Tax</option>
                    <optgroup label="TDS" id="tds_options_group"></optgroup>
                    <option value="__manage_tds__">Manage TDS</option>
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
            <?php if ($showRoundOffPreference): ?>
              <tr>
                <td class="inv-tot-label">
                  <div class="flex flex-col text-left">
                    <span>Round Off</span>
                    <span class="text-xs text-gray-500" id="round_off_mode_text">(No Rounding)</span>
                  </div>
                </td>
                <td class="inv-tot-value">
                  <div class="flex items-center gap-2 justify-end">
                    <span id="displayRoundOff">0.00</span>
                    <button type="button" id="round_off_btn" class="round-off-pencil" aria-label="Round off preference">
                      <i class="fas fa-pencil-alt"></i>
                    </button>
                  </div>
                </td>
              </tr>
            <?php endif; ?>
            <tr class="inv-total-row">
              <td class="inv-tot-label fw-bold">Total (Rs)</td>
              <td class="inv-tot-value fw-bold" id="displayTotal">0.00</td>
            </tr>
          </table>
          <input type="hidden" name="total_amount" id="total_amount" value="<?= esc((string) old('total_amount', '0')) ?>">
          <input type="hidden" name="sub_total" id="sub_total" value="<?= esc((string) old('sub_total', '0')) ?>">
          <input type="hidden" name="round_off_mode" id="round_off_mode" value="<?= esc($showRoundOffPreference ? $roundOffModeValue : 'none') ?>">
          <input type="hidden" name="round_off_amount" id="round_off_amount" value="<?= esc($showRoundOffPreference ? $roundOffAmountValue : '0') ?>">
        </div>
      </div>

      <div class="grid grid-cols-1 gap-4 mt-4">
        <div>
          <label class="block text-sm font-medium text-gray-700"><?= esc($notesLabel) ?></label>
          <textarea
            name="customer_notes"
            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
            rows="3"
            placeholder="Please ensure payment is made within 30 days."><?= esc((string) old('customer_notes', $isEdit ? ($invoice['customer_notes'] ?? '') : '')) ?></textarea>
          <p class="text-xs text-gray-500 mt-1"><?= esc((string) ($docConfig['customer_notes_hint'] ?? 'Will be displayed on the invoice')) ?></p>
        </div>
      </div>

      <?php if ($customFieldDefinitions !== []): ?>
        <div class="mt-4">
          <h3 class="text-sm font-semibold text-gray-800">Additional Fields</h3>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
            <?php foreach ($customFieldDefinitions as $field): ?>
              <?php
                $fieldKey = (string) ($field['key'] ?? '');
                if ($fieldKey === '') { continue; }
                $fieldLabel = (string) ($field['label'] ?? $fieldKey);
                $fieldType = (string) ($field['type'] ?? 'text');
                $fieldRequired = ! empty($field['required']);
                $fieldOptions = (array) ($field['options'] ?? []);
                $fieldValue = (string) ($customFieldValues[$fieldKey] ?? '');
              ?>
              <div>
                <label class="block text-sm font-medium text-gray-700">
                  <?= esc($fieldLabel) ?><?php if ($fieldRequired): ?> <span class="text-red-600">*</span><?php endif; ?>
                </label>
                <?php if ($fieldType === 'textarea'): ?>
                  <textarea
                    name="custom_fields[<?= esc($fieldKey, 'attr') ?>]"
                    class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
                    rows="3"
                    <?= $fieldRequired ? 'required' : '' ?>
                  ><?= esc($fieldValue) ?></textarea>
                <?php elseif ($fieldType === 'select'): ?>
                  <select
                    name="custom_fields[<?= esc($fieldKey, 'attr') ?>]"
                    class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2 inv-select-caret"
                    <?= $fieldRequired ? 'required' : '' ?>
                  >
                    <option value="">Select</option>
                    <?php foreach ($fieldOptions as $option): ?>
                      <option value="<?= esc((string) $option, 'attr') ?>" <?= $fieldValue === (string) $option ? 'selected' : '' ?>>
                        <?= esc((string) $option) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                <?php else: ?>
                  <?php
                    $inputType = 'text';
                    if ($fieldType === 'number') {
                        $inputType = 'number';
                    } elseif ($fieldType === 'date') {
                        $inputType = 'date';
                    }
                  ?>
                  <input
                    type="<?= esc($inputType, 'attr') ?>"
                    name="custom_fields[<?= esc($fieldKey, 'attr') ?>]"
                    class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
                    value="<?= esc($fieldValue, 'attr') ?>"
                    <?= $fieldRequired ? 'required' : '' ?>
                    <?= $inputType === 'number' ? 'step="0.01"' : '' ?>
                  >
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">Terms &amp; Conditions</label>
          <textarea
            name="terms_conditions"
            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm px-3 py-2"
            rows="4"
            placeholder="Enter terms & conditions"><?= esc((string) old('terms_conditions', $isEdit ? ($invoice['terms_conditions'] ?? '') : $defaultTermsText)) ?></textarea>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700"><?= esc((string) ($docConfig['attachment_label'] ?? 'Attach File(s) to Invoice')) ?></label>
          <input type="file" name="invoice_attachments[]" id="invoice_attachments" class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2 text-sm" multiple>
          <p class="text-xs text-gray-500 mt-1">You can upload a maximum of 10 files, 10MB each.</p>
        </div>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-2 mt-6">
      <?php if ($isRecurringMode): ?>
        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700" onclick="setAction('draft')">
          Save Recurring Profile
        </button>
      <?php else: ?>
        <div class="inv-save-split" id="draft_save_split">
          <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-l-md hover:bg-blue-700" onclick="setAction('draft')">
            Save as Draft
          </button>
          <button type="button" class="inv-save-split-toggle px-3 py-2 bg-blue-600 text-white rounded-r-md hover:bg-blue-700" data-toggle-menu="draft_save_menu" aria-label="Draft options">
            <span class="inv-caret-icon" aria-hidden="true">&#9662;</span>
          </button>
          <div id="draft_save_menu" class="hidden inv-save-split-menu">
            <button type="submit" class="inv-save-split-item" onclick="setAction('submit')">Save and Submit</button>
            <button type="submit" class="inv-save-split-item" onclick="setAction('draft')">Save as Draft</button>
          </div>
        </div>
        <div class="inv-save-split" id="send_save_split">
          <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-l-md hover:bg-green-700" onclick="setAction('send')">
            <?= esc((string) ($docConfig['send_button_label'] ?? 'Save and Send')) ?>
          </button>
          <button type="button" class="inv-save-split-toggle px-3 py-2 bg-green-600 text-white rounded-r-md hover:bg-green-700" data-toggle-menu="send_save_menu" aria-label="Send options">
            <span class="inv-caret-icon" aria-hidden="true">&#9662;</span>
          </button>
          <div id="send_save_menu" class="hidden inv-save-split-menu inv-save-split-menu-right">
            <?php if ($isCreditNoteMode): ?>
              <button type="submit" class="inv-save-split-item" onclick="setAction('submit')">
                <span class="inv-save-split-item-label"><i class="far fa-paper-plane"></i><span>Save and Submit</span></span>
              </button>
              <button type="submit" class="inv-save-split-item" onclick="setAction('send')">
                <span class="inv-save-split-item-label"><i class="far fa-thumbs-up"></i><span>Save and Approve</span></span>
              </button>
            <?php else: ?>
              <button type="submit" class="inv-save-split-item" onclick="setAction('send')">
                <span class="inv-save-split-item-label"><i class="fas fa-print"></i><span>Save and Print</span></span>
              </button>
              <?php if ($approvalEnabledForInvoice): ?>
                <button type="submit" class="inv-save-split-item" onclick="setAction('submit')">
                  <span class="inv-save-split-item-label"><i class="far fa-thumbs-up"></i><span>Save and Approve</span></span>
                </button>
              <?php endif; ?>
              <button type="submit" class="inv-save-split-item" onclick="setAction('send')">
                <span class="inv-save-split-item-label"><i class="far fa-share-square"></i><span>Save and Share</span></span>
              </button>
              <button type="submit" class="inv-save-split-item" onclick="setAction('draft')">
                <span class="inv-save-split-item-label"><i class="far fa-clock"></i><span>Save and Send Later</span></span>
              </button>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
      <a href="<?= esc(site_url(ltrim($listUrl, '/')), 'attr') ?>" class="text-gray-500 hover:text-gray-700 ml-4">Cancel</a>

      <div class="ml-auto flex items-center gap-6">
        <?php if ($isEdit && ! $isRecurringMode && ! empty($docConfig['allow_make_recurring'])): ?>
          <a href="<?= site_url('sales/invoices/recurring/new?from_invoice_id=' . (int) ($invoice['id'] ?? 0)) ?>" class="text-gray-500 hover:text-gray-700 flex items-center gap-1">
            <i class="fas fa-sync-alt"></i> Make Recurring
          </a>
        <?php endif; ?>
        <div class="text-xs text-gray-500 text-right leading-5">
          <div>Total Amount: Rs <span id="footer_total_amount">0.00</span></div>
          <div>Total Quantity: <span id="footer_total_quantity">0.00</span></div>
        </div>
      </div>
    </div>
  </form>
</div>

<div id="new_customer_modal" class="hidden inv-modal-wrap inv-customer-modal-wrap">
  <div class="inv-modal-overlay" data-new-customer-close="1"></div>
  <div class="inv-modal-card inv-customer-modal-card">
    <div class="inv-modal-header">
      <h3 class="text-lg font-medium text-gray-900">New <?= esc($partyLabel) ?></h3>
      <button type="button" id="new_customer_close_btn" class="inv-modal-close-btn" aria-label="Close">&times;</button>
    </div>
    <form id="new_customer_form">
      <?= csrf_field() ?>
      <div class="inv-customer-modal-body">
        <div id="new_customer_error" class="hidden mb-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700"></div>

        <?php if (! $isPurchaseContext): ?>
        <div class="inv-customer-row">
          <label class="inv-customer-label"><?= esc($partyLabel) ?> Type</label>
          <div class="inv-customer-field-wrap">
            <label class="inline-flex items-center gap-2 text-sm text-gray-700 mr-4">
              <input type="radio" name="customer_type" value="business" checked> Business
            </label>
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
              <input type="radio" name="customer_type" value="individual"> Individual
            </label>
          </div>
        </div>
        <?php endif; ?>

        <div class="inv-customer-row">
          <label class="inv-customer-label">Primary Contact</label>
          <div class="inv-customer-field-wrap grid grid-cols-1 md:grid-cols-3 gap-2">
            <select name="salutation" id="new_customer_salutation" class="inv-customer-input inv-select-caret">
              <option value="">Salutation</option>
              <option value="Mr.">Mr.</option>
              <option value="Mrs.">Mrs.</option>
              <option value="Ms.">Ms.</option>
              <option value="Dr.">Dr.</option>
            </select>
            <input type="text" name="first_name" id="new_customer_first_name" class="inv-customer-input" placeholder="First Name">
            <input type="text" name="last_name" id="new_customer_last_name" class="inv-customer-input" placeholder="Last Name">
          </div>
        </div>

        <div class="inv-customer-row">
          <label for="new_customer_company_name" class="inv-customer-label">Company Name</label>
          <div class="inv-customer-field-wrap">
            <input type="text" name="company_name" id="new_customer_company_name" class="inv-customer-input" placeholder="Company Name">
          </div>
        </div>

        <div class="inv-customer-row">
          <label for="new_customer_display_name" class="inv-customer-label">Display Name <span class="text-red-600">*</span></label>
          <div class="inv-customer-field-wrap">
            <div class="inv-customer-select-like">
              <input type="text" name="display_name" id="new_customer_display_name" class="inv-customer-input inv-customer-input-chevron" placeholder="Select or type to add" required>
              <span class="inv-customer-chevron" aria-hidden="true"><i class="fas fa-angle-down"></i></span>
            </div>
          </div>
        </div>

        <div class="inv-customer-row">
          <label for="new_customer_email" class="inv-customer-label">Email Address</label>
          <div class="inv-customer-field-wrap">
            <input type="email" name="email" id="new_customer_email" class="inv-customer-input" placeholder="Email Address">
          </div>
        </div>

        <div class="inv-customer-row">
          <label for="new_customer_customer_number" class="inv-customer-label"><?= esc($partyLabel) ?> Number <span class="text-red-600">*</span></label>
          <div class="inv-customer-field-wrap">
            <div class="inv-customer-number-wrap">
              <input
                type="text"
                name="<?= $isPurchaseContext ? 'vendor_number' : 'customer_number' ?>"
                id="new_customer_customer_number"
                class="inv-customer-input inv-customer-number-input"
                value="<?= esc($defaultCustomerNumber) ?>"
                required>
              <button
                type="button"
                id="new_customer_number_config_btn"
                class="inv-customer-number-config-btn"
                aria-label="Configure <?= esc($partyLabel) ?> Number Preferences">
                <i class="fas fa-cog"></i>
              </button>
            </div>
          </div>
        </div>

        <div class="inv-customer-row">
          <label class="inv-customer-label">Phone</label>
          <div class="inv-customer-field-wrap grid grid-cols-1 md:grid-cols-2 gap-2">
            <div class="flex gap-2">
              <select class="inv-customer-code inv-select-caret inv-select-caret-sm">
                <option>+91</option>
              </select>
              <input type="text" name="work_phone" id="new_customer_work_phone" class="inv-customer-input" placeholder="Work Phone">
            </div>
            <div class="flex gap-2">
              <select class="inv-customer-code inv-select-caret inv-select-caret-sm">
                <option>+91</option>
              </select>
              <input type="text" name="mobile" id="new_customer_mobile" class="inv-customer-input" placeholder="Mobile">
            </div>
          </div>
        </div>

        <div class="inv-customer-row">
          <label for="new_customer_language" class="inv-customer-label"><?= esc($partyLabel) ?> Language</label>
          <div class="inv-customer-field-wrap">
            <select name="<?= $isPurchaseContext ? 'vendor_language' : 'customer_language' ?>" id="new_customer_language" class="inv-customer-input inv-select-caret">
              <option value="English">English</option>
              <option value="Hindi">Hindi</option>
            </select>
          </div>
        </div>

        <div class="inv-customer-tabs" role="tablist">
          <button type="button" class="inv-customer-tab active" data-customer-tab-target="other_details">Other Details</button>
          <button type="button" class="inv-customer-tab" data-customer-tab-target="address">Address</button>
          <?php if ($isPurchaseContext): ?>
            <button type="button" class="inv-customer-tab" data-customer-tab-target="bank_details">Bank Details</button>
          <?php endif; ?>
          <button type="button" class="inv-customer-tab" data-customer-tab-target="custom_fields">Custom Fields</button>
          <button type="button" class="inv-customer-tab" data-customer-tab-target="reporting_tags">Reporting Tags</button>
          <button type="button" class="inv-customer-tab" data-customer-tab-target="remarks">Remarks</button>
        </div>

        <div id="customer_tab_other_details" class="inv-customer-tab-panel">
          <div class="inv-customer-row">
            <label for="new_customer_gst_treatment" class="inv-customer-label">GST Treatment <span class="text-red-600">*</span></label>
            <div class="inv-customer-field-wrap">
              <select name="gst_treatment" id="new_customer_gst_treatment" class="inv-customer-input inv-select-caret" required>
                <option value="">Select a GST treatment</option>
                <option value="business_gst">Registered Business - GST</option>
                <option value="business_composition">Registered Business - Composition</option>
                <option value="unregistered_business">Unregistered Business</option>
                <option value="consumer">Consumer</option>
                <option value="overseas">Overseas</option>
              </select>
            </div>
          </div>

          <div class="inv-customer-row">
            <label for="new_customer_place_of_supply" class="inv-customer-label">
              <?= $isPurchaseContext ? 'Source of Supply' : 'Place of Supply' ?> <span class="text-red-600">*</span>
            </label>
            <div class="inv-customer-field-wrap">
              <select name="<?= $isPurchaseContext ? 'source_of_supply' : 'place_of_supply' ?>" id="new_customer_place_of_supply" class="inv-customer-input inv-select-caret" required>
                <option value=""><?= $isPurchaseContext ? 'Select source of supply' : 'Select place of supply' ?></option>
                <option value="Andhra Pradesh">Andhra Pradesh</option>
                <option value="Delhi">Delhi</option>
                <option value="Gujarat">Gujarat</option>
                <option value="Haryana">Haryana</option>
                <option value="Karnataka">Karnataka</option>
                <option value="Maharashtra">Maharashtra</option>
                <option value="Tamil Nadu">Tamil Nadu</option>
                <option value="Uttar Pradesh">Uttar Pradesh</option>
                <option value="West Bengal">West Bengal</option>
              </select>
            </div>
          </div>

          <div class="inv-customer-row">
            <label for="new_customer_pan" class="inv-customer-label">PAN</label>
            <div class="inv-customer-field-wrap">
              <input type="text" name="pan" id="new_customer_pan" class="inv-customer-input" placeholder="PAN">
            </div>
          </div>

          <?php if ($isPurchaseContext): ?>
            <div class="inv-customer-row">
              <label class="inv-customer-label">MSME Registered?</label>
              <div class="inv-customer-field-wrap">
                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                  <input type="checkbox" name="msme_registered" value="1"> This <?= esc(strtolower($partyLabel)) ?> is MSME registered
                </label>
              </div>
            </div>
          <?php endif; ?>

          <?php if (! $isPurchaseContext): ?>
            <div class="inv-customer-row">
              <label class="inv-customer-label">Tax Preference <span class="text-red-600">*</span></label>
              <div class="inv-customer-field-wrap">
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 mr-4">
                  <input type="radio" name="tax_preference" value="taxable" checked> Taxable
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                  <input type="radio" name="tax_preference" value="tax_exempt"> Tax Exempt
                </label>
              </div>
            </div>
          <?php endif; ?>

          <div class="inv-customer-row">
            <label for="new_customer_currency" class="inv-customer-label">Currency</label>
            <div class="inv-customer-field-wrap">
              <select name="currency" id="new_customer_currency" class="inv-customer-input inv-select-caret">
                <option value="INR">INR - Indian Rupee</option>
                <option value="USD">USD - US Dollar</option>
              </select>
            </div>
          </div>

          <?php if (! $isPurchaseContext): ?>
            <div class="inv-customer-row">
              <label for="new_customer_account_receivable" class="inv-customer-label">Accounts Receivable</label>
              <div class="inv-customer-field-wrap">
                <select name="account_receivable" id="new_customer_account_receivable" class="inv-customer-input inv-select-caret">
                  <option value="">Select an account</option>
                  <option value="Accounts Receivable">Accounts Receivable</option>
                  <option value="Sundry Debtors">Sundry Debtors</option>
                </select>
              </div>
            </div>
          <?php endif; ?>

          <div class="inv-customer-row">
            <label for="new_customer_opening_balance" class="inv-customer-label">Opening Balance</label>
            <div class="inv-customer-field-wrap">
              <div class="flex">
                <span class="inv-currency-prefix">INR</span>
                <input type="number" name="opening_balance" id="new_customer_opening_balance" class="inv-customer-input inv-customer-input-inline" step="0.01" placeholder="0.00">
              </div>
            </div>
          </div>

          <div class="inv-customer-row">
            <label for="new_customer_payment_terms" class="inv-customer-label">Payment Terms</label>
            <div class="inv-customer-field-wrap">
              <select name="payment_terms" id="new_customer_payment_terms" class="inv-customer-input inv-select-caret">
                <option value="Due end of next month">Due end of next month</option>
                <option value="Due end of the month">Due end of the month</option>
                <option value="Due on Receipt">Due on Receipt</option>
                <option value="Net 15">Net 15</option>
                <option value="Net 30">Net 30</option>
                <option value="Net 45">Net 45</option>
                <option value="Net 60">Net 60</option>
              </select>
            </div>
          </div>

          <?php if ($isPurchaseContext): ?>
            <div class="inv-customer-row">
              <label for="new_customer_tds" class="inv-customer-label">TDS</label>
              <div class="inv-customer-field-wrap">
                <select name="tds" id="new_customer_tds" class="inv-customer-input inv-select-caret">
                  <option value="">Select a Tax</option>
                </select>
              </div>
            </div>
          <?php endif; ?>

          <?php if (! $isPurchaseContext): ?>
            <div class="inv-customer-row">
              <label for="new_customer_price_list" class="inv-customer-label">Price List</label>
              <div class="inv-customer-field-wrap">
                <input type="text" name="price_list" id="new_customer_price_list" class="inv-customer-input" placeholder="Price List">
              </div>
            </div>

            <div class="inv-customer-row">
              <label class="inv-customer-label">Enable Portal?</label>
              <div class="inv-customer-field-wrap">
                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                  <input type="checkbox" name="enable_portal" value="1"> Allow portal access for this customer
                </label>
              </div>
            </div>
          <?php endif; ?>

          <div class="inv-customer-row">
            <label class="inv-customer-label">Documents</label>
            <div class="inv-customer-field-wrap">
              <input type="file" name="documents[]" class="inv-customer-input" multiple>
              <p class="text-xs text-gray-500 mt-1">You can upload a maximum of 10 files, 10MB each.</p>
            </div>
          </div>

          <div class="inv-customer-row">
            <label class="inv-customer-label"></label>
            <div class="inv-customer-field-wrap">
              <button type="button" id="new_customer_toggle_more_btn" class="inv-link-btn">Add more details</button>
            </div>
          </div>

          <div id="new_customer_more_details" class="hidden">
            <div class="inv-customer-row">
              <label for="new_customer_website_url" class="inv-customer-label">Website URL</label>
              <div class="inv-customer-field-wrap">
                <input type="url" name="website_url" id="new_customer_website_url" class="inv-customer-input" placeholder="ex: www.zylker.com">
              </div>
            </div>
            <div class="inv-customer-row">
              <label for="new_customer_department" class="inv-customer-label">Department</label>
              <div class="inv-customer-field-wrap">
                <input type="text" name="department" id="new_customer_department" class="inv-customer-input" placeholder="Department">
              </div>
            </div>
            <div class="inv-customer-row">
              <label for="new_customer_designation" class="inv-customer-label">Designation</label>
              <div class="inv-customer-field-wrap">
                <input type="text" name="designation" id="new_customer_designation" class="inv-customer-input" placeholder="Designation">
              </div>
            </div>
            <div class="inv-customer-row">
              <label for="new_customer_x_handle" class="inv-customer-label">X</label>
              <div class="inv-customer-field-wrap">
                <input type="url" name="x_handle" id="new_customer_x_handle" class="inv-customer-input" placeholder="https://x.com/">
              </div>
            </div>
            <div class="inv-customer-row">
              <label for="new_customer_skype" class="inv-customer-label">Skype Name/Number</label>
              <div class="inv-customer-field-wrap">
                <input type="text" name="skype" id="new_customer_skype" class="inv-customer-input" placeholder="Skype Name/Number">
              </div>
            </div>
            <div class="inv-customer-row">
              <label for="new_customer_facebook_url" class="inv-customer-label">Facebook</label>
              <div class="inv-customer-field-wrap">
                <input type="url" name="facebook_url" id="new_customer_facebook_url" class="inv-customer-input" placeholder="http://www.facebook.com/">
              </div>
            </div>
            <div class="inv-customer-row">
              <label for="new_customer_customer_owner" class="inv-customer-label"><?= esc($partyLabel) ?> Owner</label>
              <div class="inv-customer-field-wrap">
                <input type="text" name="<?= $isPurchaseContext ? 'vendor_owner' : 'customer_owner' ?>" id="new_customer_customer_owner" class="inv-customer-input" placeholder="Assign <?= esc(strtolower($partyLabel)) ?> owner">
              </div>
            </div>
          </div>

          <div class="inv-customer-owner-note">
            <strong><?= esc($partyLabel) ?> Owner:</strong> Assign a user as the <?= esc(strtolower($partyLabel)) ?> owner to provide access only to the data of this <?= esc(strtolower($partyLabel)) ?>.
            <a href="#" class="inv-link-btn-inline">Learn More</a>
          </div>
        </div>

        <div id="customer_tab_address" class="inv-customer-tab-panel hidden">
          <div class="inv-address-grid">
            <div class="inv-address-col">
              <h4 class="inv-address-title">Billing Address</h4>

              <div class="inv-address-field">
                <label for="new_customer_billing_attention">Attention</label>
                <input type="text" id="new_customer_billing_attention" name="billing_attention" class="inv-customer-input">
              </div>
              <div class="inv-address-field">
                <label for="new_customer_billing_country">Country/Region</label>
                <select id="new_customer_billing_country" name="billing_country" class="inv-customer-input inv-select-caret">
                  <option value="">Select</option>
                  <option value="India">India</option>
                  <option value="United States">United States</option>
                </select>
              </div>
              <div class="inv-address-field">
                <label for="new_customer_billing_street1">Address</label>
                <textarea id="new_customer_billing_street1" name="billing_street1" class="inv-customer-input" rows="2" placeholder="Street 1"></textarea>
              </div>
              <div class="inv-address-field">
                <label for="new_customer_billing_street2"></label>
                <textarea id="new_customer_billing_street2" name="billing_street2" class="inv-customer-input" rows="2" placeholder="Street 2"></textarea>
              </div>
              <div class="inv-address-field">
                <label for="new_customer_billing_city">City</label>
                <input type="text" id="new_customer_billing_city" name="billing_city" class="inv-customer-input">
              </div>
              <div class="inv-address-field">
                <label for="new_customer_billing_state">State</label>
                <div class="inv-customer-select-like">
                  <input type="text" id="new_customer_billing_state" name="billing_state" class="inv-customer-input inv-customer-input-chevron" placeholder="Select or type to add">
                  <span class="inv-customer-chevron" aria-hidden="true"><i class="fas fa-angle-down"></i></span>
                </div>
              </div>
              <div class="inv-address-field">
                <label for="new_customer_billing_pin">Pin Code</label>
                <input type="text" id="new_customer_billing_pin" name="billing_pin_code" class="inv-customer-input">
              </div>
              <div class="inv-address-field">
                <label for="new_customer_billing_phone">Phone</label>
                <div class="flex gap-2">
                  <select class="inv-customer-code inv-select-caret inv-select-caret-sm">
                    <option>+91</option>
                  </select>
                  <input type="text" id="new_customer_billing_phone" name="billing_phone" class="inv-customer-input">
                </div>
              </div>
              <div class="inv-address-field">
                <label for="new_customer_billing_fax">Fax Number</label>
                <input type="text" id="new_customer_billing_fax" name="billing_fax_number" class="inv-customer-input">
              </div>
            </div>

            <div class="inv-address-col">
              <h4 class="inv-address-title">
                Shipping Address
                <span class="inv-address-copy-wrap">( <button type="button" id="copy_billing_address_btn" class="inv-link-btn-inline">Copy billing address</button> )</span>
              </h4>

              <div class="inv-address-field">
                <label for="new_customer_shipping_attention">Attention</label>
                <input type="text" id="new_customer_shipping_attention" name="shipping_attention" class="inv-customer-input">
              </div>
              <div class="inv-address-field">
                <label for="new_customer_shipping_country">Country/Region</label>
                <select id="new_customer_shipping_country" name="shipping_country" class="inv-customer-input inv-select-caret">
                  <option value="">Select</option>
                  <option value="India">India</option>
                  <option value="United States">United States</option>
                </select>
              </div>
              <div class="inv-address-field">
                <label for="new_customer_shipping_street1">Address</label>
                <textarea id="new_customer_shipping_street1" name="shipping_street1" class="inv-customer-input" rows="2" placeholder="Street 1"></textarea>
              </div>
              <div class="inv-address-field">
                <label for="new_customer_shipping_street2"></label>
                <textarea id="new_customer_shipping_street2" name="shipping_street2" class="inv-customer-input" rows="2" placeholder="Street 2"></textarea>
              </div>
              <div class="inv-address-field">
                <label for="new_customer_shipping_city">City</label>
                <input type="text" id="new_customer_shipping_city" name="shipping_city" class="inv-customer-input">
              </div>
              <div class="inv-address-field">
                <label for="new_customer_shipping_state">State</label>
                <div class="inv-customer-select-like">
                  <input type="text" id="new_customer_shipping_state" name="shipping_state" class="inv-customer-input inv-customer-input-chevron" placeholder="Select or type to add">
                  <span class="inv-customer-chevron" aria-hidden="true"><i class="fas fa-angle-down"></i></span>
                </div>
              </div>
              <div class="inv-address-field">
                <label for="new_customer_shipping_pin">Pin Code</label>
                <input type="text" id="new_customer_shipping_pin" name="shipping_pin_code" class="inv-customer-input">
              </div>
              <div class="inv-address-field">
                <label for="new_customer_shipping_phone">Phone</label>
                <div class="flex gap-2">
                  <select class="inv-customer-code inv-select-caret inv-select-caret-sm">
                    <option>+91</option>
                  </select>
                  <input type="text" id="new_customer_shipping_phone" name="shipping_phone" class="inv-customer-input">
                </div>
              </div>
              <div class="inv-address-field">
                <label for="new_customer_shipping_fax">Fax Number</label>
                <input type="text" id="new_customer_shipping_fax" name="shipping_fax_number" class="inv-customer-input">
              </div>
            </div>
          </div>

          <div class="inv-address-note">
            <strong>Note:</strong>
            <ul>
              <li>Add and manage additional addresses from this Customers and Vendors details section.</li>
              <li>You can customise how <?= esc(strtolower($partyLabel)) ?> addresses are displayed in transaction PDFs. To do this, go to Settings &gt; Preferences &gt; Customers and Vendors, and navigate to the Address Format sections.</li>
            </ul>
          </div>
        </div>

        <?php if ($isPurchaseContext): ?>
          <div id="customer_tab_bank_details" class="inv-customer-tab-panel hidden">
            <div class="inv-customer-row">
              <label for="new_customer_bank_details" class="inv-customer-label">Bank Details</label>
              <div class="inv-customer-field-wrap">
                <textarea name="bank_details" id="new_customer_bank_details" rows="3" class="inv-customer-input" placeholder="Enter bank details"></textarea>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <div id="customer_tab_custom_fields" class="inv-customer-tab-panel hidden">
          <p class="text-sm text-gray-500">Start adding custom fields from Settings &gt; Preferences &gt; Customers and Vendors.</p>
        </div>

        <div id="customer_tab_reporting_tags" class="inv-customer-tab-panel hidden">
          <p class="text-sm text-gray-500">You've not created any Reporting Tags yet.</p>
        </div>

        <div id="customer_tab_remarks" class="inv-customer-tab-panel hidden">
          <div class="inv-customer-row">
            <label for="new_customer_remarks" class="inv-customer-label">Remarks</label>
            <div class="inv-customer-field-wrap">
              <textarea name="remarks" id="new_customer_remarks" rows="3" class="inv-customer-input" placeholder="For internal use"></textarea>
            </div>
          </div>
        </div>
      </div>
      <div class="inv-modal-footer">
        <button type="submit" id="new_customer_save_btn" class="inv-primary-btn">Save</button>
        <button type="button" id="new_customer_cancel_btn" class="inv-secondary-btn">Cancel</button>
      </div>
    </form>
  </div>
</div>

<div id="customer_number_pref_modal" class="hidden inv-modal-wrap">
  <div class="inv-modal-overlay" data-customer-number-pref-close="1"></div>
  <div class="inv-modal-card" style="max-width: 640px;">
  <div class="inv-modal-header">
    <h3 class="text-lg font-medium text-gray-900">Configure <?= esc($partyLabel) ?> Numbers Preferences</h3>
    <button type="button" id="customer_number_pref_close_btn" class="inv-modal-close-btn">&times;</button>
  </div>
    <div class="p-5 space-y-4">
      <p class="text-sm text-gray-700">
        <?= esc($partyLabel) ?> numbers will be auto-generated based on the preferences below. For each new <?= esc(strtolower($partyLabel)) ?> that is
        created, the number after the prefix will be incremented by 1.
      </p>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div>
          <label for="customer_number_prefix" class="block text-sm text-gray-700 mb-1">Prefix</label>
          <input type="text" id="customer_number_prefix" class="inv-customer-input" value="<?= esc($customerNumberPrefix) ?>">
        </div>
        <div>
          <label for="customer_number_next" class="block text-sm text-gray-700 mb-1">Next Number</label>
          <input type="number" id="customer_number_next" class="inv-customer-input" min="1" step="1" value="<?= esc((string) $customerNumberNext) ?>">
        </div>
      </div>
      <div class="rounded-md border border-amber-100 bg-amber-50 p-3 text-sm text-amber-900">
        <strong>Note:</strong> If you want to change only this <?= esc(strtolower($partyLabel)) ?>'s number without affecting current series,
        edit it directly in the <?= esc($partyLabel) ?> Number field after closing this popup.
      </div>
      <div id="customer_number_pref_error" class="hidden rounded-md bg-red-50 px-3 py-2 text-sm text-red-700"></div>
    </div>
    <div class="inv-modal-footer">
      <button type="button" id="customer_number_pref_save_btn" class="inv-success-btn">Save</button>
      <button type="button" id="customer_number_pref_cancel_btn" class="inv-secondary-btn">Cancel</button>
    </div>
  </div>
</div>

<div id="credit_note_number_pref_modal" class="hidden inv-modal-wrap">
  <div class="inv-modal-overlay" data-credit-note-pref-close="1"></div>
  <div class="inv-modal-card" style="max-width: 680px;">
    <div class="inv-modal-header">
      <h3 class="text-lg font-medium text-gray-900">Configure Credit Note Number Preferences</h3>
      <button type="button" id="credit_note_number_pref_close_btn" class="inv-modal-close-btn">&times;</button>
    </div>
    <div class="p-5 space-y-4">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm text-gray-700">
        <div>
          <div class="text-xs uppercase text-gray-500">Branch</div>
          <div class="font-medium">Head Office</div>
        </div>
        <div>
          <div class="text-xs uppercase text-gray-500">Associated Series</div>
          <div class="font-medium">Default Transaction Series</div>
        </div>
      </div>
      <hr class="inv-divider">
      <p class="text-sm text-gray-700">
        Your credit note numbers are set on auto-generate mode to save your time. Are you sure about changing this setting?
      </p>
      <div class="space-y-3">
        <label class="flex items-center gap-2 text-sm text-gray-700">
          <input type="radio" name="credit_note_number_mode" id="credit_note_number_mode_auto" value="auto" checked>
          Continue auto-generating credit note numbers
          <i class="fas fa-info-circle text-gray-400 text-xs" title="Auto-generate credit note numbers"></i>
        </label>
        <div id="credit_note_number_auto_fields" class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label for="credit_note_number_prefix" class="block text-sm text-gray-700 mb-1">Prefix</label>
            <input type="text" id="credit_note_number_prefix" class="inv-customer-input" value="<?= esc($creditNoteNumberPrefix) ?>">
          </div>
          <div>
            <label for="credit_note_number_next" class="block text-sm text-gray-700 mb-1">Next Number</label>
            <input type="text" id="credit_note_number_next" class="inv-customer-input" value="<?= esc($creditNoteNumberNext) ?>">
          </div>
        </div>
        <label class="flex items-center gap-2 text-sm text-gray-700">
          <input type="radio" name="credit_note_number_mode" id="credit_note_number_mode_manual" value="manual">
          Enter credit note numbers manually
        </label>
      </div>
    </div>
    <div class="inv-modal-footer">
      <button type="button" id="credit_note_number_pref_save_btn" class="inv-success-btn">Save</button>
      <button type="button" id="credit_note_number_pref_cancel_btn" class="inv-secondary-btn">Cancel</button>
    </div>
  </div>
</div>

<div id="reporting_tags_info_modal" class="hidden inv-modal-wrap">
  <div class="inv-modal-overlay" data-reporting-info-close="1"></div>
  <div class="inv-modal-card" style="max-width: 640px;">
    <div class="inv-modal-header">
      <h3 class="text-lg font-medium text-gray-900">Reporting Tags</h3>
      <button type="button" id="reporting_info_close_btn" class="inv-modal-close-btn">&times;</button>
    </div>
    <div class="p-5">
      <p class="text-sm text-gray-700">
        There are no active reporting tags, or no tags have been created for association at the item level.
        Kindly create or edit reporting tags from Settings.
      </p>
    </div>
    <div class="inv-modal-footer">
      <button type="button" id="reporting_info_ok_btn" class="inv-secondary-btn">OK</button>
    </div>
  </div>
</div>

<div id="configure_terms_modal" class="hidden inv-modal-wrap">
  <div class="inv-modal-overlay" data-configure-terms-close="1"></div>
  <div class="inv-modal-card" style="max-width: 640px;">
    <div class="inv-modal-header">
      <h3 class="text-lg font-medium text-gray-900">Configure Payment Terms</h3>
      <button type="button" id="configure_terms_close_btn" class="inv-modal-close-btn">&times;</button>
    </div>
    <div class="p-4">
      <div class="inv-terms-grid-head">
        <div>TERM NAME</div>
        <div>NUMBER OF DAYS</div>
      </div>
      <div id="configure_terms_rows" class="inv-terms-grid-body"></div>
      <button type="button" id="configure_terms_add_btn" class="inv-link-btn mt-3">
        <i class="fas fa-plus-circle"></i> Add New
      </button>
    </div>
    <div class="inv-modal-footer">
      <button type="button" id="configure_terms_save_btn" class="inv-primary-btn">Save</button>
      <button type="button" id="configure_terms_cancel_btn" class="inv-secondary-btn">Cancel</button>
    </div>
  </div>
</div>

<?php if ($showRoundOffPreference): ?>
  <div id="round_off_modal" class="hidden inv-modal-wrap">
    <div class="inv-modal-overlay" data-round-off-close="1"></div>
    <div class="inv-modal-card" style="max-width: 420px;">
      <div class="inv-modal-header">
        <h3 class="text-lg font-medium text-gray-900">Rounding Off Preference</h3>
        <button type="button" id="round_off_close_btn" class="inv-modal-close-btn">&times;</button>
      </div>
      <div class="p-4">
        <label class="flex items-center gap-2 text-sm text-gray-700 mb-2">
          <input type="radio" name="round_off_pref" value="none" <?= $roundOffModeValue === 'none' ? 'checked' : '' ?>>
          No Rounding
        </label>
        <label class="flex items-center gap-2 text-sm text-gray-700">
          <input type="radio" name="round_off_pref" value="nearest_whole" <?= $roundOffModeValue === 'nearest_whole' ? 'checked' : '' ?>>
          Round off the total to the nearest whole number
        </label>
      </div>
      <div class="inv-modal-footer">
        <button type="button" id="round_off_update_btn" class="inv-primary-btn">Update</button>
        <button type="button" id="round_off_cancel_btn" class="inv-secondary-btn">Cancel</button>
      </div>
    </div>
  </div>
<?php endif; ?>

<div id="new_item_modal" class="hidden inv-modal-wrap">
  <div class="inv-modal-overlay" data-new-item-close="1"></div>
  <div class="inv-modal-card" style="max-width: 640px;">
    <div class="inv-modal-header">
      <h3 class="text-lg font-medium text-gray-900">Add New Item</h3>
      <button type="button" id="new_item_close_btn" class="inv-modal-close-btn">&times;</button>
    </div>
    <form id="new_item_form">
      <?= csrf_field() ?>
      <div class="p-4 space-y-3">
        <div id="new_item_error" class="hidden rounded-md bg-red-50 px-3 py-2 text-sm text-red-700"></div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-sm text-gray-700 mb-1">Item Name <span class="text-red-600">*</span></label>
            <input type="text" name="name" id="new_item_name" class="inv-customer-input" required>
          </div>
          <div>
            <label class="block text-sm text-gray-700 mb-1">SKU</label>
            <input type="text" name="sku" id="new_item_sku" class="inv-customer-input">
          </div>
          <div>
            <label class="block text-sm text-gray-700 mb-1">Unit</label>
            <input type="text" name="unit" id="new_item_unit" class="inv-customer-input" placeholder="dz">
          </div>
          <div>
            <label class="block text-sm text-gray-700 mb-1">Rate</label>
            <input type="number" name="sales_rate" id="new_item_sales_rate" class="inv-customer-input" step="0.01" min="0" value="0">
          </div>
          <div>
            <label class="block text-sm text-gray-700 mb-1">Tax Rate (%)</label>
            <input type="number" name="tax_rate_intra" id="new_item_tax_rate" class="inv-customer-input" step="0.01" min="0" value="0">
          </div>
        </div>
      </div>
      <div class="inv-modal-footer">
        <button type="submit" id="new_item_save_btn" class="inv-primary-btn">Save</button>
        <button type="button" id="new_item_cancel_btn" class="inv-secondary-btn">Cancel</button>
      </div>
    </form>
  </div>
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
        <select id="bulk_update_account_select" class="inv-select-caret w-full h-10 rounded-md border border-gray-300 px-3 text-sm text-gray-700">
          <option value="">Select an account</option>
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
.inv-form-page { padding: 20px 28px; max-width: 1100px; width: 100%; min-width: 0; }
.inv-back-link { color: #6b7280; font-size: 13px; text-decoration: none; }
.inv-back-link:hover { color: #374151; }
.inv-form-header { margin-bottom: 20px; }
.inv-form-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 28px 32px; min-width: 0; }
.inv-divider { border-color: #f3f4f6; margin: 20px 0; }

.inv-customer-picker { position: relative; }
.inv-customer-picker-toggle {
  position: absolute;
  right: 38px;
  top: 50%;
  transform: translateY(-50%);
  width: 22px;
  height: 22px;
  border: none;
  background: transparent;
  color: #3b82f6;
}
.inv-customer-picker-search {
  position: absolute;
  right: 4px;
  top: 50%;
  transform: translateY(-50%);
  width: 20px;
  height: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: none;
  background: transparent;
  color: #fff;
  font-size: 14px;
}
.inv-customer-picker-search i {
  line-height: 1;
}
.inv-customer-picker-menu {
  position: absolute;
  left: 0;
  right: 0;
  top: calc(100% + 4px);
  background: #fff;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  box-shadow: 0 12px 24px rgba(15, 23, 42, 0.15);
  z-index: 65;
  overflow: hidden;
}
.inv-customer-picker-menu-search {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 8px;
  border-bottom: 1px solid #e5e7eb;
  color: #6b7280;
}
.inv-customer-picker-menu-search input {
  width: 100%;
  border: 1px solid #93c5fd;
  border-radius: 4px;
  height: 30px;
  padding: 0 8px;
  font-size: 13px;
}
.inv-customer-picker-list {
  max-height: 200px;
  overflow-y: auto;
}
.inv-customer-picker-item {
  width: 100%;
  border: none;
  background: transparent;
  text-align: left;
  padding: 8px 10px;
  font-size: 13px;
  color: #374151;
}
.inv-customer-picker-item:hover { background: #eff6ff; }
.inv-customer-picker-empty {
  padding: 8px 10px;
  color: #6b7280;
  font-size: 13px;
}
.inv-customer-picker-new {
  width: 100%;
  border: none;
  border-top: 1px solid #e5e7eb;
  background: #fff;
  color: #2563eb;
  text-align: left;
  padding: 8px 10px;
  font-size: 14px;
}
.inv-customer-picker-new:hover { background: #f8fafc; }

.inv-customer-modal-wrap { z-index: 72; }
.inv-customer-modal-card {
  max-width: 980px;
  max-height: 92vh;
}
.inv-customer-modal-body {
  max-height: calc(92vh - 112px);
  overflow-y: auto;
  padding: 16px;
}
.inv-customer-row {
  display: grid;
  grid-template-columns: 180px minmax(0, 1fr);
  gap: 10px;
  align-items: start;
  margin-bottom: 10px;
}
.inv-customer-label {
  font-size: 13px;
  color: #374151;
  padding-top: 8px;
}
.inv-customer-field-wrap { min-width: 0; }
.inv-customer-number-wrap {
  display: flex;
  align-items: center;
  gap: 0;
}
.inv-customer-number-input {
  border-radius: 6px 0 0 6px;
}
.inv-customer-number-config-btn {
  width: 36px;
  height: 36px;
  border: 1px solid #d1d5db;
  border-left: none;
  border-radius: 0 6px 6px 0;
  background: #f8fafc;
  color: #2563eb;
}
.inv-customer-number-config-btn:hover {
  background: #eff6ff;
}
.inv-customer-input {
  width: 100%;
  height: 36px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  padding: 0 10px;
  font-size: 13px;
  color: #111827;
}
.inv-select-caret {
  -webkit-appearance: none;
  -moz-appearance: none;
  appearance: none;
  background-color: #fff;
  background-image: linear-gradient(45deg, transparent 50%, #6b7280 50%), linear-gradient(135deg, #6b7280 50%, transparent 50%);
  background-position: calc(100% - 13px) calc(50% - 2px), calc(100% - 8px) calc(50% - 2px);
  background-size: 5px 5px, 5px 5px;
  background-repeat: no-repeat;
  padding-right: 28px !important;
}
.inv-select-caret-sm {
  background-position: calc(100% - 10px) calc(50% - 2px), calc(100% - 6px) calc(50% - 2px);
  background-size: 4px 4px, 4px 4px;
  padding-right: 20px !important;
}
textarea.inv-customer-input {
  height: auto;
  min-height: 90px;
  padding-top: 8px;
}
.inv-customer-select-like { position: relative; }
.inv-customer-input-chevron { padding-right: 30px; }
.inv-customer-chevron {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  color: #6b7280;
  pointer-events: none;
}
.inv-customer-code {
  width: 68px;
  height: 36px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  padding: 0 6px;
  font-size: 13px;
  background: #fff;
}
.inv-currency-prefix {
  height: 36px;
  display: inline-flex;
  align-items: center;
  padding: 0 10px;
  border: 1px solid #d1d5db;
  border-right: none;
  border-radius: 6px 0 0 6px;
  background: #f9fafb;
  color: #374151;
  font-size: 13px;
}
.inv-customer-input-inline {
  border-radius: 0 6px 6px 0;
}
.inv-customer-tabs {
  margin-top: 16px;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  flex-wrap: wrap;
  gap: 2px;
}
.inv-customer-tab {
  border: none;
  background: transparent;
  color: #4b5563;
  padding: 8px 10px;
  font-size: 13px;
}
.inv-customer-tab.active {
  color: #111827;
  font-weight: 600;
  border-bottom: 2px solid #3b82f6;
}
.inv-customer-tab-panel {
  padding-top: 14px;
}
.inv-customer-tab-panel.hidden { display: none; }
.inv-link-btn {
  border: none;
  background: transparent;
  color: #2563eb;
  font-size: 13px;
  padding: 0;
}
.inv-link-btn:hover { text-decoration: underline; }
.inv-link-btn-inline { color: #2563eb; font-size: 13px; text-decoration: none; }
.inv-link-btn-inline:hover { text-decoration: underline; }
.inv-customer-owner-note {
  margin-top: 14px;
  font-size: 13px;
  color: #6b7280;
}

.inv-address-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
}
.inv-address-col {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 12px;
}
.inv-address-title {
  font-size: 20px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 10px;
}
.inv-address-copy-wrap {
  font-size: 13px;
  color: #6b7280;
  font-weight: 400;
}
.inv-address-field { margin-bottom: 10px; }
.inv-address-field label {
  display: block;
  font-size: 13px;
  color: #4b5563;
  margin-bottom: 4px;
  min-height: 18px;
}
.inv-address-note {
  margin-top: 14px;
  border-left: 3px solid #f59e0b;
  padding-left: 10px;
  color: #4b5563;
  font-size: 13px;
}
.inv-address-note ul {
  margin: 6px 0 0;
  padding-left: 16px;
}
.inv-address-note li { margin-bottom: 4px; }

@media (max-width: 860px) {
  .inv-customer-row {
    grid-template-columns: 1fr;
    margin-bottom: 12px;
  }
  .inv-customer-label {
    padding-top: 0;
  }
  .inv-address-grid {
    grid-template-columns: 1fr;
  }
}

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
.inv-item-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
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
.inv-gear-btn {
  width: 34px;
  height: 34px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  background: #fff;
  color: #374151;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}
.inv-gear-btn:hover { background: #f3f4f6; }
.inv-config-btn {
  border: 1px solid #d1d5db;
  border-radius: 8px;
  background: #fff;
  color: #374151;
  padding: 6px 10px;
  font-size: 12px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}
.inv-config-btn:hover { background: #f3f4f6; }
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

.inv-item-table-wrap {
  width: 100%;
  overflow-x: auto;
  overflow-y: visible;
  position: relative;
}
.inv-item-table { margin: 0; font-size: 13px; min-width: 880px; }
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
.item-suggestion-add-new {
  width: 100%;
  border: none;
  border-top: 1px solid #e5e7eb;
  background: #fff;
  text-align: left;
  padding: 8px 10px;
  font-size: 13px;
  color: #2563eb;
}
.item-suggestion-add-new:hover { background: #f8fafc; }
.item-discount-wrap {
  display: flex;
  align-items: center;
  gap: 4px;
}
.item-discount-value {
  width: calc(100% - 42px);
  min-width: 54px;
}
.item-discount-type {
  width: 38px;
  min-width: 38px;
  text-align: center;
}
.item-header-row td {
  background: #f9fafb;
  border-bottom: 1px solid #e5e7eb;
}
.item-header-input {
  width: 100%;
  border: 1px dashed #93c5fd;
  border-radius: 6px;
  padding: 6px 8px;
  font-weight: 600;
  color: #1f2937;
  font-size: 12px;
}
.item-header-remove {
  border: none;
  background: transparent;
  color: #ef4444;
  font-size: 16px;
}
.item-delete-btn { border: none; background: none; color: #ef4444; cursor: pointer; font-size: 15px; }
.item-description.hidden { display: none; }
.item-hsn-row {
  margin-top: 6px;
  font-size: 12px;
  color: #1f2937;
  position: relative;
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
.item-hsn-chip {
  font-size: 10px;
  font-weight: 600;
  color: #2563eb;
  border: 1px solid #bfdbfe;
  background: #eff6ff;
  border-radius: 999px;
  padding: 1px 6px;
}
.item-hsn-edit-btn {
  border: none;
  background: transparent;
  color: #2563eb;
  padding: 0;
  line-height: 1;
}
.item-hsn-popover {
  position: absolute;
  left: 0;
  top: calc(100% + 6px);
  width: 280px;
  max-width: min(280px, calc(100vw - 36px));
  background: #fff;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  box-shadow: 0 12px 24px rgba(15, 23, 42, 0.15);
  padding: 10px;
  z-index: 95;
}
.item-hsn-popover-title {
  font-size: 13px;
  font-weight: 600;
  color: #1f2937;
  margin-bottom: 8px;
}
.item-hsn-popover-actions {
  display: flex;
  gap: 8px;
  margin-top: 8px;
}
.item-hsn-save-btn,
.item-hsn-close-btn {
  border: 1px solid #d1d5db;
  border-radius: 6px;
  padding: 4px 10px;
  font-size: 12px;
  line-height: 1.2;
}
.item-hsn-save-btn {
  background: #22c55e;
  border-color: #22c55e;
  color: #fff;
}
.item-hsn-close-btn {
  background: #fff;
  color: #374151;
}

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
.inv-kebab-dots {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 3px;
}
.inv-kebab-dots span {
  width: 3px;
  height: 3px;
  border-radius: 999px;
  background: currentColor;
  display: block;
}
.inv-kebab-dots-vertical {
  flex-direction: column;
  gap: 2px;
}
.row-more-menu {
  position: fixed;
  left: 0;
  top: 0;
  width: 188px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  box-shadow: 0 12px 24px rgba(15, 23, 42, 0.15);
  z-index: 80;
  padding: 4px 0;
}
.row-more-menu.open-up {
  top: 0;
  bottom: auto;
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
  flex-wrap: wrap;
}
.inv-row-meta-strip.hidden { display: none !important; }
.inv-meta-wrap { position: relative; }
.inv-meta-pill {
  border: none;
  background: transparent;
  color: #6b7280;
  font-size: 12px;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.inv-meta-pill-static {
  cursor: default;
}
.inv-meta-menu {
  position: absolute;
  left: 0;
  top: calc(100% + 6px);
  min-width: 160px;
  max-height: 280px;
  overflow-y: auto;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  box-shadow: 0 12px 24px rgba(15, 23, 42, 0.12);
  z-index: 55;
  padding: 4px 0;
}
.inv-meta-menu-accounts { min-width: 280px; }
.inv-meta-group-label {
  display: block;
  padding: 7px 10px 4px;
  font-size: 11px;
  font-weight: 700;
  color: #111827;
  border-top: 1px solid #f3f4f6;
}
.inv-meta-menu .inv-meta-group-label:first-child { border-top: none; }
.inv-meta-menu-item {
  width: 100%;
  border: none;
  background: transparent;
  text-align: left;
  font-size: 12px;
  color: #374151;
  padding: 7px 10px;
}
.inv-meta-menu-item:hover { background: #f8fafc; }

.inv-item-footer-actions {
  border-top: 1px solid #e5e7eb;
  padding: 10px 12px;
  display: flex;
  gap: 8px;
  align-items: center;
  flex-wrap: wrap;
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
.inv-add-row-split {
  position: relative;
  display: inline-flex;
  align-items: center;
  gap: 0;
}
.inv-add-row-split .inv-footer-btn {
  border-radius: 6px 0 0 6px;
}
.inv-plus-icon {
  width: 14px;
  height: 14px;
  border: 1px solid currentColor;
  border-radius: 999px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 10px;
  line-height: 1;
  font-weight: 700;
}
.inv-footer-btn-slim {
  border-left: 1px solid #bfdbfe;
  margin-left: -1px;
  border-radius: 0 6px 6px 0 !important;
  padding: 5px 8px;
  min-width: 32px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0;
}
.inv-footer-btn-slim .inv-caret-icon {
  display: inline-block;
  font-size: 11px;
  line-height: 1;
}
.inv-add-row-menu {
  position: absolute;
  left: 0;
  top: calc(100% + 6px);
  min-width: 170px;
  background: #fff;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  box-shadow: 0 12px 24px rgba(15, 23, 42, 0.12);
  z-index: 70;
  padding: 4px 0;
}
.inv-add-row-menu.open-up {
  top: auto;
  bottom: calc(100% + 6px);
}
.inv-add-row-menu-item {
  width: 100%;
  border: none;
  background: transparent;
  text-align: left;
  padding: 7px 10px;
  font-size: 12px;
  color: #374151;
}
.inv-add-row-menu-item:hover { background: #f9fafb; }
.inv-add-row-menu.hidden {
  display: none !important;
  pointer-events: none;
}

.inv-save-split {
  position: relative;
  display: inline-flex;
  align-items: stretch;
}
.inv-save-split-toggle {
  border-left: 1px solid rgba(255, 255, 255, 0.35);
}
.inv-caret-icon {
  display: inline-block;
  font-size: 12px;
  line-height: 1;
  transform: translateY(1px);
}
.inv-save-split-menu {
  position: absolute;
  top: calc(100% + 6px);
  left: 0;
  min-width: 168px;
  background: #fff;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  box-shadow: 0 12px 26px rgba(15, 23, 42, 0.16);
  z-index: 90;
  padding: 4px;
}
.inv-save-split-menu-right {
  left: auto;
  right: 0;
}
.inv-save-split-menu.open-up {
  top: auto;
  bottom: calc(100% + 6px);
}
.inv-save-split-item {
  width: 100%;
  border: none;
  background: transparent;
  text-align: left;
  border-radius: 6px;
  padding: 8px 10px;
  font-size: 13px;
  color: #111827;
}
.inv-save-split-item:hover {
  background: #f3f4f6;
}
.inv-save-split-item-label {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
.inv-save-split-item-label i {
  width: 14px;
  text-align: center;
  color: #6b7280;
  font-size: 12px;
}

.inv-totals-table { width: 100%; font-size: 13px; }
.inv-totals-table td { padding: 7px 4px; }
.inv-tot-label { color: #6b7280; width: 50%; }
.inv-tot-value { text-align: right; }
.inv-total-row td { border-top: 2px solid #e5e7eb; font-size: 15px; padding-top: 10px; }
.round-off-pencil {
  border: none;
  background: transparent;
  color: #2563eb;
  width: 20px;
  height: 20px;
  border-radius: 4px;
  line-height: 1;
}
.round-off-pencil:hover { background: #eff6ff; }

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
  max-height: 94vh;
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
.inv-terms-grid-head,
.inv-terms-row {
  display: grid;
  grid-template-columns: 1fr 130px 150px;
  gap: 8px;
  align-items: center;
}
.inv-terms-grid-head {
  font-size: 11px;
  color: #6b7280;
  font-weight: 600;
  border: 1px solid #e5e7eb;
  border-bottom: none;
  padding: 8px 10px;
}
.inv-terms-grid-head > :nth-child(3) { text-align: right; }
.inv-terms-grid-body {
  border: 1px solid #e5e7eb;
  border-radius: 0 0 8px 8px;
  max-height: 300px;
  overflow-y: auto;
}
.inv-terms-row {
  padding: 8px 10px;
  border-top: 1px solid #f3f4f6;
}
.inv-terms-row:first-child { border-top: none; }
.inv-terms-row-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  font-size: 12px;
}
.inv-terms-row-actions button {
  border: none;
  background: transparent;
  color: #2563eb;
}
.inv-terms-row-actions button.delete { color: #ef4444; }

@media (max-width: 1200px) {
  .inv-form-page { max-width: 100%; padding: 16px; }
  .inv-form-card { padding: 20px; }
}

@media (max-width: 860px) {
  .inv-form-page { padding: 12px 10px; }
  .inv-form-card { padding: 14px 12px; }
  .inv-item-section-header { padding: 9px 10px; }
  .inv-item-actions {
    width: 100%;
    justify-content: flex-start;
    gap: 8px;
    flex-wrap: wrap;
  }
  .inv-table-action-btn { white-space: nowrap; }
  .inv-line-action-strip { flex-wrap: wrap; }
  .inv-line-strip-close { margin-left: 0; }
  .inv-row-meta-strip,
  .inv-item-footer-actions { gap: 6px; }
  .inv-meta-menu,
  .inv-bulk-menu,
  .row-more-menu {
    max-width: calc(100vw - 22px);
  }
}

@media (max-width: 760px) {
  .inv-item-table-wrap {
    overflow-x: auto;
    overflow-y: visible;
  }
  .inv-item-table {
    min-width: 0;
    table-layout: fixed;
    width: 100%;
    font-size: 12px;
  }
  .inv-item-table thead th,
  .inv-item-table tbody td {
    padding: 6px 5px;
  }
  .inv-item-table thead th:nth-child(1),
  .inv-item-table tbody td:nth-child(1) { width: 30px; }
  .inv-item-table thead th:nth-child(3),
  .inv-item-table tbody td:nth-child(3) { width: 82px; }
  .inv-item-table thead th:nth-child(4),
  .inv-item-table tbody td:nth-child(4) { width: 90px; }
  .inv-item-table thead th:nth-child(7),
  .inv-item-table tbody td:nth-child(7) { width: 92px; }
  .inv-item-table thead th:nth-child(8),
  .inv-item-table tbody td:nth-child(8) { width: 40px; }
  .row-more-menu {
    width: min(190px, calc(100vw - 26px));
  }
  .inv-item-footer-actions {
    gap: 6px;
  }
  .inv-footer-btn {
    flex: 1 1 140px;
    justify-content: center;
  }
  .inv-totals-table td { padding: 6px 2px; }
  .inv-terms-grid-head,
  .inv-terms-row {
    grid-template-columns: 1fr;
    gap: 6px;
  }
  .inv-terms-grid-head > :nth-child(3) { text-align: left; }
  .inv-terms-row-actions { justify-content: flex-start; }
}

@media (max-width: 640px) {
  .inv-form-page { padding: 8px; }
  .inv-form-header { margin-bottom: 12px; }
  .inv-form-header h5 { font-size: 18px; }
  .inv-modal-card {
    width: 98vw;
    max-height: 96vh;
  }
  .inv-modal-header { height: 50px; padding: 0 10px; }
  .inv-modal-footer {
    height: auto;
    padding: 10px;
    flex-wrap: wrap;
  }
  .inv-primary-btn,
  .inv-success-btn,
  .inv-secondary-btn {
    width: 100%;
  }
}
</style>

<script>
const TAXES = <?= json_encode(array_values((array) ($taxes ?? [])), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const EXISTING_ITEMS = <?= json_encode($formItems, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const CATALOG_ITEMS = <?= json_encode($catalogItems, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const EXISTING_CUSTOMERS = <?= json_encode($customerOptions, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const IS_PURCHASE_CONTEXT = <?= $isPurchaseContext ? 'true' : 'false' ?>;
const PARTY_LABEL = <?= json_encode($partyLabel, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const PARTY_LABEL_LOWER = <?= json_encode(strtolower($partyLabel), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const PARTY_NEW_PAGE_URL = <?= json_encode($isPurchaseContext ? site_url('purchase/vendors/new') : '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const CUSTOMER_CREATE_URL = <?= json_encode($isPurchaseContext ? site_url('purchase/vendors/quick-create') : site_url('sales/customers/quick-create'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const CUSTOMER_NUMBER_PREF_SAVE_URL = <?= json_encode($isPurchaseContext ? site_url('purchase/vendors/number-preferences') : site_url('sales/customers/number-preferences'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const ITEM_CREATE_URL = <?= json_encode(site_url('sales/items/quick-create'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const ITEM_CREATE_PAGE_URL = <?= json_encode(site_url('inventory/items/new'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const CSRF_TOKEN_NAME = <?= json_encode(csrf_token(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
let csrfHash = <?= json_encode(csrf_hash(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
let customerNumberPrefix = <?= json_encode($customerNumberPrefix, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
let customerNumberNext = <?= json_encode($customerNumberNext, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const CUSTOMER_NUMBER_PAD = <?= json_encode($customerNumberPadLength, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const DOC_TYPE = <?= json_encode($docType, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const IS_RECURRING_MODE = <?= $isRecurringMode ? 'true' : 'false' ?>;
const SHOW_ROW_SELECTION = <?= $showRowSelection ? 'true' : 'false' ?>;
const SHOW_LINE_ACCOUNT_COLUMN = <?= $showInlineAccountColumn ? 'true' : 'false' ?>;
const SHOW_LINE_DISCOUNT_COLUMN = <?= $showLineDiscountColumn ? 'true' : 'false' ?>;
const SHOW_LINE_HSN_EDITOR = <?= $showInlineHsnEditor ? 'true' : 'false' ?>;
const ACCOUNT_GROUPS = [
  { label: 'Other Current Asset', options: ['Advance Tax', 'Employee Advance', 'Prepaid Expenses', 'TDS Receivable'] },
  { label: 'Fixed Asset', options: ['Furniture and Equipment'] },
  { label: 'Other Current Liability', options: ['Employee Reimbursements', 'Opening Balance Adjustments', 'TDS Payable', 'Unearned Revenue'] },
  { label: 'Non Current Liability', options: ['Construction Loans', 'Mortgages'] },
  { label: 'Equity', options: ['Capital Stock', 'Distributions', 'Dividends Paid', 'Drawings', 'Investments', 'Opening Balance Offset', "Owner's Equity"] },
  { label: 'Income', options: ['Discount', 'General Income', 'Interest Income', 'Late Fee Income', 'Other Charges', 'Sales', 'Shipping Charge'] },
  { label: 'Expense', options: ['Advertising And Marketing', 'Automobile Expense', 'Bad Debt', 'Bank Fees and Charges', 'Consultant Expense', 'Contract Assets', 'Credit Card Charges', 'Depreciation And Amortisation', 'Depreciation Expense', 'IT and Internet Expenses', 'Janitorial Expense', 'Lodging', 'Meals and Entertainment', 'Merchandise', 'Office Supplies', 'Other Expenses', 'Postage', 'Printing and Stationery', 'Purchase Discounts', 'Raw Materials And Consumables', 'Rent Expense', 'Repairs and Maintenance', 'Salaries and Employee Wages', 'Telephone Expense', 'Transportation Expense', 'Travel Expense', 'Uncategorized'] },
  { label: 'Cost Of Goods Sold', options: ['Cost of Goods Sold', 'Job Costing', 'Labor', 'Materials', 'Subcontractor'] },
];
const TDS_OPTIONS = [
  { label: 'Commission or Brokerage [2%]', rate: 2 },
  { label: 'Commission or Brokerage (Reduced) [3.75%]', rate: 3.75 },
  { label: 'Dividend [10%]', rate: 10 },
  { label: 'Dividend (Reduced) [7.5%]', rate: 7.5 },
  { label: 'Other Interest than securities [10%]', rate: 10 },
  { label: 'Other Interest than securities (Reduced) [7.5%]', rate: 7.5 },
  { label: 'Payment of contractors for Others [2%]', rate: 2 },
  { label: 'Payment of contractors for Others (Reduced) [1.5%]', rate: 1.5 },
  { label: 'Payment of contractors HUF/Indiv [1%]', rate: 1 },
  { label: 'Payment of contractors HUF/Indiv (Reduced) [0.75%]', rate: 0.75 },
  { label: 'Professional Fees [10%]', rate: 10 },
  { label: 'Professional Fees (Reduced) [7.5%]', rate: 7.5 },
  { label: 'Rent on land or furniture etc [10%]', rate: 10 },
  { label: 'Rent on land or furniture etc (Reduced) [7.5%]', rate: 7.5 },
  { label: 'Technical Fees (2%) [2%]', rate: 2 },
];
let paymentTermsState = [];
let paymentTermsDefaultLabel = 'Net 45';

let rowIndex = 0;
let showAllAdditionalInfo = false;
const ITEM_TABLE_TOTAL_COLUMNS = (() => {
  let count = 0;
  if (SHOW_ROW_SELECTION) {
    count += 1;
  }
  count += 1; // item details
  count += 1; // quantity
  count += 1; // rate
  if (SHOW_LINE_ACCOUNT_COLUMN || SHOW_LINE_DISCOUNT_COLUMN) {
    count += 1;
  }
  count += 1; // tax
  count += 1; // amount
  count += 1; // actions
  return count;
})();
const bulkSelectedItems = new Map();
const customerDirectory = [];
const customerLookup = new Map();
let newItemTargetRowIndex = null;
let lastTouchedRowIndex = null;
let isRedirectingToNewItem = false;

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

function updateCsrfHash(nextHash) {
  const value = String(nextHash || '').trim();
  if (value === '') {
    return;
  }
  csrfHash = value;
  document.querySelectorAll(`input[name="${CSRF_TOKEN_NAME}"]`).forEach((input) => {
    input.value = value;
  });
}

function addCustomerOption(customer) {
  const id = String(customer?.id ?? '').trim();
  const name = String(customer?.name ?? '').trim();
  if (name === '') {
    return;
  }
  const key = normalize(name);
  const existingIndex = customerDirectory.findIndex((item) => normalize(item.name || '') === key);
  if (existingIndex >= 0) {
    customerDirectory[existingIndex] = { id, name };
  } else {
    customerDirectory.push({ id, name });
  }
  customerLookup.set(key, { id, name });
}

function syncCustomerSelectionByName(nameText) {
  const hiddenId = document.getElementById('customer_id');
  if (!hiddenId) {
    return;
  }
  const key = normalize(nameText);
  if (key === '') {
    hiddenId.value = '';
    return;
  }
  const found = customerLookup.get(key);
  hiddenId.value = found ? String(found.id || '') : '';
}

function selectCustomerFromPicker(customer) {
  const customerInput = document.getElementById('customer_name');
  const hiddenId = document.getElementById('customer_id');
  const searchInput = document.getElementById('customer_picker_search_input');
  const name = String(customer?.name || '').trim();
  const id = String(customer?.id || '').trim();
  if (!customerInput || !hiddenId || name === '') {
    return;
  }
  customerInput.value = name;
  hiddenId.value = id;
  if (searchInput) {
    searchInput.value = name;
  }
  closeCustomerPicker();
}

function renderCustomerPickerList(queryText = '') {
  const list = document.getElementById('customer_picker_list');
  if (!list) {
    return;
  }
  const query = normalize(queryText);
  const filtered = customerDirectory
    .filter((customer) => query === '' || normalize(customer.name || '').includes(query))
    .sort((a, b) => String(a.name || '').localeCompare(String(b.name || ''), undefined, { sensitivity: 'base' }))
    .slice(0, 120);

  if (filtered.length === 0) {
    list.innerHTML = '<div class="inv-customer-picker-empty">NO RESULTS FOUND</div>';
    return;
  }

  list.innerHTML = filtered.map((customer) => {
    return `<button type="button" class="inv-customer-picker-item" data-customer-id="${escHtml(customer.id || '')}" data-customer-name="${escHtml(customer.name || '')}">${escHtml(customer.name || '')}</button>`;
  }).join('');
}

function openCustomerPicker() {
  const dropdown = document.getElementById('customer_picker_dropdown');
  const searchInput = document.getElementById('customer_picker_search_input');
  const icon = document.querySelector('#customer_picker_toggle_btn i');
  if (!dropdown) {
    return;
  }
  dropdown.classList.remove('hidden');
  icon?.classList.remove('fa-angle-down');
  icon?.classList.add('fa-angle-up');
  renderCustomerPickerList(searchInput?.value || '');
}

function closeCustomerPicker() {
  document.getElementById('customer_picker_dropdown')?.classList.add('hidden');
  const icon = document.querySelector('#customer_picker_toggle_btn i');
  icon?.classList.remove('fa-angle-up');
  icon?.classList.add('fa-angle-down');
}

function toggleNewCustomerMoreDetails(show) {
  const box = document.getElementById('new_customer_more_details');
  const toggleBtn = document.getElementById('new_customer_toggle_more_btn');
  if (!box || !toggleBtn) {
    return;
  }
  const shouldShow = typeof show === 'boolean' ? show : box.classList.contains('hidden');
  box.classList.toggle('hidden', !shouldShow);
  toggleBtn.textContent = shouldShow ? 'Hide more details' : 'Add more details';
}

function copyBillingToShipping() {
  const pairs = [
    ['new_customer_billing_attention', 'new_customer_shipping_attention'],
    ['new_customer_billing_country', 'new_customer_shipping_country'],
    ['new_customer_billing_street1', 'new_customer_shipping_street1'],
    ['new_customer_billing_street2', 'new_customer_shipping_street2'],
    ['new_customer_billing_city', 'new_customer_shipping_city'],
    ['new_customer_billing_state', 'new_customer_shipping_state'],
    ['new_customer_billing_pin', 'new_customer_shipping_pin'],
    ['new_customer_billing_phone', 'new_customer_shipping_phone'],
    ['new_customer_billing_fax', 'new_customer_shipping_fax'],
  ];
  pairs.forEach(([fromId, toId]) => {
    const from = document.getElementById(fromId);
    const to = document.getElementById(toId);
    if (from && to) {
      to.value = from.value;
    }
  });
}

function accountOptionsHtml(includePlaceholder = true) {
  let html = includePlaceholder ? '<option value="">Select an account</option>' : '';
  ACCOUNT_GROUPS.forEach((group) => {
    html += `<optgroup label="${escHtml(group.label)}">`;
    group.options.forEach((option) => {
      html += `<option value="${escHtml(option)}">${escHtml(option)}</option>`;
    });
    html += '</optgroup>';
  });
  return html;
}

function populateAccountSelect(selectEl, selected = '') {
  if (!selectEl) {
    return;
  }
  selectEl.innerHTML = accountOptionsHtml(true);
  selectEl.value = String(selected || '');
}

function renderRowAccountMenu() {
  const menu = document.getElementById('row_account_menu');
  if (!menu) {
    return;
  }
  let html = '';
  ACCOUNT_GROUPS.forEach((group) => {
    html += `<span class="inv-meta-group-label">${escHtml(group.label)}</span>`;
    group.options.forEach((option) => {
      html += `<button type="button" class="inv-meta-menu-item" data-row-account="${escHtml(option)}">${escHtml(option)}</button>`;
    });
  });
  menu.innerHTML = html;
}

function renderRowDiscountMenu() {
  const menu = document.getElementById('row_discount_menu');
  if (!menu) {
    return;
  }
  let html = '';
  ACCOUNT_GROUPS.forEach((group) => {
    html += `<span class="inv-meta-group-label">${escHtml(group.label)}</span>`;
    group.options.forEach((option) => {
      html += `<button type="button" class="inv-meta-menu-item" data-row-discount-account="${escHtml(option)}">${escHtml(option)}</button>`;
    });
  });
  menu.innerHTML = html;
}

function closeMetaMenus() {
  document.getElementById('row_account_menu')?.classList.add('hidden');
  document.getElementById('row_discount_menu')?.classList.add('hidden');
}

function touchRow(rowEl) {
  if (!rowEl) {
    return;
  }
  lastTouchedRowIndex = String(rowEl.dataset.rowIndex || '').trim();
}

function getTargetRowsForMetaAction() {
  const selectedRows = getSelectedRows();
  if (selectedRows.length > 0) {
    return selectedRows;
  }

  if (lastTouchedRowIndex !== null && lastTouchedRowIndex !== '') {
    const touchedRow = Array.from(document.querySelectorAll('#itemBody .item-row')).find((rowEl) => String(rowEl.dataset.rowIndex || '') === lastTouchedRowIndex);
    if (touchedRow) {
      return [touchedRow];
    }
  }

  const firstRow = document.querySelector('#itemBody .item-row');
  return firstRow ? [firstRow] : [];
}

function applyRowAccountSelection(accountName) {
  const account = String(accountName || '').trim();
  if (account === '') {
    return;
  }
  const rows = getTargetRowsForMetaAction();
  if (rows.length === 0) {
    showClientError('Add at least one line item first.');
    return;
  }
  rows.forEach((rowEl) => {
    const accountInput = rowEl.querySelector('.item-account-input');
    if (accountInput) {
      accountInput.value = account;
    }
    const accountSelect = rowEl.querySelector('.item-account-select');
    if (accountSelect) {
      accountSelect.value = account;
    }
  });
  hideClientError();
}

function applyRowDiscountAccountSelection(accountName) {
  const account = String(accountName || '').trim();
  if (account === '') {
    return;
  }
  const rows = getTargetRowsForMetaAction();
  if (rows.length === 0) {
    showClientError('Add at least one line item first.');
    return;
  }
  rows.forEach((rowEl) => {
    const discountAccountInput = rowEl.querySelector('.item-discount-account-input');
    if (discountAccountInput) {
      discountAccountInput.value = account;
    }
  });
  hideClientError();
}

function renderTdsOptions() {
  const group = document.getElementById('tds_options_group');
  if (!group) {
    return;
  }
  group.innerHTML = TDS_OPTIONS.map((opt) => {
    const rate = toNum(opt.rate, 0).toFixed(2);
    return `<option value="${escHtml(opt.label)}" data-rate="${escHtml(rate)}">${escHtml(opt.label)}</option>`;
  }).join('');
}

function renderVendorTdsOptions() {
  const select = document.getElementById('new_customer_tds');
  if (!select) {
    return;
  }
  const optionsHtml = TDS_OPTIONS.map((opt) => {
    return `<option value="${escHtml(opt.label)}">${escHtml(opt.label)}</option>`;
  }).join('');
  select.innerHTML = '<option value="">Select a Tax</option>' + optionsHtml;
}

function showReportingInfoModal() {
  document.getElementById('reporting_tags_info_modal')?.classList.remove('hidden');
}

function closeReportingInfoModal() {
  document.getElementById('reporting_tags_info_modal')?.classList.add('hidden');
}

function loadPaymentTermsFromSelect() {
  const select = document.getElementById('payment_terms');
  if (!select) {
    return;
  }
  paymentTermsState = [];
  Array.from(select.options).forEach((opt) => {
    const value = String(opt.value || '');
    if (value === '' || value === '__configure_terms__') {
      return;
    }
    const code = String(opt.dataset.days || '').trim().toUpperCase();
    let days = null;
    if (code !== '' && code !== 'CUSTOM' && code !== 'EOM' && code !== 'EONM' && code !== 'N/A') {
      days = toNum(code, 0);
    }
    paymentTermsState.push({
      name: value,
      code,
      days,
    });
  });
  const selected = String(select.value || '');
  if (selected !== '' && selected !== '__configure_terms__') {
    paymentTermsDefaultLabel = selected;
  } else if (paymentTermsState.length > 0) {
    paymentTermsDefaultLabel = paymentTermsState[0].name;
  }
}

function renderConfigureTermsRows() {
  const rowsWrap = document.getElementById('configure_terms_rows');
  if (!rowsWrap) {
    return;
  }
  rowsWrap.innerHTML = paymentTermsState.map((term, index) => {
    const isLocked = term.code === 'EONM' || term.code === 'EOM';
    const dayValue = term.days === null ? 'N/A' : String(term.days);
    const dayInput = isLocked
      ? `<input type="text" class="inv-customer-input" value="${escHtml(dayValue)}" disabled>`
      : `<input type="number" class="inv-customer-input configure-term-days" data-term-index="${index}" value="${escHtml(dayValue)}" min="0">`;
    return `
      <div class="inv-terms-row" data-term-index="${index}">
        <input type="text" class="inv-customer-input configure-term-name" data-term-index="${index}" value="${escHtml(term.name)}" ${isLocked ? 'disabled' : ''}>
        ${dayInput}
        <div class="inv-terms-row-actions">
          <button type="button" class="mark-default" data-mark-default="${index}">Mark as Default</button>
          <button type="button" class="delete" data-delete-term="${index}" ${isLocked ? 'disabled' : ''}>Delete</button>
        </div>
      </div>
    `;
  }).join('');
}

function openConfigureTermsModal() {
  loadPaymentTermsFromSelect();
  renderConfigureTermsRows();
  document.getElementById('configure_terms_modal')?.classList.remove('hidden');
}

function closeConfigureTermsModal() {
  document.getElementById('configure_terms_modal')?.classList.add('hidden');
}

function openRoundOffModal() {
  const roundOffMode = String(document.getElementById('round_off_mode')?.value || 'none');
  document.querySelectorAll('input[name="round_off_pref"]').forEach((input) => {
    input.checked = String(input.value || '') === roundOffMode;
  });
  document.getElementById('round_off_modal')?.classList.remove('hidden');
}

function closeRoundOffModal() {
  document.getElementById('round_off_modal')?.classList.add('hidden');
}

function addConfigureTermRow() {
  paymentTermsState.push({
    name: 'Net',
    code: '',
    days: 0,
  });
  renderConfigureTermsRows();
}

function saveConfigureTerms() {
  const rowsWrap = document.getElementById('configure_terms_rows');
  const select = document.getElementById('payment_terms');
  if (!rowsWrap || !select) {
    return;
  }

  const nextTerms = [];
  rowsWrap.querySelectorAll('.inv-terms-row').forEach((row) => {
    const idx = Number.parseInt(String(row.getAttribute('data-term-index') || '-1'), 10);
    const original = paymentTermsState[idx] || { code: '', days: 0 };
    const nameInput = row.querySelector('.configure-term-name');
    const daysInput = row.querySelector('.configure-term-days');
    const name = String(nameInput?.value || '').trim();
    if (name === '') {
      return;
    }
    let code = original.code || '';
    let days = original.days;
    if (daysInput) {
      days = Math.max(0, toNum(daysInput.value, 0));
      code = normalize(name) === 'custom' ? 'CUSTOM' : String(days);
    }
    nextTerms.push({ name, code, days });
  });

  if (nextTerms.length === 0) {
    return;
  }
  paymentTermsState = nextTerms;
  if (!nextTerms.some((term) => term.name === paymentTermsDefaultLabel)) {
    paymentTermsDefaultLabel = nextTerms[0].name;
  }

  const selectedBefore = String(select.value || '');
  select.innerHTML = '';
  paymentTermsState.forEach((term) => {
    const option = document.createElement('option');
    option.value = term.name;
    option.textContent = term.name;
    option.dataset.days = term.code || (term.days === null ? '' : String(term.days));
    select.appendChild(option);
  });
  const configureOpt = document.createElement('option');
  configureOpt.value = '__configure_terms__';
  configureOpt.textContent = 'Configure Terms';
  select.appendChild(configureOpt);

  const target = paymentTermsState.find((term) => term.name === selectedBefore)
    ? selectedBefore
    : paymentTermsDefaultLabel;
  select.value = target;
  closeConfigureTermsModal();
  computeDueDate(true);
}

function openNewItemModal(rowEl, prefillName = '') {
  if (isRedirectingToNewItem) {
    return;
  }
  isRedirectingToNewItem = true;
  touchRow(rowEl);
  newItemTargetRowIndex = rowEl ? String(rowEl.dataset.rowIndex || '') : null;
  const redirectUrl = new URL(ITEM_CREATE_PAGE_URL, window.location.origin);
  const prefill = String(prefillName || '').trim();
  if (prefill !== '') {
    redirectUrl.searchParams.set('name', prefill);
  }
  redirectUrl.searchParams.set('return_url', window.location.href);
  window.setTimeout(() => {
    isRedirectingToNewItem = false;
  }, 4000);
  window.location.assign(redirectUrl.toString());
}

function closeNewItemModal() {
  newItemTargetRowIndex = null;
  document.getElementById('new_item_modal')?.classList.add('hidden');
}

function setNewItemError(message) {
  const box = document.getElementById('new_item_error');
  if (!box) {
    return;
  }
  box.textContent = String(message || 'Unable to create item.');
  box.classList.remove('hidden');
}

async function submitNewItemForm(event) {
  event.preventDefault();
  const form = document.getElementById('new_item_form');
  const saveBtn = document.getElementById('new_item_save_btn');
  const nameInput = document.getElementById('new_item_name');
  if (!form || !saveBtn || !nameInput) {
    return;
  }

  const name = String(nameInput.value || '').trim();
  if (name === '') {
    setNewItemError('Item name is required.');
    return;
  }

  const payload = new FormData(form);
  payload.set(CSRF_TOKEN_NAME, csrfHash);
  saveBtn.disabled = true;
  saveBtn.textContent = 'Saving...';
  try {
    const response = await fetch(ITEM_CREATE_URL, {
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
      body: payload,
    });
    const result = await response.json().catch(() => ({}));
    updateCsrfHash(result?.csrfHash);
    if (!response.ok || String(result?.status || '') !== 'ok') {
      setNewItemError(String(result?.message || 'Unable to create item.'));
      return;
    }
    const item = result.item || null;
    if (!item || !item.id) {
      setNewItemError('Created item response is invalid.');
      return;
    }
    CATALOG_ITEMS.push(item);
    catalogById.set(String(item.id), item);
    const skuKey = normalize(item.sku || '');
    if (skuKey !== '') {
      catalogBySku.set(skuKey, item);
    }
    const nameKey = normalize(item.name || '');
    if (nameKey !== '') {
      catalogByName.set(nameKey, item);
    }
    const targetRow = newItemTargetRowIndex === null
      ? null
      : Array.from(document.querySelectorAll('#itemBody .item-row')).find((row) => String(row.dataset.rowIndex || '') === String(newItemTargetRowIndex));
    if (targetRow) {
      setRowItemFromCatalog(targetRow, item);
    } else {
      addOrIncrementCatalogItem(item, 1);
    }
    closeNewItemModal();
  } catch (error) {
    setNewItemError('Network error while creating item.');
  } finally {
    saveBtn.disabled = false;
    saveBtn.textContent = 'Save';
  }
}

function switchNewCustomerTab(tabKey) {
  const key = String(tabKey || '').trim();
  if (key === '') {
    return;
  }
  document.querySelectorAll('.inv-customer-tab').forEach((btn) => {
    btn.classList.toggle('active', String(btn.dataset.customerTabTarget || '') === key);
  });
  document.querySelectorAll('.inv-customer-tab-panel').forEach((panel) => {
    panel.classList.toggle('hidden', panel.id !== `customer_tab_${key}`);
  });
}

function clearNewCustomerError() {
  const box = document.getElementById('new_customer_error');
  if (!box) {
    return;
  }
  box.textContent = '';
  box.classList.add('hidden');
}

function setNewCustomerError(message) {
  const box = document.getElementById('new_customer_error');
  if (!box) {
    return;
  }
  box.textContent = String(message || 'Unable to save customer.');
  box.classList.remove('hidden');
}

function formatCustomerNumber(prefix, nextValue) {
  const cleanPrefix = String(prefix || '').trim();
  const parsedNext = Math.max(1, Number.parseInt(String(nextValue || '1'), 10) || 1);
  return cleanPrefix + String(parsedNext).padStart(CUSTOMER_NUMBER_PAD, '0');
}

function syncGeneratedCustomerNumber(force = false) {
  const input = document.getElementById('new_customer_customer_number');
  if (!input) {
    return;
  }
  if (force || String(input.dataset.userEdited || '0') !== '1' || String(input.value || '').trim() === '') {
    input.value = formatCustomerNumber(customerNumberPrefix, customerNumberNext);
    input.dataset.userEdited = '0';
  }
}

function setCustomerNumberPrefError(message) {
  const box = document.getElementById('customer_number_pref_error');
  if (!box) {
    return;
  }
  const msg = String(message || '').trim();
  if (msg === '') {
    box.classList.add('hidden');
    box.textContent = '';
    return;
  }
  box.textContent = msg;
  box.classList.remove('hidden');
}

function openCustomerNumberPrefModal() {
  setCustomerNumberPrefError('');
  const prefixInput = document.getElementById('customer_number_prefix');
  const nextInput = document.getElementById('customer_number_next');
  if (prefixInput) {
    prefixInput.value = customerNumberPrefix;
  }
  if (nextInput) {
    nextInput.value = String(customerNumberNext);
  }
  document.getElementById('customer_number_pref_modal')?.classList.remove('hidden');
}

function closeCustomerNumberPrefModal() {
  document.getElementById('customer_number_pref_modal')?.classList.add('hidden');
}

function toggleCreditNoteNumberAutoFields() {
  const autoRadio = document.getElementById('credit_note_number_mode_auto');
  const autoFields = document.getElementById('credit_note_number_auto_fields');
  if (!autoFields) {
    return;
  }
  const isAuto = !!autoRadio?.checked;
  autoFields.querySelectorAll('input').forEach((input) => {
    input.disabled = !isAuto;
  });
  autoFields.classList.toggle('opacity-60', !isAuto);
}

function openCreditNoteNumberPrefModal() {
  const modal = document.getElementById('credit_note_number_pref_modal');
  if (!modal) {
    return;
  }
  toggleCreditNoteNumberAutoFields();
  modal.classList.remove('hidden');
}

function closeCreditNoteNumberPrefModal() {
  document.getElementById('credit_note_number_pref_modal')?.classList.add('hidden');
}

function saveCreditNoteNumberPreferences() {
  const autoRadio = document.getElementById('credit_note_number_mode_auto');
  const prefixInput = document.getElementById('credit_note_number_prefix');
  const nextInput = document.getElementById('credit_note_number_next');
  const invoiceNumberInput = document.querySelector('input[name="invoice_number"]');
  if (autoRadio?.checked && prefixInput && nextInput && invoiceNumberInput) {
    const prefix = String(prefixInput.value || '').trim();
    const nextVal = String(nextInput.value || '').trim();
    if (prefix !== '' && nextVal !== '') {
      invoiceNumberInput.value = prefix + nextVal;
    }
  }
  closeCreditNoteNumberPrefModal();
}

async function saveCustomerNumberPreferences() {
  const prefixInput = document.getElementById('customer_number_prefix');
  const nextInput = document.getElementById('customer_number_next');
  const saveBtn = document.getElementById('customer_number_pref_save_btn');
  const prefix = String(prefixInput?.value || '').trim();
  const nextValue = Math.max(1, Number.parseInt(String(nextInput?.value || '1'), 10) || 1);

  if (prefix === '') {
    setCustomerNumberPrefError('Prefix is required.');
    prefixInput?.focus();
    return;
  }

  setCustomerNumberPrefError('');
  if (!saveBtn) {
    return;
  }
  saveBtn.disabled = true;
  const prevText = saveBtn.textContent;
  saveBtn.textContent = 'Saving...';

  try {
    const payload = new FormData();
    payload.set('prefix', prefix);
    payload.set('next_number', String(nextValue));
    payload.set(CSRF_TOKEN_NAME, csrfHash);

    const response = await fetch(CUSTOMER_NUMBER_PREF_SAVE_URL, {
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
      body: payload,
    });
    const result = await response.json().catch(() => ({}));
    updateCsrfHash(result?.csrfHash);

    if (!response.ok || String(result?.status || '') !== 'ok') {
      setCustomerNumberPrefError(String(result?.message || 'Unable to save customer number preferences.'));
      return;
    }

    customerNumberPrefix = String(result?.preferences?.prefix || prefix);
    customerNumberNext = Math.max(1, Number.parseInt(String(result?.preferences?.next_number || nextValue), 10) || nextValue);
    syncGeneratedCustomerNumber(true);
    closeCustomerNumberPrefModal();
  } catch (error) {
    setCustomerNumberPrefError('Network error while saving customer number preferences.');
  } finally {
    saveBtn.disabled = false;
    saveBtn.textContent = prevText || 'Save';
  }
}

function resetNewCustomerForm() {
  const form = document.getElementById('new_customer_form');
  if (!form) {
    return;
  }
  form.reset();
  clearNewCustomerError();
  switchNewCustomerTab('other_details');
  const displayInput = document.getElementById('new_customer_display_name');
  if (displayInput) {
    displayInput.dataset.userEdited = '0';
  }
  const customerNumberInput = document.getElementById('new_customer_customer_number');
  if (customerNumberInput) {
    customerNumberInput.dataset.userEdited = '0';
  }
  syncGeneratedCustomerNumber(true);
  toggleNewCustomerMoreDetails(false);
}

function openNewCustomerModal(prefillName = '') {
  resetNewCustomerForm();
  closeCustomerPicker();
  const name = String(prefillName || '').trim();
  if (name !== '') {
    const displayInput = document.getElementById('new_customer_display_name');
    if (displayInput) {
      displayInput.value = name;
      displayInput.dataset.userEdited = '1';
    }
  }
  document.getElementById('new_customer_modal')?.classList.remove('hidden');
  window.setTimeout(() => {
    document.getElementById('new_customer_first_name')?.focus();
  }, 40);
}

function closeNewCustomerModal() {
  document.getElementById('new_customer_modal')?.classList.add('hidden');
}

function deriveCustomerDisplayName() {
  const displayInput = document.getElementById('new_customer_display_name');
  if (!displayInput || String(displayInput.dataset.userEdited || '0') === '1') {
    return;
  }
  const company = String(document.getElementById('new_customer_company_name')?.value || '').trim();
  const first = String(document.getElementById('new_customer_first_name')?.value || '').trim();
  const last = String(document.getElementById('new_customer_last_name')?.value || '').trim();
  const next = company !== '' ? company : `${first} ${last}`.trim();
  if (next !== '') {
    displayInput.value = next;
  }
}

async function submitNewCustomerForm(event) {
  event.preventDefault();
  clearNewCustomerError();

  const form = document.getElementById('new_customer_form');
  const saveBtn = document.getElementById('new_customer_save_btn');
  if (!form || !saveBtn) {
    return;
  }

  const displayName = String(document.getElementById('new_customer_display_name')?.value || '').trim();
  if (displayName === '') {
    setNewCustomerError('Display Name is required.');
    switchNewCustomerTab('other_details');
    document.getElementById('new_customer_display_name')?.focus();
    return;
  }

  const customerNumber = String(document.getElementById('new_customer_customer_number')?.value || '').trim();
  if (customerNumber === '') {
    setNewCustomerError(`${PARTY_LABEL} Number is required.`);
    switchNewCustomerTab('other_details');
    document.getElementById('new_customer_customer_number')?.focus();
    return;
  }

  const gstTreatment = String(document.getElementById('new_customer_gst_treatment')?.value || '').trim();
  if (gstTreatment === '') {
    setNewCustomerError('GST Treatment is required.');
    switchNewCustomerTab('other_details');
    document.getElementById('new_customer_gst_treatment')?.focus();
    return;
  }

  const placeOfSupply = String(document.getElementById('new_customer_place_of_supply')?.value || '').trim();
  if (placeOfSupply === '') {
    setNewCustomerError(IS_PURCHASE_CONTEXT ? 'Source of Supply is required.' : 'Place of Supply is required.');
    switchNewCustomerTab('other_details');
    document.getElementById('new_customer_place_of_supply')?.focus();
    return;
  }

  const taxPreference = String(document.querySelector('input[name="tax_preference"]:checked')?.value || '').trim();
  if (!IS_PURCHASE_CONTEXT && taxPreference === '') {
    setNewCustomerError('Tax Preference is required.');
    switchNewCustomerTab('other_details');
    return;
  }

  const payload = new FormData(form);
  payload.set('display_name', displayName);
  payload.set(IS_PURCHASE_CONTEXT ? 'vendor_number' : 'customer_number', customerNumber);
  payload.set('gst_treatment', gstTreatment);
  payload.set(IS_PURCHASE_CONTEXT ? 'source_of_supply' : 'place_of_supply', placeOfSupply);
  if (!IS_PURCHASE_CONTEXT) {
    payload.set('tax_preference', taxPreference);
  }
  payload.set(CSRF_TOKEN_NAME, csrfHash);

  saveBtn.disabled = true;
  saveBtn.textContent = 'Saving...';

  try {
    const response = await fetch(CUSTOMER_CREATE_URL, {
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
      body: payload,
    });
    const result = await response.json().catch(() => ({}));
    updateCsrfHash(result?.csrfHash);

    if (!response.ok || String(result?.status || '') !== 'ok') {
      const firstError = result?.errors ? Object.values(result.errors)[0] : null;
      setNewCustomerError(String(firstError || result?.message || `Unable to create ${PARTY_LABEL_LOWER}.`));
      return;
    }

    const customer = result.customer || result.vendor || {};
    addCustomerOption(customer);
    selectCustomerFromPicker(customer);
    renderCustomerPickerList('');
    closeNewCustomerModal();
  } catch (error) {
    setNewCustomerError(`Network error while creating ${PARTY_LABEL_LOWER}. Please try again.`);
  } finally {
    saveBtn.disabled = false;
    saveBtn.textContent = 'Save';
  }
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
  const discountHiddenInputsHtml = `
    <input type="hidden" name="items[${index}][discount_value]" class="item-discount-value-input" value="0.00">
    <input type="hidden" name="items[${index}][discount_type]" class="item-discount-type-input" value="percentage">
    <input type="hidden" name="items[${index}][discount_account]" class="item-discount-account-input" value="">
    <input type="hidden" name="items[${index}][discount_amount]" class="item-discount-amount" value="0">
  `;

  const accountOrDiscountCell = SHOW_LINE_ACCOUNT_COLUMN
    ? `
      <td>
        <select class="inv-select-caret border border-gray-300 rounded px-2 py-1 text-sm item-account-select w-full">
          ${accountOptionsHtml(true)}
        </select>
        ${discountHiddenInputsHtml}
      </td>
    `
    : (SHOW_LINE_DISCOUNT_COLUMN
      ? `
      <td>
        <div class="item-discount-wrap">
          <input type="number" name="items[${index}][discount_value]" class="border border-gray-300 rounded px-2 py-1 text-sm item-discount-value item-discount-value-input text-right" min="0" step="0.01" value="0.00">
          <select name="items[${index}][discount_type]" class="border border-gray-300 rounded px-1 py-1 text-sm item-discount-type item-discount-type-input">
            <option value="percentage">%</option>
            <option value="amount">Rs</option>
          </select>
          <input type="hidden" name="items[${index}][discount_account]" class="item-discount-account-input" value="">
          <input type="hidden" name="items[${index}][discount_amount]" class="item-discount-amount" value="0">
        </div>
      </td>
    `
      : '');

  const hsnEditorHtml = SHOW_LINE_HSN_EDITOR
    ? `
        <div class="item-hsn-row">
          <span class="item-hsn-chip">GOODS</span>
          <span>HSN Code: <span class="item-hsn-value">-</span></span>
          <button type="button" class="item-hsn-edit-btn" title="Edit HSN Code"><i class="fas fa-pencil-alt"></i></button>
          <input type="hidden" name="items[${index}][hsn_code]" class="item-hsn-input" value="">
          <div class="item-hsn-popover hidden">
            <div class="item-hsn-popover-title">HSN Code</div>
            <input type="text" class="item-hsn-popover-input border border-gray-300 rounded px-2 py-1 text-sm w-full" maxlength="20" placeholder="Enter HSN Code">
            <div class="item-hsn-popover-actions">
              <button type="button" class="item-hsn-save-btn">Save</button>
              <button type="button" class="item-hsn-close-btn">Close</button>
            </div>
          </div>
        </div>
      `
    : '';

  const selectionCell = SHOW_ROW_SELECTION
    ? `
      <td class="text-center align-top">
        <input type="checkbox" class="item-select-row" aria-label="Select row">
      </td>
    `
    : '';

  const hiddenDiscountInputs = (!SHOW_LINE_ACCOUNT_COLUMN && !SHOW_LINE_DISCOUNT_COLUMN)
    ? discountHiddenInputsHtml
    : '';

  return `
    <tr class="item-row" data-row-index="${index}">
      ${selectionCell}
      <td class="align-top">
        <div class="relative">
          <input type="text" name="items[${index}][item_name]" class="border border-gray-300 rounded px-2 py-1 text-sm item-name-input w-full" placeholder="Type or click to select an item." autocomplete="off">
          <input type="hidden" name="items[${index}][item_id]" class="item-id-input" value="">
          <input type="hidden" name="items[${index}][unit]" class="item-unit-input" value="">
          <input type="hidden" name="items[${index}][account]" class="item-account-input" value="">
          <div class="item-suggestions hidden"></div>
        </div>
        <textarea name="items[${index}][description]" rows="2" class="item-description mt-2 w-full border border-gray-300 rounded px-2 py-1 text-sm hidden" placeholder="Add item description (optional)"></textarea>
        ${hsnEditorHtml}
        ${hiddenDiscountInputs}
      </td>
      <td>
        <input type="number" name="items[${index}][quantity]" class="border border-gray-300 rounded px-2 py-1 text-sm item-qty w-full text-right" min="0" step="0.01" value="1.00">
      </td>
      <td>
        <input type="number" name="items[${index}][rate]" class="border border-gray-300 rounded px-2 py-1 text-sm item-rate w-full text-right" min="0" step="0.01" value="0.00">
      </td>
      ${accountOrDiscountCell}
      <td>
        <select name="items[${index}][tax_id]" class="inv-select-caret border border-gray-300 rounded px-2 py-1 text-sm item-tax w-full">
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
          <button type="button" class="row-more-btn" title="More actions">
            <span class="inv-kebab-dots inv-kebab-dots-vertical" aria-hidden="true"><span></span><span></span><span></span></span>
          </button>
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
  updateRecurringMetaStripVisibility();
}

function updateRecurringMetaStripVisibility() {
  if (!IS_RECURRING_MODE) {
    return;
  }
  const metaStrip = document.getElementById('row_meta_strip');
  if (!metaStrip) {
    return;
  }
  const hasExtraInfo = showAllAdditionalInfo || Array.from(document.querySelectorAll('#itemBody .item-row'))
    .some((rowEl) => String(rowEl.dataset.extraInfo || '0') === '1');
  metaStrip.classList.toggle('hidden', !hasExtraInfo);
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
    discount_value: rowEl.querySelector('.item-discount-value-input')?.value || '0',
    discount_type: rowEl.querySelector('.item-discount-type-input')?.value || 'percentage',
    discount_account: rowEl.querySelector('.item-discount-account-input')?.value || '',
    hsn_code: rowEl.querySelector('.item-hsn-input')?.value || '',
    tax_id: rowEl.querySelector('.item-tax')?.value || '',
    tax_percent: rowEl.querySelector('.item-tax-percent')?.value || '0',
  };
}

function recalcRow(rowEl) {
  syncRowTaxMeta(rowEl);
  const qty = toNum(rowEl.querySelector('.item-qty')?.value, 0);
  const rate = toNum(rowEl.querySelector('.item-rate')?.value, 0);
  const baseAmount = qty * rate;
  const discountValue = toNum(rowEl.querySelector('.item-discount-value-input')?.value, 0);
  const discountType = String(rowEl.querySelector('.item-discount-type-input')?.value || 'percentage');
  let discountAmount = discountType === 'amount'
    ? discountValue
    : (baseAmount * discountValue / 100);
  if (discountAmount < 0) {
    discountAmount = 0;
  }
  if (discountAmount > baseAmount) {
    discountAmount = baseAmount;
  }
  const discountAmountInput = rowEl.querySelector('.item-discount-amount');
  if (discountAmountInput) {
    discountAmountInput.value = discountAmount.toFixed(2);
  }
  const amount = Math.max(0, baseAmount - discountAmount);
  rowEl.querySelector('.item-amount').textContent = amount.toFixed(2);
  recalcTotals();
}

function recalcTotals() {
  let subTotal = 0;
  let totalQuantity = 0;
  document.querySelectorAll('#itemBody .item-row').forEach((rowEl) => {
    const qty = toNum(rowEl.querySelector('.item-qty')?.value, 0);
    const rate = toNum(rowEl.querySelector('.item-rate')?.value, 0);
    const baseAmount = qty * rate;
    const discountValue = toNum(rowEl.querySelector('.item-discount-value-input')?.value, 0);
    const discountType = String(rowEl.querySelector('.item-discount-type-input')?.value || 'percentage');
    let discountAmount = discountType === 'amount' ? discountValue : (baseAmount * discountValue / 100);
    if (discountAmount < 0) {
      discountAmount = 0;
    }
    if (discountAmount > baseAmount) {
      discountAmount = baseAmount;
    }
    const discountAmountInput = rowEl.querySelector('.item-discount-amount');
    if (discountAmountInput) {
      discountAmountInput.value = discountAmount.toFixed(2);
    }
    const amount = Math.max(0, baseAmount - discountAmount);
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
  const preRoundTotal = subTotal - discountAmount - tdsAmount + adjustment;
  const roundOffMode = String(document.getElementById('round_off_mode')?.value || 'none');
  let total = preRoundTotal;
  let roundOffAmount = 0;
  if (roundOffMode === 'nearest_whole') {
    total = Math.round(preRoundTotal);
    roundOffAmount = total - preRoundTotal;
  }

  document.getElementById('displaySubTotal').textContent = subTotal.toFixed(2);
  document.getElementById('displayDiscount').textContent = '- ' + discountAmount.toFixed(2);
  document.getElementById('displayTdsTcs').textContent = '- ' + tdsAmount.toFixed(2);
  const roundOffText = roundOffAmount > 0 ? '+ ' + roundOffAmount.toFixed(2) : roundOffAmount.toFixed(2);
  const displayRoundOffEl = document.getElementById('displayRoundOff');
  const roundOffModeTextEl = document.getElementById('round_off_mode_text');
  if (displayRoundOffEl) {
    displayRoundOffEl.textContent = roundOffText;
  }
  if (roundOffModeTextEl) {
    roundOffModeTextEl.textContent = roundOffMode === 'nearest_whole'
      ? '(Nearest Whole Number)'
      : '(No Rounding)';
  }
  document.getElementById('displayTotal').textContent = total.toFixed(2);
  document.getElementById('sub_total').value = subTotal.toFixed(2);
  document.getElementById('total_amount').value = total.toFixed(2);
  document.getElementById('round_off_amount').value = roundOffAmount.toFixed(2);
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
  document.querySelectorAll('.row-more-menu').forEach((menu) => {
    menu.classList.add('hidden');
    menu.classList.remove('open-up');
    menu.style.left = '';
    menu.style.top = '';
    menu.style.right = '';
    menu.style.bottom = '';
  });
}

function closeAllHsnPopovers() {
  document.querySelectorAll('.item-hsn-popover').forEach((popover) => popover.classList.add('hidden'));
}

function positionRowMoreMenu(menuEl, triggerBtn) {
  if (!menuEl || !triggerBtn || menuEl.classList.contains('hidden')) {
    return;
  }
  menuEl.classList.remove('open-up');

  const menuWidth = menuEl.offsetWidth || 188;
  const menuHeight = menuEl.offsetHeight || 220;
  const btnRect = triggerBtn.getBoundingClientRect();

  let left = btnRect.left - menuWidth - 6;
  if (left < 8) {
    left = btnRect.right + 6;
  }
  if (left + menuWidth > window.innerWidth - 8) {
    left = Math.max(8, window.innerWidth - menuWidth - 8);
  }

  let top = btnRect.top - 2;
  if (top + menuHeight > window.innerHeight - 8) {
    top = Math.max(8, window.innerHeight - menuHeight - 8);
  }
  if (top < 8) {
    top = 8;
  }

  menuEl.style.left = `${Math.round(left)}px`;
  menuEl.style.top = `${Math.round(top)}px`;
  menuEl.style.right = 'auto';
  menuEl.style.bottom = 'auto';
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
    menu.innerHTML = `
      <div class="px-2 py-2 text-xs text-gray-500">No items found.</div>
      <button type="button" class="item-suggestion-add-new" data-action="add-new-item" data-item-name="${escHtml(queryText || '')}">
        <i class="fas fa-plus-circle"></i> Add New Item
      </button>
    `;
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
  }).join('') + `
    <button type="button" class="item-suggestion-add-new" data-action="add-new-item" data-item-name="${escHtml(queryText || '')}">
      <i class="fas fa-plus-circle"></i> Add New Item
    </button>
  `;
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
  const hsnInput = rowEl.querySelector('.item-hsn-input');
  const hsnValue = String(item.hsn_sac || item.hsn_code || '').trim();
  if (hsnInput && hsnValue !== '') {
    hsnInput.value = hsnValue;
    const hsnTextEl = rowEl.querySelector('.item-hsn-value');
    if (hsnTextEl) {
      hsnTextEl.textContent = hsnValue;
    }
    const hsnPopoverInput = rowEl.querySelector('.item-hsn-popover-input');
    if (hsnPopoverInput) {
      hsnPopoverInput.value = hsnValue;
    }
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
  rowEl.addEventListener('focusin', () => touchRow(rowEl));
  rowEl.addEventListener('mousedown', () => touchRow(rowEl));

  const itemNameInput = rowEl.querySelector('.item-name-input');
  const itemIdInput = rowEl.querySelector('.item-id-input');
  const unitInput = rowEl.querySelector('.item-unit-input');
  const accountInput = rowEl.querySelector('.item-account-input');
  const accountSelect = rowEl.querySelector('.item-account-select');
  const qtyInput = rowEl.querySelector('.item-qty');
  const rateInput = rowEl.querySelector('.item-rate');
  const discountValueInput = rowEl.querySelector('.item-discount-value-input');
  const discountTypeInput = rowEl.querySelector('.item-discount-type-input');
  const discountAccountInput = rowEl.querySelector('.item-discount-account-input');
  const taxSelect = rowEl.querySelector('.item-tax');
  const descInput = rowEl.querySelector('.item-description');
  const hsnInput = rowEl.querySelector('.item-hsn-input');
  const hsnValueEl = rowEl.querySelector('.item-hsn-value');
  const hsnEditBtn = rowEl.querySelector('.item-hsn-edit-btn');
  const hsnPopover = rowEl.querySelector('.item-hsn-popover');
  const hsnPopoverInput = rowEl.querySelector('.item-hsn-popover-input');
  const hsnSaveBtn = rowEl.querySelector('.item-hsn-save-btn');
  const hsnCloseBtn = rowEl.querySelector('.item-hsn-close-btn');

  const initialItemId = String(data.item_id ?? '').trim();
  const initialItemName = String(data.item_name ?? '').trim();
  const initialCatalogItem = initialItemId !== '' ? catalogById.get(initialItemId) : null;

  itemIdInput.value = initialItemId;
  itemNameInput.value = initialItemName !== '' ? initialItemName : String(initialCatalogItem?.name || '');
  unitInput.value = String(data.unit ?? initialCatalogItem?.unit ?? '').trim();
  accountInput.value = String(data.account ?? '').trim();
  if (accountSelect) {
    populateAccountSelect(accountSelect, accountInput.value);
  }
  qtyInput.value = toMoney(data.quantity ?? 1);
  rateInput.value = toMoney(data.rate ?? initialCatalogItem?.sales_rate ?? 0);
  if (discountValueInput) {
    discountValueInput.value = toMoney(data.discount_value ?? 0);
  }
  if (discountTypeInput) {
    discountTypeInput.value = String(data.discount_type ?? 'percentage') === 'amount' ? 'amount' : 'percentage';
  }
  if (discountAccountInput) {
    discountAccountInput.value = String(data.discount_account ?? '').trim();
  }
  descInput.value = String(data.description ?? '').trim();
  if (hsnInput) {
    const initialHsn = String(data.hsn_code ?? initialCatalogItem?.hsn_sac ?? '').trim();
    hsnInput.value = initialHsn;
    if (hsnValueEl) {
      hsnValueEl.textContent = initialHsn !== '' ? initialHsn : '-';
    }
    if (hsnPopoverInput) {
      hsnPopoverInput.value = initialHsn;
    }
  }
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

  const suggestionMenu = rowEl.querySelector('.item-suggestions');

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
      const active = document.activeElement;
      if (active && rowEl.contains(active)) {
        return;
      }
      suggestionMenu?.classList.add('hidden');
    }, 180);
  });

  suggestionMenu?.addEventListener('mousedown', function (event) {
    // Keep focus on the input so blur handler does not close menu before click is processed.
    event.preventDefault();
  });

  suggestionMenu?.addEventListener('click', function (event) {
    const addBtn = event.target.closest('button[data-action="add-new-item"]');
    if (addBtn) {
      const prefill = String(addBtn.getAttribute('data-item-name') || itemNameInput.value || '').trim();
      openNewItemModal(rowEl, prefill);
      suggestionMenu?.classList.add('hidden');
      return;
    }
    const option = event.target.closest('button[data-item-id]');
    if (!option) {
      return;
    }
    const item = catalogById.get(String(option.getAttribute('data-item-id') || ''));
    if (!item) {
      return;
    }
    setRowItemFromCatalog(rowEl, item);
    suggestionMenu?.classList.add('hidden');
  });

  qtyInput.addEventListener('input', () => recalcRow(rowEl));
  rateInput.addEventListener('input', () => recalcRow(rowEl));
  discountValueInput?.addEventListener('input', () => recalcRow(rowEl));
  discountTypeInput?.addEventListener('change', () => recalcRow(rowEl));
  accountSelect?.addEventListener('change', function () {
    accountInput.value = String(accountSelect.value || '');
  });
  taxSelect.addEventListener('change', () => recalcRow(rowEl));
  descInput.addEventListener('input', () => {
    rowEl.dataset.extraInfo = normalize(descInput.value) !== '' ? '1' : '0';
    updateDescriptionVisibility(rowEl);
  });
  hsnEditBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    if (!hsnPopover) {
      return;
    }
    hsnPopover.classList.toggle('hidden');
    if (!hsnPopover.classList.contains('hidden')) {
      hsnPopoverInput?.focus();
      hsnPopoverInput?.select();
    }
  });
  hsnSaveBtn?.addEventListener('click', function () {
    if (!hsnInput) {
      return;
    }
    const value = String(hsnPopoverInput?.value || '').trim();
    hsnInput.value = value;
    if (hsnValueEl) {
      hsnValueEl.textContent = value !== '' ? value : '-';
    }
    hsnPopover?.classList.add('hidden');
  });
  hsnCloseBtn?.addEventListener('click', function () {
    if (hsnPopoverInput && hsnInput) {
      hsnPopoverInput.value = String(hsnInput.value || '');
    }
    hsnPopover?.classList.add('hidden');
  });
  rowEl.querySelector('.item-select-row')?.addEventListener('change', function () {
    touchRow(rowEl);
    updateSelectAllState();
  });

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
      positionRowMoreMenu(moreMenu, moreBtn);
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
      const headerRow = addHeaderRow();
      if (headerRow) {
        rowEl.insertAdjacentElement('afterend', headerRow);
      }
      closeAllRowMoreMenus();
      return;
    }
  });

  rowEl.querySelector('.item-delete-btn').addEventListener('click', function () {
    if (String(rowEl.dataset.rowIndex || '') === String(lastTouchedRowIndex || '')) {
      lastTouchedRowIndex = null;
    }
    rowEl.remove();
    updateSelectAllState();
    recalcTotals();
    updateRecurringMetaStripVisibility();
    closeAllRowMoreMenus();
  });

  updateDescriptionVisibility(rowEl);
  updateRecurringMetaStripVisibility();
  updateSelectAllState();
  return rowEl;
}

function addHeaderRow(text = 'Add New Header') {
  const tbody = document.getElementById('itemBody');
  if (!tbody) {
    return null;
  }
  const headerRow = document.createElement('tr');
  headerRow.className = 'item-header-row';
  const middleSpan = Math.max(1, ITEM_TABLE_TOTAL_COLUMNS - (SHOW_ROW_SELECTION ? 2 : 1));
  headerRow.innerHTML = `
    ${SHOW_ROW_SELECTION ? '<td class="text-center align-middle text-gray-400"><i class="fas fa-grip-vertical"></i></td>' : ''}
    <td colspan="${middleSpan}">
      <input type="text" class="item-header-input" name="headers[]" value="${escHtml(text)}" placeholder="Header title">
    </td>
    <td class="text-center">
      <button type="button" class="item-header-remove" title="Remove header">&times;</button>
    </td>
  `;
  tbody.appendChild(headerRow);
  headerRow.querySelector('.item-header-remove')?.addEventListener('click', () => headerRow.remove());
  return headerRow;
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
  const termsEl = document.getElementById('payment_terms');
  const terms = termsEl?.value || '';
  if (!invDate || !dueDateEl) {
    return;
  }
  if (terms === '__configure_terms__') {
    return;
  }
  if (!force && normalize(dueDateEl.value) !== '') {
    return;
  }
  const dateObj = new Date(invDate + 'T00:00:00');
  const selectedOption = termsEl?.selectedOptions?.[0] || null;
  const code = String(selectedOption?.dataset?.days || '').trim().toUpperCase();

  if (code === 'EOM' || normalize(terms) === 'due end of the month') {
    const end = new Date(dateObj.getFullYear(), dateObj.getMonth() + 1, 0);
    dueDateEl.value = end.toISOString().slice(0, 10);
    return;
  }
  if (code === 'EONM' || normalize(terms) === 'due end of next month') {
    const end = new Date(dateObj.getFullYear(), dateObj.getMonth() + 2, 0);
    dueDateEl.value = end.toISOString().slice(0, 10);
    return;
  }
  if (code === 'CUSTOM' || normalize(terms) === 'custom') {
    return;
  }
  const days = toNum(code !== '' ? code : '0', 0);
  dateObj.setDate(dateObj.getDate() + days);
  dueDateEl.value = dateObj.toISOString().slice(0, 10);
}

function onCustomerInput(input) {
  const value = String(input?.value || '').trim();
  syncCustomerSelectionByName(value);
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
  const addRowMoreBtn = document.getElementById('add_row_more_btn');
  const addRowMenu = document.getElementById('add_row_menu');
  const bulkAddBtn = document.getElementById('bulk_add_btn');
  const addNewItemQuickBtn = document.getElementById('add_new_item_quick_btn');
  const scanItemBtn = document.getElementById('scan_item_btn');
  const selectAllRows = document.getElementById('select_all_rows');
  const bulkActionsWrap = document.getElementById('bulk_actions_wrap');
  const bulkActionsBtn = document.getElementById('bulk_actions_btn');
  const bulkActionsMenu = document.getElementById('bulk_actions_menu');
  const lineActionStrip = document.getElementById('line_action_strip');
  const lineActionStripClose = document.getElementById('line_action_strip_close');
  const lineUpdateReportingTagsBtn = document.getElementById('line_update_reporting_tags_btn');
  const lineUpdateAccountBtn = document.getElementById('line_update_account_btn');
  const rowAccountBtn = document.getElementById('row_account_btn');
  const rowAccountMenu = document.getElementById('row_account_menu');
  const rowDiscountBtn = document.getElementById('row_discount_btn');
  const rowDiscountMenu = document.getElementById('row_discount_menu');
  const rowReportingTagsBtn = document.getElementById('row_reporting_tags_btn');
  const branchSelect = document.getElementById('branch_select');
  const sourceOfSupplyLabel = document.getElementById('source_of_supply_label');
  const customerPickerWrap = document.getElementById('customer_picker_wrap');
  const customerPickerToggleBtn = document.getElementById('customer_picker_toggle_btn');
  const customerPickerSearchBtn = document.getElementById('customer_picker_search_btn');
  const customerPickerSearchInput = document.getElementById('customer_picker_search_input');
  const customerPickerList = document.getElementById('customer_picker_list');
  const customerPickerNewBtn = document.getElementById('customer_picker_new_btn');
  const customerNumberConfigBtn = document.getElementById('new_customer_number_config_btn');
  const customerNumberPrefCloseBtn = document.getElementById('customer_number_pref_close_btn');
  const customerNumberPrefCancelBtn = document.getElementById('customer_number_pref_cancel_btn');
  const customerNumberPrefSaveBtn = document.getElementById('customer_number_pref_save_btn');
  const creditNoteNumberConfigBtn = document.getElementById('credit_note_number_config_btn');
  const creditNoteNumberConfigTriggers = document.querySelectorAll('.credit-note-config-trigger');
  const creditNoteNumberPrefCloseBtn = document.getElementById('credit_note_number_pref_close_btn');
  const creditNoteNumberPrefCancelBtn = document.getElementById('credit_note_number_pref_cancel_btn');
  const creditNoteNumberPrefSaveBtn = document.getElementById('credit_note_number_pref_save_btn');
  const creditNoteNumberModeAuto = document.getElementById('credit_note_number_mode_auto');
  const creditNoteNumberModeManual = document.getElementById('credit_note_number_mode_manual');
  const customerNumberInput = document.getElementById('new_customer_customer_number');
  const recurringNeverExpires = document.getElementById('recurring_never_expires');
  const recurringEndOn = document.getElementById('recurring_end_on');
  const newCustomerCloseBtn = document.getElementById('new_customer_close_btn');
  const newCustomerCancelBtn = document.getElementById('new_customer_cancel_btn');
  const newCustomerForm = document.getElementById('new_customer_form');
  const newCustomerDisplayName = document.getElementById('new_customer_display_name');
  const newCustomerFirstName = document.getElementById('new_customer_first_name');
  const newCustomerLastName = document.getElementById('new_customer_last_name');
  const newCustomerCompanyName = document.getElementById('new_customer_company_name');
  const newCustomerToggleMoreBtn = document.getElementById('new_customer_toggle_more_btn');
  const copyBillingAddressBtn = document.getElementById('copy_billing_address_btn');
  const configureTermsBtn = document.getElementById('configure_terms_btn');
  const configureTermsCloseBtn = document.getElementById('configure_terms_close_btn');
  const configureTermsCancelBtn = document.getElementById('configure_terms_cancel_btn');
  const configureTermsSaveBtn = document.getElementById('configure_terms_save_btn');
  const configureTermsAddBtn = document.getElementById('configure_terms_add_btn');
  const paymentTermsSelect = document.getElementById('payment_terms');
  const reportingInfoCloseBtn = document.getElementById('reporting_info_close_btn');
  const reportingInfoOkBtn = document.getElementById('reporting_info_ok_btn');
  const roundOffBtn = document.getElementById('round_off_btn');
  const roundOffCloseBtn = document.getElementById('round_off_close_btn');
  const roundOffCancelBtn = document.getElementById('round_off_cancel_btn');
  const roundOffUpdateBtn = document.getElementById('round_off_update_btn');
  const newItemForm = document.getElementById('new_item_form');
  const newItemCloseBtn = document.getElementById('new_item_close_btn');
  const newItemCancelBtn = document.getElementById('new_item_cancel_btn');
  const splitMenuToggles = Array.from(document.querySelectorAll('[data-toggle-menu]'));

  function closeSplitMenus() {
    document.querySelectorAll('.inv-save-split-menu').forEach((menu) => {
      menu.classList.add('hidden');
      menu.classList.remove('open-up');
    });
  }

  function closeAddRowMenu() {
    if (!addRowMenu) {
      return;
    }
    addRowMenu.classList.add('hidden');
    addRowMenu.classList.remove('open-up');
  }

  function positionAddRowMenu() {
    if (!addRowMenu || !addRowMoreBtn || addRowMenu.classList.contains('hidden')) {
      return;
    }
    addRowMenu.classList.remove('open-up');
    const normalRect = addRowMenu.getBoundingClientRect();
    if (normalRect.bottom <= (window.innerHeight - 8)) {
      return;
    }
    const btnRect = addRowMoreBtn.getBoundingClientRect();
    const spaceAbove = btnRect.top - 8;
    const spaceBelow = window.innerHeight - btnRect.bottom - 8;
    if (spaceAbove > spaceBelow) {
      addRowMenu.classList.add('open-up');
    }
  }

  function positionSplitMenu(menu, toggleBtn) {
    if (!menu || !toggleBtn || menu.classList.contains('hidden')) {
      return;
    }
    // Prefer opening upward in the form footer so menu is not hidden below.
    menu.classList.add('open-up');
    const upRect = menu.getBoundingClientRect();
    if (upRect.top >= 8) {
      return;
    }

    // If there is no room above, fallback to below.
    menu.classList.remove('open-up');
    const downRect = menu.getBoundingClientRect();
    if (downRect.bottom > (window.innerHeight - 8)) {
      const btnRect = toggleBtn.getBoundingClientRect();
      const spaceAbove = btnRect.top - 8;
      const spaceBelow = window.innerHeight - btnRect.bottom - 8;
      if (spaceAbove > spaceBelow) {
        menu.classList.add('open-up');
      }
    }
  }

  splitMenuToggles.forEach((btn) => {
    btn.addEventListener('click', function (event) {
      event.preventDefault();
      event.stopPropagation();
      const targetId = String(btn.getAttribute('data-toggle-menu') || '').trim();
      if (targetId === '') {
        return;
      }
      const menu = document.getElementById(targetId);
      if (!menu) {
        return;
      }
      const willOpen = menu.classList.contains('hidden');
      closeSplitMenus();
      if (willOpen) {
        menu.classList.remove('hidden');
        positionSplitMenu(menu, btn);
      }
    });
  });

  // Keep strip hidden by default; it is shown only via Bulk Actions -> Bulk Update Line Items.
  lineActionStrip?.classList.add('hidden');

  EXISTING_CUSTOMERS.forEach((customer) => addCustomerOption(customer));
  renderCustomerPickerList('');
  updateCsrfHash(csrfHash);
  populateAccountSelect(document.getElementById('bulk_update_account_select'));
  renderRowAccountMenu();
  renderRowDiscountMenu();
  renderTdsOptions();
  renderVendorTdsOptions();
  syncGeneratedCustomerNumber();
  loadPaymentTermsFromSelect();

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
  document.querySelectorAll('input[name="tds_tcs"]').forEach((input) => input.addEventListener('change', recalcTotals));
  document.getElementById('invoice_date')?.addEventListener('change', () => computeDueDate(true));

  addRowBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    hideClientError();
    closeAddRowMenu();
    addItemRow();
  });

  addRowMoreBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    if (!addRowMenu) {
      return;
    }
    const willOpen = addRowMenu.classList.contains('hidden');
    closeAddRowMenu();
    if (willOpen) {
      addRowMenu.classList.remove('hidden');
      positionAddRowMenu();
    }
  });

  addRowMenu?.addEventListener('click', function (event) {
    const button = event.target.closest('button[data-add-row-action]');
    if (!button) {
      return;
    }
    const action = String(button.getAttribute('data-add-row-action') || '');
    if (action === 'header') {
      addHeaderRow();
      closeAddRowMenu();
    }
  });

  scanItemBtn?.addEventListener('click', function () {
    scanItemAction();
  });

  addNewItemQuickBtn?.addEventListener('click', function () {
    openNewItemModal(null, '');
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
      return;
    }
    if (action === 'insert-header') {
      addHeaderRow();
      closeBulkActionsMenu();
    }
  });

  document.addEventListener('click', function (event) {
    if (bulkActionsWrap && !bulkActionsWrap.contains(event.target)) {
      closeBulkActionsMenu();
    }
    if (!event.target.closest('.inv-save-split')) {
      closeSplitMenus();
    }
    if (!event.target.closest('#add_row_split')) {
      closeAddRowMenu();
    }
    if (customerPickerWrap && !customerPickerWrap.contains(event.target)) {
      closeCustomerPicker();
    }
    if (!event.target.closest('.row-more-wrap')) {
      closeAllRowMoreMenus();
    }
    if (!event.target.closest('.item-row')) {
      closeAllSuggestionMenus();
    }
    if (!event.target.closest('.item-hsn-row')) {
      closeAllHsnPopovers();
    }
    if (!event.target.closest('.inv-meta-wrap')) {
      closeMetaMenus();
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

  rowAccountBtn?.addEventListener('click', function () {
    const willShow = rowAccountMenu?.classList.contains('hidden');
    closeMetaMenus();
    if (willShow) {
      rowAccountMenu?.classList.remove('hidden');
    }
  });

  rowDiscountBtn?.addEventListener('click', function () {
    const willShow = rowDiscountMenu?.classList.contains('hidden');
    closeMetaMenus();
    if (willShow) {
      rowDiscountMenu?.classList.remove('hidden');
    }
  });

  rowReportingTagsBtn?.addEventListener('click', function () {
    closeMetaMenus();
    showReportingInfoModal();
  });

  rowAccountMenu?.addEventListener('click', function (event) {
    const button = event.target.closest('button[data-row-account]');
    if (!button) {
      return;
    }
    applyRowAccountSelection(String(button.dataset.rowAccount || ''));
    closeMetaMenus();
  });

  rowDiscountMenu?.addEventListener('click', function (event) {
    const button = event.target.closest('button[data-row-discount-account]');
    if (!button) {
      return;
    }
    applyRowDiscountAccountSelection(String(button.dataset.rowDiscountAccount || ''));
    closeMetaMenus();
  });

  customerPickerToggleBtn?.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    const dropdown = document.getElementById('customer_picker_dropdown');
    if (!dropdown) {
      return;
    }
    const willOpen = dropdown.classList.contains('hidden');
    if (willOpen) {
      openCustomerPicker();
      customerPickerSearchInput?.focus();
    } else {
      closeCustomerPicker();
    }
  });

  customerPickerSearchBtn?.addEventListener('click', function () {
    openCustomerPicker();
    customerPickerSearchInput?.focus();
  });

  document.getElementById('customer_name')?.addEventListener('focus', function () {
    openCustomerPicker();
    const sourceText = String(document.getElementById('customer_name')?.value || '');
    if (customerPickerSearchInput) {
      customerPickerSearchInput.value = sourceText;
    }
    renderCustomerPickerList(sourceText);
  });

  document.getElementById('customer_name')?.addEventListener('input', function (event) {
    const value = String(event.target?.value || '');
    onCustomerInput(event.target);
    openCustomerPicker();
    if (customerPickerSearchInput) {
      customerPickerSearchInput.value = value;
    }
    renderCustomerPickerList(value);
  });

  customerPickerSearchInput?.addEventListener('input', function () {
    renderCustomerPickerList(customerPickerSearchInput.value || '');
  });

  customerPickerList?.addEventListener('click', function (event) {
    const item = event.target.closest('button[data-customer-name]');
    if (!item) {
      return;
    }
    selectCustomerFromPicker({
      id: String(item.dataset.customerId || ''),
      name: String(item.dataset.customerName || ''),
    });
  });

  customerPickerNewBtn?.addEventListener('click', function () {
    const prefill = String(customerPickerSearchInput?.value || document.getElementById('customer_name')?.value || '');
    openNewCustomerModal(prefill);
  });

  newCustomerCloseBtn?.addEventListener('click', closeNewCustomerModal);
  newCustomerCancelBtn?.addEventListener('click', closeNewCustomerModal);
  document.querySelectorAll('[data-new-customer-close="1"]').forEach((el) => el.addEventListener('click', closeNewCustomerModal));
  newCustomerForm?.addEventListener('submit', submitNewCustomerForm);
  document.querySelectorAll('.inv-customer-tab').forEach((btn) => {
    btn.addEventListener('click', () => switchNewCustomerTab(btn.dataset.customerTabTarget || 'other_details'));
  });

  newCustomerDisplayName?.addEventListener('input', function () {
    newCustomerDisplayName.dataset.userEdited = normalize(newCustomerDisplayName.value) !== '' ? '1' : '0';
  });
  customerNumberInput?.addEventListener('input', function () {
    customerNumberInput.dataset.userEdited = normalize(customerNumberInput.value) !== '' ? '1' : '0';
  });
  newCustomerFirstName?.addEventListener('input', deriveCustomerDisplayName);
  newCustomerLastName?.addEventListener('input', deriveCustomerDisplayName);
  newCustomerCompanyName?.addEventListener('input', deriveCustomerDisplayName);
  newCustomerToggleMoreBtn?.addEventListener('click', function () {
    toggleNewCustomerMoreDetails();
  });
  copyBillingAddressBtn?.addEventListener('click', copyBillingToShipping);
  customerNumberConfigBtn?.addEventListener('click', openCustomerNumberPrefModal);
  customerNumberPrefCloseBtn?.addEventListener('click', closeCustomerNumberPrefModal);
  customerNumberPrefCancelBtn?.addEventListener('click', closeCustomerNumberPrefModal);
  customerNumberPrefSaveBtn?.addEventListener('click', saveCustomerNumberPreferences);
  if (creditNoteNumberConfigTriggers.length) {
    creditNoteNumberConfigTriggers.forEach((btn) => {
      btn.addEventListener('click', openCreditNoteNumberPrefModal);
    });
  } else {
    creditNoteNumberConfigBtn?.addEventListener('click', openCreditNoteNumberPrefModal);
  }
  creditNoteNumberPrefCloseBtn?.addEventListener('click', closeCreditNoteNumberPrefModal);
  creditNoteNumberPrefCancelBtn?.addEventListener('click', closeCreditNoteNumberPrefModal);
  creditNoteNumberPrefSaveBtn?.addEventListener('click', saveCreditNoteNumberPreferences);
  creditNoteNumberModeAuto?.addEventListener('change', toggleCreditNoteNumberAutoFields);
  creditNoteNumberModeManual?.addEventListener('change', toggleCreditNoteNumberAutoFields);
  document.querySelectorAll('[data-credit-note-pref-close]').forEach((el) => {
    el.addEventListener('click', closeCreditNoteNumberPrefModal);
  });
  document.querySelectorAll('[data-customer-number-pref-close="1"]').forEach((el) => {
    el.addEventListener('click', closeCustomerNumberPrefModal);
  });

  reportingInfoCloseBtn?.addEventListener('click', closeReportingInfoModal);
  reportingInfoOkBtn?.addEventListener('click', closeReportingInfoModal);
  document.querySelectorAll('[data-reporting-info-close="1"]').forEach((el) => el.addEventListener('click', closeReportingInfoModal));

  roundOffBtn?.addEventListener('click', openRoundOffModal);
  roundOffCloseBtn?.addEventListener('click', closeRoundOffModal);
  roundOffCancelBtn?.addEventListener('click', closeRoundOffModal);
  roundOffUpdateBtn?.addEventListener('click', function () {
    const selected = document.querySelector('input[name="round_off_pref"]:checked');
    const mode = String(selected?.value || 'none');
    const hiddenMode = document.getElementById('round_off_mode');
    if (hiddenMode) {
      hiddenMode.value = mode === 'nearest_whole' ? 'nearest_whole' : 'none';
    }
    closeRoundOffModal();
    recalcTotals();
  });
  document.querySelectorAll('[data-round-off-close="1"]').forEach((el) => el.addEventListener('click', closeRoundOffModal));

  configureTermsBtn?.addEventListener('click', openConfigureTermsModal);
  configureTermsCloseBtn?.addEventListener('click', closeConfigureTermsModal);
  configureTermsCancelBtn?.addEventListener('click', closeConfigureTermsModal);
  configureTermsSaveBtn?.addEventListener('click', saveConfigureTerms);
  configureTermsAddBtn?.addEventListener('click', addConfigureTermRow);
  document.querySelectorAll('[data-configure-terms-close="1"]').forEach((el) => el.addEventListener('click', closeConfigureTermsModal));

  document.getElementById('configure_terms_rows')?.addEventListener('click', function (event) {
    const markBtn = event.target.closest('button[data-mark-default]');
    if (markBtn) {
      const idx = Number.parseInt(String(markBtn.getAttribute('data-mark-default') || '-1'), 10);
      if (idx >= 0 && paymentTermsState[idx]) {
        paymentTermsDefaultLabel = paymentTermsState[idx].name;
      }
      return;
    }
    const delBtn = event.target.closest('button[data-delete-term]');
    if (delBtn) {
      const idx = Number.parseInt(String(delBtn.getAttribute('data-delete-term') || '-1'), 10);
      if (idx >= 0 && paymentTermsState[idx]) {
        paymentTermsState.splice(idx, 1);
        renderConfigureTermsRows();
      }
    }
  });

  paymentTermsSelect?.addEventListener('change', function () {
    const selected = String(paymentTermsSelect.value || '');
    if (selected === '__configure_terms__') {
      openConfigureTermsModal();
      paymentTermsSelect.value = paymentTermsDefaultLabel || 'Net 45';
      return;
    }
    paymentTermsDefaultLabel = selected;
    computeDueDate(true);
  });

  document.getElementById('tds_tcs_label')?.addEventListener('change', function (event) {
    const select = event.target;
    const value = String(select?.value || '');
    if (value === '__manage_tds__') {
      showClientError('Manage TDS settings are available in tax settings.');
      select.value = '';
    }
    recalcTotals();
  });

  newItemCloseBtn?.addEventListener('click', closeNewItemModal);
  newItemCancelBtn?.addEventListener('click', closeNewItemModal);
  document.querySelectorAll('[data-new-item-close="1"]').forEach((el) => el.addEventListener('click', closeNewItemModal));
  newItemForm?.addEventListener('submit', submitNewItemForm);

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
      showClientError('Add at least one line item before saving.');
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
    if (customerPickerSearchInput) {
      customerPickerSearchInput.value = customerInput.value;
    }
  }

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeSplitMenus();
      closeAddRowMenu();
      closeNewCustomerModal();
      closeCustomerNumberPrefModal();
      closeCustomerPicker();
      closeNewItemModal();
      closeConfigureTermsModal();
      closeReportingInfoModal();
      closeRoundOffModal();
      closeAllHsnPopovers();
      closeMetaMenus();
    }
  });
  window.addEventListener('resize', function () {
    splitMenuToggles.forEach((btn) => {
      const targetId = String(btn.getAttribute('data-toggle-menu') || '').trim();
      if (targetId === '') {
        return;
      }
      const menu = document.getElementById(targetId);
      if (!menu || menu.classList.contains('hidden')) {
        return;
      }
      positionSplitMenu(menu, btn);
    });
    positionAddRowMenu();
    document.querySelectorAll('.row-more-menu').forEach((menu) => {
      if (menu.classList.contains('hidden')) {
        return;
      }
      const triggerBtn = menu.closest('.row-more-wrap')?.querySelector('.row-more-btn');
      if (triggerBtn) {
        positionRowMoreMenu(menu, triggerBtn);
      }
    });
  });
  window.addEventListener('scroll', function () {
    document.querySelectorAll('.row-more-menu').forEach((menu) => {
      if (menu.classList.contains('hidden')) {
        return;
      }
      const triggerBtn = menu.closest('.row-more-wrap')?.querySelector('.row-more-btn');
      if (triggerBtn) {
        positionRowMoreMenu(menu, triggerBtn);
      }
    });
  }, true);
  const salespersonSelect = document.getElementById('salesperson_id');
  if (salespersonSelect && salespersonSelect.value !== '') {
    fillSalespersonName(salespersonSelect);
  }

  const syncRecurringEndOn = () => {
    if (!recurringNeverExpires || !recurringEndOn) {
      return;
    }
    const checked = !!recurringNeverExpires.checked;
    recurringEndOn.disabled = checked;
    if (checked) {
      recurringEndOn.value = '';
    }
  };
  recurringNeverExpires?.addEventListener('change', syncRecurringEndOn);
  syncRecurringEndOn();

  recalcTotals();
  computeDueDate(false);
});
</script>

<?php $this->endSection(); ?>

