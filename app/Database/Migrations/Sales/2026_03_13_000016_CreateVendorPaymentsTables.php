<?php

namespace App\Database\Migrations\Sales;

use CodeIgniter\Database\Migration;

class CreateVendorPaymentsTables extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('vendor_payments')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'vendor_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'vendor_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'branch' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
                'payment_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                ],
                'payment_date' => [
                    'type' => 'DATE',
                    'null' => true,
                ],
                'payment_mode' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                ],
                'paid_through' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
                'reference_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
                'payment_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'default'    => 'bill_payment',
                ],
                'amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,2',
                    'default'    => 0,
                ],
                'bank_charges' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,2',
                    'default'    => 0,
                ],
                'unused_amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,2',
                    'default'    => 0,
                ],
                'status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'paid',
                ],
                'notes' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'attachments_json' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'refund_amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,2',
                    'default'    => 0,
                ],
                'refund_reason' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'refunded_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'created_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'created_by_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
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
            $this->forge->addKey('vendor_id');
            $this->forge->addKey('payment_date');
            $this->forge->addKey('status');
            $this->forge->addUniqueKey('payment_number');
            $this->forge->createTable('vendor_payments');
        }

        if (! $this->db->tableExists('vendor_payment_allocations')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'vendor_payment_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'bill_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'bill_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                ],
                'bill_date' => [
                    'type' => 'DATE',
                    'null' => true,
                ],
                'amount_due' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,2',
                    'default'    => 0,
                ],
                'amount_applied' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,2',
                    'default'    => 0,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);

            $this->forge->addKey('id', true);
            $this->forge->addKey('vendor_payment_id');
            $this->forge->addKey('bill_id');
            $this->forge->createTable('vendor_payment_allocations');
        }
    }

    public function down()
    {
        if ($this->db->tableExists('vendor_payment_allocations')) {
            $this->forge->dropTable('vendor_payment_allocations', true);
        }
        if ($this->db->tableExists('vendor_payments')) {
            $this->forge->dropTable('vendor_payments', true);
        }
    }
}
