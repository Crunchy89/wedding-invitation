<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class WeddingSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('users')->insert([
            'name'       => 'Wedding Admin',
            'email'      => 'admin@wedding.test',
            'password'   => password_hash('admin123', PASSWORD_DEFAULT),
            'role'       => 'couple',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $userId = (int) $this->db->insertID();

        $this->db->table('weddings')->insert([
            'user_id'         => $userId,
            'pricing_plan_id' => null,
            'payment_status'  => 'paid',
            'is_published'    => 1,
            'published_at'    => $now,
            'slug'            => 'andi-sari-20261212',
            'groom_name'      => 'Andi Pratama',
            'bride_name'      => 'Sari Dewi',
            'wedding_date'    => '2026-12-12',
            'hero_title'      => 'Andi Pratama & Sari Dewi',
            'hero_subtitle'   => 'We invite you to celebrate our love',
            'story'           => "It began with a shared coffee in Jakarta and grew into countless weekends of laughter, quiet talks, and plans that somehow always included each other.\n\nAfter years of choosing one another, we are ready to begin our forever — and we would be honored to have you with us.",
            'cover_image'     => demo_image('1606800052052'),
            'guest_capacity'  => 120,
            'music_url'       => null,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
        $weddingId = (int) $this->db->insertID();

        $this->db->table('love_stories')->insertBatch([
            [
                'wedding_id' => $weddingId,
                'year'       => '2019',
                'body'       => 'It began with a shared coffee in Jakarta and grew into countless weekends of laughter, quiet talks, and plans that somehow always included each other.',
                'photo_url'  => demo_image('1522673607200'),
                'sort_order' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'wedding_id' => $weddingId,
                'year'       => '2023',
                'body'       => 'After years of choosing one another, we are ready to begin our forever — and we would be honored to have you with us.',
                'photo_url'  => demo_image('1519741497674'),
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $this->db->table('wedding_stats')->insert([
            'wedding_id'          => $weddingId,
            'rsvp_yes_count'      => 0,
            'rsvp_no_count'       => 0,
            'rsvp_maybe_count'    => 0,
            'seats_reserved'      => 0,
            'gifts_confirmed_sum' => 0,
            'updated_at'          => $now,
        ]);

        $this->db->table('events')->insertBatch([
            [
                'wedding_id' => $weddingId,
                'title'      => 'Holy Matrimony',
                'event_date' => '2026-12-12',
                'start_time' => '09:00:00',
                'end_time'   => '10:30:00',
                'venue'      => 'Gereja Katedral Jakarta',
                'address'    => 'Jl. Katedral No.7, Jakarta Pusat',
                'map_url'    => 'https://maps.google.com/?q=Jakarta+Cathedral',
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'wedding_id' => $weddingId,
                'title'      => 'Wedding Reception',
                'event_date' => '2026-12-12',
                'start_time' => '18:00:00',
                'end_time'   => '21:00:00',
                'venue'      => 'The Ritz-Carlton Ballroom',
                'address'    => 'Jl. Prof. DR. Satrio Kav. 3, Jakarta',
                'map_url'    => 'https://maps.google.com/?q=Ritz+Carlton+Jakarta',
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $this->db->table('galleries')->insertBatch([
            [
                'wedding_id' => $weddingId,
                'image_url'  => demo_image('1465495976277'),
                'caption'    => null,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'wedding_id' => $weddingId,
                'image_url'  => demo_image('1522673607200'),
                'caption'    => null,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'wedding_id' => $weddingId,
                'image_url'  => demo_image('1511285560929'),
                'caption'    => null,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'wedding_id' => $weddingId,
                'image_url'  => demo_image('1606800052052'),
                'caption'    => null,
                'sort_order' => 4,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $guestNames = [
            ['Budi Santoso', 'groom'],
            ['Rina Wijaya', 'bride'],
            ['Agus Setiawan', 'groom'],
            ['Maya Putri', 'bride'],
            ['Doni Kurniawan', 'groom'],
            ['Lina Marlina', 'bride'],
            ['Fajar Nugroho', 'groom'],
            ['Sinta Ayu', 'bride'],
            ['Hendra Gunawan', 'both'],
            ['Putri Anggraini', 'both'],
        ];

        foreach ($guestNames as [$name, $side]) {
            $this->db->table('guests')->insert([
                'wedding_id' => $weddingId,
                'name'       => $name,
                'phone'      => null,
                'side'       => $side,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $crypt = new \App\Services\BankNumberCrypt();
        $banks = [
            [
                'wedding_id'     => $weddingId,
                'bank_name'      => 'BCA',
                'account_name'   => 'Andi Pratama',
                'account_number' => $crypt->encrypt('1234567890'),
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'wedding_id'     => $weddingId,
                'bank_name'      => 'Mandiri',
                'account_name'   => 'Sari Dewi',
                'account_number' => $crypt->encrypt('9876543210'),
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
        ];
        $this->db->table('bank_accounts')->insertBatch($banks);

        // Sample RSVPs (will fire trigger)
        $this->db->table('rsvps')->insert([
            'wedding_id'  => $weddingId,
            'guest_id'    => 1,
            'name'        => 'Budi Santoso',
            'attendance'  => 'yes',
            'guest_count' => 2,
            'message'     => 'Cannot wait to celebrate!',
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        $this->db->table('wishes')->insert([
            'wedding_id' => $weddingId,
            'rsvp_id'    => 1,
            'name'       => 'Budi Santoso',
            'message'    => 'Congratulations! Wishing you a lifetime of happiness.',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->db->table('gifts')->insert([
            'wedding_id'      => $weddingId,
            'sender_name'     => 'Rina Wijaya',
            'amount'          => 500000,
            'bank_account_id' => 1,
            'note'            => 'Transfer on 10 Aug',
            'status'          => 'pending',
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        // Marketing homepage catalog (templates + pricing) via transactional service
        $this->call('MarketingSeeder');
        // Platform owner + sample revenue / usage for charts
        $this->call('OwnerSeeder');
    }
}
