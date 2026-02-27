<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTaxAndWarehouseToItems extends Migration
{
    public function up()
    {
        $fields = [
            'tax_rate_intra' => [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'null'       => true,
                'after'      => 'sales_rate',
            ],
            'tax_rate_inter' => [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'null'       => true,
                'after'      => 'tax_rate_intra',
            ],
            'default_warehouse' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'inventory_account',
            ],
        ];

        $this->forge->addColumn('items', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('items', ['tax_rate_intra', 'tax_rate_inter', 'default_warehouse']);
    }
}
