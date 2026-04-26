<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInvoiceDocumentTypeSupport extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('invoices')) {
            return;
        }

        if (! $this->columnExists('invoices', 'transaction_type')) {
            $this->forge->addColumn('invoices', [
                'transaction_type' => [
                    'type'       => 'ENUM',
                    'constraint' => ['invoice', 'credit_note', 'debit_note'],
                    'default'    => 'invoice',
                    'after'      => 'id',
                ],
            ]);
        }

        if (! $this->columnExists('invoices', 'reference_number')) {
            $this->forge->addColumn('invoices', [
                'reference_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                    'after'      => 'order_number',
                ],
            ]);
        }

        if (! $this->columnExists('invoices', 'reason')) {
            $this->forge->addColumn('invoices', [
                'reason' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                    'after'      => 'branch',
                ],
            ]);
        }

        $this->db->table('invoices')
            ->set(['transaction_type' => 'invoice'])
            ->where('(transaction_type IS NULL OR transaction_type = "")', null, false)
            ->update();

        if (! $this->indexExists('invoices', 'idx_invoices_transaction_type')) {
            $this->db->query('CREATE INDEX idx_invoices_transaction_type ON invoices (transaction_type)');
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('invoices')) {
            return;
        }

        if ($this->indexExists('invoices', 'idx_invoices_transaction_type')) {
            $this->db->query('DROP INDEX idx_invoices_transaction_type ON invoices');
        }

        if ($this->columnExists('invoices', 'reason')) {
            $this->forge->dropColumn('invoices', 'reason');
        }
        if ($this->columnExists('invoices', 'reference_number')) {
            $this->forge->dropColumn('invoices', 'reference_number');
        }
        if ($this->columnExists('invoices', 'transaction_type')) {
            $this->forge->dropColumn('invoices', 'transaction_type');
        }
    }

    private function columnExists(string $table, string $column): bool
    {
        foreach ($this->db->getFieldData($table) as $field) {
            if (strcasecmp((string) $field->name, $column) === 0) {
                return true;
            }
        }
        return false;
    }

    private function indexExists(string $table, string $indexName): bool
    {
        foreach ($this->db->getIndexData($table) as $index) {
            if (strcasecmp((string) ($index->name ?? ''), $indexName) === 0) {
                return true;
            }
        }
        return false;
    }
}

