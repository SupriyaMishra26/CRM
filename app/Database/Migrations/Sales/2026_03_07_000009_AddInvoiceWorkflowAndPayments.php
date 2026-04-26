<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInvoiceWorkflowAndPayments extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('invoices')) {
            $this->addInvoiceColumns();
        }

        if (! $this->db->tableExists('invoice_payments')) {
            $this->forge->addField([
                'id' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'unsigned' => true,
                    'auto_increment' => true,
                ],
                'invoice_id' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'unsigned' => true,
                ],
                'payment_date' => [
                    'type' => 'DATE',
                ],
                'amount' => [
                    'type' => 'DECIMAL',
                    'constraint' => '15,2',
                    'default' => '0.00',
                ],
                'payment_mode' => [
                    'type' => 'VARCHAR',
                    'constraint' => 60,
                    'null' => true,
                ],
                'reference_number' => [
                    'type' => 'VARCHAR',
                    'constraint' => 100,
                    'null' => true,
                ],
                'status' => [
                    'type' => 'VARCHAR',
                    'constraint' => 20,
                    'default' => 'completed',
                ],
                'notes' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'created_by' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'unsigned' => true,
                    'null' => true,
                ],
                'created_by_name' => [
                    'type' => 'VARCHAR',
                    'constraint' => 120,
                    'null' => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addKey('invoice_id');
            $this->forge->addKey('payment_date');
            $this->forge->createTable('invoice_payments');
        }

        if (! $this->db->tableExists('invoice_workflow_events')) {
            $this->forge->addField([
                'id' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'unsigned' => true,
                    'auto_increment' => true,
                ],
                'invoice_id' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'unsigned' => true,
                ],
                'event_type' => [
                    'type' => 'VARCHAR',
                    'constraint' => 40,
                ],
                'from_status' => [
                    'type' => 'VARCHAR',
                    'constraint' => 30,
                    'null' => true,
                ],
                'to_status' => [
                    'type' => 'VARCHAR',
                    'constraint' => 30,
                    'null' => true,
                ],
                'remarks' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'meta_json' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                ],
                'acted_by' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'unsigned' => true,
                    'null' => true,
                ],
                'acted_by_name' => [
                    'type' => 'VARCHAR',
                    'constraint' => 120,
                    'null' => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addKey('invoice_id');
            $this->forge->addKey('event_type');
            $this->forge->createTable('invoice_workflow_events');
        }
    }

    public function down()
    {
        if ($this->db->tableExists('invoice_workflow_events')) {
            $this->forge->dropTable('invoice_workflow_events', true);
        }
        if ($this->db->tableExists('invoice_payments')) {
            $this->forge->dropTable('invoice_payments', true);
        }

        if ($this->db->tableExists('invoices')) {
            $dropColumns = [
                'approval_submitted_at',
                'approval_decided_at',
                'submitted_by_name',
                'approved_by_name',
                'approval_remarks',
                'write_off_reason',
                'write_off_previous_balance',
                'write_off_at',
                'payment_initiated_at',
                'customer_viewed_at',
                'locked_at',
            ];
            foreach ($dropColumns as $column) {
                if ($this->db->fieldExists($column, 'invoices')) {
                    $this->forge->dropColumn('invoices', $column);
                }
            }
        }
    }

    private function addInvoiceColumns(): void
    {
        $fields = [];

        if (! $this->db->fieldExists('approval_submitted_at', 'invoices')) {
            $fields['approval_submitted_at'] = ['type' => 'DATETIME', 'null' => true, 'after' => 'status'];
        }
        if (! $this->db->fieldExists('approval_decided_at', 'invoices')) {
            $fields['approval_decided_at'] = ['type' => 'DATETIME', 'null' => true, 'after' => 'approval_submitted_at'];
        }
        if (! $this->db->fieldExists('submitted_by_name', 'invoices')) {
            $fields['submitted_by_name'] = ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true, 'after' => 'approval_decided_at'];
        }
        if (! $this->db->fieldExists('approved_by_name', 'invoices')) {
            $fields['approved_by_name'] = ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true, 'after' => 'submitted_by_name'];
        }
        if (! $this->db->fieldExists('approval_remarks', 'invoices')) {
            $fields['approval_remarks'] = ['type' => 'TEXT', 'null' => true, 'after' => 'approved_by_name'];
        }
        if (! $this->db->fieldExists('write_off_reason', 'invoices')) {
            $fields['write_off_reason'] = ['type' => 'TEXT', 'null' => true, 'after' => 'approval_remarks'];
        }
        if (! $this->db->fieldExists('write_off_previous_balance', 'invoices')) {
            $fields['write_off_previous_balance'] = ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00', 'after' => 'write_off_reason'];
        }
        if (! $this->db->fieldExists('write_off_at', 'invoices')) {
            $fields['write_off_at'] = ['type' => 'DATETIME', 'null' => true, 'after' => 'write_off_previous_balance'];
        }
        if (! $this->db->fieldExists('payment_initiated_at', 'invoices')) {
            $fields['payment_initiated_at'] = ['type' => 'DATETIME', 'null' => true, 'after' => 'write_off_at'];
        }
        if (! $this->db->fieldExists('customer_viewed_at', 'invoices')) {
            $fields['customer_viewed_at'] = ['type' => 'DATETIME', 'null' => true, 'after' => 'payment_initiated_at'];
        }
        if (! $this->db->fieldExists('locked_at', 'invoices')) {
            $fields['locked_at'] = ['type' => 'DATETIME', 'null' => true, 'after' => 'customer_viewed_at'];
        }

        if ($fields !== []) {
            $this->forge->addColumn('invoices', $fields);
        }
    }
}

