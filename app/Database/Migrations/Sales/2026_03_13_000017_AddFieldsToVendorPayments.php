<?php

namespace App\Database\Migrations\Sales;

use CodeIgniter\Database\Migration;

class AddFieldsToVendorPayments extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('vendor_payments')) {
            return;
        }

        $fields = [];

        if (! $this->db->fieldExists('gst_treatment', 'vendor_payments')) {
            $fields['gst_treatment'] = [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ];
        }
        if (! $this->db->fieldExists('source_of_supply', 'vendor_payments')) {
            $fields['source_of_supply'] = [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ];
        }
        if (! $this->db->fieldExists('destination_of_supply', 'vendor_payments')) {
            $fields['destination_of_supply'] = [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ];
        }
        if (! $this->db->fieldExists('description_of_supply', 'vendor_payments')) {
            $fields['description_of_supply'] = [
                'type' => 'TEXT',
                'null' => true,
            ];
        }
        if (! $this->db->fieldExists('reverse_charge', 'vendor_payments')) {
            $fields['reverse_charge'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ];
        }
        if (! $this->db->fieldExists('tax_group', 'vendor_payments')) {
            $fields['tax_group'] = [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ];
        }
        if (! $this->db->fieldExists('tds_tax', 'vendor_payments')) {
            $fields['tds_tax'] = [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ];
        }
        if (! $this->db->fieldExists('deposit_to', 'vendor_payments')) {
            $fields['deposit_to'] = [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ];
        }

        if ($fields !== []) {
            $this->forge->addColumn('vendor_payments', $fields);
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('vendor_payments')) {
            return;
        }

        $columns = [
            'gst_treatment',
            'source_of_supply',
            'destination_of_supply',
            'description_of_supply',
            'reverse_charge',
            'tax_group',
            'tds_tax',
            'deposit_to',
        ];

        foreach ($columns as $column) {
            if ($this->db->fieldExists($column, 'vendor_payments')) {
                $this->forge->dropColumn('vendor_payments', $column);
            }
        }
    }
}
