<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDefaultWarehouseIdToItems extends Migration
{
    public function up()
    {
        $this->forge->addColumn('items', [
            'default_warehouse_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'default_warehouse',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('items', 'default_warehouse_id');
    }
}
