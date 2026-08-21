<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWeddingSchema extends Migration
{
    public function up()
    {
        // users
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 191],
            'password'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('users');

        // weddings
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'slug'            => ['type' => 'VARCHAR', 'constraint' => 120],
            'groom_name'      => ['type' => 'VARCHAR', 'constraint' => 120],
            'bride_name'      => ['type' => 'VARCHAR', 'constraint' => 120],
            'wedding_date'    => ['type' => 'DATE'],
            'hero_title'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'hero_subtitle'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'story'           => ['type' => 'TEXT', 'null' => true],
            'cover_image'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'guest_capacity'  => ['type' => 'INT', 'unsigned' => true, 'default' => 150],
            'music_url'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('weddings');

        // events
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'wedding_id'  => ['type' => 'INT', 'unsigned' => true],
            'title'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'event_date'  => ['type' => 'DATE'],
            'start_time'  => ['type' => 'TIME', 'null' => true],
            'end_time'    => ['type' => 'TIME', 'null' => true],
            'venue'       => ['type' => 'VARCHAR', 'constraint' => 191],
            'address'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'map_url'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'sort_order'  => ['type' => 'INT', 'default' => 0],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('wedding_id');
        $this->forge->addForeignKey('wedding_id', 'weddings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('events');

        // galleries
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'wedding_id' => ['type' => 'INT', 'unsigned' => true],
            'image_url'  => ['type' => 'VARCHAR', 'constraint' => 255],
            'caption'    => ['type' => 'VARCHAR', 'constraint' => 191, 'null' => true],
            'sort_order' => ['type' => 'INT', 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('wedding_id');
        $this->forge->addForeignKey('wedding_id', 'weddings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('galleries');

        // guests
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'wedding_id' => ['type' => 'INT', 'unsigned' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'phone'      => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'side'       => ['type' => 'ENUM', 'constraint' => ['groom', 'bride', 'both'], 'default' => 'both'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('wedding_id');
        $this->forge->addForeignKey('wedding_id', 'weddings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('guests');

        // rsvps
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'wedding_id'   => ['type' => 'INT', 'unsigned' => true],
            'guest_id'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 120],
            'attendance'   => ['type' => 'ENUM', 'constraint' => ['yes', 'no', 'maybe'], 'default' => 'yes'],
            'guest_count'  => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'message'      => ['type' => 'TEXT', 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('wedding_id');
        $this->forge->addForeignKey('wedding_id', 'weddings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('guest_id', 'guests', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('rsvps');

        // wishes
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'wedding_id' => ['type' => 'INT', 'unsigned' => true],
            'rsvp_id'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'message'    => ['type' => 'TEXT'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('wedding_id');
        $this->forge->addForeignKey('wedding_id', 'weddings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('rsvp_id', 'rsvps', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('wishes');

        // bank_accounts
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'wedding_id'     => ['type' => 'INT', 'unsigned' => true],
            'bank_name'      => ['type' => 'VARCHAR', 'constraint' => 120],
            'account_name'   => ['type' => 'VARCHAR', 'constraint' => 120],
            'account_number' => ['type' => 'VARCHAR', 'constraint' => 512],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('wedding_id');
        $this->forge->addForeignKey('wedding_id', 'weddings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('bank_accounts');

        // gifts
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'wedding_id'   => ['type' => 'INT', 'unsigned' => true],
            'sender_name'  => ['type' => 'VARCHAR', 'constraint' => 120],
            'amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'bank_account_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'note'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'       => ['type' => 'ENUM', 'constraint' => ['pending', 'confirmed', 'rejected'], 'default' => 'pending'],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('wedding_id');
        $this->forge->addForeignKey('wedding_id', 'weddings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('bank_account_id', 'bank_accounts', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('gifts');

        // gift_ledger (written on confirm inside transaction)
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'gift_id'    => ['type' => 'INT', 'unsigned' => true],
            'wedding_id' => ['type' => 'INT', 'unsigned' => true],
            'action'     => ['type' => 'VARCHAR', 'constraint' => 40],
            'amount'     => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'note'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('gift_id', 'gifts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('wedding_id', 'weddings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('gift_ledger');

        // audit_logs
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'wedding_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'entity'     => ['type' => 'VARCHAR', 'constraint' => 60],
            'entity_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'action'     => ['type' => 'VARCHAR', 'constraint' => 60],
            'details'    => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('audit_logs');

        // wedding_stats (denormalized, maintained by trigger + app)
        $this->forge->addField([
            'wedding_id'          => ['type' => 'INT', 'unsigned' => true],
            'rsvp_yes_count'      => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'rsvp_no_count'       => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'rsvp_maybe_count'    => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'seats_reserved'      => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'gifts_confirmed_sum' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('wedding_id', true);
        $this->forge->addForeignKey('wedding_id', 'weddings', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('wedding_stats');
    }

    public function down()
    {
        $this->forge->dropTable('wedding_stats', true);
        $this->forge->dropTable('audit_logs', true);
        $this->forge->dropTable('gift_ledger', true);
        $this->forge->dropTable('gifts', true);
        $this->forge->dropTable('bank_accounts', true);
        $this->forge->dropTable('wishes', true);
        $this->forge->dropTable('rsvps', true);
        $this->forge->dropTable('guests', true);
        $this->forge->dropTable('galleries', true);
        $this->forge->dropTable('events', true);
        $this->forge->dropTable('weddings', true);
        $this->forge->dropTable('users', true);
    }
}
