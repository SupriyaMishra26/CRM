<?php

namespace App\Database\Migrations\Sales;

use CodeIgniter\Database\Migration;

class AddInvoicePreferenceFieldsToSalesDocumentPreferences extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('sales_document_preferences')) {
            return;
        }

        $fields = [];

        if (! $this->db->fieldExists('allow_edit_sent_invoice', 'sales_document_preferences')) {
            $fields['allow_edit_sent_invoice'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'after'      => 'show_declaration',
            ];
        }
        if (! $this->db->fieldExists('show_expense_receipts_in_pdf', 'sales_document_preferences')) {
            $fields['show_expense_receipts_in_pdf'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'allow_edit_sent_invoice',
            ];
        }
        if (! $this->db->fieldExists('invoice_order_number_mode', 'sales_document_preferences')) {
            $fields['invoice_order_number_mode'] = [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'default'    => 'sales_order_number',
                'after'      => 'show_expense_receipts_in_pdf',
            ];
        }
        if (! $this->db->fieldExists('notify_customer_online_payment', 'sales_document_preferences')) {
            $fields['notify_customer_online_payment'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'after'      => 'invoice_order_number_mode',
            ];
        }
        if (! $this->db->fieldExists('include_payment_receipt_with_thank_you', 'sales_document_preferences')) {
            $fields['include_payment_receipt_with_thank_you'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'after'      => 'notify_customer_online_payment',
            ];
        }
        if (! $this->db->fieldExists('automate_thank_you_on_online_payment', 'sales_document_preferences')) {
            $fields['automate_thank_you_on_online_payment'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'after'      => 'include_payment_receipt_with_thank_you',
            ];
        }
        if (! $this->db->fieldExists('invoice_qr_enabled', 'sales_document_preferences')) {
            $fields['invoice_qr_enabled'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'automate_thank_you_on_online_payment',
            ];
        }
        if (! $this->db->fieldExists('invoice_qr_type', 'sales_document_preferences')) {
            $fields['invoice_qr_type'] = [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'default'    => 'upi_id',
                'after'      => 'invoice_qr_enabled',
            ];
        }
        if (! $this->db->fieldExists('invoice_qr_upi_id', 'sales_document_preferences')) {
            $fields['invoice_qr_upi_id'] = [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
                'after'      => 'invoice_qr_type',
            ];
        }
        if (! $this->db->fieldExists('invoice_qr_description', 'sales_document_preferences')) {
            $fields['invoice_qr_description'] = [
                'type'       => 'VARCHAR',
                'constraint' => 200,
                'null'       => true,
                'after'      => 'invoice_qr_upi_id',
            ];
        }
        if (! $this->db->fieldExists('hide_zero_value_line_items', 'sales_document_preferences')) {
            $fields['hide_zero_value_line_items'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'invoice_qr_description',
            ];
        }

        if ($fields !== []) {
            $this->forge->addColumn('sales_document_preferences', $fields);
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('sales_document_preferences')) {
            return;
        }

        $columns = [
            'allow_edit_sent_invoice',
            'show_expense_receipts_in_pdf',
            'invoice_order_number_mode',
            'notify_customer_online_payment',
            'include_payment_receipt_with_thank_you',
            'automate_thank_you_on_online_payment',
            'invoice_qr_enabled',
            'invoice_qr_type',
            'invoice_qr_upi_id',
            'invoice_qr_description',
            'hide_zero_value_line_items',
        ];

        foreach ($columns as $column) {
            if ($this->db->fieldExists($column, 'sales_document_preferences')) {
                $this->forge->dropColumn('sales_document_preferences', $column);
            }
        }
    }
}

