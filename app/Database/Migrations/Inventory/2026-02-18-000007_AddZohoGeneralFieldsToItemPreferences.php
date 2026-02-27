<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddZohoGeneralFieldsToItemPreferences extends Migration
{
    public function up()
    {
        $db = \Config\Database::connect();
        if (! $db->tableExists('item_preferences')) {
            return;
        }

        $columns = [];

        if (! $db->fieldExists('quantity_precision', 'item_preferences')) {
            $columns['quantity_precision'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 2,
                'after'      => 'notify_user',
            ];
        }

        if (! $db->fieldExists('allow_duplicate_item_names', 'item_preferences')) {
            $columns['allow_duplicate_item_names'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'quantity_precision',
            ];
        }

        if (! $db->fieldExists('enhanced_item_search', 'item_preferences')) {
            $columns['enhanced_item_search'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'allow_duplicate_item_names',
            ];
        }

        if (! $db->fieldExists('price_lists_enabled', 'item_preferences')) {
            $columns['price_lists_enabled'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'enhanced_item_search',
            ];
        }

        if (! $db->fieldExists('line_item_pricebook', 'item_preferences')) {
            $columns['line_item_pricebook'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'price_lists_enabled',
            ];
        }

        if (! $db->fieldExists('warning_out_of_stock', 'item_preferences')) {
            $columns['warning_out_of_stock'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'line_item_pricebook',
            ];
        }

        if (! $db->fieldExists('track_landed_cost', 'item_preferences')) {
            $columns['track_landed_cost'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'warning_out_of_stock',
            ];
        }

        if ($columns !== []) {
            $this->forge->addColumn('item_preferences', $columns);
        }
    }

    public function down()
    {
        $db = \Config\Database::connect();
        if (! $db->tableExists('item_preferences')) {
            return;
        }

        $dropColumns = [];
        foreach ([
            'quantity_precision',
            'allow_duplicate_item_names',
            'enhanced_item_search',
            'price_lists_enabled',
            'line_item_pricebook',
            'warning_out_of_stock',
            'track_landed_cost',
        ] as $column) {
            if ($db->fieldExists($column, 'item_preferences')) {
                $dropColumns[] = $column;
            }
        }

        if ($dropColumns !== []) {
            $this->forge->dropColumn('item_preferences', $dropColumns);
        }
    }
}
