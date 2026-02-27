<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddWarehouseIdToStockMovements extends Migration
{
    public function up()
    {
        $this->forge->addColumn('stock_movements', [
            'warehouse_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'item_id',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('stock_movements', 'warehouse_id');
    }
}
