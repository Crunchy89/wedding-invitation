<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCouplePublishFlow extends Migration
{
    public function up()
    {
        $this->forge->addColumn('weddings', [
            'user_id' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'id',
            ],
            'pricing_plan_id' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'user_id',
            ],
            'payment_status' => [
                'type'       => 'ENUM',
                'constraint' => ['none', 'pending', 'paid'],
                'default'    => 'none',
                'after'      => 'pricing_plan_id',
            ],
            'is_published' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'payment_status',
            ],
            'published_at' => [
                'type' => 'DATETIME',
                'null' => true,
                'after'=> 'is_published',
            ],
        ]);

        // Existing demo wedding: paid + published, owned by seed admin if present
        $this->db->query("UPDATE weddings SET payment_status = 'paid', is_published = 1, published_at = NOW() WHERE slug = 'andi-sari'");
        $this->db->query("UPDATE weddings w JOIN users u ON u.email = 'admin@wedding.test' SET w.user_id = u.id WHERE w.slug = 'andi-sari'");

        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'wedding_id'      => ['type' => 'INT', 'unsigned' => true],
            'pricing_plan_id' => ['type' => 'INT', 'unsigned' => true],
            'amount_label'    => ['type' => 'VARCHAR', 'constraint' => 40],
            'status'          => ['type' => 'ENUM', 'constraint' => ['pending', 'paid', 'failed'], 'default' => 'pending'],
            'method'          => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'demo'],
            'paid_at'         => ['type' => 'DATETIME', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('wedding_id');
        $this->forge->addForeignKey('wedding_id', 'weddings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('pricing_plan_id', 'pricing_plans', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('package_payments');
    }

    public function down()
    {
        $this->forge->dropTable('package_payments', true);
        $this->forge->dropColumn('weddings', [
            'user_id', 'pricing_plan_id', 'payment_status', 'is_published', 'published_at',
        ]);
    }
}
