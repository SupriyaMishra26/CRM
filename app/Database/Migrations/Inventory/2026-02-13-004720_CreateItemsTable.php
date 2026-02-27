<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateItemsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
            ],
            'sku' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'type' => [
                'type'       => 'ENUM',
                'constraint' => ['goods', 'service'],
                'default'    => 'goods',
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],

            // Sales info
            'sales_rate' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => '0.00',
            ],
            'sales_account' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'default'    => 'sales',
            ],
            'sales_description' => [
                'type' => 'TEXT',
                'null' => true,
            ],

            // Purchase info
            'purchase_rate' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => '0.00',
            ],
            'purchase_account' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'default'    => 'cogs',
            ],
            'purchase_description' => [
                'type' => 'TEXT',
                'null' => true,
            ],

            // Inventory info
            'track_inventory' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'inventory_account' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'default'    => 'inventory_asset',
            ],
            'opening_stock' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'opening_stock_rate' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => '0.00',
            ],
            'reorder_point' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'preferred_vendor' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => true,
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

        $this->forge->addKey('id', true);
        $this->forge->createTable('items');
    }

    public function down()
    {
        $this->forge->dropTable('items');
    }
}
