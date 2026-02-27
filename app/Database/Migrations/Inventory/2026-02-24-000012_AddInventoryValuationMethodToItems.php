<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInventoryValuationMethodToItems extends Migration
{
    public function up()
    {
        $db = \Config\Database::connect();

        if (! $db->tableExists('items')) {
            return;
        }

        if ($db->fieldExists('inventory_valuation_method', 'items')) {
            return;
        }

        $this->forge->addColumn('items', [
            'inventory_valuation_method' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'after'      => 'inventory_account',
            ],
        ]);
    }

    public function down()
    {
        $db = \Config\Database::connect();

        if (! $db->tableExists('items')) {
            return;
        }

        if (! $db->fieldExists('inventory_valuation_method', 'items')) {
            return;
        }

        $this->forge->dropColumn('items', 'inventory_valuation_method');
    }
}

