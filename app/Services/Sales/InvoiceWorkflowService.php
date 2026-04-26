<?php

namespace App\Services\Sales;

use App\Models\Sales\InvoiceModel;
use App\Models\Sales\InvoicePaymentModel;
use App\Models\Sales\InvoiceWorkflowEventModel;
use CodeIgniter\Database\BaseConnection;

class InvoiceWorkflowService
{
    private const MAX_APPROVAL_LEVELS = 10;

    private InvoiceModel $invoiceModel;
    private InvoicePaymentModel $paymentModel;
    private InvoiceWorkflowEventModel $eventModel;
    private BaseConnection $db;

    public function __construct(
        ?InvoiceModel $invoiceModel = null,
        ?InvoicePaymentModel $paymentModel = null,
        ?InvoiceWorkflowEventModel $eventModel = null,
        ?BaseConnection $db = null
    ) {
        $this->invoiceModel = $invoiceModel ?? new InvoiceModel();
        $this->paymentModel = $paymentModel ?? new InvoicePaymentModel();
        $this->eventModel = $eventModel ?? new InvoiceWorkflowEventModel();
        $this->db = $db ?? \Config\Database::connect();
    }

    /**
     * @return array{
     *   enabled: bool,
     *   type: string,
     *   simple_approver_ids: array<int, int>,
     *   levels: array<int, array{level:int, approver_ids:array<int, int>}>,
     *   configured: bool
     * }
     */
    public function getApprovalSettings(): array
    {
        $settings = [
            'enabled' => false,
            'type' => 'simple',
            'simple_approver_ids' => [],
            'levels' => [],
            'configured' => false,
        ];

        if (! $this->db->tableExists('sales_document_preferences')) {
            return $settings;
        }

        $row = $this->db->table('sales_document_preferences')
            ->orderBy('id', 'ASC')
            ->limit(1)
            ->get()
            ->getRowArray();
        if (! is_array($row)) {
            return $settings;
        }

        $settings['enabled'] = (int) ($row['invoice_approval_enabled'] ?? 0) === 1;

        $type = strtolower(trim((string) ($row['invoice_approval_type'] ?? 'simple')));
        if (! in_array($type, ['simple', 'multi_level'], true)) {
            $type = 'simple';
        }
        $settings['type'] = $type;

        $settings['simple_approver_ids'] = $this->parseIdList($row['invoice_approval_simple_approver_ids'] ?? null);
        $settings['levels'] = $this->parseApprovalLevels($row['invoice_approval_levels_json'] ?? null);
        $settings['configured'] = $this->isApprovalConfigured($settings);

        return $settings;
    }

    /**
     * @param array<string, mixed> $invoice
     */
    public function canActorApprove(array $invoice, ?int $actorId): bool
    {
        $status = strtolower(trim((string) ($invoice['status'] ?? '')));
        if ($status !== 'pending_approval') {
            return false;
        }

        $currentLevel = max(1, (int) ($invoice['approval_current_level'] ?? 1));
        $chain = $this->resolveChainForInvoice($invoice);
        $level = $this->findLevel($chain['levels'], $currentLevel);
        $approverIds = $level['approver_ids'] ?? [];

        if ($approverIds === []) {
            return true;
        }

        if ($actorId === null || $actorId <= 0) {
            return false;
        }

        return in_array($actorId, $approverIds, true);
    }

