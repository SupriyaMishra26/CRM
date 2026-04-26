<?php

namespace App\Commands;

use App\Models\Sales\RecurringInvoiceRunModel;
use App\Models\Sales\RecurringInvoiceTemplateModel;
use App\Services\Sales\InvoiceCreateService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use DateInterval;
use DateTimeImmutable;

class RunRecurringInvoices extends BaseCommand
{
    protected $group = 'Sales';
    protected $name = 'sales:run-recurring-invoices';
    protected $description = 'Generate due invoices from active recurring invoice templates.';

    public function run(array $params)
    {
        $templateModel = new RecurringInvoiceTemplateModel();
        $runModel = new RecurringInvoiceRunModel();
        $invoiceService = new InvoiceCreateService();

        $now = new DateTimeImmutable('now');
        $dueTemplates = $templateModel->dueTemplates($now);

        if ($dueTemplates === []) {
            CLI::write('No recurring templates are due right now.', 'yellow');
            return;
        }

        $created = 0;
        $failed = 0;

        foreach ($dueTemplates as $template) {
            $templateId = (int) ($template['id'] ?? 0);
            if ($templateId <= 0) {
                continue;
            }

            $nextRunAtRaw = (string) ($template['next_run_at'] ?? '');
            $scheduledFor = $nextRunAtRaw !== '' ? substr($nextRunAtRaw, 0, 10) : $now->format('Y-m-d');

            $existingRun = $runModel
                ->where('recurring_template_id', $templateId)
                ->where('scheduled_for', $scheduledFor)
                ->first();
            if (is_array($existingRun)) {
                CLI::write('Skipping template #' . $templateId . ' (already processed for ' . $scheduledFor . ').', 'yellow');
                continue;
            }

            try {
                $items = json_decode((string) ($template['line_items'] ?? '[]'), true);
                if (! is_array($items) || $items === []) {
                    throw new \RuntimeException('Template has no line items.');
                }

                $invoiceId = $invoiceService->createInvoice([
                    'transaction_type'       => $template['transaction_type'] ?? 'invoice',
                    'invoice_number'         => null,
                    'order_number'           => $template['order_number'] ?? null,
                    'customer_id'            => $template['customer_id'] ?? null,
                    'customer_name'          => $template['customer_name'] ?? '',
                    'branch'                 => $template['branch'] ?? 'Head Office',
                    'salesperson_id'         => $template['salesperson_id'] ?? null,
                    'salesperson_name'       => $template['salesperson_name'] ?? null,
                    'invoice_date'           => $scheduledFor,
                    'due_date'               => null,
                    'payment_terms'          => $template['payment_terms'] ?? null,
                    'accounts_receivable'    => $template['accounts_receivable'] ?? null,
                    'subject'                => $template['subject'] ?? null,
                    'sub_total'              => 0,
                    'discount_type'          => $template['discount_type'] ?? 'percentage',
                    'discount_value'         => $template['discount_value'] ?? 0,
                    'discount_amount'        => 0,
                    'tds_tcs'                => $template['tds_tcs'] ?? 'none',
                    'tds_tcs_label'          => $template['tds_tcs_label'] ?? null,
                    'tds_tcs_amount'         => $template['tds_tcs_amount'] ?? 0,
                    'adjustment_label'       => $template['adjustment_label'] ?? null,
                    'adjustment_amount'      => $template['adjustment_amount'] ?? 0,
                    'round_off_mode'         => $template['round_off_mode'] ?? 'none',
                    'round_off_amount'       => $template['round_off_amount'] ?? 0,
                    'total_amount'           => 0,
                    'balance_due'            => 0,
                    'status'                 => 'draft',
                    'customer_notes'         => $template['customer_notes'] ?? null,
                    'terms_conditions'       => $template['terms_conditions'] ?? null,
                    'custom_fields_json'     => $template['custom_fields_json'] ?? null,
                    'created_by'             => $template['created_by'] ?? null,
                    'recurring_template_id'  => $templateId,
                    'recurring_run_date'     => $scheduledFor,
                ], $items);

                $runModel->insert([
                    'recurring_template_id' => $templateId,
                    'scheduled_for'         => $scheduledFor,
                    'invoice_id'            => $invoiceId,
                    'run_status'            => 'success',
                    'message'               => null,
                    'created_at'            => $now->format('Y-m-d H:i:s'),
                ]);

                $nextRun = $this->calculateNextRunAt($template, new DateTimeImmutable($nextRunAtRaw !== '' ? $nextRunAtRaw : $scheduledFor . ' 00:00:00'));
                $update = [
                    'last_run_at' => $now->format('Y-m-d H:i:s'),
                    'last_invoice_id' => $invoiceId,
                    'next_run_at' => $nextRun,
                ];
                if ($nextRun === null) {
                    $update['status'] = 'completed';
                }
                $templateModel->update($templateId, $update);

                $created++;
                CLI::write('Created invoice #' . $invoiceId . ' from recurring template #' . $templateId . '.', 'green');
            } catch (\Throwable $e) {
                $runModel->insert([
                    'recurring_template_id' => $templateId,
                    'scheduled_for'         => $scheduledFor,
                    'invoice_id'            => null,
                    'run_status'            => 'failed',
                    'message'               => $e->getMessage(),
                    'created_at'            => $now->format('Y-m-d H:i:s'),
                ]);
                $failed++;
                CLI::write('Failed template #' . $templateId . ': ' . $e->getMessage(), 'red');
            }
        }

        CLI::write('Recurring run completed. Created: ' . $created . ', Failed: ' . $failed . '.', 'light_blue');
    }

    /**
     * @param array<string, mixed> $template
     */
    private function calculateNextRunAt(array $template, DateTimeImmutable $baseRunAt): ?string
    {
        $interval = (int) ($template['schedule_interval'] ?? 1);
        if ($interval < 1) {
            $interval = 1;
        }
        $unit = strtolower(trim((string) ($template['schedule_unit'] ?? 'month')));

        $dateInterval = match ($unit) {
            'day'   => new DateInterval('P' . $interval . 'D'),
            'week'  => new DateInterval('P' . $interval . 'W'),
            'year'  => new DateInterval('P' . $interval . 'Y'),
            default => new DateInterval('P' . $interval . 'M'),
        };

        $next = $baseRunAt->add($dateInterval);
        $endOn = trim((string) ($template['end_on'] ?? ''));
        $neverExpires = (int) ($template['never_expires'] ?? 1) === 1;
        if (! $neverExpires && $endOn !== '' && $next->format('Y-m-d') > $endOn) {
            return null;
        }

        return $next->format('Y-m-d H:i:s');
    }
}
