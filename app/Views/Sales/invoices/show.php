<?php $this->extend('layouts/main'); ?>
<?php $this->section('content'); ?>

<?php
$invoice = is_array($invoice ?? null) ? $invoice : [];
$invoices = is_array($invoices ?? null) ? $invoices : [];
$payments = is_array($payments ?? null) ? $payments : [];
$workflowEvents = is_array($workflowEvents ?? null) ? $workflowEvents : [];
$filters = is_array($filters ?? null) ? $filters : [];
$queryParams = is_array($queryParams ?? null) ? $queryParams : [];
$selectedInvoiceId = (int) ($selectedInvoiceId ?? ($invoice['id'] ?? 0));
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
    'date_label' => 'Invoice Date',
    'show_terms_due' => true,
    'allow_make_recurring' => true,
], (array) ($docConfig ?? []));
$routeBase = (string) ($docConfig['route_base'] ?? 'sales/invoices');
$listBaseUrl = site_url($routeBase);
$invoiceListUrl = site_url('sales/invoices');
$debitNotesListUrl = site_url('sales/debit-notes');
$recurringListUrl = site_url('sales/invoices/recurring');
$billListUrl = site_url('purchase/bills');
$recurringBillListUrl = site_url('purchase/bills/recurring');
$vendorCreditsListUrl = site_url('purchase/vendor-credits');
$isRecurringContext = in_array($docType, ['recurring', 'recurring_bill'], true);
$isBillContext = $docType === 'bill';
$isVendorCreditContext = $docType === 'vendor_credit';
$isCreditNoteContext = in_array($docType, ['credit_note', 'vendor_credit'], true);
$isPurchaseContext = $isBillContext || $isVendorCreditContext || $docType === 'recurring_bill';
$pdfPreferences = is_array($pdfPreferences ?? null) ? $pdfPreferences : [];
$approvalSettings = is_array($approvalSettings ?? null) ? $approvalSettings : [];
$approvalRequired = isset($approvalRequired) ? (bool) $approvalRequired : (((int) ($approvalSettings['enabled'] ?? 0) === 1) && ! empty($approvalSettings['configured']));
$canCurrentActorApprove = isset($canCurrentActorApprove) ? (bool) $canCurrentActorApprove : false;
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

$invoiceId = (int) ($invoice['id'] ?? 0);
$status = strtolower((string) ($invoice['status'] ?? ($isRecurringContext ? 'active' : 'draft')));
$isInvoiceContext = $docType === 'invoice';
$today = date('Y-m-d');

