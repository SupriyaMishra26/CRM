<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExtendInvoiceStatusEnum extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('invoices') || ! $this->db->fieldExists('status', 'invoices')) {
            return;
        }

        $this->db->query(
            "ALTER TABLE `invoices` MODIFY `status` ENUM(
                'draft','sent','overdue','paid','void','open','locked',
                'pending_approval','approved','customer_viewed','partially_paid',
                'unpaid','payment_initiated','write_off'
            ) NOT NULL DEFAULT 'draft'"
        );
    }

    public function down()
    {
        if (! $this->db->tableExists('invoices') || ! $this->db->fieldExists('status', 'invoices')) {
            return;
        }

        $this->db->query(
            "UPDATE `invoices`
             SET `status` = 'draft'
             WHERE `status` NOT IN ('draft','sent','overdue','paid','void')"
        );

        $this->db->query(
            "ALTER TABLE `invoices` MODIFY `status` ENUM('draft','sent','overdue','paid','void') NOT NULL DEFAULT 'draft'"
        );
    }
}

