<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInvoiceAccountingAndRoundOffFields extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('invoices')) {
            $this->addInvoiceColumns();
        }

        if ($this->db->tableExists('recurring_invoice_templates')) {
            $this->addRecurringTemplateColumns();
        }
    }

    public function down()
    {
        if ($this->db->tableExists('invoices')) {
            if ($this->columnExists('invoices', 'accounts_receivable')) {
                $this->forge->dropColumn('invoices', 'accounts_receivable');
            }
            if ($this->columnExists('invoices', 'round_off_mode')) {
                $this->forge->dropColumn('invoices', 'round_off_mode');
            }
            if ($this->columnExists('invoices', 'round_off_amount')) {
                $this->forge->dropColumn('invoices', 'round_off_amount');
            }
        }

        if ($this->db->tableExists('recurring_invoice_templates')) {
            if ($this->columnExists('recurring_invoice_templates', 'accounts_receivable')) {
                $this->forge->dropColumn('recurring_invoice_templates', 'accounts_receivable');
            }
            if ($this->columnExists('recurring_invoice_templates', 'round_off_mode')) {
                $this->forge->dropColumn('recurring_invoice_templates', 'round_off_mode');
            }
            if ($this->columnExists('recurring_invoice_templates', 'round_off_amount')) {
                $this->forge->dropColumn('recurring_invoice_templates', 'round_off_amount');
            }
        }
    }

    private function addInvoiceColumns(): void
    {
        if (! $this->columnExists('invoices', 'accounts_receivable')) {
            $this->forge->addColumn('invoices', [
                'accounts_receivable' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                    'after'      => 'payment_terms',
                ],
            ]);
        }

        if (! $this->columnExists('invoices', 'round_off_mode')) {
            $this->forge->addColumn('invoices', [
                'round_off_mode' => [
                    'type'       => 'ENUM',
                    'constraint' => ['none', 'nearest_whole'],
                    'default'    => 'none',
                    'after'      => 'adjustment_amount',
                ],
            ]);
        }

        if (! $this->columnExists('invoices', 'round_off_amount')) {
            $this->forge->addColumn('invoices', [
                'round_off_amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => '0.00',
                    'after'      => 'round_off_mode',
                ],
            ]);
        }
    }

    private function addRecurringTemplateColumns(): void
    {
        if (! $this->columnExists('recurring_invoice_templates', 'accounts_receivable')) {
            $this->forge->addColumn('recurring_invoice_templates', [
                'accounts_receivable' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                    'after'      => 'payment_terms',
                ],
            ]);
        }

        if (! $this->columnExists('recurring_invoice_templates', 'round_off_mode')) {
            $this->forge->addColumn('recurring_invoice_templates', [
                'round_off_mode' => [
                    'type'       => 'ENUM',
                    'constraint' => ['none', 'nearest_whole'],
                    'default'    => 'none',
                    'after'      => 'adjustment_amount',
                ],
            ]);
        }

        if (! $this->columnExists('recurring_invoice_templates', 'round_off_amount')) {
            $this->forge->addColumn('recurring_invoice_templates', [
                'round_off_amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => '0.00',
                    'after'      => 'round_off_mode',
                ],
            ]);
        }
    }

    private function columnExists(string $table, string $column): bool
    {
        foreach ($this->db->getFieldData($table) as $field) {
            if (strcasecmp((string) $field->name, $column) === 0) {
                return true;
            }
        }

        return false;
    }
}

