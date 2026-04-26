<?php

namespace App\Database\Migrations\Sales;

use CodeIgniter\Database\Migration;

class CreateSalesDocumentPreferences extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('sales_document_preferences')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'company_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
                'null'       => true,
            ],
            'company_address' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'company_email' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
                'null'       => true,
            ],
            'company_phone' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ],
            'gstin' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'null'       => true,
            ],
            'pan' => [
                'type'       => 'VARCHAR',
                'constraint' => 24,
                'null'       => true,
            ],
            'bank_details' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'default_terms' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'default_declaration' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'template_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'default'    => 'classic',
            ],
            'primary_color' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => '#1d4ed8',
            ],
            'font_family' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
                'default'    => 'DejaVu Sans',
            ],
            'logo_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'signature_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'stamp_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'qr_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'show_signature' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'show_stamp' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'show_qr' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'show_terms' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'show_declaration' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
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
        $this->forge->createTable('sales_document_preferences', true);
    }

    public function down()
    {
        if ($this->db->tableExists('sales_document_preferences')) {
            $this->forge->dropTable('sales_document_preferences', true);
        }
    }
}

