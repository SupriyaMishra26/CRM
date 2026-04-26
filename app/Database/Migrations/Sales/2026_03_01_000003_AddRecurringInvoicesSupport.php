<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRecurringInvoicesSupport extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('invoices')) {
            $this->addInvoiceRecurringColumns();
        }

        $this->createRecurringTemplateTable();
        $this->createRecurringRunsTable();
    }

    public function down()
    {
        if ($this->db->tableExists('recurring_invoice_runs')) {
            $this->forge->dropTable('recurring_invoice_runs', true);
        }

        if ($this->db->tableExists('recurring_invoice_templates')) {
            $this->forge->dropTable('recurring_invoice_templates', true);
        }

        if ($this->db->tableExists('invoices')) {
            if ($this->columnExists('invoices', 'recurring_template_id')) {
                $this->forge->dropColumn('invoices', 'recurring_template_id');
            }
            if ($this->columnExists('invoices', 'recurring_run_date')) {
                $this->forge->dropColumn('invoices', 'recurring_run_date');
            }
        }
    }

    private function addInvoiceRecurringColumns(): void
    {
        if (! $this->columnExists('invoices', 'recurring_template_id')) {
            $this->forge->addColumn('invoices', [
                'recurring_template_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'created_by',
                ],
            ]);
        }

        if (! $this->columnExists('invoices', 'recurring_run_date')) {
            $this->forge->addColumn('invoices', [
                'recurring_run_date' => [
                    'type'  => 'DATE',
                    'null'  => true,
                    'after' => 'recurring_template_id',
                ],
            ]);
        }

        if (! $this->indexExists('invoices', 'idx_invoices_recurring_template')) {
            $this->db->query('CREATE INDEX idx_invoices_recurring_template ON invoices (recurring_template_id)');
        }

        if (! $this->indexExists('invoices', 'idx_invoices_recurring_run_date')) {
            $this->db->query('CREATE INDEX idx_invoices_recurring_run_date ON invoices (recurring_run_date)');
        }
    }

    private function createRecurringTemplateTable(): void
    {
        if ($this->db->tableExists('recurring_invoice_templates')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'profile_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'customer_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'customer_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'order_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'branch' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'default'    => 'Head Office',
            ],
            'salesperson_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'salesperson_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'payment_terms' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'subject' => [
                'type'       => 'VARCHAR',
                'constraint' => 500,
                'null'       => true,
            ],
            'discount_type' => [
                'type'       => 'ENUM',
                'constraint' => ['percentage', 'amount'],
                'default'    => 'percentage',
            ],
            'discount_value' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => '0.00',
            ],
            'tds_tcs' => [
                'type'       => 'ENUM',
                'constraint' => ['tds', 'tcs', 'none'],
                'default'    => 'none',
            ],
            'tds_tcs_label' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'tds_tcs_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => '0.00',
            ],
            'adjustment_label' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'adjustment_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => '0.00',
            ],
            'customer_notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'terms_conditions' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'schedule_interval' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 1,
            ],
            'schedule_unit' => [
                'type'       => 'ENUM',
                'constraint' => ['day', 'week', 'month', 'year'],
                'default'    => 'month',
            ],
            'start_on' => [
                'type' => 'DATE',
            ],
            'end_on' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'never_expires' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'next_run_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'last_run_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'last_invoice_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['active', 'paused', 'completed', 'cancelled'],
                'default'    => 'active',
            ],
            'line_items' => [
                'type' => 'LONGTEXT',
            ],
            'meta_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'created_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('customer_id');
        $this->forge->addKey('status');
        $this->forge->addKey('next_run_at');
        $this->forge->addKey('start_on');
        $this->forge->addKey('end_on');
        $this->forge->createTable('recurring_invoice_templates', true);
    }

    private function createRecurringRunsTable(): void
    {
        if ($this->db->tableExists('recurring_invoice_runs')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'recurring_template_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'scheduled_for' => [
                'type' => 'DATE',
            ],
            'invoice_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'run_status' => [
                'type'       => 'ENUM',
                'constraint' => ['success', 'failed', 'skipped'],
                'default'    => 'success',
            ],
            'message' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('recurring_template_id');
        $this->forge->addKey('scheduled_for');
        $this->forge->addKey('invoice_id');
        $this->forge->addUniqueKey(['recurring_template_id', 'scheduled_for'], 'uq_recurring_template_date');
        $this->forge->addForeignKey('recurring_template_id', 'recurring_invoice_templates', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('recurring_invoice_runs', true);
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

    private function indexExists(string $table, string $indexName): bool
    {
        $indexName = strtolower(trim($indexName));
        if ($indexName === '') {
            return false;
        }

        foreach ($this->db->getIndexData($table) as $index) {
            if (strtolower((string) ($index->name ?? '')) === $indexName) {
                return true;
            }
        }

        return false;
    }
}

