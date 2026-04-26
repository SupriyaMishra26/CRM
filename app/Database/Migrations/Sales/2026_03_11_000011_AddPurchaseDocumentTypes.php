<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPurchaseDocumentTypes extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('invoices') && $this->columnExists('invoices', 'transaction_type')) {
            $this->db->query(
                "ALTER TABLE `invoices` MODIFY `transaction_type` ENUM('invoice','credit_note','debit_note','bill','vendor_credit') NOT NULL DEFAULT 'invoice'"
            );
        }

        if ($this->db->tableExists('recurring_invoice_templates') && ! $this->columnExists('recurring_invoice_templates', 'transaction_type')) {
            $this->forge->addColumn('recurring_invoice_templates', [
                'transaction_type' => [
                    'type'       => 'ENUM',
                    'constraint' => ['invoice', 'bill'],
                    'default'    => 'invoice',
                    'after'      => 'id',
                ],
            ]);
        }

        if ($this->db->tableExists('recurring_invoice_templates') && $this->columnExists('recurring_invoice_templates', 'transaction_type')) {
            $this->db->table('recurring_invoice_templates')
                ->set(['transaction_type' => 'invoice'])
                ->where('(transaction_type IS NULL OR transaction_type = "")', null, false)
                ->update();
        }
    }

    public function down()
    {
        if ($this->db->tableExists('recurring_invoice_templates') && $this->columnExists('recurring_invoice_templates', 'transaction_type')) {
            $this->forge->dropColumn('recurring_invoice_templates', 'transaction_type');
        }

        if ($this->db->tableExists('invoices') && $this->columnExists('invoices', 'transaction_type')) {
            $this->db->query(
                "ALTER TABLE `invoices` MODIFY `transaction_type` ENUM('invoice','credit_note','debit_note') NOT NULL DEFAULT 'invoice'"
            );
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
}

