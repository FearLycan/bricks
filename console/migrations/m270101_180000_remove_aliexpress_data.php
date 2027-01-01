<?php

use yii\db\Migration;

/**
 * AliExpress is no longer supported: removes its offers (reviews and review images go with
 * them through foreign keys), the import queue and the store. The data cannot be restored.
 */
class m270101_180000_remove_aliexpress_data extends Migration
{
    // MySQL commits on DDL anyway, so no safeUp(); every step can be run again.
    public function up()
    {
        if ($this->db->getTableSchema('{{%set_offer_import}}', true) !== null) {
            $this->dropTable('{{%set_offer_import}}');
        }

        $storeId = (new \yii\db\Query())->select('id')->from('{{%store}}')->where(['code' => 'ALIEXPRESS'])->scalar($this->db);
        if ($storeId !== false) {
            $this->delete('{{%set_offer}}', ['store_id' => $storeId]);
            $this->delete('{{%store}}', ['id' => $storeId]);
        }

        if ($this->db->getTableSchema('{{%set}}', true)->getColumn('offer_discovery_checked_at') !== null) {
            $this->dropIndex('{{%set_offer_discovery_checked_at_idx}}', '{{%set}}');
            $this->dropColumn('{{%set}}', 'offer_discovery_checked_at');
        }
    }

    public function down()
    {
        echo "m270101_180000_remove_aliexpress_data cannot be reverted.\n";

        return false;
    }
}
