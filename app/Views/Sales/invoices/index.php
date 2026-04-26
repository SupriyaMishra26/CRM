<?php $this->extend('layouts/main'); ?>
<?php $this->section('content'); ?>

<?php
$invoices = is_array($invoices ?? null) ? $invoices : [];
$filters = is_array($filters ?? null) ? $filters : [];
$queryParams = is_array($queryParams ?? null) ? $queryParams : [];
$summary = is_array($summary ?? null) ? $summary : [];
$selectedInvoiceId = (int) ($selectedInvoiceId ?? 0);
$selectedInvoice = is_array($selectedInvoice ?? null) ? $selectedInvoice : null;
$docType = strtolower(trim((string) ($docType ?? 'invoice')));
if (! in_array($docType, ['invoice', 'credit_note', 'debit_note', 'recurring', 'bill', 'vendor_credit', 'recurring_bill'], true)) {
    $docType = 'invoice';
}
$docConfig = array_merge([
    'type' => $docType,
    'route_base' => 'sales/invoices',
    'singular' => 'Invoice',
    'plural' => 'Invoices',
    'status_all_label' => 'All Invoices',
], (array) ($docConfig ?? []));
$routeBase = (string) ($docConfig['route_base'] ?? 'sales/invoices');
$listBaseUrl = site_url($routeBase);
$invoiceListUrl = site_url('sales/invoices');
$debitNotesListUrl = site_url('sales/debit-notes');
$recurringListUrl = site_url('sales/invoices/recurring');
$billListUrl = site_url('purchase/bills');
$recurringBillListUrl = site_url('purchase/bills/recurring');
$vendorCreditsListUrl = site_url('purchase/vendor-credits');
$recurringBulkUrl = $docType === 'recurring_bill'
    ? site_url('purchase/bills/recurring/bulk')
    : site_url('sales/invoices/recurring/bulk');
$isRecurringContext = in_array($docType, ['recurring', 'recurring_bill'], true);
$isBillContext = $docType === 'bill';
$isVendorCreditContext = $docType === 'vendor_credit';
$isCreditNoteContext = in_array($docType, ['credit_note', 'vendor_credit'], true);
$isPurchaseContext = $isBillContext || $isVendorCreditContext || $docType === 'recurring_bill';
$pdfPreferences = is_array($pdfPreferences ?? null) ? $pdfPreferences : [];
$approvalSettings = is_array($approvalSettings ?? null) ? $approvalSettings : [];
$approvalRequired = isset($approvalRequired) ? (bool) $approvalRequired : (((int) ($approvalSettings['enabled'] ?? 0) === 1) && ! empty($approvalSettings['configured']));
$canCurrentActorApproveSelected = isset($canCurrentActorApproveSelected) ? (bool) $canCurrentActorApproveSelected : false;
$partyLabel = (string) ($docConfig['party_label'] ?? 'Customer');
$partyLabelPlural = (string) ($docConfig['party_label_plural'] ?? ($partyLabel . 's'));
$currentTemplateName = strtolower(trim((string) ($pdfPreferences['template_name'] ?? 'classic')));
if (! in_array($currentTemplateName, ['classic', 'modern', 'compact'], true)) {
    $currentTemplateName = 'classic';
}
$classicTemplateLabel = $docType === 'invoice'
    ? 'Tax Invoice'
    : (string) ($docConfig['singular'] ?? 'Document');
$templateLabels = [
    'classic' => $classicTemplateLabel,
    'modern' => 'Spreadsheet - Lite',
    'compact' => 'Standard Template',
];
$currentStatusFilter = strtolower(trim((string) ($filters['status'] ?? '')));

$statusFilterLabels = [];
if ($isRecurringContext) {
    $statusFilterLabels = [
        '' => 'All',
        'active' => 'Active',
        'paused' => 'Stopped',
        'completed' => 'Expired',
    ];
} elseif ($docType === 'invoice') {
    $statusFilterLabels = [
        '' => (string) ($docConfig['status_all_label'] ?? 'All Invoices'),
        'draft' => 'Draft Invoices',
        'locked' => 'Locked Invoices',
        'pending_approval' => 'Invoices Pending Approval',
        'approved' => 'Approved Invoices',
        'customer_viewed' => 'Customer Viewed Invoices',
        'partially_paid' => 'Partially Paid Invoices',
        'unpaid' => 'Unpaid Invoices',
        'overdue' => 'Overdue Invoices',
        'payment_initiated' => 'Payment Initiated Invoices',
        'paid' => 'Paid Invoices',
        'void' => 'Void Invoices',
        'debit_note' => 'Debit Note',
        'write_off' => 'Written Off Invoices',
    ];
} elseif ($isBillContext) {
    $statusFilterLabels = [
        '' => (string) ($docConfig['status_all_label'] ?? 'All Bills'),
        'draft' => 'Draft',
        'pending_approval' => 'Pending Approval',
        'open' => 'Open',
        'overdue' => 'Overdue',
        'unpaid' => 'Unpaid',
        'partially_paid' => 'Partially Paid',
        'paid' => 'Paid',
        'void' => 'Void',
        'credit_note' => 'Credit Notes',
    ];
} elseif ($isVendorCreditContext) {
    $statusFilterLabels = [
        '' => (string) ($docConfig['status_all_label'] ?? 'All Vendor Credits'),
        'draft' => 'Draft',
        'pending_approval' => 'Pending Approval',
        'open' => 'Open',
        'closed' => 'Closed',
        'void' => 'Void',
    ];
} elseif ($isCreditNoteContext) {
    $statusFilterLabels = [
        '' => (string) ($docConfig['status_all_label'] ?? 'All Credit Notes'),
        'draft' => 'Draft',
        'locked' => 'Locked',
        'pending_approval' => 'Pending Approval',
        'approved' => 'Approved',
        'open' => 'Open',
        'closed' => 'Closed',
        'void' => 'Void',
        'invoice_unassociated' => 'Invoice unassociated',
    ];
} else {
    $statusFilterLabels = [
        '' => (string) ($docConfig['status_all_label'] ?? ('All ' . ($docConfig['plural'] ?? 'Invoices'))),
        'draft' => 'Draft ' . (string) ($docConfig['plural'] ?? 'Invoices'),
        'sent' => 'Sent ' . (string) ($docConfig['plural'] ?? 'Invoices'),
        'overdue' => 'Overdue ' . (string) ($docConfig['plural'] ?? 'Invoices'),
        'paid' => 'Paid ' . (string) ($docConfig['plural'] ?? 'Invoices'),
        'void' => 'Void ' . (string) ($docConfig['plural'] ?? 'Invoices'),
    ];
}
$currentStatusTitle = $statusFilterLabels[$currentStatusFilter] ?? (string) ($docConfig['status_all_label'] ?? ('All ' . ($docConfig['plural'] ?? 'Invoices')));
if ($isRecurringContext && $currentStatusFilter === '') {
    $currentStatusTitle = (string) ($docConfig['status_all_label'] ?? $currentStatusTitle);
}
$currentSortBy = strtolower(trim((string) ($filters['sort_by'] ?? ($isRecurringContext ? 'next_invoice_date' : 'date'))));
$currentSortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

$sortOptions = $isRecurringContext
    ? [
        'created_time' => 'Created Time',
        'last_modified_time' => 'Last Modified Time',
        'customer_name' => $partyLabel . ' Name',
        'profile_name' => 'Profile Name',
        'last_invoice_date' => $docType === 'recurring_bill' ? 'Last Bill Date' : 'Last Invoice Date',
        'next_invoice_date' => $docType === 'recurring_bill' ? 'Next Bill Date' : 'Next Invoice Date',
        'amount' => 'Amount',
    ]
    : ($isBillContext
        ? [
            'date' => 'Date',
            'invoice_number' => (string) ($docConfig['number_label'] ?? 'Bill#'),
            'customer_name' => $partyLabel . ' Name',
            'due_date' => 'Due Date',
            'amount' => 'Amount',
            'balance_due' => 'Balance Due',
            'created_time' => 'Created Time',
            'last_modified_time' => 'Last Modified Time',
        ]
        : [
        'created_time' => 'Created Time',
        'last_modified_time' => 'Last Modified Time',
        'date' => 'Date',
        'invoice_number' => (string) ($docConfig['number_label'] ?? 'Invoice#'),
        'order_number' => 'Order Number',
        'customer_name' => $partyLabel . ' Name',
        'due_date' => 'Due Date',
        'amount' => (string) ($docConfig['singular'] ?? 'Invoice') . ' Amount',
        'balance_due' => 'Balance',
    ]);

$buildSelfUrl = static function (array $changes = [], array $remove = []) use ($queryParams, $listBaseUrl): string {
    $params = $queryParams;
    foreach ($remove as $key) {
        unset($params[$key]);
    }
    foreach ($changes as $key => $value) {
        if ($value === null || $value === '') {
            unset($params[$key]);
        } else {
            $params[$key] = $value;
        }
    }
    return $listBaseUrl . (empty($params) ? '' : ('?' . http_build_query($params)));
};

$buildSortUrl = static function (string $sortBy) use ($buildSelfUrl, $currentSortBy, $currentSortDir): string {
    $nextDir = ($currentSortBy === $sortBy && $currentSortDir === 'desc') ? 'asc' : 'desc';
    return $buildSelfUrl([
        'sort_by' => $sortBy,
        'sort_dir' => $nextDir,
    ]);
};

$buildDetailUrl = static function (int $invoiceId, string $rowType = 'invoice') use ($routeBase): string {
    if ($rowType === 'debit_note') {
        return site_url('sales/debit-notes/' . $invoiceId);
    }
    if ($rowType === 'credit_note') {
        return site_url('sales/credit-notes/' . $invoiceId);
    }
    return site_url($routeBase . '/' . $invoiceId);
};

$buildStatusUrl = static function (string $statusValue) use ($queryParams, $listBaseUrl, $isBillContext, $vendorCreditsListUrl): string {
    if ($isBillContext && $statusValue === 'credit_note') {
        return $vendorCreditsListUrl;
    }
    $params = $queryParams;
    if ($statusValue === '') {
        unset($params['status']);
    } else {
        $params['status'] = $statusValue;
    }
    return $listBaseUrl . (empty($params) ? '' : ('?' . http_build_query($params)));
};

$buildListToolUrl = static function (string $path) use ($queryParams): string {
    return site_url($path) . (empty($queryParams) ? '' : ('?' . http_build_query($queryParams)));
};

$isDebitNoteContext = $docType === 'debit_note';

$newMenuItems = [];
if ($docType === 'invoice') {
    $newMenuItems = [
        ['label' => 'New Invoice', 'url' => site_url('sales/invoices/new')],
        ['label' => 'New Recurring Invoice', 'url' => site_url('sales/invoices/recurring/new')],
        ['label' => 'New Credit Note', 'url' => site_url('sales/credit-notes/new')],
        ['label' => 'New Debit Note', 'url' => site_url('sales/debit-notes/new')],
    ];
} elseif ($isBillContext) {
    $newMenuItems = [
        ['label' => 'Create Credit Note', 'url' => site_url('purchase/vendor-credits/new')],
    ];
} elseif ($docType === 'credit_note') {
    $newMenuItems = [
        ['label' => 'New Credit Note', 'url' => site_url('sales/credit-notes/new')],
    ];
} elseif ($docType === 'vendor_credit') {
    $newMenuItems = [
        ['label' => 'New Vendor Credit', 'url' => site_url('purchase/vendor-credits/new')],
    ];
} elseif ($isDebitNoteContext) {
    $newMenuItems = [
        ['label' => 'New Debit Note', 'url' => site_url('sales/debit-notes/new')],
    ];
} elseif ($docType === 'recurring') {
    $newMenuItems = [
        ['label' => 'New Recurring Invoice', 'url' => site_url('sales/invoices/recurring/new')],
    ];
} elseif ($docType === 'recurring_bill') {
    $newMenuItems = [
        ['label' => 'New Recurring Bill', 'url' => site_url('purchase/bills/recurring/new')],
    ];
}

$showNewDropdown = count($newMenuItems) > 1 || ($isBillContext && $newMenuItems !== []);
$newPrimaryUrl = $isBillContext ? site_url('purchase/bills/new') : ($newMenuItems !== [] ? (string) ($newMenuItems[0]['url'] ?? $listBaseUrl) : $listBaseUrl);

