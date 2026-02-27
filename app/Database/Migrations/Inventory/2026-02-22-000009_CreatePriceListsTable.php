<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePriceListsTable extends Migration
{
    public function up()
    {
        $db = \Config\Database::connect();
        if ($db->tableExists('price_lists')) {
            return;
        }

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
            'type' => [
                'type'       => 'ENUM',
                'constraint' => ['sales', 'purchases'],
                'default'    => 'sales',
            ],
            'item_rate_mode' => [
                'type'       => 'ENUM',
                'constraint' => ['percentage', 'individual'],
                'default'    => 'percentage',
            ],
            'percentage_type' => [
                'type'       => 'ENUM',
                'constraint' => ['markup', 'markdown'],
                'null'       => true,
            ],
            'percentage_value' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,4',
                'null'       => true,
            ],
            'round_off_to' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'currency' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['active', 'inactive'],
                'default'    => 'active',
            ],
            'created_by' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => true,
            ],
            'updated_by' => [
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
        $this->forge->addKey('type');
        $this->forge->addKey('status');
        $this->forge->addKey('item_rate_mode');
        $this->forge->createTable('price_lists');
    }

    public function down()
    {
        $this->forge->dropTable('price_lists', true);
    }
}
