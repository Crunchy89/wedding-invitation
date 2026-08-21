<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTemplateCssJsContent extends Migration
{
    public function up()
    {
        $this->forge->addColumn('invite_templates', [
            'css_content' => [
                'type' => 'LONGTEXT',
                'null' => true,
                'after' => 'description',
            ],
            'js_content' => [
                'type' => 'LONGTEXT',
                'null' => true,
                'after' => 'css_content',
            ],
            'css_filename' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
                'null'       => true,
                'after'      => 'js_content',
            ],
            'js_filename' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
                'null'       => true,
                'after'      => 'css_filename',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('invite_templates', [
            'css_content',
            'js_content',
            'css_filename',
            'js_filename',
        ]);
    }
}
