<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUserRolesAndOwner extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'role' => [
                'type'       => 'ENUM',
                'constraint' => ['couple', 'owner'],
                'default'    => 'couple',
                'null'       => false,
                'after'      => 'password',
            ],
        ]);

        $this->db->table('users')->set('role', 'couple')->update();
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'role');
    }
}