    public function submitForApproval(int $invoiceId, ?int $actorId, string $actorName): void
    {
        $invoice = $this->mustLoadInvoice($invoiceId);
        $fromStatus = strtolower((string) ($invoice['status'] ?? 'draft'));
        if ($fromStatus !== 'draft') {
            throw new \RuntimeException('Only draft invoices can be submitted for approval.');
        }

        $settings = $this->getApprovalSettings();
        if (! $settings['enabled']) {
            throw new \RuntimeException('Invoice approval is disabled in Preferences.');
        }
        if (! $settings['configured']) {
            throw new \RuntimeException('Configure invoice approvers in Preferences before submitting.');
        }

        $chain = $this->buildApprovalChain($settings);
        $levels = $chain['levels'];
        $totalLevels = max(1, count($levels));
        $currentLevel = 1;
        $firstLevel = $this->findLevel($levels, $currentLevel);
        $nextApproverIds = $firstLevel['approver_ids'] ?? [];
        $now = date('Y-m-d H:i:s');

        $this->db->transStart();
        $this->invoiceModel->update($invoiceId, [
            'status' => 'pending_approval',
            'approval_submitted_at' => $now,
            'approval_decided_at' => null,
            'submitted_by_name' => $actorName,
            'approved_by_name' => null,
            'approval_remarks' => null,
            'approval_current_level' => $currentLevel,
            'approval_total_levels' => $totalLevels,
            'approval_next_approver_ids' => $this->idsToCsv($nextApproverIds),
            'approval_chain_json' => json_encode($chain, JSON_UNESCAPED_UNICODE),
        ]);
        $this->logEvent(
            $invoiceId,
            'approval_submitted',
            $fromStatus,
            'pending_approval',
            null,
            [
                'approval_type' => $chain['type'],
                'current_level' => $currentLevel,
                'total_levels' => $totalLevels,
                'next_approver_ids' => $nextApproverIds,
            ],
            $actorId,
            $actorName
        );
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Failed to submit invoice for approval.');
        }
    }

    public function approve(int $invoiceId, ?int $actorId, string $actorName, string $remarks = ''): void
    {
        $invoice = $this->mustLoadInvoice($invoiceId);
        $fromStatus = strtolower((string) ($invoice['status'] ?? 'draft'));
        if ($fromStatus !== 'pending_approval') {
            throw new \RuntimeException('Only pending approval invoices can be approved.');
        }

        $chain = $this->resolveChainForInvoice($invoice);
        $levels = $chain['levels'];
        $totalLevels = max(1, (int) ($invoice['approval_total_levels'] ?? count($levels)));
        $currentLevel = max(1, (int) ($invoice['approval_current_level'] ?? 1));
        $currentLevelData = $this->findLevel($levels, $currentLevel);
        $currentApproverIds = $currentLevelData['approver_ids'] ?? [];

        if ($currentApproverIds !== []) {
            if ($actorId === null || $actorId <= 0 || ! in_array($actorId, $currentApproverIds, true)) {
                throw new \RuntimeException('You are not allowed to approve this invoice at the current level.');
            }
        }

        $remarks = trim($remarks);
        $now = date('Y-m-d H:i:s');

        $this->db->transStart();
        if ($currentLevel < $totalLevels) {
            $nextLevel = $currentLevel + 1;
            $nextLevelData = $this->findLevel($levels, $nextLevel);
            $nextApproverIds = $nextLevelData['approver_ids'] ?? [];

            $this->invoiceModel->update($invoiceId, [
                'status' => 'pending_approval',
                'approval_current_level' => $nextLevel,
                'approval_total_levels' => $totalLevels,
                'approval_next_approver_ids' => $this->idsToCsv($nextApproverIds),
                'approval_remarks' => $remarks !== '' ? $remarks : null,
            ]);
            $this->logEvent(
                $invoiceId,
                'approval_level_approved',
                $fromStatus,
                'pending_approval',
                $remarks !== '' ? $remarks : null,
                [
                    'approved_level' => $currentLevel,
                    'next_level' => $nextLevel,
                    'total_levels' => $totalLevels,
                    'next_approver_ids' => $nextApproverIds,
                ],
                $actorId,
                $actorName
            );
        } else {
            $this->invoiceModel->update($invoiceId, [
                'status' => 'approved',
                'approval_decided_at' => $now,
                'approved_by_name' => $actorName,
                'approval_remarks' => $remarks !== '' ? $remarks : null,
                'approval_current_level' => $totalLevels,
                'approval_total_levels' => $totalLevels,
                'approval_next_approver_ids' => null,
            ]);
            $this->logEvent(
                $invoiceId,
                'approval_approved',
                $fromStatus,
                'approved',
                $remarks !== '' ? $remarks : null,
                [
                    'approved_level' => $currentLevel,
                    'total_levels' => $totalLevels,
                ],
                $actorId,
                $actorName
            );
        }
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Failed to approve invoice.');
        }
    }

    public function reject(int $invoiceId, ?int $actorId, string $actorName, string $remarks): void
    {
        $invoice = $this->mustLoadInvoice($invoiceId);
        $fromStatus = strtolower((string) ($invoice['status'] ?? 'draft'));
        if ($fromStatus !== 'pending_approval') {
            throw new \RuntimeException('Only pending approval invoices can be rejected.');
        }

        $remarks = trim($remarks);
        if ($remarks === '') {
            throw new \RuntimeException('Rejection remarks are required.');
        }

        $currentLevel = max(1, (int) ($invoice['approval_current_level'] ?? 1));
        $chain = $this->resolveChainForInvoice($invoice);
        $level = $this->findLevel($chain['levels'], $currentLevel);
        $approverIds = $level['approver_ids'] ?? [];

        if ($approverIds !== []) {
            if ($actorId === null || $actorId <= 0 || ! in_array($actorId, $approverIds, true)) {
                throw new \RuntimeException('You are not allowed to reject this invoice at the current level.');
            }
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $this->invoiceModel->update($invoiceId, [
            'status' => 'draft',
            'approval_decided_at' => $now,
            'approved_by_name' => $actorName,
            'approval_remarks' => $remarks,
            'approval_current_level' => null,
            'approval_total_levels' => null,
            'approval_next_approver_ids' => null,
        ]);
        $this->logEvent(
            $invoiceId,
            'approval_rejected',
            $fromStatus,
            'draft',
            $remarks,
            ['rejected_level' => $currentLevel],
            $actorId,
            $actorName
        );
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Failed to reject invoice.');
        }
    }

    public function markSent(int $invoiceId, ?int $actorId, string $actorName): void
    {
        $invoice = $this->mustLoadInvoice($invoiceId);
        $fromStatus = strtolower((string) ($invoice['status'] ?? 'draft'));
        $settings = $this->getApprovalSettings();
        $approvalRequired = $settings['enabled'] && $settings['configured'];

        $allowedStatuses = $approvalRequired
            ? ['approved', 'sent']
            : ['approved', 'draft', 'pending_approval', 'sent'];
        if (! in_array($fromStatus, $allowedStatuses, true)) {
            throw new \RuntimeException('This invoice cannot be marked as sent from current state.');
        }

        $toStatus = $this->resolveStatusFromDueDate(
            (string) ($invoice['due_date'] ?? ''),
            (float) ($invoice['balance_due'] ?? 0)
        );
        $this->db->transStart();
        $this->invoiceModel->update($invoiceId, ['status' => $toStatus]);
        $this->logEvent($invoiceId, 'marked_sent', $fromStatus, $toStatus, null, [], $actorId, $actorName);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Failed to mark invoice as sent.');
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function recordPayment(int $invoiceId, array $payload, ?int $actorId, string $actorName): void
    {
        $invoice = $this->mustLoadInvoice($invoiceId);
        $fromStatus = strtolower((string) ($invoice['status'] ?? 'draft'));
        $settings = $this->getApprovalSettings();
        $approvalRequired = $settings['enabled'] && $settings['configured'];

        $allowedStatuses = ['approved', 'sent', 'overdue', 'unpaid', 'partially_paid', 'payment_initiated', 'customer_viewed'];
        if (! in_array($fromStatus, $allowedStatuses, true)) {
            throw new \RuntimeException('Payment cannot be recorded for this invoice status.');
        }

        $amount = (float) ($payload['amount'] ?? 0);
        $paymentDate = trim((string) ($payload['payment_date'] ?? ''));
        $paymentMode = trim((string) ($payload['payment_mode'] ?? ''));
        $referenceNumber = trim((string) ($payload['reference_number'] ?? ''));
        $notes = trim((string) ($payload['notes'] ?? ''));
        $markInitiatedOnly = ! empty($payload['mark_initiated_only']);

        if ($paymentDate === '') {
            $paymentDate = date('Y-m-d');
        }
        if ($amount <= 0) {
            throw new \RuntimeException('Payment amount must be greater than zero.');
        }

        $balanceDue = (float) ($invoice['balance_due'] ?? 0);
        if (! $markInitiatedOnly && $amount > $balanceDue) {
            throw new \RuntimeException('Payment amount cannot exceed balance due.');
        }

        $this->db->transStart();
        $paymentStatus = $markInitiatedOnly ? 'pending' : 'completed';
        $this->paymentModel->insert([
            'invoice_id' => $invoiceId,
            'payment_date' => $paymentDate,
            'amount' => $amount,
            'payment_mode' => $paymentMode !== '' ? $paymentMode : null,
            'reference_number' => $referenceNumber !== '' ? $referenceNumber : null,
            'status' => $paymentStatus,
            'notes' => $notes !== '' ? $notes : null,
            'created_by' => $actorId,
            'created_by_name' => $actorName,
        ]);

        $toStatus = $fromStatus;
        $newBalance = $balanceDue;
        if ($markInitiatedOnly) {
            $toStatus = 'payment_initiated';
            $this->invoiceModel->update($invoiceId, [
                'status' => $toStatus,
                'payment_initiated_at' => date('Y-m-d H:i:s'),
            ]);
        } else {
            $newBalance = max(0.0, round($balanceDue - $amount, 2));
            $toStatus = $this->resolvePostPaymentStatus($invoice, $newBalance);
            $this->invoiceModel->update($invoiceId, [
                'balance_due' => $newBalance,
                'status' => $toStatus,
            ]);
        }

        $this->logEvent(
            $invoiceId,
            $markInitiatedOnly ? 'payment_initiated' : 'payment_recorded',
            $fromStatus,
            $toStatus,
            $notes !== '' ? $notes : null,
            ['amount' => $amount, 'payment_mode' => $paymentMode, 'payment_date' => $paymentDate],
            $actorId,
            $actorName
        );

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Failed to record payment.');
        }
    }

    public function writeOff(int $invoiceId, string $reason, ?int $actorId, string $actorName, ?string $writeOffDate = null): void
    {
        $invoice = $this->mustLoadInvoice($invoiceId);
        $fromStatus = strtolower((string) ($invoice['status'] ?? 'draft'));
        $reason = trim($reason);
        if ($reason === '') {
            throw new \RuntimeException('Write off reason is required.');
        }
        $writeOffDate = trim((string) ($writeOffDate ?? ''));
        if ($writeOffDate === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $writeOffDate)) {
            $writeOffDate = date('Y-m-d');
        }
        $balanceDue = (float) ($invoice['balance_due'] ?? 0);
        if ($balanceDue <= 0) {
            throw new \RuntimeException('Invoice balance due is already zero.');
        }
        if (in_array($fromStatus, ['paid', 'void', 'write_off'], true)) {
            throw new \RuntimeException('This invoice cannot be written off.');
        }

        $toStatus = 'write_off';
        $now = $writeOffDate . ' ' . date('H:i:s');
        $this->db->transStart();
        $this->invoiceModel->update($invoiceId, [
            'status' => $toStatus,
            'write_off_reason' => $reason,
            'write_off_previous_balance' => $balanceDue,
            'write_off_at' => $now,
            'balance_due' => 0,
        ]);
        $this->logEvent($invoiceId, 'write_off', $fromStatus, $toStatus, $reason, ['write_off_amount' => $balanceDue, 'write_off_date' => $writeOffDate], $actorId, $actorName);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Failed to write off invoice.');
        }
    }

    public function cancelWriteOff(int $invoiceId, ?int $actorId, string $actorName): void
    {
        $invoice = $this->mustLoadInvoice($invoiceId);
        $fromStatus = strtolower((string) ($invoice['status'] ?? 'draft'));
        if ($fromStatus !== 'write_off') {
            throw new \RuntimeException('Only written off invoices can be reverted.');
        }

        $totalAmount = (float) ($invoice['total_amount'] ?? 0);
        $paidAmount = $this->paymentModel->totalCompletedByInvoiceId($invoiceId);
        $restoredBalance = max(0.0, round($totalAmount - $paidAmount, 2));
        if ($restoredBalance <= 0) {
            $restoredBalance = (float) ($invoice['write_off_previous_balance'] ?? 0);
        }
        if ($restoredBalance <= 0) {
            $restoredBalance = $totalAmount;
        }
        $toStatus = $this->resolveStatusFromDueDate((string) ($invoice['due_date'] ?? ''), $restoredBalance);

        $this->db->transStart();
        $this->invoiceModel->update($invoiceId, [
            'status' => $toStatus,
            'balance_due' => $restoredBalance,
            'write_off_at' => null,
            'write_off_reason' => null,
            'write_off_previous_balance' => 0,
        ]);
        $this->logEvent($invoiceId, 'write_off_cancelled', $fromStatus, $toStatus, null, ['restored_balance' => $restoredBalance], $actorId, $actorName);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Failed to cancel write off.');
        }
    }

    /**
     * @param array<string, mixed> $invoice
     * @return array{type:string, levels:array<int, array{level:int, approver_ids:array<int, int>, approver_names:array<int, string>}>}
     */
    private function resolveChainForInvoice(array $invoice): array
    {
        $raw = trim((string) ($invoice['approval_chain_json'] ?? ''));
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $type = strtolower(trim((string) ($decoded['type'] ?? 'simple')));
                if (! in_array($type, ['simple', 'multi_level'], true)) {
                    $type = 'simple';
                }

                $levels = [];
                $rawLevels = $decoded['levels'] ?? [];
                if (is_array($rawLevels)) {
                    foreach ($rawLevels as $entry) {
                        if (! is_array($entry)) {
                            continue;
                        }
                        $ids = $this->parseIdList($entry['approver_ids'] ?? null);
                        $names = [];
                        foreach ((array) ($entry['approver_names'] ?? []) as $name) {
                            $name = trim((string) $name);
                            if ($name !== '') {
                                $names[] = $name;
                            }
                        }
                        $levels[] = [
                            'level' => max(1, count($levels) + 1),
                            'approver_ids' => $ids,
                            'approver_names' => $names,
                        ];
                    }
                }

                if ($levels !== []) {
                    $levels = array_slice($levels, 0, self::MAX_APPROVAL_LEVELS);
                    return [
                        'type' => $type,
                        'levels' => $levels,
                    ];
                }
            }
        }

        $settings = $this->getApprovalSettings();
        return $this->buildApprovalChain($settings);
    }

    /**
     * @param array{enabled:bool,type:string,simple_approver_ids:array<int,int>,levels:array<int,array{level:int,approver_ids:array<int,int>}>,configured:bool} $settings
     * @return array{type:string, levels:array<int, array{level:int, approver_ids:array<int, int>, approver_names:array<int, string>}>}
     */
    private function buildApprovalChain(array $settings): array
    {
        $type = $settings['type'] ?? 'simple';
        if (! in_array($type, ['simple', 'multi_level'], true)) {
            $type = 'simple';
        }

        $levels = [];
        if ($type === 'multi_level' && ! empty($settings['levels'])) {
            foreach ($settings['levels'] as $entry) {
                $ids = $this->parseIdList($entry['approver_ids'] ?? []);
                if ($ids === []) {
                    continue;
                }
                $levels[] = [
                    'level' => count($levels) + 1,
                    'approver_ids' => $ids,
                ];
                if (count($levels) >= self::MAX_APPROVAL_LEVELS) {
                    break;
                }
            }
        } else {
            $levels[] = [
                'level' => 1,
                'approver_ids' => $this->parseIdList($settings['simple_approver_ids'] ?? []),
            ];
        }

        if ($levels === []) {
            $levels[] = [
                'level' => 1,
                'approver_ids' => [],
            ];
        }

        $allIds = [];
        foreach ($levels as $row) {
            foreach ($row['approver_ids'] as $id) {
                $allIds[$id] = $id;
            }
        }
        $nameMap = $this->fetchUserNameMap(array_values($allIds));

        $levelsWithNames = [];
        foreach ($levels as $row) {
            $names = [];
            foreach ($row['approver_ids'] as $id) {
                if (isset($nameMap[$id])) {
                    $names[] = $nameMap[$id];
                }
            }
            $levelsWithNames[] = [
                'level' => (int) $row['level'],
                'approver_ids' => $row['approver_ids'],
                'approver_names' => $names,
            ];
        }

        return [
            'type' => $type,
            'levels' => $levelsWithNames,
        ];
    }

    /**
     * @param array<string, mixed> $settings
     */
    private function isApprovalConfigured(array $settings): bool
    {
        if (! ($settings['enabled'] ?? false)) {
            return false;
        }
        if (($settings['type'] ?? 'simple') === 'multi_level') {
            return ! empty($settings['levels']);
        }

        // Simple approval can work with explicit approvers OR "any approver/admin" mode.
        return true;
    }

    /**
     * @param mixed $raw
     * @return array<int, int>
     */
    private function parseIdList($raw): array
    {
        if ($raw === null) {
            return [];
        }

        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return [];
            }
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                $raw = $decoded;
            } else {
                $raw = preg_split('/\s*,\s*/', $trimmed) ?: [];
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
    }

    /**
     * @param mixed $raw
     * @return array<int, array{level:int, approver_ids:array<int, int>}>
     */
    private function parseApprovalLevels($raw): array
    {
        if ($raw === null) {
            return [];
        }

        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return [];
            }
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                $raw = $decoded;
            }
        }

        if (! is_array($raw)) {
            return [];
        }

        $levels = [];
        foreach ($raw as $entry) {
            $ids = [];
            if (is_array($entry)) {
                $ids = $this->parseIdList($entry['approver_ids'] ?? $entry['approvers'] ?? $entry);
            } else {
                $ids = $this->parseIdList($entry);
            }
            if ($ids === []) {
                continue;
            }
            $levels[] = [
                'level' => count($levels) + 1,
                'approver_ids' => $ids,
            ];
            if (count($levels) >= self::MAX_APPROVAL_LEVELS) {
                break;
            }
        }

        return $levels;
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, string>
     */
    private function fetchUserNameMap(array $ids): array
    {
        if ($ids === [] || ! $this->db->tableExists('users')) {
            return [];
        }

        $fields = array_map('strtolower', $this->db->getFieldNames('users'));
        if (! in_array('id', $fields, true)) {
            return [];
        }

        $nameCandidates = ['name', 'full_name', 'username', 'user_name', 'email'];
        $nameColumn = null;
        foreach ($nameCandidates as $candidate) {
            if (in_array($candidate, $fields, true)) {
                $nameColumn = $candidate;
                break;
            }
        }
        if ($nameColumn === null) {
            return [];
        }

        $rows = $this->db->table('users')
            ->select('id, ' . $nameColumn . ' AS display_name')
            ->whereIn('id', $ids)
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $name = trim((string) ($row['display_name'] ?? ''));
            if ($name !== '') {
                $map[$id] = $name;
            }
        }

        return $map;
    }

    /**
     * @param array<int, array{level:int, approver_ids:array<int, int>, approver_names?:array<int, string>}> $levels
     * @return array{level:int, approver_ids:array<int, int>, approver_names:array<int, string>}
     */
    private function findLevel(array $levels, int $requestedLevel): array
    {
        foreach ($levels as $level) {
            if ((int) ($level['level'] ?? 0) === $requestedLevel) {
                return [
                    'level' => (int) ($level['level'] ?? $requestedLevel),
                    'approver_ids' => $this->parseIdList($level['approver_ids'] ?? []),
                    'approver_names' => array_values(array_filter(array_map(static fn($name) => trim((string) $name), (array) ($level['approver_names'] ?? [])))),
                ];
            }
        }

        $fallback = $levels[0] ?? ['level' => 1, 'approver_ids' => [], 'approver_names' => []];
        return [
            'level' => (int) ($fallback['level'] ?? 1),
            'approver_ids' => $this->parseIdList($fallback['approver_ids'] ?? []),
            'approver_names' => array_values(array_filter(array_map(static fn($name) => trim((string) $name), (array) ($fallback['approver_names'] ?? [])))),
        ];
    }

    /**
     * @param array<int, int> $ids
     */
    private function idsToCsv(array $ids): ?string
    {
        if ($ids === []) {
            return null;
        }
        return implode(',', $ids);
    }

    private function mustLoadInvoice(int $invoiceId): array
    {
        $invoice = $this->invoiceModel->find($invoiceId);
        if (! is_array($invoice)) {
            throw new \RuntimeException('Invoice not found.');
        }
        $type = strtolower(trim((string) ($invoice['transaction_type'] ?? 'invoice')));
        if ($type !== 'invoice') {
            throw new \RuntimeException('Workflow is supported only for invoices.');
        }
        return $invoice;
    }

    /**
     * @param array<string, mixed> $invoice
     */
    private function resolvePostPaymentStatus(array $invoice, float $newBalance): string
    {
        if ($newBalance <= 0) {
            return 'paid';
        }

        $total = (float) ($invoice['total_amount'] ?? 0);
        if ($newBalance < $total) {
            return 'partially_paid';
        }

        return $this->resolveStatusFromDueDate((string) ($invoice['due_date'] ?? ''), $newBalance);
    }

    private function resolveStatusFromDueDate(string $dueDate, float $balance): string
    {
        if ($balance <= 0) {
            return 'paid';
        }
        $dueDate = trim($dueDate);
        if ($dueDate === '') {
            return 'unpaid';
        }
        $today = date('Y-m-d');
        if ($dueDate < $today) {
            return 'overdue';
        }
        return 'unpaid';
    }

    /**
     * @param array<string, mixed> $meta
     */
    private function logEvent(
        int $invoiceId,
        string $eventType,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $remarks,
        array $meta,
        ?int $actorId,
        string $actorName
    ): void {
        $this->eventModel->insert([
            'invoice_id' => $invoiceId,
            'event_type' => $eventType,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'remarks' => $remarks,
            'meta_json' => $meta !== [] ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
            'acted_by' => $actorId,
            'acted_by_name' => $actorName,
        ]);
    }
}
