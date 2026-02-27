<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddHsnAndTaxPreferenceFields extends Migration
{
    public function up()
    {
        $db = \Config\Database::connect();

        if ($db->tableExists('items')) {
            $itemColumns = [];

            if (! $db->fieldExists('hsn_or_sac', 'items')) {
                $itemColumns['hsn_or_sac'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                    'after'      => 'unit',
                ];
            }

            if (! $db->fieldExists('tax_preference', 'items')) {
                $itemColumns['tax_preference'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'default'    => 'taxable',
                    'after'      => 'is_taxable',
                ];
            }

            if ($itemColumns !== []) {
                $this->forge->addColumn('items', $itemColumns);
            }
        }

        if ($db->tableExists('item_preferences')) {
            $preferenceColumns = [];

            if (! $db->fieldExists('hsn_sac_enabled', 'item_preferences')) {
                $preferenceColumns['hsn_sac_enabled'] = [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                    'after'      => 'notify_user',
                ];
            }

            if (! $db->fieldExists('hsn_sac_mandate', 'item_preferences')) {
                $preferenceColumns['hsn_sac_mandate'] = [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 4,
                    'after'      => 'hsn_sac_enabled',
                ];
            }

            if ($preferenceColumns !== []) {
                $this->forge->addColumn('item_preferences', $preferenceColumns);
            }
        }
    }

    public function down()
    {
        $db = \Config\Database::connect();

        if ($db->tableExists('items')) {
            $dropItemsColumns = [];
            foreach (['hsn_or_sac', 'tax_preference'] as $column) {
                if ($db->fieldExists($column, 'items')) {
                    $dropItemsColumns[] = $column;
                }
            }

            if ($dropItemsColumns !== []) {
                $this->forge->dropColumn('items', $dropItemsColumns);
            }
        }

        if ($db->tableExists('item_preferences')) {
            $dropPreferenceColumns = [];
            foreach (['hsn_sac_enabled', 'hsn_sac_mandate'] as $column) {
                if ($db->fieldExists($column, 'item_preferences')) {
                    $dropPreferenceColumns[] = $column;
                }
            }

            if ($dropPreferenceColumns !== []) {
                $this->forge->dropColumn('item_preferences', $dropPreferenceColumns);
            }
        }
    }
}