$computeStatus = static function (array $row) use ($today, $isRecurringContext): array {
    $rowStatus = strtolower((string) ($row['status'] ?? ($isRecurringContext ? 'active' : 'draft')));
    $dueDate = (string) ($row['due_date'] ?? ($row['next_invoice_date'] ?? ''));

    if ($isRecurringContext) {
        if ($rowStatus === 'paused') {
            return ['label' => 'STOPPED', 'class' => 'is-draft'];
        }
        if ($rowStatus === 'completed') {
            return ['label' => 'EXPIRED', 'class' => 'is-draft'];
        }
        if ($rowStatus === 'cancelled') {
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

    if ($rowStatus === 'paid') {
        return ['label' => 'PAID', 'class' => 'is-paid'];
    }
    if ($rowStatus === 'void') {
        return ['label' => 'VOID', 'class' => 'is-draft'];
    }
    if ($rowStatus === 'locked') {
        return ['label' => 'LOCKED', 'class' => 'is-draft'];
    }
    if ($rowStatus === 'pending_approval') {
        return ['label' => 'PENDING APPROVAL', 'class' => 'is-today'];
    }
    if ($rowStatus === 'approved') {
        return ['label' => 'APPROVED', 'class' => 'is-paid'];
    }
    if ($rowStatus === 'customer_viewed') {
        return ['label' => 'CUSTOMER VIEWED', 'class' => 'is-open'];
    }
    if ($rowStatus === 'partially_paid') {
        return ['label' => 'PARTIALLY PAID', 'class' => 'is-today'];
    }
    if ($rowStatus === 'unpaid') {
        return ['label' => 'UNPAID', 'class' => 'is-open'];
    }
    if ($rowStatus === 'payment_initiated') {
        return ['label' => 'PAYMENT INITIATED', 'class' => 'is-open'];
    }
    if ($rowStatus === 'write_off') {
        return ['label' => 'WRITTEN OFF', 'class' => 'is-draft'];
    }
    if ($rowStatus === 'draft') {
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
        'draft' => 'Draft',
        'sent' => 'Sent',
        'overdue' => 'Overdue',
        'paid' => 'Paid',
        'void' => 'Void',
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

$buildStatusUrl = static function (string $statusValue) use ($queryParams, $invoiceId, $routeBase, $isBillContext, $vendorCreditsListUrl): string {
    if ($isBillContext && $statusValue === 'credit_note') {
        return $vendorCreditsListUrl;
    }
    $params = $queryParams;
    if ($statusValue === '') {
        unset($params['status']);
    } else {
        $params['status'] = $statusValue;
    }
    $base = site_url($routeBase . '/' . $invoiceId);
    return $base . (empty($params) ? '' : ('?' . http_build_query($params)));
};

$buildSelfUrl = static function (array $changes = [], array $remove = []) use ($queryParams, $invoiceId, $routeBase): string {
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
    $base = site_url($routeBase . '/' . $invoiceId);
    return $base . (empty($params) ? '' : ('?' . http_build_query($params)));
};

$buildSortUrl = static function (string $sortBy) use ($buildSelfUrl, $currentSortBy, $currentSortDir): string {
    $nextDir = ($currentSortBy === $sortBy && $currentSortDir === 'desc') ? 'asc' : 'desc';
    return $buildSelfUrl([
        'sort_by' => $sortBy,
        'sort_dir' => $nextDir,
    ]);
};

$buildShowUrl = static function (int $targetId, string $rowType = 'invoice') use ($queryParams, $routeBase): string {
    $params = $queryParams;
    if ($rowType === 'debit_note') {
        $base = site_url('sales/debit-notes/' . $targetId);
    } elseif ($rowType === 'credit_note') {
        $base = site_url('sales/credit-notes/' . $targetId);
    } elseif ($rowType === 'vendor_credit') {
        $base = site_url('purchase/vendor-credits/' . $targetId);
    } elseif ($rowType === 'bill') {
        $base = site_url('purchase/bills/' . $targetId);
    } else {
        $base = site_url($routeBase . '/' . $targetId);
    }
    return $base . (empty($params) ? '' : ('?' . http_build_query($params)));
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
} elseif ($isCreditNoteContext) {
    $newMenuItems = [
        ['label' => $isVendorCreditContext ? 'New Vendor Credit' : 'New Credit Note', 'url' => site_url($isVendorCreditContext ? 'purchase/vendor-credits/new' : 'sales/credit-notes/new')],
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

$statusMeta = $computeStatus($invoice);
$statusLabel = (string) ($statusMeta['label'] ?? 'DRAFT');
$statusClass = (string) ($statusMeta['class'] ?? 'is-draft');

$canEdit = ! $isRecurringContext && $status !== 'paid' && $status !== 'void';
$editUrl = $isRecurringContext ? '' : site_url($routeBase . '/' . $invoiceId . '/edit');
$deleteUrl = $isRecurringContext
    ? site_url('sales/invoices/recurring/' . $invoiceId . '/delete')
    : site_url($routeBase . '/' . $invoiceId . '/delete');
$pdfDownloadUrl = site_url($routeBase . '/' . $invoiceId . '/pdf');
$pdfPreviewUrl = site_url($routeBase . '/' . $invoiceId . '/pdf?inline=1');
$makeRecurringUrl = $isBillContext
    ? site_url('purchase/bills/recurring/new?from_invoice_id=' . $invoiceId)
    : site_url('sales/invoices/recurring/new?from_invoice_id=' . $invoiceId);
$templateReturnUrl = $buildSelfUrl();
$returnUrl = site_url($routeBase . '/' . $invoiceId) . (empty($queryParams) ? '' : ('?' . http_build_query($queryParams)));
$submitApprovalUrl = site_url('sales/invoices/' . $invoiceId . '/submit-approval');
$approveUrl = site_url('sales/invoices/' . $invoiceId . '/approve');
$rejectUrl = site_url('sales/invoices/' . $invoiceId . '/reject');
$markSentUrl = site_url('sales/invoices/' . $invoiceId . '/mark-sent');
$recordPaymentUrl = site_url('sales/invoices/' . $invoiceId . '/record-payment');
$writeOffUrl = site_url('sales/invoices/' . $invoiceId . '/write-off');
$cancelWriteOffUrl = site_url('sales/invoices/' . $invoiceId . '/cancel-write-off');
$balanceDueValue = (float) ($invoice['balance_due'] ?? 0);
$approvalRequiredForInvoice = $isInvoiceContext && $approvalRequired;
$canSubmitApproval = $isInvoiceContext && $status === 'draft' && $approvalRequiredForInvoice;
$canApprove = $isInvoiceContext && $status === 'pending_approval' && $canCurrentActorApprove;
$canMarkSent = $isInvoiceContext && (
    $approvalRequiredForInvoice
        ? in_array($status, ['approved', 'sent'], true)
        : in_array($status, ['approved', 'draft', 'pending_approval', 'sent'], true)
);
$recordPaymentStatuses = ['approved', 'sent', 'overdue', 'unpaid', 'partially_paid', 'payment_initiated', 'customer_viewed'];
$canRecordPayment = $isInvoiceContext && in_array($status, $recordPaymentStatuses, true);
$billRecordPaymentStatuses = ['open', 'overdue', 'unpaid', 'partially_paid', 'payment_initiated', 'approved', 'sent'];
$canRecordPaymentBill = $isBillContext && in_array($status, $billRecordPaymentStatuses, true);
$recordPaymentBillUrl = site_url('purchase/payments/new?vendor_id=' . (int) ($invoice['customer_id'] ?? 0) . '&bill_id=' . $invoiceId . '&return_url=' . urlencode($returnUrl));
$vendorCreditRefundUrl = site_url('purchase/vendor-credits/' . $invoiceId . '/refund');
$vendorCreditVoidUrl = site_url('purchase/vendor-credits/' . $invoiceId . '/void');
$canWriteOff = $isInvoiceContext
    && $balanceDueValue > 0
    && ! in_array($status, ['paid', 'void', 'write_off', 'draft', 'pending_approval', 'approved'], true);
$canCancelWriteOff = $isInvoiceContext && $status === 'write_off';
$submittedByName = trim((string) ($invoice['submitted_by_name'] ?? ''));
$approvedByName = trim((string) ($invoice['approved_by_name'] ?? ''));
$approvalLevelText = '';
if ($isInvoiceContext && $status === 'pending_approval') {
    $currentLevel = max(1, (int) ($invoice['approval_current_level'] ?? 1));
    $totalLevels = max($currentLevel, (int) ($invoice['approval_total_levels'] ?? $currentLevel));
    $approvalLevelText = 'Level ' . $currentLevel . ' of ' . $totalLevels;
}
$showApprovalMeta = $isInvoiceContext
    && in_array($status, ['pending_approval', 'approved', 'sent', 'unpaid', 'overdue', 'partially_paid', 'payment_initiated', 'customer_viewed', 'paid', 'write_off', 'void'], true);
$showWorkflowGrid = $isInvoiceContext && ($payments !== [] || $workflowEvents !== []);
?>

<div class="inv-detail-page">
  <div class="inv-detail-shell">
    <aside class="inv-detail-left">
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
              <?php foreach ($statusFilterLabels as $statusKey => $statusLabelOption): ?>
                <a href="<?= $buildStatusUrl((string) $statusKey) ?>" class="inv-left-title-item <?= $currentStatusFilter === (string) $statusKey ? 'active' : '' ?>">
                  <?= esc((string) $statusLabelOption) ?>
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
              <?php foreach ($statusFilterLabels as $statusKey => $statusLabelOption): ?>
                <a href="<?= $buildStatusUrl((string) $statusKey) ?>" class="inv-left-title-item <?= $currentStatusFilter === (string) $statusKey ? 'active' : '' ?>">
                  <?= esc((string) $statusLabelOption) ?>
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

      <form method="get" action="<?= esc(site_url($routeBase . '/' . $invoiceId), 'attr') ?>" class="inv-left-filters">
        <input type="text" name="search" placeholder="Search in <?= esc(strtolower((string) ($docConfig['plural'] ?? 'invoices'))) ?>" value="<?= esc((string) ($filters['search'] ?? '')) ?>">
        <select name="status">
          <?php foreach ($statusFilterLabels as $statusKey => $statusLabelOption): ?>
            <option value="<?= esc((string) $statusKey, 'attr') ?>" <?= (string) ($filters['status'] ?? '') === (string) $statusKey ? 'selected' : '' ?>>
              <?= esc((string) $statusLabelOption) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button type="submit">Go</button>
      </form>

      <div class="inv-left-list">
        <?php if ($invoices === []): ?>
          <div class="inv-left-empty">No <?= esc(strtolower((string) ($docConfig['plural'] ?? 'invoices'))) ?> found.</div>
        <?php else: ?>
          <?php foreach ($invoices as $inv): ?>
            <?php
              $id = (int) ($inv['id'] ?? 0);
              $isActive = $selectedInvoiceId === $id;
              $rowStatus = $computeStatus($inv);
              $amountText = number_format((float) ($inv['total_amount'] ?? 0), 2);
              $dateText = !empty($inv['invoice_date']) ? date('d/m/Y', strtotime((string) $inv['invoice_date'])) : '-';
              $nextDateText = !empty($inv['next_invoice_date']) ? date('d/m/Y', strtotime((string) $inv['next_invoice_date'])) : '-';
              $rowType = strtolower(trim((string) ($inv['transaction_type'] ?? 'invoice')));
              if (! in_array($rowType, ['invoice', 'credit_note', 'debit_note', 'bill', 'vendor_credit'], true)) {
                  $rowType = 'invoice';
              }
              $rowUrl = $buildShowUrl($id, $rowType);
            ?>
            <div class="inv-left-row <?= $isActive ? 'active' : '' ?>" data-url="<?= esc($rowUrl, 'attr') ?>">
              <div class="inv-left-row-main">
                <div class="inv-left-row-customer"><?= esc((string) ($inv['customer_name'] ?? '-')) ?></div>
                <div class="inv-left-row-amount">Rs.<?= esc($amountText) ?></div>
              </div>
              <div class="inv-left-row-sub">
                <span class="inv-left-row-code"><?= esc((string) ($isRecurringContext ? ($inv['profile_name'] ?? $inv['invoice_number'] ?? '-') : ($inv['invoice_number'] ?? '-'))) ?></span>
                <span class="inv-left-row-date"><?= esc($isRecurringContext ? ((string) ($inv['frequency'] ?? '-')) : $dateText) ?></span>
              </div>
              <div class="inv-left-row-status <?= esc((string) ($rowStatus['class'] ?? 'is-open')) ?>">
                <?= esc((string) ($rowStatus['label'] ?? 'OPEN')) ?>
                <?php if ($isRecurringContext && $nextDateText !== '-'): ?>
                  <span class="inv-left-row-date d-block">Next on <?= esc($nextDateText) ?></span>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </aside>

    <section class="inv-detail-right">
      <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success py-2 px-3 mb-2"><?= esc((string) session()->getFlashdata('success')) ?></div>
      <?php endif; ?>
      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2 px-3 mb-2"><?= esc((string) session()->getFlashdata('error')) ?></div>
      <?php endif; ?>

      <div class="inv-right-head">
        <div>
          <div class="inv-branch-line">Branch: <?= esc((string) ($invoice['branch'] ?? 'Head Office')) ?></div>
          <div class="inv-doc-title-wrap">
            <h3 class="inv-doc-no"><?= esc((string) ($invoice['invoice_number'] ?? '-')) ?></h3>
            <span class="inv-status-pill <?= esc($statusClass) ?>"><?= esc($statusLabel) ?></span>
          </div>
        </div>
        <div class="inv-right-actions">
          <?php if ($canEdit): ?>
            <a href="<?= $editUrl ?>" class="inv-action-link"><i class="fas fa-pen"></i><span>Edit</span></a>
          <?php endif; ?>
          <?php if ($isRecurringContext): ?>
            <button type="button" class="inv-action-link js-soon" data-label="<?= $docType === 'recurring_bill' ? 'Create Bill' : 'Create Invoice' ?>">
              <i class="fas fa-file-invoice"></i><span><?= $docType === 'recurring_bill' ? 'Create Bill' : 'Create Invoice' ?></span>
            </button>
          <?php endif; ?>
          <?php if ($canSubmitApproval): ?>
            <form method="post" action="<?= esc($submitApprovalUrl, 'attr') ?>" class="inv-inline-form">
              <?= csrf_field() ?>
              <input type="hidden" name="return_url" value="<?= esc($returnUrl, 'attr') ?>">
              <button type="submit" class="inv-action-link"><i class="fas fa-check-circle"></i><span>Submit for Approval</span></button>
            </form>
          <?php endif; ?>
          <?php if ($canApprove): ?>
            <form method="post" action="<?= esc($approveUrl, 'attr') ?>" class="inv-inline-form">
              <?= csrf_field() ?>
              <input type="hidden" name="return_url" value="<?= esc($returnUrl, 'attr') ?>">
              <button type="submit" class="inv-action-link"><i class="fas fa-user-check"></i><span>Approve</span></button>
            </form>
            <button type="button" class="inv-action-link" data-inv-modal-open="invRejectModal">
              <i class="fas fa-times-circle"></i><span>Reject</span>
            </button>
          <?php endif; ?>
          <?php if ($canMarkSent): ?>
            <form method="post" action="<?= esc($markSentUrl, 'attr') ?>" class="inv-inline-form">
              <?= csrf_field() ?>
              <input type="hidden" name="return_url" value="<?= esc($returnUrl, 'attr') ?>">
              <button type="submit" class="inv-action-link"><i class="fas fa-paper-plane"></i><span>Mark As Sent</span></button>
            </form>
          <?php endif; ?>
          <a href="<?= $pdfPreviewUrl ?>" target="_blank" class="inv-action-link"><i class="fas fa-print"></i><span>PDF / Print</span></a>
          <a href="<?= $pdfDownloadUrl ?>" class="inv-action-link"><i class="fas fa-file-download"></i><span>Download PDF</span></a>
          <?php if ($canRecordPayment): ?>
            <button type="button" class="inv-action-link" data-inv-modal-open="invRecordPaymentModal">
              <i class="fas fa-rupee-sign"></i><span>Record Payment</span>
            </button>
          <?php elseif ($canRecordPaymentBill): ?>
            <a href="<?= esc($recordPaymentBillUrl, 'attr') ?>" class="inv-action-link">
              <i class="fas fa-rupee-sign"></i><span>Record Payment</span>
            </a>
          <?php endif; ?>

          <div class="inv-action-menu-wrap">
            <button type="button" id="inv_action_menu_btn" class="inv-action-kebab" aria-label="<?= esc((string) ($docConfig['singular'] ?? 'Invoice')) ?> actions">
              <span class="inv-kebab-dots" aria-hidden="true"><span></span><span></span><span></span></span>
            </button>
            <div id="inv_action_menu" class="inv-action-menu hidden">
              <?php if ($isBillContext): ?>
                <a class="inv-action-menu-item" href="<?= site_url('purchase/vendor-credits/new?from_bill_id=' . $invoiceId) ?>">
                  <i class="far fa-file-alt"></i><span>Create Vendor Credits</span>
                </a>
                <a class="inv-action-menu-item" href="<?= $makeRecurringUrl ?>"><i class="fas fa-sync-alt"></i><span>Make Recurring</span></a>
                <a class="inv-action-menu-item" href="<?= site_url('purchase/bills/new?clone_id=' . $invoiceId) ?>"><i class="far fa-clone"></i><span>Clone</span></a>
                <?php if ($canRecordPaymentBill): ?>
                  <a class="inv-action-menu-item" href="<?= esc($recordPaymentBillUrl, 'attr') ?>"><i class="fas fa-rupee-sign"></i><span>Record Payment</span></a>
                <?php endif; ?>
                <a class="inv-action-menu-item" href="#inv_journal_section"><i class="fas fa-book"></i><span>View Journal</span></a>
                <div class="inv-action-menu-divider"></div>
                <form method="POST" action="<?= $deleteUrl ?>" onsubmit="return confirm('Delete this <?= esc(strtolower((string) ($docConfig['singular'] ?? 'invoice'))) ?>?')">
                  <?= csrf_field() ?>
                  <button type="submit" class="inv-action-menu-item text-danger"><i class="fas fa-trash-alt"></i><span>Delete</span></button>
                </form>
              <?php elseif ($isVendorCreditContext): ?>
                <form method="post" action="<?= esc($vendorCreditRefundUrl, 'attr') ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="return_url" value="<?= esc($returnUrl, 'attr') ?>">
                  <button type="submit" class="inv-action-menu-item">
                    <i class="fas fa-undo"></i><span>Refund</span>
                  </button>
                </form>
                <form method="post" action="<?= esc($vendorCreditVoidUrl, 'attr') ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="return_url" value="<?= esc($returnUrl, 'attr') ?>">
                  <button type="submit" class="inv-action-menu-item">
                    <i class="fas fa-ban"></i><span>Void</span>
                  </button>
                </form>
                <a class="inv-action-menu-item" href="<?= site_url('purchase/vendor-credits/new?clone_id=' . $invoiceId) ?>"><i class="far fa-clone"></i><span>Clone</span></a>
                <a class="inv-action-menu-item" href="#inv_journal_section"><i class="fas fa-book"></i><span>View Journal</span></a>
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
                  <button type="button" class="inv-action-menu-item js-soon" data-label="<?= $docType === 'recurring_bill' ? 'Create Bill' : 'Create Invoice' ?>">
                    <i class="fas fa-file-invoice"></i><span><?= $docType === 'recurring_bill' ? 'Create Bill' : 'Create Invoice' ?></span>
                  </button>
                <?php endif; ?>
                <?php if ($canEdit): ?>
                  <a class="inv-action-menu-item" href="<?= $editUrl ?>"><i class="fas fa-pen"></i><span>Edit <?= esc((string) ($docConfig['singular'] ?? 'Invoice')) ?></span></a>
                <?php endif; ?>
                <a class="inv-action-menu-item" href="<?= $pdfDownloadUrl ?>"><i class="fas fa-file-pdf"></i><span>Download PDF</span></a>
                <?php if ($canRecordPayment): ?>
                  <button type="button" class="inv-action-menu-item" data-inv-modal-open="invRecordPaymentModal">
                    <i class="fas fa-rupee-sign"></i><span>Record Payment</span>
                  </button>
                <?php endif; ?>
                <?php if ($canWriteOff): ?>
                  <button type="button" class="inv-action-menu-item" data-inv-modal-open="invWriteOffModal">
                    <i class="fas fa-file-invoice-dollar"></i><span>Write Off</span>
                  </button>
                <?php endif; ?>
                <?php if ($canCancelWriteOff): ?>
                  <form method="post" action="<?= esc($cancelWriteOffUrl, 'attr') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return_url" value="<?= esc($returnUrl, 'attr') ?>">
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
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <?php if ($showApprovalMeta): ?>
        <div class="inv-approval-meta">
          <span><strong>Submitted by:</strong> <?= esc($submittedByName !== '' ? $submittedByName : '-') ?></span>
          <span><strong>Approved by:</strong> <?= esc($approvedByName !== '' ? $approvedByName : '-') ?></span>
          <?php if ($approvalLevelText !== ''): ?>
            <span><strong>Current:</strong> <?= esc($approvalLevelText) ?></span>
          <?php endif; ?>
          <a href="#inv_approval_timeline" class="inv-approval-meta-link">View Approval Details</a>
        </div>
      <?php endif; ?>

      <div class="inv-preview-toolbar">
        <div><strong><?= esc($partyLabel) ?>:</strong> <?= esc((string) ($invoice['customer_name'] ?? '-')) ?></div>
        <div><strong><?= esc((string) ($docConfig['date_label'] ?? 'Invoice Date')) ?>:</strong> <?= !empty($invoice['invoice_date']) ? date('d M Y', strtotime((string) $invoice['invoice_date'])) : '-' ?></div>
        <?php if (! empty($docConfig['show_terms_due'])): ?>
        <div><strong><?= esc((string) ($docConfig['due_date_label'] ?? 'Due Date')) ?>:</strong> <?= !empty($invoice['due_date']) ? date('d M Y', strtotime((string) $invoice['due_date'])) : '-' ?></div>
        <?php endif; ?>
      </div>

      <div class="inv-preview-panel inv-preview-panel-has-tools">
        <div class="inv-preview-tools">
          <div class="inv-preview-customize">
            <button type="button" id="inv_preview_customize_btn" class="inv-preview-customize-btn">
              <i class="fas fa-cog"></i><span>Customize</span><span class="inv-new-caret">&#9662;</span>
            </button>
            <div id="inv_preview_customize_menu" class="inv-preview-customize-menu hidden">
              <button type="button" id="inv_change_template_btn" class="inv-preview-customize-item"><span>Change Template</span></button>
              <a href="<?= site_url('sales/invoices/template-settings') ?>" class="inv-preview-customize-item"><span>Edit Template</span></a>
              <a href="<?= $pdfPreviewUrl ?>" target="_blank" class="inv-preview-customize-item"><span>Print Options</span></a>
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

        <iframe src="<?= esc($pdfPreviewUrl, 'attr') ?>" title="<?= esc((string) ($docConfig['singular'] ?? 'Invoice')) ?> PDF Preview" loading="lazy"></iframe>
      </div>

      <?php
        $customFieldRows = [];
        foreach ($customFieldDefinitions as $field) {
            $fieldKey = (string) ($field['key'] ?? '');
            if ($fieldKey === '') {
                continue;
            }
            $label = (string) ($field['label'] ?? $fieldKey);
            $value = trim((string) ($customFieldValues[$fieldKey] ?? ''));
            $isRequired = ! empty($field['required']);
            if ($value === '' && ! $isRequired) {
                continue;
            }
            $customFieldRows[] = [
                'label' => $label,
                'value' => $value,
            ];
        }
      ?>
      <?php if ($customFieldRows !== []): ?>
        <div class="inv-custom-fields">
          <h6>Additional Fields</h6>
          <div class="inv-custom-fields-grid">
            <?php foreach ($customFieldRows as $row): ?>
              <div class="inv-custom-field">
                <span class="inv-custom-field-label"><?= esc((string) $row['label']) ?></span>
                <span class="inv-custom-field-value"><?= esc($row['value'] !== '' ? $row['value'] : '-') ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="inv-totals-strip">
        <div><span>Sub Total</span><strong>Rs.<?= number_format((float) ($invoice['sub_total'] ?? 0), 2) ?></strong></div>
        <div><span>Total</span><strong>Rs.<?= number_format((float) ($invoice['total_amount'] ?? 0), 2) ?></strong></div>
        <div><span>Balance Due</span><strong>Rs.<?= number_format((float) ($invoice['balance_due'] ?? 0), 2) ?></strong></div>
      </div>

      <?php if ($showWorkflowGrid): ?>
        <div class="inv-workflow-grid">
          <div class="inv-workflow-card">
            <h6>Payments</h6>
            <?php if ($payments === []): ?>
              <div class="text-muted small">No payments recorded yet.</div>
            <?php else: ?>
              <div class="inv-mini-table-wrap">
                <table class="inv-mini-table">
                  <thead>
                    <tr>
                      <th>Date</th>
                      <th>Mode</th>
                      <th class="text-end">Amount</th>
                      <th>Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($payments as $payment): ?>
                      <tr>
                        <td><?= ! empty($payment['payment_date']) ? esc(date('d M Y', strtotime((string) $payment['payment_date']))) : '-' ?></td>
                        <td><?= esc((string) ($payment['payment_mode'] ?? '-')) ?></td>
                        <td class="text-end">Rs.<?= number_format((float) ($payment['amount'] ?? 0), 2) ?></td>
                        <td><?= esc(strtoupper((string) ($payment['status'] ?? 'completed'))) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>

          <div class="inv-workflow-card" id="inv_approval_timeline">
            <h6>Approval & Audit Timeline</h6>
            <?php if ($workflowEvents === []): ?>
              <div class="text-muted small">No workflow events yet.</div>
            <?php else: ?>
              <ul class="inv-event-list">
                <?php foreach ($workflowEvents as $event): ?>
                  <?php
                    $eventType = str_replace('_', ' ', (string) ($event['event_type'] ?? 'event'));
                    $eventType = ucwords($eventType);
                    $fromStatus = trim((string) ($event['from_status'] ?? ''));
                    $toStatus = trim((string) ($event['to_status'] ?? ''));
                    $remarks = trim((string) ($event['remarks'] ?? ''));
                    $actor = trim((string) ($event['acted_by_name'] ?? 'System User'));
                    $createdAt = trim((string) ($event['created_at'] ?? ''));
                  ?>
                  <li>
                    <div class="inv-event-title"><?= esc($eventType) ?></div>
                    <div class="inv-event-meta">
                      <?php if ($fromStatus !== '' || $toStatus !== ''): ?>
                        <span><?= esc(strtoupper($fromStatus !== '' ? $fromStatus : '-')) ?> -> <?= esc(strtoupper($toStatus !== '' ? $toStatus : '-')) ?></span>
                      <?php endif; ?>
                      <span>By <?= esc($actor !== '' ? $actor : 'System User') ?></span>
                      <?php if ($createdAt !== ''): ?>
                        <span><?= esc(date('d M Y H:i', strtotime($createdAt))) ?></span>
                      <?php endif; ?>
                    </div>
                    <?php if ($remarks !== ''): ?>
                      <div class="inv-event-remarks"><?= esc($remarks) ?></div>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($isBillContext || $isVendorCreditContext): ?>
        <?php
          $journalLines = [];
          $journalTotal = (float) ($invoice['total_amount'] ?? 0);
          $journalBranch = (string) ($invoice['branch'] ?? 'Head Office');
          if ($journalTotal > 0) {
              if ($isBillContext) {
                  $journalLines[] = ['account' => 'Expense', 'branch' => $journalBranch, 'debit' => $journalTotal, 'credit' => 0];
                  $journalLines[] = ['account' => 'Accounts Payable', 'branch' => $journalBranch, 'debit' => 0, 'credit' => $journalTotal];
              } else {
                  $journalLines[] = ['account' => 'Accounts Payable', 'branch' => $journalBranch, 'debit' => $journalTotal, 'credit' => 0];
                  $journalLines[] = ['account' => 'Vendor Credits', 'branch' => $journalBranch, 'debit' => 0, 'credit' => $journalTotal];
              }
          }
        ?>
        <div class="inv-journal-section" id="inv_journal_section">
          <h6>Journal</h6>
          <?php if ($journalLines === []): ?>
            <div class="text-muted small">No journal entries available.</div>
          <?php else: ?>
            <table class="inv-journal-table">
              <thead>
                <tr>
                  <th>Account</th>
                  <th>Branch</th>
                  <th class="text-end">Debit</th>
                  <th class="text-end">Credit</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($journalLines as $line): ?>
                  <tr>
                    <td><?= esc((string) $line['account']) ?></td>
                    <td><?= esc((string) $line['branch']) ?></td>
                    <td class="text-end"><?= $line['debit'] > 0 ? 'Rs.' . number_format((float) $line['debit'], 2) : '-' ?></td>
                    <td class="text-end"><?= $line['credit'] > 0 ? 'Rs.' . number_format((float) $line['credit'], 2) : '-' ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>

<?php if ($isInvoiceContext): ?>
  <div class="modal fade inv-side-payment-modal" id="invRecordPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
      <div class="modal-content">
        <form method="post" action="<?= esc($recordPaymentUrl, 'attr') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="return_url" value="<?= esc($returnUrl, 'attr') ?>">
          <div class="modal-header">
            <h5 class="modal-title">Record Payment</h5>
            <button type="button" class="btn-close" data-inv-modal-close aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="mb-2">
              <label class="form-label">Payment Date</label>
              <input type="date" name="payment_date" class="form-control" value="<?= esc(date('Y-m-d'), 'attr') ?>" required>
            </div>
            <div class="mb-2">
              <label class="form-label">Amount</label>
              <input type="number" step="0.01" min="0.01" max="<?= esc(number_format((float) ($invoice['balance_due'] ?? 0), 2, '.', ''), 'attr') ?>" name="amount" class="form-control" required>
            </div>
            <div class="mb-2 form-check">
              <input type="checkbox" value="1" class="form-check-input" id="inv_mark_initiated_only" name="mark_initiated_only">
              <label class="form-check-label" for="inv_mark_initiated_only">Mark payment as initiated only</label>
            </div>
            <div class="mb-2">
              <label class="form-label">Payment Mode</label>
              <select name="payment_mode" class="form-select">
                <option value="">Select</option>
                <option value="cash">Cash</option>
                <option value="bank_transfer">Bank Transfer</option>
                <option value="upi">UPI</option>
                <option value="cheque">Cheque</option>
                <option value="card">Card</option>
              </select>
            </div>
            <div class="mb-2">
              <label class="form-label">Reference Number</label>
              <input type="text" name="reference_number" class="form-control" maxlength="100">
            </div>
            <div class="mb-0">
              <label class="form-label">Notes</label>
              <textarea name="notes" class="form-control" rows="2" maxlength="1000"></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <?php if ($canWriteOff): ?>
              <button type="button" class="btn btn-outline-danger me-auto" data-inv-modal-open="invWriteOffModal">Write Off</button>
            <?php endif; ?>
            <button type="button" class="btn btn-light" data-inv-modal-close>Cancel</button>
            <button type="submit" class="btn btn-success">Save Payment</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="invWriteOffModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <form method="post" action="<?= esc($writeOffUrl, 'attr') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="return_url" value="<?= esc($returnUrl, 'attr') ?>">
          <div class="modal-header">
            <h5 class="modal-title">Write Off <?= esc((string) ($docConfig['singular'] ?? 'Invoice')) ?></h5>
            <button type="button" class="btn-close" data-inv-modal-close aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="mb-2 small text-muted">Balance Due: Rs.<?= number_format((float) ($invoice['balance_due'] ?? 0), 2) ?></div>
            <div class="mb-2">
              <label class="form-label">Write Off Date</label>
              <input type="date" name="write_off_date" class="form-control" value="<?= esc(date('Y-m-d'), 'attr') ?>" required>
            </div>
            <label class="form-label">Reason</label>
            <textarea name="write_off_reason" class="form-control" rows="3" maxlength="1500" required></textarea>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light" data-inv-modal-close>Cancel</button>
            <button type="submit" class="btn btn-danger">Write It Off</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="invRejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <form method="post" action="<?= esc($rejectUrl, 'attr') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="return_url" value="<?= esc($returnUrl, 'attr') ?>">
          <div class="modal-header">
            <h5 class="modal-title">Reject Approval</h5>
            <button type="button" class="btn-close" data-inv-modal-close aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <label class="form-label">Remarks</label>
            <textarea name="remarks" class="form-control" rows="3" maxlength="1000" required></textarea>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light" data-inv-modal-close>Cancel</button>
            <button type="submit" class="btn btn-warning">Reject</button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endif; ?>

<style>
.inv-detail-page { padding: 10px 12px; min-width: 0; }
.inv-detail-shell {
  display: grid;
  grid-template-columns: minmax(280px, 320px) minmax(0, 1fr);
  min-height: calc(100vh - 170px);
  background: #fff;
  border: 1px solid #dbe1ea;
  border-radius: 8px;
  overflow: visible;
  width: 100%;
  max-width: 100%;
  min-width: 0;
}

.inv-detail-left {
  border-right: 1px solid #e5e7eb;
  background: #f8fafc;
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.inv-left-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 10px;
  border-bottom: 1px solid #e5e7eb;
  background: #fff;
  gap: 8px;
}
.inv-left-title-wrap { position: relative; }
.inv-left-title-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  border: none;
  background: transparent;
  color: #111827;
  font-size: 14px;
  font-weight: 600;
  padding: 0;
}
.inv-left-caret { color: #6b7280; font-size: 11px; line-height: 1; }
.inv-left-title-menu {
  position: absolute;
  top: calc(100% + 6px);
  left: 0;
  width: 166px;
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

.inv-left-actions { display: flex; align-items: center; gap: 6px; margin-left: auto; }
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
.inv-left-icon-btn,
.inv-action-kebab {
  width: 28px;
  height: 24px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  background: #fff;
  color: #334155;
  line-height: 1;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.inv-kebab-dots { display: inline-flex; align-items: center; justify-content: center; gap: 3px; }
.inv-kebab-dots span { width: 3px; height: 3px; border-radius: 999px; background: currentColor; display: block; }

.inv-left-menu,
.inv-action-menu {
  position: absolute;
  top: calc(100% + 6px);
  right: 0;
  width: 220px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  background: #fff;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.16);
  z-index: 120;
  padding: 6px 0;
  max-height: min(420px, calc(100vh - 140px));
  overflow-y: auto;
  overscroll-behavior: contain;
}
.inv-left-menu {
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
.inv-left-menu.hidden,
.inv-action-menu.hidden { display: none; }
.inv-left-menu.open-up,
.inv-action-menu.open-up {
  top: auto;
  bottom: calc(100% + 6px);
}
.inv-left-menu-divider { border-top: 1px solid #eef2f7; margin: 5px 0; }
.inv-left-menu-row { position: relative; }
.inv-left-menu-item,
.inv-action-menu-item {
  width: 100%;
  border: none;
  background: transparent;
  display: flex;
  align-items: center;
  justify-content: flex-start;
  gap: 10px;
  padding: 8px 12px;
  text-align: left;
  text-decoration: none;
  color: #374151;
  font-size: 13px;
}
.inv-left-menu-item { justify-content: space-between; }
.inv-left-menu-label { display: inline-flex; align-items: center; gap: 8px; }
.inv-glyph { width: 14px; color: #6b7280; text-align: center; font-size: 12px; line-height: 1; flex: 0 0 14px; }
.inv-submenu-caret { color: #94a3b8; font-size: 11px; }
.inv-action-menu-item i { width: 14px; color: #6b7280; text-align: center; }
.inv-left-menu-item:hover,
.inv-action-menu-item:hover { background: #eff6ff; color: #1d4ed8; }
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
.inv-action-menu-wrap { position: relative; }
.inv-action-menu-divider { border-top: 1px solid #eef2f7; margin: 6px 0; }

.inv-left-filters {
  display: grid;
  grid-template-columns: 1fr 86px 40px;
  gap: 6px;
  padding: 10px;
  border-bottom: 1px solid #e5e7eb;
  background: #fff;
}
.inv-left-filters input,
.inv-left-filters select,
.inv-left-filters button {
  height: 30px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
}
.inv-left-filters input,
.inv-left-filters select { padding: 4px 8px; }
.inv-left-filters select {
  -webkit-appearance: none;
  -moz-appearance: none;
  appearance: none;
  background-image: linear-gradient(45deg, transparent 50%, #6b7280 50%), linear-gradient(135deg, #6b7280 50%, transparent 50%);
  background-position: calc(100% - 13px) calc(50% - 2px), calc(100% - 8px) calc(50% - 2px);
  background-size: 5px 5px, 5px 5px;
  background-repeat: no-repeat;
  padding-right: 24px;
}
.inv-left-filters button { background: #111827; color: #fff; }

.inv-left-list { overflow: auto; background: #fff; }
.inv-left-empty { padding: 18px 12px; color: #6b7280; font-size: 13px; }
.inv-left-row {
  padding: 10px 11px;
  border-bottom: 1px solid #f1f5f9;
  cursor: pointer;
}
.inv-left-row:hover { background: #f8fbff; }
.inv-left-row.active { background: #eff6ff; border-left: 2px solid #2563eb; padding-left: 9px; }
.inv-left-row-main {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}
.inv-left-row-customer {
  color: #111827;
  font-size: 12px;
  font-weight: 600;
  max-width: 170px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.inv-left-row-amount { color: #111827; font-size: 12px; font-weight: 600; }
.inv-left-row-sub {
  margin-top: 3px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}
.inv-left-row-code { color: #2563eb; font-size: 11px; }
.inv-left-row-date { color: #6b7280; font-size: 11px; }
.inv-left-row-status { margin-top: 2px; font-size: 10px; font-weight: 600; }

.inv-left-row-status.is-paid { color: #16a34a; }
.inv-left-row-status.is-overdue { color: #dc2626; }
.inv-left-row-status.is-draft { color: #6b7280; }
.inv-left-row-status.is-today { color: #ea580c; }
.inv-left-row-status.is-open { color: #2563eb; }

.inv-detail-right {
  background: #f3f4f6;
  display: flex;
  flex-direction: column;
  padding: 10px;
  overflow: auto;
  min-width: 0;
}
.inv-right-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 10px 12px;
}
.inv-approval-meta {
  margin-top: 8px;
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
.inv-doc-title-wrap { display: flex; align-items: center; gap: 8px; margin-top: 2px; }
.inv-doc-no { margin: 0; font-size: 28px; line-height: 1.1; color: #111827; }
.inv-status-pill {
  font-size: 11px;
  font-weight: 600;
  padding: 5px 9px;
  border-radius: 20px;
  display: inline-flex;
  align-items: center;
}
.inv-status-pill.is-paid { background: #ecfdf3; color: #15803d; }
.inv-status-pill.is-overdue { background: #fef2f2; color: #b91c1c; }
.inv-status-pill.is-draft { background: #f3f4f6; color: #475569; }
.inv-status-pill.is-today { background: #fff7ed; color: #c2410c; }
.inv-status-pill.is-open { background: #eff6ff; color: #1d4ed8; }

.inv-right-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 10px;
  max-width: 60%;
}
.inv-action-link {
  border: none;
  background: transparent;
  color: #374151;
  font-size: 13px;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 2px 0;
}
.inv-action-link i { color: #6b7280; font-size: 11px; }
.inv-action-link:hover { color: #111827; text-decoration: underline; }

.inv-preview-toolbar {
  margin-top: 10px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 8px 12px;
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 18px;
  font-size: 12px;
  color: #334155;
}

.inv-preview-panel {
  margin-top: 10px;
  background: #fff;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  position: relative;
  padding: 48px 12px 12px;
  overflow-x: auto;
}
.inv-preview-tools {
  position: absolute;
  top: 10px;
  right: 10px;
  z-index: 25;
}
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
  z-index: 40;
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
  z-index: 35;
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
.inv-preview-panel iframe {
  width: 100%;
  height: clamp(680px, 78vh, 1100px);
  min-height: 0;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  background: #fff;
}

.inv-totals-strip {
  margin-top: 10px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 10px 12px;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
}
.inv-totals-strip div {
  display: flex;
  flex-direction: column;
  gap: 4px;
  font-size: 12px;
  color: #6b7280;
}
.inv-totals-strip strong { color: #111827; font-size: 18px; line-height: 1.2; }
.inv-custom-fields {
  margin-top: 12px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 12px;
}
.inv-custom-fields h6 {
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #6b7280;
  margin-bottom: 8px;
}
.inv-custom-fields-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 10px;
}
.inv-custom-field {
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  padding: 8px 10px;
  background: #f9fafb;
}
.inv-custom-field-label {
  font-size: 10px;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  color: #6b7280;
  display: block;
}
.inv-custom-field-value {
  font-size: 13px;
  color: #111827;
  font-weight: 600;
}
.inv-journal-section {
  margin-top: 12px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 12px;
}
.inv-journal-section h6 {
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #6b7280;
  margin-bottom: 8px;
}
.inv-journal-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
}
.inv-journal-table th,
.inv-journal-table td {
  padding: 6px 8px;
  border-bottom: 1px solid #eef2f7;
}
.inv-journal-table th {
  text-align: left;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  font-size: 11px;
}
.inv-inline-form { margin: 0; display: inline-flex; }

/* Fallback modal styles for pages where bootstrap modal CSS/JS is not active. */
.modal {
  position: fixed;
  inset: 0;
  z-index: 1050;
  display: none;
  overflow-x: hidden;
  overflow-y: auto;
  background: rgba(15, 23, 42, 0.42);
}
.modal.show { display: block; }
.modal-dialog {
  position: relative;
  width: auto;
  margin: 1.75rem auto;
  max-width: 520px;
}
.modal-dialog-scrollable {
  max-height: calc(100vh - 2rem);
}
.modal-content {
  position: relative;
  display: flex;
  flex-direction: column;
  background: #fff;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  box-shadow: 0 20px 44px rgba(15, 23, 42, 0.22);
}
.modal-header,
.modal-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 12px 14px;
  border-bottom: 1px solid #e5e7eb;
}
.modal-footer {
  border-top: 1px solid #e5e7eb;
  border-bottom: none;
  justify-content: flex-end;
}
.modal-body {
  padding: 12px 14px;
}
.btn-close {
  border: none;
  background: transparent;
  font-size: 20px;
  line-height: 1;
  color: #ef4444;
}
.inv-side-payment-modal .modal-dialog {
  margin: 0 0 0 auto;
  width: min(420px, 100vw);
  max-width: min(420px, 100vw);
  height: 100vh;
  transform: translateX(100%);
  transition: transform .22s ease;
}
.inv-side-payment-modal.show .modal-dialog {
  transform: translateX(0);
}
.inv-side-payment-modal .modal-content {
  height: 100vh;
  border-radius: 0;
  border-left: 1px solid #e5e7eb;
}
.inv-side-payment-modal .modal-header,
.inv-side-payment-modal .modal-footer {
  border-radius: 0;
}
.inv-side-payment-modal .modal-body {
  overflow-y: auto;
}
.inv-workflow-grid {
  margin-top: 10px;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}
.inv-workflow-card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 10px 12px;
}
.inv-workflow-card h6 {
  margin: 0 0 8px;
  font-size: 13px;
  font-weight: 700;
  color: #111827;
}
.inv-mini-table-wrap {
  max-height: 220px;
  overflow: auto;
}
.inv-mini-table {
  width: 100%;
  border-collapse: collapse;
}
.inv-mini-table th,
.inv-mini-table td {
  border-bottom: 1px solid #eef2f7;
  padding: 6px 4px;
  font-size: 12px;
  color: #334155;
}
.inv-mini-table th {
  text-transform: uppercase;
  font-size: 11px;
  letter-spacing: .02em;
  color: #64748b;
}
.inv-event-list {
  list-style: none;
  margin: 0;
  padding: 0;
  max-height: 220px;
  overflow: auto;
}
.inv-event-list li {
  padding: 7px 0;
  border-bottom: 1px solid #eef2f7;
}
.inv-event-list li:last-child { border-bottom: none; }
.inv-event-title {
  font-size: 12px;
  font-weight: 600;
  color: #0f172a;
}
.inv-event-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 2px;
  font-size: 11px;
  color: #64748b;
}
.inv-event-remarks {
  margin-top: 4px;
  font-size: 12px;
  color: #334155;
}

@media (max-width: 1200px) {
  .inv-detail-shell { grid-template-columns: 1fr; }
  .inv-detail-left { border-right: none; border-bottom: 1px solid #e5e7eb; max-height: 44vh; }
  .inv-right-actions { max-width: 100%; justify-content: flex-start; }
  .inv-doc-no { font-size: 24px; }
  .inv-totals-strip { grid-template-columns: 1fr; }
  .inv-workflow-grid { grid-template-columns: 1fr; }
  .inv-left-head { flex-wrap: wrap; }
  .inv-left-actions { margin-left: 0; width: 100%; justify-content: flex-end; }
  .inv-left-filters { grid-template-columns: 1fr 1fr; }
  .inv-left-filters button { grid-column: span 2; }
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
  .inv-detail-page { padding: 8px; }
  .inv-left-head { padding: 8px; }
  .inv-left-title-btn { font-size: 13px; }
  .inv-left-actions { justify-content: flex-start; }
  .inv-new-menu {
    width: min(240px, calc(100vw - 22px));
  }
  .inv-left-filters { grid-template-columns: 1fr; }
  .inv-left-filters button { grid-column: auto; }
  .inv-left-row {
    padding: 8px 9px;
  }
  .inv-left-row-main,
  .inv-left-row-sub {
    gap: 6px;
  }
  .inv-left-row-customer {
    max-width: 52vw;
  }
  .inv-detail-right { padding: 8px; }
  .inv-right-head { flex-direction: column; padding: 8px 10px; }
  .inv-approval-meta { gap: 8px; }
  .inv-approval-meta-link { margin-left: 0; width: 100%; }
  .inv-doc-no { font-size: 20px; }
  .inv-doc-title-wrap { flex-wrap: wrap; }
  .inv-preview-panel { padding: 46px 8px 8px; }
  .inv-template-picker {
    right: 6px;
    width: min(260px, calc(100vw - 46px));
  }
  .inv-preview-panel iframe {
    height: clamp(520px, 70vh, 860px);
  }
  .inv-side-payment-modal .modal-dialog {
    width: 100vw;
    max-width: 100vw;
  }
}
</style>

<script>
document.querySelectorAll('.inv-left-row').forEach((row) => {
  row.addEventListener('click', function (event) {
    if (event.target.closest('a,button,input,select,label,form')) {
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
const modalOpenTriggers = Array.from(document.querySelectorAll('[data-inv-modal-open]'));
const modalRoots = Array.from(document.querySelectorAll('.modal'));

const closeAllInvModals = function() {
  modalRoots.forEach((modal) => {
    modal.classList.remove('show');
    modal.setAttribute('aria-hidden', 'true');
  });
  document.body.classList.remove('inv-modal-open');
  document.body.style.overflow = '';
};

const openInvModal = function(modalId) {
  const modal = document.getElementById(modalId);
  if (!modal) {
    return;
  }
  closeAllInvModals();
  modal.classList.add('show');
  modal.setAttribute('aria-hidden', 'false');
  document.body.classList.add('inv-modal-open');
  document.body.style.overflow = 'hidden';
};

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

newBtn?.addEventListener('click', function (event) {
  event.preventDefault();
  event.stopPropagation();
  const willOpen = newMenu?.classList.contains('hidden');
  closeAllMenus();
  if (willOpen) {
    newMenu?.classList.remove('hidden');
    positionFloatingMenu(newMenu, newBtn);
  }
});
leftMenuBtn?.addEventListener('click', function (event) {
  event.preventDefault();
  event.stopPropagation();
  const willOpen = leftMenu?.classList.contains('hidden');
  closeAllMenus();
  if (willOpen) {
    leftMenu?.classList.remove('hidden');
    positionFloatingMenu(leftMenu, leftMenuBtn);
  }
});
leftTitleBtn?.addEventListener('click', function (event) {
  event.preventDefault();
  event.stopPropagation();
  const willOpen = leftTitleMenu?.classList.contains('hidden');
  closeAllMenus();
  if (willOpen) {
    leftTitleMenu?.classList.remove('hidden');
    positionFloatingMenu(leftTitleMenu, leftTitleBtn);
  }
});
actionMenuBtn?.addEventListener('click', function (event) {
  event.preventDefault();
  event.stopPropagation();
  const willOpen = actionMenu?.classList.contains('hidden');
  closeAllMenus();
  if (willOpen) {
    actionMenu?.classList.remove('hidden');
    positionFloatingMenu(actionMenu, actionMenuBtn);
  }
});

previewCustomizeBtn?.addEventListener('click', function (event) {
  event.preventDefault();
  event.stopPropagation();
  const willOpen = previewCustomizeMenu?.classList.contains('hidden');
  closeAllMenus();
  if (willOpen) {
    previewCustomizeMenu?.classList.remove('hidden');
    positionFloatingMenu(previewCustomizeMenu, previewCustomizeBtn);
  }
});

changeTemplateBtn?.addEventListener('click', function (event) {
  event.preventDefault();
  event.stopPropagation();
  previewCustomizeMenu?.classList.add('hidden');
  templatePicker?.classList.toggle('hidden');
  if (!templatePicker?.classList.contains('hidden')) {
    templateSearch?.focus();
  }
});

templatePickerClose?.addEventListener('click', function (event) {
  event.preventDefault();
  templatePicker?.classList.add('hidden');
});

modalOpenTriggers.forEach((btn) => {
  btn.addEventListener('click', function (event) {
    event.preventDefault();
    event.stopPropagation();
    const modalId = String(btn.getAttribute('data-inv-modal-open') || '').trim();
    if (modalId === '') {
      return;
    }
    closeAllMenus();
    openInvModal(modalId);
  });
});

document.querySelectorAll('[data-inv-modal-close]').forEach((btn) => {
  btn.addEventListener('click', function (event) {
    event.preventDefault();
    closeAllInvModals();
  });
});

modalRoots.forEach((modal) => {
  modal.addEventListener('click', function (event) {
    if (event.target === modal) {
      closeAllInvModals();
    }
  });
});

templateSearch?.addEventListener('input', function () {
  const needle = String(templateSearch.value || '').trim().toLowerCase();
  templateCards.forEach((card) => {
    const label = String(card.getAttribute('data-template-label') || '').toLowerCase();
    card.style.display = (needle === '' || label.includes(needle)) ? '' : 'none';
  });
});

leftMenuTriggers.forEach((trigger) => {
  trigger.addEventListener('click', function (event) {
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
  trigger.addEventListener('mouseenter', function () {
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

document.addEventListener('click', function (event) {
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
    (templatePicker && templatePicker.contains(target)) ||
    target.closest('.modal')
  ) {
    return;
  }
  closeAllMenus();
});

document.addEventListener('keydown', function(event) {
  if (event.key === 'Escape') {
    closeAllInvModals();
    closeAllMenus();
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

document.querySelectorAll('.js-reset-columns').forEach((node) => {
  node.addEventListener('click', function (event) {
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
  node.addEventListener('click', function (event) {
    event.preventDefault();
    const label = String(node.getAttribute('data-label') || 'This option');
    window.alert(label + ' will be connected next.');
  });
});
</script>

<?php $this->endSection(); ?>