$importMenuItems = [];
$exportMenuItems = [];
if ($docType === 'recurring_bill') {
    $importMenuItems[] = [
        'url' => site_url('purchase/bills/recurring/import'),
        'icon' => '&#8635;',
        'label' => 'Import Recurring Bills',
    ];
    $exportMenuItems[] = [
        'url' => $buildListToolUrl('purchase/bills/recurring/export'),
        'icon' => '&#8635;',
        'label' => 'Export Recurring Bills',
    ];
    $exportMenuItems[] = [
        'url' => $buildListToolUrl('purchase/bills/recurring/export'),
        'icon' => '&#128065;',
        'label' => 'Export Current View',
    ];
} elseif ($isRecurringContext) {
    $importMenuItems[] = [
        'url' => site_url('sales/invoices/recurring/import'),
        'icon' => '&#8635;',
        'label' => 'Import Recurring Invoices',
    ];
    $exportMenuItems[] = [
        'url' => $buildListToolUrl('sales/invoices/recurring/export'),
        'icon' => '&#8635;',
        'label' => 'Export Recurring Invoices',
    ];
    $exportMenuItems[] = [
        'url' => $buildListToolUrl('sales/invoices/recurring/export'),
        'icon' => '&#128065;',
        'label' => 'Export Current View',
    ];
} elseif ($isBillContext) {
    $importMenuItems[] = [
        'url' => site_url('purchase/bills/import'),
        'icon' => '&#8681;',
        'label' => 'Import Bills',
    ];
    $importMenuItems[] = [
        'url' => site_url('purchase/vendor-credits/import'),
        'icon' => '&#8799;',
        'label' => 'Import Credit Notes',
    ];
    $exportMenuItems[] = [
        'url' => $buildListToolUrl('purchase/bills/export'),
        'icon' => '&#8679;',
        'label' => 'Export Bills',
    ];
    $exportMenuItems[] = [
        'url' => $buildListToolUrl('purchase/bills/export/current-view'),
        'icon' => '&#128065;',
        'label' => 'Export Current View',
    ];
} elseif ($isVendorCreditContext) {
    $importMenuItems[] = [
        'url' => site_url('purchase/vendor-credits/import'),
        'icon' => '&#8681;',
        'label' => 'Import Vendor Credits',
    ];
    $exportMenuItems[] = [
        'url' => $buildListToolUrl('purchase/vendor-credits/export'),
        'icon' => '&#8679;',
        'label' => 'Export Vendor Credits',
    ];
    $exportMenuItems[] = [
        'url' => $buildListToolUrl('purchase/vendor-credits/export/current-view'),
        'icon' => '&#128065;',
        'label' => 'Export Current View',
    ];
} elseif ($isCreditNoteContext) {
    $importMenuItems[] = [
        'url' => site_url('sales/credit-notes/import'),
        'icon' => '&#8681;',
        'label' => 'Import Credit Notes',
    ];
    $exportMenuItems[] = [
        'url' => $buildListToolUrl('sales/credit-notes/export'),
        'icon' => '&#8679;',
        'label' => 'Export Credit Notes',
    ];
    $exportMenuItems[] = [
        'url' => $buildListToolUrl('sales/credit-notes/export/current-view'),
        'icon' => '&#128065;',
        'label' => 'Export Current View',
    ];
} elseif ($isDebitNoteContext) {
    $importMenuItems[] = [
        'url' => site_url('sales/debit-notes/import'),
        'icon' => '&#8681;',
        'label' => 'Import Debit Notes',
    ];
    $exportMenuItems[] = [
        'url' => $buildListToolUrl('sales/debit-notes/export'),
        'icon' => '&#8679;',
        'label' => 'Export Debit Notes',
    ];
    $exportMenuItems[] = [
        'url' => $buildListToolUrl('sales/debit-notes/export/current-view'),
        'icon' => '&#128065;',
        'label' => 'Export Current View',
    ];
} else {
    $importMenuItems[] = [
        'url' => site_url('sales/invoices/import'),
        'icon' => '&#8681;',
        'label' => 'Import Invoices',
    ];
    $importMenuItems[] = [
        'url' => site_url('sales/invoices/recurring/import'),
        'icon' => '&#8635;',
        'label' => 'Import Recurring Invoices',
    ];
    $importMenuItems[] = [
        'url' => site_url('sales/debit-notes/import'),
        'icon' => '&#8799;',
        'label' => 'Import Debit Notes',
    ];

    $exportMenuItems[] = [
        'url' => $buildListToolUrl('sales/invoices/export'),
        'icon' => '&#8679;',
        'label' => 'Export Invoices',
    ];
    $exportMenuItems[] = [
        'url' => $buildListToolUrl('sales/invoices/export/current-view'),
        'icon' => '&#128065;',
        'label' => 'Export Current View',
    ];
    $exportMenuItems[] = [
        'url' => $buildListToolUrl('sales/invoices/recurring/export'),
        'icon' => '&#8635;',
        'label' => 'Export Recurring Invoices',
    ];
    $exportMenuItems[] = [
        'url' => $buildListToolUrl('sales/invoices/export/e-way-bill'),
        'icon' => '&#8799;',
        'label' => 'Export e-Way Bill',
    ];
}

$computeStatus = static function (array $invoice) use ($isRecurringContext): array {
    $today = date('Y-m-d');
    $status = strtolower((string) ($invoice['status'] ?? ($isRecurringContext ? 'active' : 'draft')));
    $dueDate = (string) ($invoice['due_date'] ?? ($invoice['next_invoice_date'] ?? ''));

    if ($isRecurringContext) {
        if ($status === 'paused') {
            return ['label' => 'STOPPED', 'class' => 'is-draft'];
        }
        if ($status === 'completed') {
            return ['label' => 'EXPIRED', 'class' => 'is-draft'];
        }
        if ($status === 'cancelled') {
            return ['label' => 'CANCELLED', 'class' => 'is-overdue'];
        }
        if ($dueDate !== '' && $dueDate < $today) {
            $days = (int) floor((strtotime($today) - strtotime($dueDate)) / 86400);
            return ['label' => 'OVERDUE BY ' . max(1, $days) . ' DAYS', 'class' => 'is-overdue'];
        }
        if ($dueDate !== '' && $dueDate === $today) {
            return ['label' => 'DUE TODAY', 'class' => 'is-today'];
        }
        if ($dueDate !== '') {
            $days = (int) ceil((strtotime($dueDate) - strtotime($today)) / 86400);
            return ['label' => 'NEXT IN ' . max(1, $days) . ' DAYS', 'class' => 'is-open'];
        }
        return ['label' => 'ACTIVE', 'class' => 'is-paid'];
    }

    if ($status === 'paid') {
        return ['label' => 'PAID', 'class' => 'is-paid'];
    }
    if ($status === 'void') {
        return ['label' => 'VOID', 'class' => 'is-draft'];
    }
    if ($status === 'locked') {
        return ['label' => 'LOCKED', 'class' => 'is-draft'];
    }
    if ($status === 'pending_approval') {
        return ['label' => 'PENDING APPROVAL', 'class' => 'is-today'];
    }
    if ($status === 'approved') {
        return ['label' => 'APPROVED', 'class' => 'is-paid'];
    }
    if ($status === 'customer_viewed') {
        return ['label' => 'CUSTOMER VIEWED', 'class' => 'is-open'];
    }
    if ($status === 'partially_paid') {
        return ['label' => 'PARTIALLY PAID', 'class' => 'is-today'];
    }
    if ($status === 'unpaid') {
        return ['label' => 'UNPAID', 'class' => 'is-open'];
    }
    if ($status === 'payment_initiated') {
        return ['label' => 'PAYMENT INITIATED', 'class' => 'is-open'];
    }
    if ($status === 'write_off') {
        return ['label' => 'WRITTEN OFF', 'class' => 'is-draft'];
    }
    if ($status === 'draft') {
        return ['label' => 'DRAFT', 'class' => 'is-draft'];
    }
    if ($dueDate !== '' && $dueDate < $today) {
        $days = (int) floor((strtotime($today) - strtotime($dueDate)) / 86400);
        return ['label' => 'OVERDUE BY ' . max(1, $days) . ' DAYS', 'class' => 'is-overdue'];
    }
    if ($dueDate !== '' && $dueDate === $today) {
        return ['label' => 'DUE TODAY', 'class' => 'is-today'];
    }
    if ($dueDate !== '') {
        $days = (int) ceil((strtotime($dueDate) - strtotime($today)) / 86400);
        return ['label' => 'DUE IN ' . max(1, $days) . ' DAYS', 'class' => 'is-open'];
    }
    return ['label' => 'OPEN', 'class' => 'is-open'];
};

$selectedItems = is_array($selectedInvoice['items'] ?? null) ? $selectedInvoice['items'] : [];
$summaryOutstanding = (float) ($summary['total_outstanding'] ?? 0);
$summaryDueToday = (float) ($summary['due_today'] ?? 0);
$summaryDueWithin30 = (float) ($summary['due_within_30'] ?? 0);
$summaryOverdue = (float) ($summary['overdue'] ?? 0);
$summaryAvgDays = (int) ($summary['avg_days_paid'] ?? 0);
$summaryOutstandingLabel = $isRecurringContext
    ? 'Total Active Recurring Amount'
    : ($isPurchaseContext ? 'Total Outstanding Payables' : 'Total Outstanding Receivables');
if ($isRecurringContext) {
    $recurringDocLabel = $docType === 'recurring_bill' ? 'Bills' : 'Invoices';
    $summaryDueTodayLabel = 'Next ' . $recurringDocLabel . ' Today';
    $summaryDueWithinLabel = 'Next ' . $recurringDocLabel . ' Within 30 Days';
    $summaryOverdueLabel = $docType === 'recurring_bill' ? 'Overdue Recurring Bills' : 'Overdue Recurring Profiles';
} else {
    $summaryDueTodayLabel = 'Due Today';
    $summaryDueWithinLabel = 'Due Within 30 Days';
    $summaryOverdueLabel = 'Overdue ' . (string) ($docConfig['singular'] ?? 'Invoice');
}
$summaryAvgLabel = $isRecurringContext ? 'Average Auto-Run Delay' : 'Average No. of Days for Getting Paid';
?>

