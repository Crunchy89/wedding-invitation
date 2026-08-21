<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInviteEditorFields extends Migration
{
    public function up()
    {
        $this->forge->addColumn('weddings', [
            'groom_photo' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'cover_image',
            ],
            'bride_photo' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'groom_photo',
            ],
            'groom_bio' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'bride_photo',
            ],
            'bride_bio' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'groom_bio',
            ],
            'invite_sections' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'bride_bio',
            ],
        ]);

        $defaults = json_encode([
            'opening' => true,
            'couple'  => true,
            'events'  => true,
            'story'   => true,
            'gallery' => true,
            'rsvp'    => true,
            'gift'    => true,
            'wishes'  => true,
        ], JSON_UNESCAPED_UNICODE);

        $this->db->table('weddings')->set('invite_sections', $defaults)->update();
        $this->db->table('weddings')->set([
            'groom_bio' => 'Putra dari keluarga besar',
            'bride_bio' => 'Putri dari keluarga besar',
        ])->update();
    }

    public function down()
    {
        $this->forge->dropColumn('weddings', [
            'groom_photo',
            'bride_photo',
            'groom_bio',
            'bride_bio',
            'invite_sections',
        ]);
    }
}
