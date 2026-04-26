<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddVendorProfileFields extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('vendors')) {
            return;
        }

        $fields = [
            'vendor_number' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'vendor_type' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'business'],
            'salutation' => ['type' => 'VARCHAR', 'constraint' => 25, 'null' => true],
            'first_name' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'last_name' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'company_name' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'work_phone' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'mobile' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'vendor_language' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'gst_treatment' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'source_of_supply' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'pan' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'msme_registered' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'currency' => ['type' => 'VARCHAR', 'constraint' => 15, 'default' => 'INR'],
            'opening_balance' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'tds' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'bank_details' => ['type' => 'TEXT', 'null' => true],
            'billing_attention' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'billing_country' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'billing_street1' => ['type' => 'TEXT', 'null' => true],
            'billing_street2' => ['type' => 'TEXT', 'null' => true],
            'billing_city' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'billing_state' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'billing_pin_code' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'billing_phone' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'billing_fax_number' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'shipping_attention' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'shipping_country' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'shipping_street1' => ['type' => 'TEXT', 'null' => true],
            'shipping_street2' => ['type' => 'TEXT', 'null' => true],
            'shipping_city' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'shipping_state' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'shipping_pin_code' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'shipping_phone' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'shipping_fax_number' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'shipping_address' => ['type' => 'TEXT', 'null' => true],
            'website_url' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'department' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'designation' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'x_handle' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'skype' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'facebook_url' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'vendor_owner' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'remarks' => ['type' => 'TEXT', 'null' => true],
        ];

        foreach ($fields as $name => $definition) {
            if (! $this->db->fieldExists($name, 'vendors')) {
                $this->forge->addColumn('vendors', [$name => $definition]);
            }
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('vendors')) {
            return;
        }

        $drop = [
            'vendor_number',
            'vendor_type',
            'salutation',
            'first_name',
            'last_name',
            'company_name',
            'work_phone',
            'mobile',
            'vendor_language',
            'gst_treatment',
            'source_of_supply',
            'pan',
            'msme_registered',
            'currency',
            'opening_balance',
            'tds',
            'bank_details',
            'billing_attention',
            'billing_country',
            'billing_street1',
            'billing_street2',
            'billing_city',
            'billing_state',
            'billing_pin_code',
            'billing_phone',
            'billing_fax_number',
            'shipping_attention',
            'shipping_country',
            'shipping_street1',
            'shipping_street2',
            'shipping_city',
            'shipping_state',
            'shipping_pin_code',
            'shipping_phone',
            'shipping_fax_number',
            'shipping_address',
            'website_url',
            'department',
            'designation',
            'x_handle',
            'skype',
            'facebook_url',
            'vendor_owner',
            'remarks',
        ];

        foreach (array_chunk($drop, 8) as $chunk) {
            $this->forge->dropColumn('vendors', $chunk);
        }
    }
}