<div class="inv-zoho-page">
  <div class="inv-summary-strip">
    <div class="inv-summary-title">Payment Summary</div>
    <div class="inv-summary-grid">
      <div class="inv-summary-card">
        <span><?= esc($summaryOutstandingLabel) ?></span>
        <strong>Rs.<?= number_format($summaryOutstanding, 2) ?></strong>
      </div>
      <div class="inv-summary-card">
        <span><?= esc($summaryDueTodayLabel) ?></span>
        <strong>Rs.<?= number_format($summaryDueToday, 2) ?></strong>
      </div>
      <div class="inv-summary-card">
        <span><?= esc($summaryDueWithinLabel) ?></span>
        <strong>Rs.<?= number_format($summaryDueWithin30, 2) ?></strong>
      </div>
      <div class="inv-summary-card">
        <span><?= esc($summaryOverdueLabel) ?></span>
        <strong>Rs.<?= number_format($summaryOverdue, 2) ?></strong>
      </div>
      <div class="inv-summary-card">
        <span><?= esc($summaryAvgLabel) ?></span>
        <strong><?= number_format($summaryAvgDays) ?> Days</strong>
      </div>
    </div>
  </div>

  <div class="inv-zoho-shell <?= $selectedInvoice ? 'has-selection' : 'no-selection' ?>">
    <aside class="inv-zoho-left">
      <div class="inv-left-head">
        <div class="inv-left-title-wrap">
          <button type="button" id="inv_left_title_btn" class="inv-left-title-btn" aria-haspopup="true" aria-expanded="false">
            <span><?= esc($currentStatusTitle) ?></span>
            <span class="inv-left-caret">&#9662;</span>
          </button>
          <div id="inv_left_title_menu" class="inv-left-title-menu hidden">
            <?php if ($isPurchaseContext): ?>
              <?php if (! $isRecurringContext && ! $isBillContext): ?>
                <a href="<?= esc($billListUrl, 'attr') ?>" class="inv-left-title-item">All Bills</a>
              <?php endif; ?>
              <?php foreach ($statusFilterLabels as $statusKey => $statusLabel): ?>
                <a href="<?= $buildStatusUrl((string) $statusKey) ?>" class="inv-left-title-item <?= $currentStatusFilter === (string) $statusKey ? 'active' : '' ?>">
                  <?= esc((string) $statusLabel) ?>
                </a>
              <?php endforeach; ?>
              <div class="inv-left-menu-divider"></div>
              <?php if (! $isRecurringContext): ?>
                <a href="<?= esc($recurringBillListUrl, 'attr') ?>" class="inv-left-title-item">Recurring Bills</a>
              <?php endif; ?>
              <?php if (! $isVendorCreditContext): ?>
                <a href="<?= esc($vendorCreditsListUrl, 'attr') ?>" class="inv-left-title-item">Vendor Credits</a>
              <?php endif; ?>
              <?php if ($isRecurringContext): ?>
                <div class="inv-left-menu-divider"></div>
                <a href="<?= esc($billListUrl, 'attr') ?>" class="inv-left-title-item">All Bills</a>
              <?php endif; ?>
            <?php else: ?>
              <?php if (! $isRecurringContext && $docType !== 'invoice'): ?>
                <a href="<?= esc($invoiceListUrl, 'attr') ?>" class="inv-left-title-item">All Invoices</a>
              <?php endif; ?>
              <?php foreach ($statusFilterLabels as $statusKey => $statusLabel): ?>
                <a href="<?= $buildStatusUrl((string) $statusKey) ?>" class="inv-left-title-item <?= $currentStatusFilter === (string) $statusKey ? 'active' : '' ?>">
                  <?= esc((string) $statusLabel) ?>
                </a>
              <?php endforeach; ?>
              <?php if (! $isRecurringContext && $docType !== 'debit_note'): ?>
                <div class="inv-left-menu-divider"></div>
                <a href="<?= esc($debitNotesListUrl, 'attr') ?>" class="inv-left-title-item">Debit Notes</a>
              <?php endif; ?>
              <?php if (! $isRecurringContext): ?>
                <a href="<?= esc($recurringListUrl, 'attr') ?>" class="inv-left-title-item">Recurring Invoices</a>
              <?php endif; ?>
              <?php if ($isRecurringContext): ?>
                <div class="inv-left-menu-divider"></div>
                <a href="<?= esc($invoiceListUrl, 'attr') ?>" class="inv-left-title-item">All Invoices</a>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>

        <div class="inv-left-actions">
          <?php if ($isBillContext && ! $isRecurringContext): ?>
            <a href="<?= esc(site_url('purchase/bills/import'), 'attr') ?>" class="inv-btn-upload">
              <span>Upload Bill</span>
              <span class="inv-new-caret" aria-hidden="true">&#9662;</span>
            </a>
          <?php endif; ?>
          <div class="inv-new-wrap">
            <?php if ($showNewDropdown): ?>
              <button type="button" id="inv_new_btn" class="inv-btn-new-split" aria-haspopup="true" aria-expanded="false">
                <span>+ New</span>
                <span class="inv-new-caret" aria-hidden="true">&#9662;</span>
              </button>
              <div id="inv_new_menu" class="inv-new-menu hidden">
                <?php foreach ($newMenuItems as $item): ?>
                  <a href="<?= esc((string) ($item['url'] ?? '#'), 'attr') ?>" class="inv-new-menu-item">
                    <?= esc((string) ($item['label'] ?? 'New')) ?>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <a href="<?= esc($newPrimaryUrl, 'attr') ?>" class="inv-btn-new-split inv-btn-new-single">+ New</a>
            <?php endif; ?>
          </div>
          <div class="inv-left-menu-wrap">
            <button type="button" id="inv_left_menu_btn" class="inv-left-icon-btn" aria-label="<?= esc((string) ($docConfig['singular'] ?? 'Invoice')) ?> options">
              <span class="inv-kebab-dots" aria-hidden="true"><span></span><span></span><span></span></span>
            </button>
            <div id="inv_left_menu" class="inv-left-menu hidden">
              <div class="inv-left-menu-scroll">
                <div class="inv-left-menu-row">
                  <button type="button" class="inv-left-menu-item inv-left-menu-trigger" data-submenu-target="sort">
                    <span class="inv-left-menu-label"><span class="inv-glyph" aria-hidden="true">&#8597;</span><span>Sort by</span></span>
                    <span class="inv-submenu-caret" aria-hidden="true">&#8250;</span>
                  </button>
                  <div class="inv-left-submenu" data-submenu="sort">
                  <?php foreach ($sortOptions as $sortKey => $sortLabel): ?>
                    <?php $isActiveSort = $currentSortBy === $sortKey; ?>
                    <a href="<?= esc($buildSortUrl($sortKey), 'attr') ?>" class="inv-left-submenu-item <?= $isActiveSort ? 'active' : '' ?>">
                      <span><?= esc($sortLabel) ?></span>
                      <?php if ($isActiveSort): ?>
                        <span class="inv-glyph" aria-hidden="true"><?= $currentSortDir === 'asc' ? '&#8593;' : '&#8595;' ?></span>
                      <?php endif; ?>
                    </a>
                  <?php endforeach; ?>
                </div>
                </div>

                <div class="inv-left-menu-row">
                  <button type="button" class="inv-left-menu-item inv-left-menu-trigger" data-submenu-target="import">
                    <span class="inv-left-menu-label"><span class="inv-glyph" aria-hidden="true">&#8681;</span><span>Import</span></span>
                    <span class="inv-submenu-caret" aria-hidden="true">&#8250;</span>
                  </button>
                  <div class="inv-left-submenu" data-submenu="import">
                  <?php foreach ($importMenuItems as $item): ?>
                    <a href="<?= esc((string) $item['url'], 'attr') ?>" class="inv-left-submenu-item">
                      <span class="inv-submenu-label"><span class="inv-glyph" aria-hidden="true"><?= $item['icon'] ?></span><span><?= esc((string) $item['label']) ?></span></span>
                    </a>
                  <?php endforeach; ?>
                </div>
                </div>

                <div class="inv-left-menu-row">
                  <button type="button" class="inv-left-menu-item inv-left-menu-trigger" data-submenu-target="export">
                    <span class="inv-left-menu-label"><span class="inv-glyph" aria-hidden="true">&#8679;</span><span>Export</span></span>
                    <span class="inv-submenu-caret" aria-hidden="true">&#8250;</span>
                  </button>
                  <div class="inv-left-submenu" data-submenu="export">
                  <?php foreach ($exportMenuItems as $item): ?>
                    <a href="<?= esc((string) $item['url'], 'attr') ?>" class="inv-left-submenu-item">
                      <span class="inv-submenu-label"><span class="inv-glyph" aria-hidden="true"><?= $item['icon'] ?></span><span><?= esc((string) $item['label']) ?></span></span>
                    </a>
                  <?php endforeach; ?>
                </div>
                </div>

                <div class="inv-left-menu-divider"></div>
                <a href="<?= site_url('sales/invoices/preferences') ?>" class="inv-left-menu-item">
                  <span class="inv-left-menu-label"><span class="inv-glyph" aria-hidden="true">&#9881;</span><span>Preferences</span></span>
                </a>
                <?php if (! $isPurchaseContext): ?>
                  <a href="<?= site_url('sales/invoices/preferences#invoice_custom_fields_section') ?>" class="inv-left-menu-item">
                    <span class="inv-left-menu-label"><span class="inv-glyph" aria-hidden="true">&#9638;</span><span>Manage Custom Fields</span></span>
                  </a>
                  <a href="<?= site_url('sales/invoices/preferences#invoice_payments_section') ?>" class="inv-left-menu-item">
                    <span class="inv-left-menu-label"><span class="inv-glyph" aria-hidden="true">&#128179;</span><span>Online Payments</span></span>
                  </a>
                <?php endif; ?>
                <div class="inv-left-menu-divider"></div>
                <a href="<?= esc($buildSelfUrl(), 'attr') ?>" class="inv-left-menu-item">
                  <span class="inv-left-menu-label"><span class="inv-glyph" aria-hidden="true">&#8635;</span><span>Refresh List</span></span>
                </a>
                <button type="button" class="inv-left-menu-item js-reset-columns">
                  <span class="inv-left-menu-label"><span class="inv-glyph" aria-hidden="true">&#8634;</span><span>Reset Column Width</span></span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <form method="get" action="<?= esc($listBaseUrl, 'attr') ?>" class="inv-left-filters">
        <input type="text" name="search" placeholder="Search" value="<?= esc((string) ($filters['search'] ?? '')) ?>">
        <select name="status">
          <?php foreach ($statusFilterLabels as $statusKey => $statusLabel): ?>
            <option value="<?= esc((string) $statusKey, 'attr') ?>" <?= (string) ($filters['status'] ?? '') === (string) $statusKey ? 'selected' : '' ?>>
              <?= esc((string) $statusLabel) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button type="submit">Go</button>
      </form>

      <div class="inv-left-list">
        <?php if ($isRecurringContext): ?>
          <form method="post" action="<?= esc($recurringBulkUrl, 'attr') ?>" class="inv-bulk-bar hidden" id="inv_bulk_bar">
            <?= csrf_field() ?>
            <input type="hidden" name="template_ids" id="inv_bulk_ids" value="">
            <select class="inv-bulk-select" name="bulk_action" id="inv_bulk_action_select">
              <option value="bulk_update">Bulk Update</option>
              <option value="resume">Resume</option>
              <option value="stop">Stop</option>
              <option value="delete">Delete</option>
            </select>
            <button type="submit" class="inv-bulk-btn">Apply</button>
            <span class="inv-bulk-count" id="inv_bulk_count">0 Selected</span>
            <button type="button" class="inv-bulk-clear" id="inv_bulk_clear_btn">Esc &#10005;</button>
          </form>
        <?php elseif ($docType === 'invoice'): ?>
          <form method="post" action="<?= esc(site_url('sales/invoices/bulk'), 'attr') ?>" class="inv-bulk-bar hidden" id="inv_bulk_bar">
            <?= csrf_field() ?>
            <input type="hidden" name="invoice_ids" id="inv_bulk_ids" value="">
            <select class="inv-bulk-select" name="bulk_action" id="inv_bulk_action_select">
              <option value="submit_for_approval">Submit for Approval</option>
              <option value="approve">Approve</option>
              <option value="mark_sent">Mark as Sent</option>
              <option value="delete">Delete Selected</option>
            </select>
            <button type="submit" class="inv-bulk-btn">Apply</button>
            <span class="inv-bulk-count" id="inv_bulk_count">0 Selected</span>
            <button type="button" class="inv-bulk-clear" id="inv_bulk_clear_btn">Esc &#10005;</button>
          </form>
        <?php endif; ?>

        <?php
          $leftTableColCount = 1;
          if ($isRecurringContext) {
              $leftTableColCount += 8;
          } elseif ($isBillContext) {
              $leftTableColCount += 7;
          } else {
              $leftTableColCount += 9;
          }
        ?>

        <table class="inv-left-table <?= $isRecurringContext ? 'is-recurring' : '' ?>">
          <thead>
            <tr>
                <th style="width: 36px;">
                  <input type="checkbox" id="inv_select_all" class="inv-row-checkbox">
                </th>
                <?php if ($isRecurringContext): ?>
                  <th style="width: 190px;"><?= esc($partyLabel) ?> Name</th>
                  <th style="width: 106px;">Branch</th>
                  <th style="width: 210px;">Profile Name</th>
                  <th style="width: 96px;">Frequency</th>
                  <th style="width: 102px;"><?= $docType === 'recurring_bill' ? 'Last Bill Date' : 'Last Invoice Date' ?></th>
                  <th style="width: 102px;"><?= $docType === 'recurring_bill' ? 'Next Bill Date' : 'Next Invoice Date' ?></th>
                  <th style="width: 98px;">Status</th>
                  <th style="width: 118px;" class="text-end">Amount</th>
                <?php else: ?>
                  <?php if ($isBillContext): ?>
                    <th style="width: 92px;">Date</th>
                    <th style="width: 122px;"><?= esc((string) ($docConfig['number_label'] ?? 'Bill#')) ?></th>
                    <th style="width: 190px;"><?= esc($partyLabel) ?> Name</th>
                    <th style="width: 118px;">Status</th>
                    <th style="width: 92px;"><?= esc((string) ($docConfig['due_date_label'] ?? 'Due Date')) ?></th>
                    <th style="width: 118px;" class="text-end">Amount</th>
                    <th style="width: 104px;" class="text-end">Balance Due</th>
                  <?php else: ?>
                    <th style="width: 92px;">Date</th>
                    <th style="width: 122px;"><?= esc((string) ($docConfig['singular'] ?? 'Invoice')) ?>#</th>
                    <th style="width: 132px;">Order Number</th>
                    <th style="width: 190px;"><?= esc($partyLabel) ?> Name</th>
                    <th style="width: 118px;">Status</th>
                    <th style="width: 92px;"><?= esc((string) ($docConfig['due_date_label'] ?? 'Due Date')) ?></th>
                    <th style="width: 118px;" class="text-end">Amount</th>
                    <th style="width: 94px;" class="text-end">Balance</th>
                    <th style="width: 112px;">Branch</th>
                  <?php endif; ?>
                <?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php if ($invoices === []): ?>
              <tr>
                <td colspan="<?= (int) $leftTableColCount ?>" class="inv-left-empty">
                  No <?= esc(strtolower((string) ($docConfig['plural'] ?? 'invoices'))) ?> found.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($invoices as $inv): ?>
                <?php
                  $id = (int) ($inv['id'] ?? 0);
                  $isActive = $selectedInvoiceId === $id;
                  $statusComputed = $computeStatus($inv);
                  $statusText = strtoupper((string) ($statusComputed['label'] ?? 'OPEN'));
                  $statusClass = (string) ($statusComputed['class'] ?? 'is-open');
                  $amountText = number_format((float) ($inv['total_amount'] ?? 0), 2);
                  $balanceText = number_format((float) ($inv['balance_due'] ?? 0), 2);
                  $dateText = !empty($inv['invoice_date']) ? date('d M y', strtotime((string) $inv['invoice_date'])) : '-';
                  $dueDateText = !empty($inv['due_date']) ? date('d M y', strtotime((string) $inv['due_date'])) : '-';
                  $lastInvoiceText = !empty($inv['last_invoice_date']) ? date('d M y', strtotime((string) $inv['last_invoice_date'])) : '-';
                  $nextInvoiceText = !empty($inv['next_invoice_date']) ? date('d M y', strtotime((string) $inv['next_invoice_date'])) : '-';
                  $rowType = strtolower(trim((string) ($inv['transaction_type'] ?? 'invoice')));
                  if (! in_array($rowType, ['invoice', 'credit_note', 'debit_note', 'bill', 'vendor_credit'], true)) {
                      $rowType = 'invoice';
                  }
                ?>
                <tr class="inv-left-table-row <?= $isActive ? 'active' : '' ?>" data-url="<?= esc($buildDetailUrl($id, $rowType), 'attr') ?>" data-id="<?= $id ?>">
                  <td>
                    <input type="checkbox" class="inv-row-checkbox inv-row-select" value="<?= $id ?>" aria-label="Select <?= esc(strtolower((string) ($docConfig['singular'] ?? 'invoice'))) ?> <?= esc((string) ($inv['invoice_number'] ?? $id)) ?>">
                  </td>
                  <?php if ($isRecurringContext): ?>
                    <td class="inv-left-customer"><?= esc((string) ($inv['customer_name'] ?? '-')) ?></td>
                    <td><?= esc((string) ($inv['branch'] ?? '-')) ?></td>
                    <td>
                      <a href="<?= site_url($routeBase . '/' . $id) ?>" class="inv-left-code" onclick="event.stopPropagation();">
                        <?= esc((string) ($inv['profile_name'] ?? $inv['invoice_number'] ?? '-')) ?>
                      </a>
                    </td>
                    <td><?= esc((string) ($inv['frequency'] ?? '-')) ?></td>
                    <td><?= esc($lastInvoiceText) ?></td>
                    <td><?= esc($nextInvoiceText) ?></td>
                    <td><span class="inv-list-status <?= esc($statusClass) ?>"><?= esc($statusText) ?></span></td>
                    <td class="text-end">Rs.<?= esc($amountText) ?></td>
                  <?php else: ?>
                    <?php if ($isBillContext): ?>
                      <td><?= esc($dateText) ?></td>
                      <td>
                        <a href="<?= esc($buildDetailUrl($id, $rowType), 'attr') ?>" class="inv-left-code" onclick="event.stopPropagation();">
                          <?= esc((string) ($inv['invoice_number'] ?? '-')) ?>
                        </a>
                      </td>
                      <td class="inv-left-customer"><?= esc((string) ($inv['customer_name'] ?? '-')) ?></td>
                      <td><span class="inv-list-status <?= esc($statusClass) ?>"><?= esc($statusText) ?></span></td>
                      <td><?= esc($dueDateText) ?></td>
                      <td class="text-end">Rs.<?= esc($amountText) ?></td>
                      <td class="text-end">Rs.<?= esc($balanceText) ?></td>
                    <?php else: ?>
                      <td><?= esc($dateText) ?></td>
                      <td>
                        <a href="<?= esc($buildDetailUrl($id, $rowType), 'attr') ?>" class="inv-left-code" onclick="event.stopPropagation();">
                          <?= esc((string) ($inv['invoice_number'] ?? '-')) ?>
                        </a>
                      </td>
                      <td><?= esc((string) ($inv['order_number'] ?? '-')) ?></td>
                      <td class="inv-left-customer"><?= esc((string) ($inv['customer_name'] ?? '-')) ?></td>
                      <td><span class="inv-list-status <?= esc($statusClass) ?>"><?= esc($statusText) ?></span></td>
                      <td><?= esc($dueDateText) ?></td>
                      <td class="text-end">Rs.<?= esc($amountText) ?></td>
                      <td class="text-end">Rs.<?= esc($balanceText) ?></td>
                      <td><?= esc((string) ($inv['branch'] ?? '-')) ?></td>
                    <?php endif; ?>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </aside>

    <section class="inv-zoho-right">
      <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success py-2 px-3 mb-2"><?= esc((string) session()->getFlashdata('success')) ?></div>
      <?php endif; ?>
      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2 px-3 mb-2"><?= esc((string) session()->getFlashdata('error')) ?></div>
      <?php endif; ?>

      <?php if ($selectedInvoice): ?>
        <?php
          $invoiceId = (int) ($selectedInvoice['id'] ?? 0);
          $status = strtolower((string) ($selectedInvoice['status'] ?? ($isRecurringContext ? 'active' : 'draft')));
          $canEdit = ! $isRecurringContext && $status !== 'paid' && $status !== 'void';
          $isInvoiceContext = ! $isRecurringContext && $docType === 'invoice';
          $pdfUrl = site_url($routeBase . '/' . $invoiceId . '/pdf');
          $editUrl = $isRecurringContext ? '' : site_url($routeBase . '/' . $invoiceId . '/edit');
          $deleteUrl = $isRecurringContext
              ? site_url('sales/invoices/recurring/' . $invoiceId . '/delete')
              : site_url($routeBase . '/' . $invoiceId . '/delete');
          $makeRecurringUrl = $isBillContext
              ? site_url('purchase/bills/recurring/new?from_invoice_id=' . $invoiceId)
              : site_url('sales/invoices/recurring/new?from_invoice_id=' . $invoiceId);
          $templateReturnUrl = $buildSelfUrl(['selected_id' => $invoiceId]);
          $currentRowUrl = site_url($routeBase . '/' . $invoiceId) . (empty($queryParams) ? '' : ('?' . http_build_query($queryParams)));
          $submitApprovalUrl = site_url('sales/invoices/' . $invoiceId . '/submit-approval');
          $approveUrl = site_url('sales/invoices/' . $invoiceId . '/approve');
          $markSentUrl = site_url('sales/invoices/' . $invoiceId . '/mark-sent');
          $recordPaymentUrl = site_url('sales/invoices/' . $invoiceId . '/record-payment');
          $recordPaymentBillUrl = site_url('purchase/payments/new?vendor_id=' . (int) ($selectedInvoice['customer_id'] ?? 0) . '&bill_id=' . $invoiceId . '&return_url=' . urlencode($currentRowUrl));
          $writeOffUrl = site_url('sales/invoices/' . $invoiceId . '/write-off');
          $cancelWriteOffUrl = site_url('sales/invoices/' . $invoiceId . '/cancel-write-off');
          $approvalRequiredForInvoice = $isInvoiceContext && $approvalRequired;
          $canSubmitApproval = $isInvoiceContext && $status === 'draft' && $approvalRequiredForInvoice;
          $canApprove = $isInvoiceContext && $status === 'pending_approval' && $canCurrentActorApproveSelected;
          $canMarkSent = $isInvoiceContext && (
              $approvalRequiredForInvoice
                  ? in_array($status, ['approved', 'sent'], true)
                  : in_array($status, ['approved', 'draft', 'pending_approval', 'sent'], true)
          );
          $recordPaymentStatuses = ['sent', 'overdue', 'unpaid', 'partially_paid', 'payment_initiated', 'customer_viewed'];
          if (! $approvalRequiredForInvoice) {
              $recordPaymentStatuses[] = 'approved';
          }
          $canRecordPayment = $isInvoiceContext && in_array($status, $recordPaymentStatuses, true);
          $billRecordPaymentStatuses = ['open', 'overdue', 'unpaid', 'partially_paid', 'payment_initiated', 'approved', 'sent'];
          $canRecordPaymentBill = $isBillContext && in_array($status, $billRecordPaymentStatuses, true);
          $canWriteOff = $isInvoiceContext
              && (float) ($selectedInvoice['balance_due'] ?? 0) > 0
              && ! in_array($status, ['paid', 'void', 'write_off', 'draft', 'pending_approval', 'approved'], true);
          $canCancelWriteOff = $isInvoiceContext && $status === 'write_off';
          $submittedByName = trim((string) ($selectedInvoice['submitted_by_name'] ?? ''));
          $approvedByName = trim((string) ($selectedInvoice['approved_by_name'] ?? ''));
          $approvalLevelText = '';
          if ($isInvoiceContext && $status === 'pending_approval') {
              $currentLevel = max(1, (int) ($selectedInvoice['approval_current_level'] ?? 1));
              $totalLevels = max($currentLevel, (int) ($selectedInvoice['approval_total_levels'] ?? $currentLevel));
              $approvalLevelText = 'Level ' . $currentLevel . ' of ' . $totalLevels;
          }
        ?>
        <div class="inv-right-head">
          <div>
            <div class="inv-branch-line">Branch: <?= esc((string) ($selectedInvoice['branch'] ?? 'Head Office')) ?></div>
            <h4 class="inv-doc-no"><?= esc((string) ($selectedInvoice['invoice_number'] ?? '000000')) ?></h4>
          </div>
          <div class="inv-right-actions">
            <?php if ($canEdit): ?>
              <a href="<?= $editUrl ?>" class="inv-action-link"><i class="fas fa-pen"></i><span>Edit</span></a>
            <?php endif; ?>
            <?php if ($canSubmitApproval): ?>
              <form method="post" action="<?= esc($submitApprovalUrl, 'attr') ?>" class="inv-inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="return_url" value="<?= esc($currentRowUrl, 'attr') ?>">
                <button type="submit" class="inv-action-link"><i class="fas fa-check-circle"></i><span>Submit for Approval</span></button>
              </form>
            <?php endif; ?>
            <?php if ($canApprove): ?>
              <form method="post" action="<?= esc($approveUrl, 'attr') ?>" class="inv-inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="return_url" value="<?= esc($currentRowUrl, 'attr') ?>">
                <input type="hidden" name="remarks" value="Approved from list view">
                <button type="submit" class="inv-action-link"><i class="fas fa-user-check"></i><span>Approve</span></button>
              </form>
            <?php endif; ?>
            <?php if ($canMarkSent): ?>
              <form method="post" action="<?= esc($markSentUrl, 'attr') ?>" class="inv-inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="return_url" value="<?= esc($currentRowUrl, 'attr') ?>">
                <button type="submit" class="inv-action-link"><i class="fas fa-paper-plane"></i><span>Mark As Sent</span></button>
              </form>
            <?php endif; ?>
            <?php if ($canRecordPayment): ?>
              <form method="post" action="<?= esc($recordPaymentUrl, 'attr') ?>" class="inv-inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="return_url" value="<?= esc($currentRowUrl, 'attr') ?>">
                <input type="hidden" name="payment_date" value="<?= esc(date('Y-m-d'), 'attr') ?>">
                <input type="hidden" name="amount" value="<?= esc(number_format((float) ($selectedInvoice['balance_due'] ?? 0), 2, '.', ''), 'attr') ?>">
                <input type="hidden" name="payment_mode" value="bank_transfer">
                <input type="hidden" name="reference_number" value="">
                <input type="hidden" name="notes" value="Recorded from list view">
                <button type="submit" class="inv-action-link"><i class="fas fa-rupee-sign"></i><span>Record Full Payment</span></button>
              </form>
            <?php elseif ($canRecordPaymentBill): ?>
              <a href="<?= esc($recordPaymentBillUrl, 'attr') ?>" class="inv-action-link">
                <i class="fas fa-rupee-sign"></i><span>Record Payment</span>
              </a>
            <?php endif; ?>
            <?php if (! $isRecurringContext): ?>
              <button type="button" class="inv-action-link js-soon" data-label="Mails / SMS"><i class="fas fa-envelope"></i><span>Mails / SMS</span></button>
              <button type="button" class="inv-action-link js-soon" data-label="Share"><i class="fas fa-share-alt"></i><span>Share</span></button>
              <button type="button" class="inv-action-link js-soon" data-label="Reminders"><i class="fas fa-bell"></i><span>Reminders</span></button>
            <?php endif; ?>
            <a href="<?= $pdfUrl ?>" class="inv-action-link"><i class="fas fa-file-pdf"></i><span>PDF / Print</span></a>
            <div class="inv-action-menu-wrap">
              <button type="button" id="inv_action_menu_btn" class="inv-action-kebab" aria-label="<?= esc((string) ($docConfig['singular'] ?? 'Invoice')) ?> actions">
                <span class="inv-kebab-dots" aria-hidden="true"><span></span><span></span><span></span></span>
              </button>
              <div id="inv_action_menu" class="inv-action-menu hidden">
                <?php if ($isBillContext): ?>
                  <a class="inv-action-menu-item" href="<?= site_url('purchase/vendor-credits/new?from_bill_id=' . $invoiceId) ?>"><i class="far fa-file-alt"></i><span>Create Vendor Credits</span></a>
                  <a class="inv-action-menu-item" href="<?= $makeRecurringUrl ?>"><i class="fas fa-sync-alt"></i><span>Make Recurring</span></a>
                  <a class="inv-action-menu-item" href="<?= site_url('purchase/bills/new?clone_id=' . $invoiceId) ?>"><i class="far fa-clone"></i><span>Clone</span></a>
                  <?php if ($canRecordPaymentBill): ?>
                    <a class="inv-action-menu-item" href="<?= esc($recordPaymentBillUrl, 'attr') ?>"><i class="fas fa-rupee-sign"></i><span>Record Payment</span></a>
                  <?php endif; ?>
                  <a class="inv-action-menu-item" href="<?= $currentRowUrl ?>#inv_journal_section"><i class="fas fa-book"></i><span>View Journal</span></a>
                  <div class="inv-action-menu-divider"></div>
                  <form method="POST" action="<?= $deleteUrl ?>" onsubmit="return confirm('Delete this <?= esc(strtolower((string) ($docConfig['singular'] ?? 'bill'))) ?>?')">
                    <?= csrf_field() ?>
                    <button type="submit" class="inv-action-menu-item text-danger"><i class="fas fa-trash-alt"></i><span>Delete</span></button>
                  </form>
                <?php elseif ($isVendorCreditContext): ?>
                  <form method="post" action="<?= esc(site_url('purchase/vendor-credits/' . $invoiceId . '/refund'), 'attr') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return_url" value="<?= esc($currentRowUrl, 'attr') ?>">
                    <button type="submit" class="inv-action-menu-item"><i class="fas fa-undo"></i><span>Refund</span></button>
                  </form>
                  <form method="post" action="<?= esc(site_url('purchase/vendor-credits/' . $invoiceId . '/void'), 'attr') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return_url" value="<?= esc($currentRowUrl, 'attr') ?>">
                    <button type="submit" class="inv-action-menu-item"><i class="fas fa-ban"></i><span>Void</span></button>
                  </form>
                  <a class="inv-action-menu-item" href="<?= site_url('purchase/vendor-credits/new?clone_id=' . $invoiceId) ?>"><i class="far fa-clone"></i><span>Clone</span></a>
                  <a class="inv-action-menu-item" href="<?= $currentRowUrl ?>#inv_journal_section"><i class="fas fa-book"></i><span>View Journal</span></a>
                  <div class="inv-action-menu-divider"></div>
                  <form method="POST" action="<?= $deleteUrl ?>" onsubmit="return confirm('Delete this <?= esc(strtolower((string) ($docConfig['singular'] ?? 'vendor credit'))) ?>?')">
                    <?= csrf_field() ?>
                    <button type="submit" class="inv-action-menu-item text-danger"><i class="fas fa-trash-alt"></i><span>Delete</span></button>
                  </form>
                <?php else: ?>
                  <?php if (! empty($docConfig['allow_make_recurring'])): ?>
                  <a class="inv-action-menu-item" href="<?= $makeRecurringUrl ?>"><i class="fas fa-sync-alt"></i><span>Make Recurring</span></a>
                  <?php endif; ?>
                <?php if ($isRecurringContext): ?>
                  <?php $createLabel = $docType === 'recurring_bill' ? 'Create Bill' : 'Create Invoice'; ?>
                    <button type="button" class="inv-action-menu-item js-soon" data-label="<?= esc($createLabel, 'attr') ?>"><i class="fas fa-file-invoice"></i><span><?= esc($createLabel) ?></span></button>
                  <?php else: ?>
                    <button type="button" class="inv-action-menu-item js-soon" data-label="Create Credit Note"><i class="far fa-file-alt"></i><span>Create Credit Note</span></button>
                    <button type="button" class="inv-action-menu-item js-soon" data-label="Create Debit Note"><i class="far fa-file-alt"></i><span>Create Debit Note</span></button>
                    <button type="button" class="inv-action-menu-item js-soon" data-label="Add e-Way Bill Details"><i class="fas fa-receipt"></i><span>Add e-Way Bill Details</span></button>
                    <button type="button" class="inv-action-menu-item js-soon" data-label="Clone"><i class="far fa-clone"></i><span>Clone</span></button>
                    <button type="button" class="inv-action-menu-item js-soon" data-label="Void"><i class="fas fa-ban"></i><span>Void</span></button>
                    <button type="button" class="inv-action-menu-item js-soon" data-label="View Journal"><i class="fas fa-book"></i><span>View Journal</span></button>
                  <?php endif; ?>
                <?php endif; ?>
                <?php if (! $isBillContext && ! $isVendorCreditContext): ?>
                  <?php if ($canWriteOff): ?>
                    <form method="post" action="<?= esc($writeOffUrl, 'attr') ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="return_url" value="<?= esc($currentRowUrl, 'attr') ?>">
                      <input type="hidden" name="write_off_reason" value="Written off from list view">
                      <button type="submit" class="inv-action-menu-item">
                        <i class="fas fa-file-invoice-dollar"></i><span>Write Off</span>
                      </button>
                    </form>
                  <?php endif; ?>
                  <?php if ($canCancelWriteOff): ?>
                    <form method="post" action="<?= esc($cancelWriteOffUrl, 'attr') ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="return_url" value="<?= esc($currentRowUrl, 'attr') ?>">
                      <button type="submit" class="inv-action-menu-item">
                        <i class="fas fa-undo"></i><span>Cancel Write Off</span>
                      </button>
                    </form>
                  <?php endif; ?>
                  <div class="inv-action-menu-divider"></div>
                  <form method="POST" action="<?= $deleteUrl ?>" onsubmit="return confirm('Delete this <?= esc(strtolower((string) ($docConfig['singular'] ?? 'invoice'))) ?>?')">
                    <?= csrf_field() ?>
                    <button type="submit" class="inv-action-menu-item text-danger"><i class="fas fa-trash-alt"></i><span>Delete</span></button>
                  </form>
                  <button type="button" class="inv-action-menu-item js-soon" data-label="Page Tips"><i class="far fa-lightbulb"></i><span>Page Tips</span></button>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <?php if ($isInvoiceContext && ($submittedByName !== '' || $approvedByName !== '' || $approvalLevelText !== '')): ?>
          <div class="inv-approval-meta">
            <?php if ($submittedByName !== ''): ?>
              <span><strong>Submitted by:</strong> <?= esc($submittedByName) ?></span>
            <?php endif; ?>
            <?php if ($approvedByName !== ''): ?>
              <span><strong>Approved by:</strong> <?= esc($approvedByName) ?></span>
            <?php endif; ?>
            <?php if ($approvalLevelText !== ''): ?>
              <span><strong>Current:</strong> <?= esc($approvalLevelText) ?></span>
            <?php endif; ?>
            <a href="<?= esc($currentRowUrl, 'attr') ?>" class="inv-approval-meta-link">View Approval Details</a>
          </div>
        <?php endif; ?>

        <div class="inv-paper-wrap">
          <div class="inv-paper">
            <div class="inv-paper-tools">
              <div class="inv-preview-customize">
                <button type="button" id="inv_preview_customize_btn" class="inv-preview-customize-btn">
                  <i class="fas fa-cog"></i><span>Customize</span><span class="inv-new-caret">&#9662;</span>
                </button>
                <div id="inv_preview_customize_menu" class="inv-preview-customize-menu hidden">
                  <button type="button" id="inv_change_template_btn" class="inv-preview-customize-item"><span>Change Template</span></button>
                  <a href="<?= site_url('sales/invoices/template-settings') ?>" class="inv-preview-customize-item"><span>Edit Template</span></a>
                  <a href="<?= $pdfUrl ?>" class="inv-preview-customize-item"><span>Print Options</span></a>
                </div>
              </div>
            </div>

            <div id="inv_template_picker" class="inv-template-picker hidden">
              <div class="inv-template-picker-head">
                <strong>Choose Template</strong>
                <button type="button" id="inv_template_picker_close" class="inv-template-picker-close" aria-label="Close">&times;</button>
              </div>
              <input type="text" id="inv_template_search" class="inv-template-search" placeholder="Search Template">
              <form method="post" action="<?= site_url('sales/invoices/template-settings') ?>" class="inv-template-list">
                <?= csrf_field() ?>
                <input type="hidden" name="quick_template_switch" value="1">
                <input type="hidden" name="return_url" value="<?= esc($templateReturnUrl, 'attr') ?>">
                <?php foreach ($templateLabels as $templateKey => $templateLabel): ?>
                  <button
                    type="submit"
                    name="template_name"
                    value="<?= esc($templateKey, 'attr') ?>"
                    class="inv-template-card <?= $currentTemplateName === $templateKey ? 'active' : '' ?>"
                    data-template-label="<?= esc(strtolower($templateLabel . ' ' . $templateKey), 'attr') ?>"
                  >
                    <span class="inv-template-card-name"><?= esc($templateLabel) ?></span>
                    <span class="inv-template-card-key"><?= esc(ucfirst($templateKey)) ?></span>
                    <?php if ($currentTemplateName === $templateKey): ?><span class="inv-template-selected">Selected</span><?php endif; ?>
                  </button>
                <?php endforeach; ?>
              </form>
            </div>

            <div class="inv-paper-header">
              <div>
                <div class="inv-paper-brand">Zoho Books</div>
                <div class="inv-paper-customer"><?= esc((string) ($selectedInvoice['customer_name'] ?? '-')) ?></div>
                <div class="inv-paper-address"><?= $isPurchaseContext ? esc($partyLabel) : 'Bill To' ?></div>
              </div>
              <div class="inv-paper-meta">
                <div><span><?= esc((string) ($docConfig['singular'] ?? 'Invoice')) ?></span><strong># <?= esc((string) ($selectedInvoice['invoice_number'] ?? '-')) ?></strong></div>
                <div><span>Balance Due</span><strong>Rs.<?= number_format((float) ($selectedInvoice['balance_due'] ?? 0), 2) ?></strong></div>
                <div><span><?= esc((string) ($docConfig['date_label'] ?? 'Invoice Date')) ?></span><strong><?= !empty($selectedInvoice['invoice_date']) ? date('d M Y', strtotime((string) $selectedInvoice['invoice_date'])) : '-' ?></strong></div>
                <?php if (! empty($docConfig['show_terms_due'])): ?>
                <div><span>Terms</span><strong><?= esc((string) ($selectedInvoice['payment_terms'] ?? '-')) ?></strong></div>
                <div><span><?= esc((string) ($docConfig['due_date_label'] ?? 'Due Date')) ?></span><strong><?= !empty($selectedInvoice['due_date']) ? date('d M Y', strtotime((string) $selectedInvoice['due_date'])) : '-' ?></strong></div>
                <?php endif; ?>
              </div>
            </div>

            <table class="inv-paper-table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Item & Description</th>
                  <th class="text-end">Qty</th>
                  <th class="text-end">Rate</th>
                  <th class="text-end">Tax</th>
                  <th class="text-end">Amount</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($selectedItems === []): ?>
                  <tr><td colspan="6" class="text-center text-muted">No items</td></tr>
                <?php else: ?>
                  <?php foreach ($selectedItems as $idx => $item): ?>
                    <tr>
                      <td><?= $idx + 1 ?></td>
                      <td>
                        <div class="inv-item-name"><?= esc((string) ($item['item_name'] ?? 'Item')) ?></div>
                        <?php if (!empty($item['description'])): ?><div class="inv-item-desc"><?= esc((string) $item['description']) ?></div><?php endif; ?>
                      </td>
                      <td class="text-end"><?= number_format((float) ($item['quantity'] ?? 0), 2) ?></td>
                      <td class="text-end"><?= number_format((float) ($item['rate'] ?? 0), 2) ?></td>
                      <td class="text-end"><?= number_format((float) ($item['tax_percent'] ?? 0), 2) ?>%</td>
                      <td class="text-end"><?= number_format((float) ($item['amount'] ?? 0), 2) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>

            <div class="inv-paper-totals">
              <div><span>Sub Total</span><strong>Rs.<?= number_format((float) ($selectedInvoice['sub_total'] ?? 0), 2) ?></strong></div>
              <div><span>Discount</span><strong>- Rs.<?= number_format((float) ($selectedInvoice['discount_amount'] ?? 0), 2) ?></strong></div>
              <div><span>TDS / TCS</span><strong>- Rs.<?= number_format((float) ($selectedInvoice['tds_tcs_amount'] ?? 0), 2) ?></strong></div>
              <div><span>Adjustment</span><strong>Rs.<?= number_format((float) ($selectedInvoice['adjustment_amount'] ?? 0), 2) ?></strong></div>
              <div><span>Round Off</span><strong>Rs.<?= number_format((float) ($selectedInvoice['round_off_amount'] ?? 0), 2) ?></strong></div>
              <div class="grand"><span>Total</span><strong>Rs.<?= number_format((float) ($selectedInvoice['total_amount'] ?? 0), 2) ?></strong></div>
            </div>
          </div>
        </div>
      <?php else: ?>
        <div class="inv-right-empty">No <?= esc(strtolower((string) ($docConfig['singular'] ?? 'invoice'))) ?> selected.</div>
      <?php endif; ?>
    </section>
  </div>
