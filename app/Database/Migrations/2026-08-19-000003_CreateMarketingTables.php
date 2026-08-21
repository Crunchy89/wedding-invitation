<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMarketingTables extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'slug'         => ['type' => 'VARCHAR', 'constraint' => 120],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 120],
            'style'        => ['type' => 'VARCHAR', 'constraint' => 255],
            'image_url'    => ['type' => 'VARCHAR', 'constraint' => 255],
            'preview_path' => ['type' => 'VARCHAR', 'constraint' => 255],
            'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order'   => ['type' => 'INT', 'default' => 0],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('invite_templates');

        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 120],
            'price_label'  => ['type' => 'VARCHAR', 'constraint' => 40],
            'period_label' => ['type' => 'VARCHAR', 'constraint' => 80],
            'is_featured'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order'   => ['type' => 'INT', 'default' => 0],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('pricing_plans');

        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'pricing_plan_id'=> ['type' => 'INT', 'unsigned' => true],
            'feature_text'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'sort_order'     => ['type' => 'INT', 'default' => 0],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('pricing_plan_id');
        $this->forge->addForeignKey('pricing_plan_id', 'pricing_plans', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('pricing_plan_features');
    }

    public function down()
    {
        $this->forge->dropTable('pricing_plan_features', true);
        $this->forge->dropTable('pricing_plans', true);
        $this->forge->dropTable('invite_templates', true);
    }
}
