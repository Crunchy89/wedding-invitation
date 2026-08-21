<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCouplePhotoField extends Migration
{
    public function up()
    {
        $this->forge->addColumn('weddings', [
            'couple_photo' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'bride_photo',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('weddings', ['couple_photo']);
    }
}