</div>

<style>
.inv-zoho-page { padding: 12px; }

.inv-zoho-page { min-width: 0; }
.inv-summary-strip {
  border: 1px solid #dbe1ea;
  border-radius: 8px;
  background: #fff;
  margin-bottom: 10px;
  overflow: hidden;
}
.inv-summary-title {
  padding: 8px 12px;
  font-size: 11px;
  font-weight: 700;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: .3px;
  border-bottom: 1px solid #e5e7eb;
  background: #f9fafb;
}
.inv-summary-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); }
.inv-summary-card { padding: 12px 14px; border-right: 1px solid #eef2f7; }
.inv-summary-card:last-child { border-right: none; }
.inv-summary-card span { display: block; font-size: 11px; color: #6b7280; }
.inv-summary-card strong { display: block; margin-top: 5px; font-size: 20px; line-height: 1.1; color: #111827; font-weight: 700; }

.inv-zoho-shell { display: grid; grid-template-columns: minmax(520px, 860px) minmax(0, 1fr); min-height: calc(100vh - 235px); border: 1px solid #dbe1ea; border-radius: 8px; background: #fff; overflow: visible; width: 100%; max-width: 100%; min-width: 0; }
.inv-zoho-shell.no-selection { grid-template-columns: 1fr; }
.inv-zoho-shell.no-selection .inv-zoho-right { display: none; }
.inv-zoho-shell.no-selection .inv-zoho-left { border-right: none; }

.inv-zoho-left { border-right: 1px solid #e5e7eb; background: #f8fafc; display: flex; flex-direction: column; min-width: 0; }
.inv-left-head { display: flex; align-items: center; justify-content: space-between; padding: 10px 12px; border-bottom: 1px solid #e5e7eb; background: #fff; gap: 8px; }
.inv-left-title-wrap { position: relative; }
.inv-left-title-btn { display: inline-flex; align-items: center; gap: 6px; border: none; background: transparent; color: #111827; font-size: 14px; font-weight: 600; padding: 0; }
.inv-left-caret { color: #6b7280; font-size: 11px; line-height: 1; }
.inv-left-title-menu {
  position: absolute;
  top: calc(100% + 6px);
  left: 0;
  width: 170px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  background: #fff;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.16);
  z-index: 60;
  padding: 6px 0;
  max-height: min(360px, calc(100vh - 140px));
  overflow-y: auto;
  overscroll-behavior: contain;
}
.inv-left-title-menu.hidden { display: none; }
.inv-left-title-menu.open-up {
  top: auto;
  bottom: calc(100% + 6px);
}
.inv-left-title-item { display: block; text-decoration: none; color: #374151; font-size: 13px; padding: 7px 12px; }
.inv-left-title-item:hover, .inv-left-title-item.active { background: #eff6ff; color: #1d4ed8; }

.inv-left-actions { display: flex; align-items: center; gap: 8px; margin-left: auto; }
.inv-new-wrap { position: relative; }
.inv-btn-new-split {
  height: 26px;
  background: #16a34a;
  color: #fff;
  border: none;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 600;
  padding: 0 10px;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
.inv-new-caret { font-size: 11px; }
.inv-btn-new-split:hover { background: #15803d; }
.inv-btn-new-single {
  text-decoration: none;
  gap: 0;
}
.inv-btn-upload {
  height: 26px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  background: #fff;
  color: #111827;
  font-size: 12px;
  font-weight: 600;
  padding: 0 10px;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  text-decoration: none;
}
.inv-btn-upload:hover { background: #f3f4f6; }
.inv-new-menu {
  position: absolute;
  top: calc(100% + 6px);
  right: 0;
  width: 198px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  background: #fff;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.16);
  z-index: 120;
  padding: 6px 0;
  max-height: min(300px, calc(100vh - 140px));
  overflow-y: auto;
  overscroll-behavior: contain;
}
.inv-new-menu.hidden { display: none; }
.inv-new-menu.open-up {
  top: auto;
  bottom: calc(100% + 6px);
}
.inv-new-menu-item {
  width: 100%;
  border: none;
  background: transparent;
  text-align: left;
  display: block;
  padding: 8px 12px;
  font-size: 13px;
  color: #374151;
  text-decoration: none;
}
.inv-new-menu-item:hover { background: #eff6ff; color: #1d4ed8; }

.inv-left-menu-wrap { position: relative; }
.inv-left-icon-btn { width: 28px; height: 24px; border: 1px solid #d1d5db; border-radius: 3px; background: #fff; color: #374151; line-height: 1; display: inline-flex; align-items: center; justify-content: center; }
.inv-kebab-dots { display: inline-flex; align-items: center; justify-content: center; gap: 3px; }
.inv-kebab-dots span { width: 3px; height: 3px; border-radius: 999px; background: currentColor; display: block; }

.inv-left-menu {
  position: absolute;
  top: calc(100% + 6px);
  right: 0;
  width: 200px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  background: #fff;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.16);
  z-index: 120;
  padding: 0;
  max-height: none;
  overflow: visible;
}
.inv-left-menu-scroll {
  max-height: min(420px, calc(100vh - 140px));
  overflow-y: auto;
  overflow-x: visible;
  overscroll-behavior: contain;
  padding: 6px 0;
}
.inv-left-menu.submenu-open .inv-left-menu-scroll {
  overflow: visible;
}
.inv-left-menu.hidden { display: none; }
.inv-left-menu.open-up {
  top: auto;
  bottom: calc(100% + 6px);
}
.inv-left-menu-divider { border-top: 1px solid #eef2f7; margin: 5px 0; }
.inv-left-menu-row { position: relative; }
.inv-left-menu-item {
  width: 100%;
  border: none;
  background: transparent;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 8px 12px;
  text-decoration: none;
  color: #374151;
  font-size: 13px;
  text-align: left;
}
.inv-left-menu-label { display: inline-flex; align-items: center; gap: 8px; }
.inv-glyph { width: 14px; color: #6b7280; text-align: center; font-size: 12px; line-height: 1; flex: 0 0 14px; }
.inv-submenu-caret { color: #94a3b8; font-size: 11px; }
.inv-left-menu-item:hover { background: #eff6ff; color: #1d4ed8; }
.inv-left-menu-item:hover .inv-submenu-caret { color: #1d4ed8; }
.inv-left-menu-item:hover .inv-glyph { color: #1d4ed8; }
.inv-left-submenu {
  position: absolute;
  top: -6px;
  left: calc(100% + 6px);
  right: auto;
  width: 210px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  background: #fff;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.16);
  z-index: 140;
  padding: 6px 0;
  display: none;
  max-height: min(320px, calc(100vh - 140px));
  overflow-y: auto;
  overscroll-behavior: contain;
}
.inv-left-menu-row.open > .inv-left-submenu,
.inv-left-menu-row:hover > .inv-left-submenu,
.inv-left-menu-row:focus-within > .inv-left-submenu { display: block; }
.inv-left-menu-row.open-left > .inv-left-submenu {
  left: auto;
  right: calc(100% + 6px);
}
.inv-left-menu-row.open-up > .inv-left-submenu {
  top: auto;
  bottom: -6px;
}
.inv-left-submenu-item {
  width: 100%;
  border: none;
  background: transparent;
  text-align: left;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 8px 12px;
  text-decoration: none;
  color: #374151;
  font-size: 13px;
}
.inv-submenu-label { display: inline-flex; align-items: center; gap: 8px; }
.inv-left-submenu-item:hover,
.inv-left-submenu-item.active { background: #eff6ff; color: #1d4ed8; }
.inv-left-submenu-item:hover .inv-glyph,
.inv-left-submenu-item.active .inv-glyph { color: #1d4ed8; }

.inv-left-filters { display: grid; grid-template-columns: 1fr 100px 42px; gap: 6px; padding: 10px 12px; border-bottom: 1px solid #e5e7eb; background: #fff; }
.inv-left-filters input, .inv-left-filters select, .inv-left-filters button { height: 30px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 12px; }
.inv-left-filters input, .inv-left-filters select { padding: 4px 8px; }
.inv-left-filters select {
  -webkit-appearance: none; -moz-appearance: none; appearance: none;
  background-image: linear-gradient(45deg, transparent 50%, #6b7280 50%), linear-gradient(135deg, #6b7280 50%, transparent 50%);
  background-position: calc(100% - 13px) calc(50% - 2px), calc(100% - 8px) calc(50% - 2px);
  background-size: 5px 5px, 5px 5px;
  background-repeat: no-repeat;
  padding-right: 24px;
}
.inv-left-filters button { background: #111827; color: #fff; }

.inv-left-list { overflow: auto; background: #fff; min-width: 0; }
.inv-bulk-bar {
  position: sticky;
  top: 0;
  z-index: 5;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 8px;
  border-bottom: 1px solid #e5e7eb;
  background: #f8fafc;
}
.inv-bulk-bar.hidden { display: none; }
.inv-bulk-btn,
.inv-bulk-select,
.inv-bulk-clear {
  height: 28px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  background: #fff;
  color: #374151;
  font-size: 12px;
  padding: 0 8px;
}
.inv-bulk-btn.is-danger {
  border-color: #fecaca;
  color: #b91c1c;
}
.inv-bulk-select { min-width: 180px; }
.inv-bulk-count {
  margin-left: auto;
  font-size: 12px;
  color: #2563eb;
  font-weight: 600;
}
.inv-left-empty { padding: 18px 12px; color: #6b7280; font-size: 13px; }
.inv-left-table { width: 100%; border-collapse: collapse; font-size: 12px; min-width: 900px; }
.inv-left-table.is-recurring { min-width: 1120px; }
.inv-left-table th {
  position: sticky; top: 0; z-index: 2; background: #f9fafb;
  color: #6b7280; text-transform: uppercase; letter-spacing: .3px;
  font-size: 10px; font-weight: 700; padding: 8px 10px; border-bottom: 1px solid #e5e7eb;
  text-align: left;
  vertical-align: middle;
}
.inv-left-table td { padding: 8px 10px; border-bottom: 1px solid #f1f5f9; color: #374151; vertical-align: middle; }
.inv-left-table th.text-end { text-align: right; }
.inv-left-table th:first-child,
.inv-left-table td:first-child {
  width: 36px;
  text-align: center;
  padding-left: 0;
  padding-right: 0;
}
.inv-left-table-row { cursor: pointer; }
.inv-left-table-row:hover { background: #f8fbff; }
.inv-left-table-row.active { background: #eff6ff; }
.inv-left-table-row.is-selected { background: #eef6ff; }
.inv-left-code { color: #2563eb; font-weight: 600; white-space: nowrap; text-decoration: none; }
.inv-left-code:hover { text-decoration: underline; }
.inv-left-customer { max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.inv-row-checkbox { width: 14px; height: 14px; accent-color: #2563eb; margin: 0 auto; display: block; }
#inv_select_all { margin: 0 auto; }

.inv-list-status { margin-top: 0; font-size: 11px; font-weight: 600; }
.inv-list-status.is-paid { color: #16a34a; }
.inv-list-status.is-overdue { color: #dc2626; }
.inv-list-status.is-draft { color: #6b7280; }
.inv-list-status.is-today { color: #ea580c; }
.inv-list-status.is-open { color: #2563eb; }

.inv-zoho-right { background: #f3f4f6; display: flex; flex-direction: column; padding: 10px; overflow: auto; min-width: 0; }
.inv-right-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 10px; border-bottom: 1px solid #e5e7eb; padding-bottom: 8px; }
.inv-approval-meta {
  margin: 0 0 10px;
  border: 1px solid #dbe6ff;
  background: #f8fbff;
  border-radius: 8px;
  padding: 8px 12px;
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  font-size: 12px;
  color: #334155;
}
.inv-approval-meta-link {
  color: #2563eb;
  text-decoration: none;
  margin-left: auto;
  font-weight: 600;
}
.inv-approval-meta-link:hover { text-decoration: underline; }
.inv-branch-line { font-size: 12px; color: #6b7280; }
.inv-doc-no { margin: 2px 0 0; font-size: 20px; color: #111827; }

.inv-right-actions { display: flex; align-items: center; justify-content: flex-end; gap: 10px; flex-wrap: wrap; max-width: 60%; }
.inv-action-link { border: none; background: transparent; color: #374151; font-size: 12px; text-decoration: none; padding: 2px 0; display: inline-flex; align-items: center; gap: 5px; }
.inv-action-link i { color: #6b7280; font-size: 11px; width: 12px; text-align: center; }
.inv-action-link:hover { color: #111827; text-decoration: underline; }
.inv-inline-form { margin: 0; display: inline-flex; }

.inv-action-kebab { border: 1px solid #d1d5db; border-radius: 4px; background: #fff; width: 30px; height: 26px; color: #111827; display: inline-flex; align-items: center; justify-content: center; }
.inv-action-menu-wrap { position: relative; }
.inv-action-menu {
  position: absolute;
  top: calc(100% + 6px);
  right: 0;
  width: 230px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  background: #fff;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.16);
  z-index: 40;
  padding: 6px 0;
  max-height: min(360px, calc(100vh - 160px));
  overflow-y: auto;
  overscroll-behavior: contain;
}
.inv-action-menu.hidden { display: none; }
.inv-action-menu.open-up {
  top: auto;
  bottom: calc(100% + 6px);
}
.inv-action-menu-item { width: 100%; display: flex; align-items: center; gap: 8px; border: none; background: transparent; text-align: left; color: #374151; font-size: 13px; text-decoration: none; padding: 7px 12px; }
.inv-action-menu-item i { width: 14px; color: #6b7280; text-align: center; }
.inv-action-menu-item:hover { background: #eff6ff; color: #1d4ed8; }
.inv-action-menu-divider { border-top: 1px solid #eef2f7; margin: 5px 0; }

.inv-paper-wrap { background: #fff; border: 1px solid #d1d5db; border-radius: 6px; padding: 14px; overflow-x: auto; }
.inv-paper { position: relative; border: 1px solid #e5e7eb; border-radius: 4px; background: #fff; padding: 50px 16px 16px; }
.inv-paper-tools { position: absolute; top: 10px; right: 10px; z-index: 12; }
.inv-preview-customize { position: relative; }
.inv-preview-customize-btn {
  height: 28px;
  border: none;
  border-radius: 4px;
  background: #14b86f;
  color: #fff;
  padding: 0 10px;
  font-size: 12px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 7px;
}
.inv-preview-customize-btn:hover { background: #11a061; }
.inv-preview-customize-menu {
  position: absolute;
  top: calc(100% + 6px);
  right: 0;
  width: 210px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  background: #fff;
  box-shadow: 0 12px 28px rgba(15, 23, 42, 0.18);
  z-index: 30;
  padding: 6px 0;
}
.inv-preview-customize-menu.hidden { display: none; }
.inv-preview-customize-menu.open-up {
  top: auto;
  bottom: calc(100% + 6px);
}
.inv-preview-customize-item {
  width: 100%;
  border: none;
  background: transparent;
  display: flex;
  align-items: center;
  justify-content: flex-start;
  text-align: left;
  text-decoration: none;
  color: #374151;
  font-size: 13px;
  padding: 8px 12px;
}
.inv-preview-customize-item:hover { background: #eff6ff; color: #1d4ed8; }
.inv-template-picker {
  position: absolute;
  top: 44px;
  right: 10px;
  width: 260px;
  max-height: 380px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  background: #fff;
  box-shadow: 0 14px 36px rgba(15, 23, 42, 0.22);
  z-index: 28;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}
.inv-template-picker.hidden { display: none; }
.inv-template-picker-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 10px 12px;
  border-bottom: 1px solid #eef2f7;
  font-size: 14px;
}
.inv-template-picker-close {
  border: none;
  background: transparent;
  color: #ef4444;
  font-size: 20px;
  line-height: 1;
}
.inv-template-search {
  margin: 10px 12px;
  height: 32px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  padding: 0 10px;
  font-size: 12px;
}
.inv-template-list {
  padding: 0 10px 10px;
  overflow-y: auto;
  display: grid;
  grid-template-columns: 1fr;
  gap: 8px;
}
.inv-template-card {
  border: 1px solid #dbe1ea;
  border-radius: 8px;
  background: #fff;
  text-align: left;
  padding: 10px 10px;
  display: flex;
  flex-direction: column;
  gap: 3px;
}
.inv-template-card:hover { border-color: #93c5fd; background: #f8fbff; }
.inv-template-card.active {
  border-color: #60a5fa;
  background: #eff6ff;
}
.inv-template-card-name { font-size: 13px; color: #111827; font-weight: 600; }
.inv-template-card-key { font-size: 11px; color: #6b7280; }
.inv-template-selected { font-size: 11px; color: #2563eb; font-weight: 600; }
.inv-paper-header { display: flex; justify-content: space-between; gap: 12px; border-bottom: 1px solid #e5e7eb; padding-bottom: 10px; }
.inv-paper-brand { font-size: 28px; font-weight: 700; color: #111827; line-height: 1.1; }
.inv-paper-customer { margin-top: 6px; font-size: 18px; font-weight: 600; }
.inv-paper-address { margin-top: 6px; font-size: 12px; color: #6b7280; }
.inv-paper-meta { min-width: 260px; display: grid; grid-template-columns: 1fr 1fr; gap: 6px 12px; }
.inv-paper-meta div { display: flex; flex-direction: column; font-size: 11px; color: #6b7280; }
.inv-paper-meta strong { color: #111827; font-size: 12px; }

.inv-paper-table { width: 100%; border-collapse: collapse; margin-top: 14px; font-size: 12px; min-width: 620px; }
.inv-paper-table th, .inv-paper-table td { border-bottom: 1px solid #e5e7eb; padding: 7px 8px; }
.inv-paper-table th { background: #111827; color: #fff; font-weight: 500; font-size: 11px; }
.inv-item-name { font-weight: 600; color: #111827; }
.inv-item-desc { font-size: 11px; color: #6b7280; margin-top: 2px; }

.inv-paper-totals { margin-top: 12px; margin-left: auto; max-width: 340px; }
.inv-paper-totals > div { display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; color: #374151; }
.inv-paper-totals > div.grand { margin-top: 6px; border-top: 1px solid #e5e7eb; padding-top: 8px; font-size: 14px; font-weight: 700; color: #111827; }

.inv-right-empty { margin: auto; color: #6b7280; font-size: 14px; }

@media (max-width: 1100px) {
  .inv-summary-grid { grid-template-columns: 1fr; }
  .inv-summary-card { border-right: none; border-bottom: 1px solid #eef2f7; }
  .inv-summary-card:last-child { border-bottom: none; }

  .inv-zoho-shell { grid-template-columns: 1fr; min-height: auto; }
  .inv-zoho-left { border-right: none; border-bottom: 1px solid #e5e7eb; max-height: 44vh; }
  .inv-right-actions { max-width: 100%; justify-content: flex-start; }
  .inv-paper-header { flex-direction: column; }
  .inv-paper-meta { min-width: 0; grid-template-columns: 1fr 1fr; }
  .inv-left-head { flex-wrap: wrap; }
  .inv-left-actions { margin-left: 0; width: 100%; justify-content: flex-end; }
  .inv-left-filters { grid-template-columns: 1fr 1fr; }
  .inv-left-filters button { grid-column: span 2; }
  .inv-bulk-bar { overflow-x: auto; white-space: nowrap; }
  .inv-left-menu,
  .inv-action-menu,
  .inv-new-menu,
  .inv-left-submenu { max-width: calc(100vw - 24px); }
}

@media (max-width: 900px) {
  .inv-left-menu {
    width: min(280px, calc(100vw - 18px));
  }
  .inv-left-menu-scroll {
    max-height: calc(100vh - 120px);
    overflow-y: auto;
    overflow-x: visible;
  }
  .inv-left-submenu {
    position: static;
    top: auto;
    left: auto;
    right: auto;
    width: auto;
    margin: 4px 8px 8px;
    border-color: #e5e7eb;
    border-radius: 4px;
    box-shadow: none;
    z-index: auto;
  }
  .inv-left-menu-row.open-left > .inv-left-submenu {
    left: auto;
    right: auto;
  }
  .inv-left-menu-row.open > .inv-left-menu-item .inv-submenu-caret {
    transform: rotate(90deg);
  }
}

@media (max-width: 760px) {
  .inv-zoho-page { padding-bottom: 10px; }
  .inv-left-head { padding: 8px; }
  .inv-left-title-btn { font-size: 13px; }
  .inv-left-actions { justify-content: flex-start; }
  .inv-left-filters { grid-template-columns: 1fr; }
  .inv-left-filters button { grid-column: auto; }
  .inv-new-menu {
    width: min(240px, calc(100vw - 22px));
  }
  .inv-bulk-bar {
    position: static;
    top: auto;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    padding: 8px;
  }
  .inv-bulk-select {
    min-width: 140px;
    flex: 1 1 160px;
    max-width: 100%;
  }
  .inv-bulk-count {
    margin-left: 0;
    order: 90;
  }
  .inv-bulk-clear { margin-left: auto; }
  .inv-left-list { overflow-x: hidden; }
  .inv-left-table {
    min-width: 0;
    table-layout: fixed;
    width: 100%;
    font-size: 11px;
  }
  .inv-left-table th,
  .inv-left-table td {
    padding: 7px 6px;
  }
  .inv-left-table:not(.is-recurring) th:nth-child(5),
  .inv-left-table:not(.is-recurring) td:nth-child(5),
  .inv-left-table:not(.is-recurring) th:nth-child(6),
  .inv-left-table:not(.is-recurring) td:nth-child(6),
  .inv-left-table:not(.is-recurring) th:nth-child(8),
  .inv-left-table:not(.is-recurring) td:nth-child(8) {
    display: none;
  }
  .inv-left-table:not(.is-recurring) th:nth-child(1),
  .inv-left-table:not(.is-recurring) td:nth-child(1) { width: 30px; }
  .inv-left-table:not(.is-recurring) th:nth-child(2),
  .inv-left-table:not(.is-recurring) td:nth-child(2) { width: 76px; }
  .inv-left-table:not(.is-recurring) th:nth-child(3),
  .inv-left-table:not(.is-recurring) td:nth-child(3) { width: 114px; }
  .inv-left-table:not(.is-recurring) th:nth-child(7),
  .inv-left-table:not(.is-recurring) td:nth-child(7) { width: 98px; text-align: right; }

  .inv-left-table.is-recurring th:nth-child(3),
  .inv-left-table.is-recurring td:nth-child(3),
  .inv-left-table.is-recurring th:nth-child(6),
  .inv-left-table.is-recurring td:nth-child(6) {
    display: none;
  }
  .inv-left-table.is-recurring th:nth-child(1),
  .inv-left-table.is-recurring td:nth-child(1) { width: 30px; }
  .inv-left-table.is-recurring th:nth-child(2),
  .inv-left-table.is-recurring td:nth-child(2) { width: 130px; }
  .inv-left-table.is-recurring th:nth-child(4),
  .inv-left-table.is-recurring td:nth-child(4) { width: 150px; }
  .inv-left-table.is-recurring th:nth-child(8),
  .inv-left-table.is-recurring td:nth-child(8) { width: 88px; }
  .inv-left-table.is-recurring th:nth-child(9),
  .inv-left-table.is-recurring td:nth-child(9) { width: 104px; text-align: right; }
  .inv-left-customer {
    max-width: none;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .inv-zoho-right { padding: 8px; }
  .inv-right-head { flex-direction: column; }
  .inv-approval-meta { gap: 8px; }
  .inv-approval-meta-link { margin-left: 0; width: 100%; }
  .inv-paper { padding: 48px 10px 10px; }
  .inv-paper-meta { grid-template-columns: 1fr; }
  .inv-paper-table { min-width: 520px; }
  .inv-template-picker {
    right: 6px;
    width: min(260px, calc(100vw - 46px));
  }
}

@media (max-width: 430px) {
  .inv-left-table:not(.is-recurring) th:nth-child(2),
  .inv-left-table:not(.is-recurring) td:nth-child(2) {
    display: none;
  }
  .inv-left-table.is-recurring th:nth-child(7),
  .inv-left-table.is-recurring td:nth-child(7) {
    display: none;
  }
}
</style>

<script>
document.querySelectorAll('.inv-left-table-row').forEach((row) => {
  row.addEventListener('click', function(event) {
    if (event.target.closest('input, button, a, label, form')) {
      return;
    }
    const url = String(row.getAttribute('data-url') || '').trim();
    if (url !== '') {
      window.location.assign(url);
    }
  });
});

const newBtn = document.getElementById('inv_new_btn');
const newMenu = document.getElementById('inv_new_menu');
const leftMenuBtn = document.getElementById('inv_left_menu_btn');
const leftMenu = document.getElementById('inv_left_menu');
const leftTitleBtn = document.getElementById('inv_left_title_btn');
const leftTitleMenu = document.getElementById('inv_left_title_menu');
const actionMenuBtn = document.getElementById('inv_action_menu_btn');
const actionMenu = document.getElementById('inv_action_menu');
const previewCustomizeBtn = document.getElementById('inv_preview_customize_btn');
const previewCustomizeMenu = document.getElementById('inv_preview_customize_menu');
const changeTemplateBtn = document.getElementById('inv_change_template_btn');
const templatePicker = document.getElementById('inv_template_picker');
const templatePickerClose = document.getElementById('inv_template_picker_close');
const templateSearch = document.getElementById('inv_template_search');
const templateCards = Array.from(document.querySelectorAll('.inv-template-card'));
const leftMenuTriggers = leftMenu ? Array.from(leftMenu.querySelectorAll('.inv-left-menu-trigger')) : [];
const selectAllCheckbox = document.getElementById('inv_select_all');
const rowCheckboxes = Array.from(document.querySelectorAll('.inv-row-select'));
const bulkBar = document.getElementById('inv_bulk_bar');
const bulkCount = document.getElementById('inv_bulk_count');
const bulkClearBtn = document.getElementById('inv_bulk_clear_btn');
const bulkIdsInput = document.getElementById('inv_bulk_ids');
const bulkActionSelect = document.getElementById('inv_bulk_action_select');

const setLeftMenuOverflow = function() {
  if (!leftMenu) {
    return;
  }
  const hasOpen = !!leftMenu.querySelector('.inv-left-menu-row.open');
  leftMenu.classList.toggle('submenu-open', hasOpen);
};

const closeLeftSubmenus = function() {
  leftMenu?.querySelectorAll('.inv-left-menu-row.open').forEach((row) => row.classList.remove('open', 'open-left', 'open-up'));
  setLeftMenuOverflow();
};

const closeAllMenus = function() {
  newMenu?.classList.add('hidden');
  leftMenu?.classList.add('hidden');
  leftTitleMenu?.classList.add('hidden');
  actionMenu?.classList.add('hidden');
  previewCustomizeMenu?.classList.add('hidden');
  templatePicker?.classList.add('hidden');
  closeLeftSubmenus();
};

const isCompactViewport = function() {
  return window.matchMedia('(max-width: 900px)').matches;
};

const positionFloatingMenu = function(menu, anchor) {
  if (!menu || !anchor || menu.classList.contains('hidden')) {
    return;
  }
  menu.classList.remove('open-up');
  const defaultRect = menu.getBoundingClientRect();
  if (defaultRect.bottom <= (window.innerHeight - 8)) {
    return;
  }
  const anchorRect = anchor.getBoundingClientRect();
  const spaceAbove = anchorRect.top - 8;
  const spaceBelow = window.innerHeight - anchorRect.bottom - 8;
  if (spaceAbove <= spaceBelow) {
    return;
  }
  menu.classList.add('open-up');
  const flippedRect = menu.getBoundingClientRect();
  if (flippedRect.top < 8) {
    menu.classList.remove('open-up');
  }
};

const positionSubmenu = function(row) {
  const submenu = row.querySelector('.inv-left-submenu');
  if (!submenu) {
    return;
  }
  row.classList.remove('open-left', 'open-up');
  if (isCompactViewport()) {
    return;
  }
  const rectRight = submenu.getBoundingClientRect();
  if (rectRight.right > (window.innerWidth - 8)) {
    row.classList.add('open-left');
    const rectLeft = submenu.getBoundingClientRect();
    if (rectLeft.left < 8) {
      row.classList.remove('open-left');
    }
  }
  const rectBottom = submenu.getBoundingClientRect();
  if (rectBottom.bottom > (window.innerHeight - 8)) {
    const rowRect = row.getBoundingClientRect();
    const spaceAbove = rowRect.top - 8;
    const spaceBelow = window.innerHeight - rowRect.bottom - 8;
    if (spaceAbove > spaceBelow) {
      row.classList.add('open-up');
      const rectFlipped = submenu.getBoundingClientRect();
      if (rectFlipped.top < 8) {
        row.classList.remove('open-up');
      }
    }
  }
};

const updateBulkSelection = function() {
  const selected = rowCheckboxes.filter((node) => node.checked);
  rowCheckboxes.forEach((node) => {
    const row = node.closest('.inv-left-table-row');
    if (row) {
      row.classList.toggle('is-selected', node.checked);
    }
  });
  if (bulkBar) {
    bulkBar.classList.toggle('hidden', selected.length === 0);
  }
  if (bulkCount) {
    bulkCount.textContent = selected.length + ' Selected';
  }
  if (bulkIdsInput) {
    bulkIdsInput.value = selected.map((node) => String(node.value || '')).filter(Boolean).join(',');
  }
  if (selectAllCheckbox) {
    selectAllCheckbox.checked = selected.length > 0 && selected.length === rowCheckboxes.length;
    selectAllCheckbox.indeterminate = selected.length > 0 && selected.length < rowCheckboxes.length;
  }
};

newBtn?.addEventListener('click', function(event) {
  event.preventDefault();
  event.stopPropagation();
  const willOpen = newMenu?.classList.contains('hidden');
  closeAllMenus();
  if (willOpen) {
    newMenu?.classList.remove('hidden');
    positionFloatingMenu(newMenu, newBtn);
  }
});
leftMenuBtn?.addEventListener('click', function(event) {
  event.preventDefault();
  event.stopPropagation();
  const willOpen = leftMenu?.classList.contains('hidden');
  closeAllMenus();
  if (willOpen) {
    leftMenu?.classList.remove('hidden');
    positionFloatingMenu(leftMenu, leftMenuBtn);
  }
});
leftTitleBtn?.addEventListener('click', function(event) {
  event.preventDefault();
  event.stopPropagation();
  const willOpen = leftTitleMenu?.classList.contains('hidden');
  closeAllMenus();
  if (willOpen) {
    leftTitleMenu?.classList.remove('hidden');
    positionFloatingMenu(leftTitleMenu, leftTitleBtn);
  }
});
actionMenuBtn?.addEventListener('click', function(event) {
  event.preventDefault();
  event.stopPropagation();
  const willOpen = actionMenu?.classList.contains('hidden');
  closeAllMenus();
  if (willOpen) {
    actionMenu?.classList.remove('hidden');
    positionFloatingMenu(actionMenu, actionMenuBtn);
  }
});

previewCustomizeBtn?.addEventListener('click', function(event) {
  event.preventDefault();
  event.stopPropagation();
  const willOpen = previewCustomizeMenu?.classList.contains('hidden');
  closeAllMenus();
  if (willOpen) {
    previewCustomizeMenu?.classList.remove('hidden');
    positionFloatingMenu(previewCustomizeMenu, previewCustomizeBtn);
  }
});

changeTemplateBtn?.addEventListener('click', function(event) {
  event.preventDefault();
  event.stopPropagation();
  previewCustomizeMenu?.classList.add('hidden');
  templatePicker?.classList.toggle('hidden');
  if (!templatePicker?.classList.contains('hidden')) {
    templateSearch?.focus();
  }
});

templatePickerClose?.addEventListener('click', function(event) {
  event.preventDefault();
  templatePicker?.classList.add('hidden');
});

templateSearch?.addEventListener('input', function() {
  const needle = String(templateSearch.value || '').trim().toLowerCase();
  templateCards.forEach((card) => {
    const label = String(card.getAttribute('data-template-label') || '').toLowerCase();
    card.style.display = (needle === '' || label.includes(needle)) ? '' : 'none';
  });
});

leftMenuTriggers.forEach((trigger) => {
  trigger.addEventListener('click', function(event) {
    event.preventDefault();
    event.stopPropagation();
    const row = trigger.closest('.inv-left-menu-row');
    if (!row) {
      return;
    }
    const willOpen = !row.classList.contains('open');
    closeLeftSubmenus();
    if (willOpen) {
      row.classList.add('open');
      positionSubmenu(row);
    }
    setLeftMenuOverflow();
  });
});

leftMenuTriggers.forEach((trigger) => {
  trigger.addEventListener('mouseenter', function() {
    if (isCompactViewport()) {
      return;
    }
    const row = trigger.closest('.inv-left-menu-row');
    if (!row || row.classList.contains('open')) {
      return;
    }
    closeLeftSubmenus();
    row.classList.add('open');
    positionSubmenu(row);
    setLeftMenuOverflow();
  });
});

document.addEventListener('click', function(event) {
  const target = event.target;
  if (
    (newMenu && newMenu.contains(target)) ||
    (newBtn && newBtn.contains(target)) ||
    (leftMenu && leftMenu.contains(target)) ||
    (leftMenuBtn && leftMenuBtn.contains(target)) ||
    (leftTitleMenu && leftTitleMenu.contains(target)) ||
    (leftTitleBtn && leftTitleBtn.contains(target)) ||
    (actionMenu && actionMenu.contains(target)) ||
    (actionMenuBtn && actionMenuBtn.contains(target)) ||
    (previewCustomizeMenu && previewCustomizeMenu.contains(target)) ||
    (previewCustomizeBtn && previewCustomizeBtn.contains(target)) ||
    (templatePicker && templatePicker.contains(target))
  ) {
    return;
  }
  closeAllMenus();
  templatePicker?.classList.add('hidden');
});

document.addEventListener('keydown', function(event) {
  if (event.key === 'Escape') {
    closeAllMenus();
    templatePicker?.classList.add('hidden');
    rowCheckboxes.forEach((node) => { node.checked = false; });
    updateBulkSelection();
  }
});

selectAllCheckbox?.addEventListener('change', function() {
  const checked = !!selectAllCheckbox.checked;
  rowCheckboxes.forEach((node) => { node.checked = checked; });
  updateBulkSelection();
});

rowCheckboxes.forEach((node) => {
  node.addEventListener('change', updateBulkSelection);
});

bulkClearBtn?.addEventListener('click', function() {
  rowCheckboxes.forEach((node) => { node.checked = false; });
  if (selectAllCheckbox) {
    selectAllCheckbox.checked = false;
    selectAllCheckbox.indeterminate = false;
  }
  updateBulkSelection();
});

const docLabel = <?= json_encode(strtolower((string) ($docConfig['singular'] ?? 'invoice'))) ?>;
const docLabelPlural = <?= json_encode(strtolower((string) ($docConfig['plural'] ?? 'invoices'))) ?>;

bulkBar?.addEventListener('submit', function(event) {
  const selectedCount = rowCheckboxes.filter((node) => node.checked).length;
  if (selectedCount < 1) {
    event.preventDefault();
    window.alert('Select at least one ' + docLabel + '.');
    return;
  }
  if (bulkActionSelect && String(bulkActionSelect.value) === 'delete') {
    const ok = window.confirm('Delete selected ' + docLabelPlural + '?');
    if (!ok) {
      event.preventDefault();
    }
  }
});

window.addEventListener('resize', function() {
  positionFloatingMenu(newMenu, newBtn);
  positionFloatingMenu(leftMenu, leftMenuBtn);
  positionFloatingMenu(leftTitleMenu, leftTitleBtn);
  positionFloatingMenu(actionMenu, actionMenuBtn);
  positionFloatingMenu(previewCustomizeMenu, previewCustomizeBtn);
  leftMenu?.querySelectorAll('.inv-left-menu-row.open').forEach((row) => positionSubmenu(row));
});

updateBulkSelection();

document.querySelectorAll('.js-reset-columns').forEach((node) => {
  node.addEventListener('click', function(event) {
    event.preventDefault();
    Object.keys(window.localStorage || {}).forEach((key) => {
      if (String(key).startsWith('invoice_col_width_')) {
        window.localStorage.removeItem(key);
      }
    });
    window.location.reload();
  });
});

document.querySelectorAll('.js-soon').forEach((node) => {
  node.addEventListener('click', function(event) {
    event.preventDefault();
    const label = String(node.getAttribute('data-label') || 'This option');
    window.alert(label + ' will be connected next.');
  });
});
</script>

<?php $this->endSection(); ?>
