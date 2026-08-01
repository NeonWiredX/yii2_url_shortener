<?php

use yii\db\Migration;

/**
 * Таблица коротких ссылок.
 */
class m260801_153900_link_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp(): void
    {
        $tableOptions = $this->db->driverName === 'mysql'
            ? 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB'
            : null;

        $this->createTable('{{%link}}', [
            'id' => $this->bigPrimaryKey()->unsigned(),

            // ascii_bin обязателен: алфавит токена регистрозависимый, 'aBcDe' и
            // 'abcde' — разные ссылки. С регистронезависимой collation уникальный
            // индекс ловил бы несуществующие коллизии, а выборка по токену могла
            // бы вернуть чужую ссылку. Заодно индекс занимает 5 байт вместо 20.
            'token' => 'CHAR(5) CHARACTER SET ascii COLLATE ascii_bin NOT NULL',

            'original_url' => $this->string(2048)->notNull(),
            'created_at' => $this->integer()->unsigned()->notNull(),
        ], $tableOptions);

        $this->createIndex('uk_link_token', '{{%link}}', 'token', true);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown(): void
    {
        $this->dropTable('{{%link}}');
    }
}
