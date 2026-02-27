<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddZohoStyleFieldsToItems extends Migration
{
    public function up()
    {
        $this->forge->addColumn('items', [
            'unit' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'after'      => 'type',
            ],
            'is_taxable' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'after'      => 'unit',
            ],
            'sales_enabled' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'after'      => 'description',
            ],
            'purchase_enabled' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'after'      => 'sales_description',
            ],
            'reporting_tags' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'preferred_vendor',
            ],
            'image_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => true,
                'after'      => 'reporting_tags',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('items', [
            'unit',
            'is_taxable',
            'sales_enabled',
            'purchase_enabled',
            'reporting_tags',
            'image_path',
        ]);
    }
}
