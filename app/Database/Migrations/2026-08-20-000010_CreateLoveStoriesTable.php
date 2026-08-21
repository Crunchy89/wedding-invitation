<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLoveStoriesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'wedding_id' => ['type' => 'INT', 'unsigned' => true],
            'year'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'body'       => ['type' => 'TEXT', 'null' => false],
            'photo_url'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'sort_order' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['wedding_id', 'sort_order']);
        $this->forge->createTable('love_stories', true);

        // Migrate legacy weddings.story text into first timeline entry when present.
        $rows = $this->db->table('weddings')
            ->select('id, story')
            ->where('story IS NOT NULL')
            ->where('story !=', '')
            ->get()
            ->getResultArray();

        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            $body = trim((string) ($row['story'] ?? ''));
            if ($body === '') {
                continue;
            }
            $this->db->table('love_stories')->insert([
                'wedding_id' => (int) $row['id'],
                'year'       => null,
                'body'       => $body,
                'photo_url'  => null,
                'sort_order' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('love_stories', true);
    }
}
