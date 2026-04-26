<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddVendorNumberPreferences extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('sales_document_preferences')) {
            return;
        }

        $fields = [];
        if (! $this->db->fieldExists('vendor_number_prefix', 'sales_document_preferences')) {
            $fields['vendor_number_prefix'] = [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'null' => true,
            ];
        }
        if (! $this->db->fieldExists('vendor_number_next', 'sales_document_preferences')) {
            $fields['vendor_number_next'] = [
                'type' => 'INT',
                'constraint' => 11,
                'null' => true,
            ];
        }

        if ($fields !== []) {
            $this->forge->addColumn('sales_document_preferences', $fields);
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('sales_document_preferences')) {
            return;
        }

        $drop = [];
        if ($this->db->fieldExists('vendor_number_prefix', 'sales_document_preferences')) {
            $drop[] = 'vendor_number_prefix';
        }
        if ($this->db->fieldExists('vendor_number_next', 'sales_document_preferences')) {
            $drop[] = 'vendor_number_next';
        }

        if ($drop !== []) {
            $this->forge->dropColumn('sales_document_preferences', $drop);
        }
    }
}
