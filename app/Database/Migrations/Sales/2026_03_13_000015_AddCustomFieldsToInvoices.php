<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCustomFieldsToInvoices extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('invoices') && ! $this->db->fieldExists('custom_fields_json', 'invoices')) {
            $this->forge->addColumn('invoices', [
                'custom_fields_json' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                    'after' => 'terms_conditions',
                ],
            ]);
        }

        if ($this->db->tableExists('recurring_invoice_templates') && ! $this->db->fieldExists('custom_fields_json', 'recurring_invoice_templates')) {
            $this->forge->addColumn('recurring_invoice_templates', [
                'custom_fields_json' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                    'after' => 'terms_conditions',
                ],
            ]);
        }

        if ($this->db->tableExists('sales_document_preferences') && ! $this->db->fieldExists('custom_fields_json', 'sales_document_preferences')) {
            $this->forge->addColumn('sales_document_preferences', [
                'custom_fields_json' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                    'after' => 'vendor_number_next',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('invoices') && $this->db->fieldExists('custom_fields_json', 'invoices')) {
            $this->forge->dropColumn('invoices', 'custom_fields_json');
        }

        if ($this->db->tableExists('recurring_invoice_templates') && $this->db->fieldExists('custom_fields_json', 'recurring_invoice_templates')) {
            $this->forge->dropColumn('recurring_invoice_templates', 'custom_fields_json');
        }

        if ($this->db->tableExists('sales_document_preferences') && $this->db->fieldExists('custom_fields_json', 'sales_document_preferences')) {
            $this->forge->dropColumn('sales_document_preferences', 'custom_fields_json');
        }
    }
}
