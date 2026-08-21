<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInviteThemeKeys extends Migration
{
    public function up()
    {
        $this->forge->addColumn('weddings', [
            'theme_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
                'default'    => 'garden',
                'after'      => 'invite_template_id',
            ],
        ]);

        $this->forge->addColumn('invite_templates', [
            'theme_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
                'default'    => 'garden',
                'after'      => 'style',
            ],
        ]);

        $this->db->table('weddings')->where('is_template', 1)->update(['theme_key' => 'garden']);
        $this->db->table('invite_templates')->where('slug', 'garden-romance')->update(['theme_key' => 'garden']);
        $this->db->table('invite_templates')->where('slug', 'classic-ivory')->update(['theme_key' => 'ivory']);
        $this->db->table('invite_templates')->where('slug', 'modern-dusk')->update(['theme_key' => 'dusk']);
    }

    public function down()
    {
        $this->forge->dropColumn('invite_templates', 'theme_key');
        $this->forge->dropColumn('weddings', 'theme_key');
    }
}
