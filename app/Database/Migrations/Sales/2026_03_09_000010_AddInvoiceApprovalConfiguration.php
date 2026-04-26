<?php

namespace App\Database\Migrations\Sales;

use CodeIgniter\Database\Migration;

class AddInvoiceApprovalConfiguration extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('sales_document_preferences')) {
            $this->addPreferenceColumns();
        }

        if ($this->db->tableExists('invoices')) {
            $this->addInvoiceColumns();
        }
    }

    public function down()
    {
        if ($this->db->tableExists('invoices')) {
            $invoiceColumns = [
                'approval_current_level',
                'approval_total_levels',
                'approval_next_approver_ids',
                'approval_chain_json',
            ];
            foreach ($invoiceColumns as $column) {
                if ($this->db->fieldExists($column, 'invoices')) {
                    $this->forge->dropColumn('invoices', $column);
                }
            }
        }

        if ($this->db->tableExists('sales_document_preferences')) {
            $preferenceColumns = [
                'invoice_approval_enabled',
                'invoice_approval_type',
                'invoice_approval_simple_approver_ids',
                'invoice_approval_levels_json',
            ];
            foreach ($preferenceColumns as $column) {
                if ($this->db->fieldExists($column, 'sales_document_preferences')) {
                    $this->forge->dropColumn('sales_document_preferences', $column);
                }
            }
        }
    }

    private function addPreferenceColumns(): void
    {
        $fields = [];

        if (! $this->db->fieldExists('invoice_approval_enabled', 'sales_document_preferences')) {
            $fields['invoice_approval_enabled'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'hide_zero_value_line_items',
            ];
        }

        if (! $this->db->fieldExists('invoice_approval_type', 'sales_document_preferences')) {
            $fields['invoice_approval_type'] = [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'simple',
                'after'      => 'invoice_approval_enabled',
            ];
        }

        if (! $this->db->fieldExists('invoice_approval_simple_approver_ids', 'sales_document_preferences')) {
            $fields['invoice_approval_simple_approver_ids'] = [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'invoice_approval_type',
            ];
        }

        if (! $this->db->fieldExists('invoice_approval_levels_json', 'sales_document_preferences')) {
            $fields['invoice_approval_levels_json'] = [
                'type'  => 'LONGTEXT',
                'null'  => true,
                'after' => 'invoice_approval_simple_approver_ids',
            ];
        }

        if ($fields !== []) {
            $this->forge->addColumn('sales_document_preferences', $fields);
        }
    }

    private function addInvoiceColumns(): void
    {
        $fields = [];

        if (! $this->db->fieldExists('approval_current_level', 'invoices')) {
            $fields['approval_current_level'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'approval_remarks',
            ];
        }

        if (! $this->db->fieldExists('approval_total_levels', 'invoices')) {
            $fields['approval_total_levels'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'approval_current_level',
            ];
        }

        if (! $this->db->fieldExists('approval_next_approver_ids', 'invoices')) {
            $fields['approval_next_approver_ids'] = [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'approval_total_levels',
            ];
        }

        if (! $this->db->fieldExists('approval_chain_json', 'invoices')) {
            $fields['approval_chain_json'] = [
                'type'  => 'LONGTEXT',
                'null'  => true,
                'after' => 'approval_next_approver_ids',
            ];
        }

        if ($fields !== []) {
            $this->forge->addColumn('invoices', $fields);
        }
    }
}

