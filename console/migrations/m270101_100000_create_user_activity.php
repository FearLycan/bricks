<?php

use yii\db\Migration;

/**
 * Account statistics for the admin panel, one row per user. Kept out of {{%user}} so that
 * browsing does not change user.updated_at. No IP addresses and no browsing history here.
 */
class m270101_100000_create_user_activity extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%user_activity}}', [
            'user_id'           => $this->integer()->notNull(),
            'email_verified_at' => $this->dateTime()->null(),
            'last_login_at'     => $this->dateTime()->null(),
            'login_count'       => $this->integer()->unsigned()->notNull()->defaultValue(0),
            'last_seen_at'      => $this->dateTime()->null(),
            'active_days'       => $this->integer()->unsigned()->notNull()->defaultValue(0),
            'signup_language'   => $this->string(5)->null(),
            'last_language'     => $this->string(5)->null(),
            'last_device'       => $this->string(10)->null(),
            'PRIMARY KEY ([[user_id]])',
        ]);
        $this->createIndex('idx-user_activity-last_seen', '{{%user_activity}}', 'last_seen_at');
        $this->addForeignKey('fk-user_activity-user', '{{%user_activity}}', 'user_id', '{{%user}}', 'id', 'CASCADE', 'CASCADE');
    }

    public function safeDown()
    {
        $this->dropTable('{{%user_activity}}');
    }
}
