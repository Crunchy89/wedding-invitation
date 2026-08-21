<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMarketingReviewsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'couple_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'location' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'quote' => [
                'type' => 'TEXT',
            ],
            'rating' => [
                'type'       => 'TINYINT',
                'unsigned'   => true,
                'default'    => 5,
            ],
            'avatar_url' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'sort_order' => [
                'type'    => 'INT',
                'default' => 0,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['is_active', 'sort_order']);
        $this->forge->createTable('marketing_reviews', true);
    }

    public function down()
    {
        $this->forge->dropTable('marketing_reviews', true);
    }
}
