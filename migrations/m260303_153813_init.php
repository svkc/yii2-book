<?php

use yii\db\Migration;

class m260303_153813_init extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('author', [
      			'id' => $this->primaryKey(),
      			'full_name' => $this->string(255)->notNull(),
   		]);
        $this->createTable('book', [
      			'id' => $this->primaryKey(),
      			'title' => $this->string(255)->notNull(),
      			'year' => $this->integer()->notNull(),
      			'description' => $this->text(),
      			'isbn' => $this->string(20)->notNull()->unique(),
      			'cover_image' => $this->string(255),
   		]);
        $this->createTable('book_author', [
      			'book_id' => $this->integer()->notNull(),
      			'author_id' => $this->integer()->notNull(),
      			'PRIMARY KEY(book_id, author_id)',
  		]);
        $this->createTable('subscription', [
      			'id' => $this->primaryKey(),
      			'author_id' => $this->integer()->notNull(),
      			'phone' => $this->string(20)->notNull(),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m260303_153813_init cannot be reverted.\n";

        return false;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260303_153813_init cannot be reverted.\n";

        return false;
    }
    */
}
