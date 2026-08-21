<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Platform owner account + sample monthly revenue / signups for charts.
 * Also seeds a larger couple directory (active + inactive) for the owner dashboard.
 */
class OwnerSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        $existing = $this->db->table('users')->where('email', 'owner@vows.test')->get()->getRowArray();
        if ($existing === null) {
            $this->db->table('users')->insert([
                'name'       => 'Vows Owner',
                'email'      => 'owner@vows.test',
                'password'   => password_hash('owner123', PASSWORD_DEFAULT),
                'role'       => 'owner',
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $this->db->table('users')->where('id', $existing['id'])->update([
                'role'       => 'owner',
                'is_active'  => 1,
                'password'   => password_hash('owner123', PASSWORD_DEFAULT),
                'updated_at' => $now,
            ]);
        }

        // Ensure couple demo user is marked couple + active
        $this->db->table('users')
            ->where('email', 'admin@wedding.test')
            ->update(['role' => 'couple', 'is_active' => 1, 'updated_at' => $now]);

        $plans = $this->db->table('pricing_plans')->orderBy('sort_order')->get()->getResultArray();
        if ($plans === []) {
            return;
        }

        $wedding = $this->db->table('weddings')->where('slug', 'andi-sari-20261212')->get()->getRowArray()
            ?? $this->db->table('weddings')->where('is_template', 0)->orderBy('id')->get()->getRowArray()
            ?? $this->db->table('weddings')->orderBy('id')->get()->getRowArray();

        if ($wedding === null) {
            return;
        }

        $plan = $plans[1] ?? $plans[0]; // Beloved preferred
        $this->db->table('weddings')->where('id', $wedding['id'])->update([
            'pricing_plan_id' => $plan['id'],
            'payment_status'  => 'paid',
            'updated_at'      => $now,
        ]);

        $paidExists = $this->db->table('package_payments')
            ->where('wedding_id', $wedding['id'])
            ->where('status', 'paid')
            ->countAllResults();

        if ($paidExists === 0) {
            $this->db->table('package_payments')->insert([
                'wedding_id'      => $wedding['id'],
                'pricing_plan_id' => $plan['id'],
                'amount_label'    => $plan['price_label'],
                'status'          => 'paid',
                'method'          => 'demo',
                'paid_at'         => $now,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }

        $groomNames = [
            'Andi', 'Budi', 'Cahya', 'Dimas', 'Eko', 'Fajar', 'Gilang', 'Hendra',
            'Irfan', 'Joko', 'Kevin', 'Lutfi', 'Made', 'Nanda', 'Omar', 'Putra',
            'Rafi', 'Satria', 'Teguh', 'Umar', 'Vino', 'Wahyu', 'Yoga', 'Zaki',
        ];
        $brideNames = [
            'Sari', 'Ayu', 'Bella', 'Citra', 'Dina', 'Elena', 'Fitri', 'Gita',
            'Hana', 'Indah', 'Julia', 'Kartika', 'Lestari', 'Maya', 'Nadia', 'Oki',
            'Putri', 'Rina', 'Sinta', 'Tiara', 'Umi', 'Vina', 'Wulan', 'Yuni',
        ];

        // Extra synthetic couples + payments across recent months (for charts + directory)
        $samples = [];
        for ($i = 0; $i < 24; $i++) {
            $samples[] = [
                'months_ago' => $i % 6,
                'plan_idx'   => $i % count($plans),
                'is_active'  => $i % 4 === 0 ? 0 : 1, // every 4th couple deactivated
                'groom'      => $groomNames[$i % count($groomNames)],
                'bride'      => $brideNames[$i % count($brideNames)],
            ];
        }

        foreach ($samples as $i => $sample) {
            $email = sprintf('demo.couple.%d@vows.test', $i + 1);
            $user  = $this->db->table('users')->where('email', $email)->get()->getRowArray();

            $created = date(
                'Y-m-d H:i:s',
                strtotime(sprintf('-%d months', $sample['months_ago'])) + ($i * 3600)
            );
            $planRow = $plans[$sample['plan_idx']] ?? $plans[0];

            if ($user === null) {
                $this->db->table('users')->insert([
                    'name'       => $sample['groom'] . ' & ' . $sample['bride'],
                    'email'      => $email,
                    'password'   => password_hash('demo1234', PASSWORD_DEFAULT),
                    'role'       => 'couple',
                    'is_active'  => $sample['is_active'],
                    'created_at' => $created,
                    'updated_at' => $created,
                ]);
                $userId = (int) $this->db->insertID();
            } else {
                $userId = (int) $user['id'];
                $this->db->table('users')->where('id', $userId)->update([
                    'name'      => $sample['groom'] . ' & ' . $sample['bride'],
                    'role'      => 'couple',
                    'is_active' => $sample['is_active'],
                    'updated_at'=> $now,
                ]);
            }

            $slug     = sprintf('demo-couple-%d-%s', $i + 1, date('Ymd', strtotime($created)));
            $existing = $this->db->table('weddings')->where('user_id', $userId)->where('is_template', 0)->get()->getRowArray();

            if ($existing === null) {
                $this->db->table('weddings')->insert([
                    'user_id'         => $userId,
                    'pricing_plan_id' => $planRow['id'],
                    'payment_status'  => $sample['is_active'] ? 'paid' : 'unpaid',
                    'is_published'    => ($sample['is_active'] && $sample['months_ago'] <= 2) ? 1 : 0,
                    'published_at'    => ($sample['is_active'] && $sample['months_ago'] <= 2) ? $created : null,
                    'is_template'     => 0,
                    'theme_key'       => 'garden',
                    'slug'            => $slug,
                    'groom_name'      => $sample['groom'],
                    'bride_name'      => $sample['bride'],
                    'wedding_date'    => date('Y-m-d', strtotime('+6 months', strtotime($created))),
                    'hero_title'      => $sample['groom'] . ' & ' . $sample['bride'],
                    'hero_subtitle'   => 'Sample wedding',
                    'story'           => null,
                    'cover_image'     => null,
                    'guest_capacity'  => 100,
                    'music_url'       => null,
                    'created_at'      => $created,
                    'updated_at'      => $created,
                ]);
                $weddingId = (int) $this->db->insertID();

                $this->db->table('wedding_stats')->insert([
                    'wedding_id'          => $weddingId,
                    'rsvp_yes_count'      => 0,
                    'rsvp_no_count'       => 0,
                    'rsvp_maybe_count'    => 0,
                    'seats_reserved'      => 0,
                    'gifts_confirmed_sum' => 0,
                    'updated_at'          => $created,
                ]);

                if ($sample['is_active']) {
                    $this->db->table('package_payments')->insert([
                        'wedding_id'      => $weddingId,
                        'pricing_plan_id' => $planRow['id'],
                        'amount_label'    => $planRow['price_label'],
                        'status'          => 'paid',
                        'method'          => 'demo',
                        'paid_at'         => $created,
                        'created_at'      => $created,
                        'updated_at'      => $created,
                    ]);
                }
            } else {
                $this->db->table('weddings')->where('id', $existing['id'])->update([
                    'groom_name'     => $sample['groom'],
                    'bride_name'     => $sample['bride'],
                    'payment_status' => $sample['is_active'] ? 'paid' : 'unpaid',
                    'updated_at'     => $now,
                ]);
            }
        }

        $this->seedSampleOrders($plans);
    }

    /**
     * Demo checkout orders across statuses for the owner orders page.
     *
     * @param list<array<string, mixed>> $plans
     */
    protected function seedSampleOrders(array $plans): void
    {
        $templates = $this->db->table('invite_templates')->orderBy('sort_order')->get()->getResultArray();
        if ($templates === []) {
            return;
        }

        $statuses = ['pending', 'paid', 'fulfilled', 'failed', 'pending', 'fulfilled', 'paid', 'fulfilled'];
        $now      = date('Y-m-d H:i:s');

        for ($i = 0; $i < 18; $i++) {
            $code = sprintf('DEMOORD%03d', $i + 1);
            if ($this->db->table('orders')->where('order_code', $code)->countAllResults() > 0) {
                continue;
            }

            $template = $templates[$i % count($templates)];
            $status   = $statuses[$i % count($statuses)];
            $created  = date('Y-m-d H:i:s', strtotime(sprintf('-%d days', ($i * 3) + 1)));
            $amount   = (int) ($template['price_amount'] ?? 149000);
            if ($amount < 1) {
                $plan   = $plans[$i % count($plans)] ?? null;
                $amount = $plan ? (int) preg_replace('/\D+/', '', (string) $plan['price_label']) : 149000;
            }

            $this->db->table('orders')->insert([
                'order_code'          => $code,
                'email'               => sprintf('order.demo.%d@vows.test', $i + 1),
                'name'                => 'Order Demo ' . ($i + 1),
                'groom_name'          => 'Groom Order ' . ($i + 1),
                'bride_name'          => 'Bride Order ' . ($i + 1),
                'wedding_date'        => date('Y-m-d', strtotime('+8 months', strtotime($created))),
                'invite_template_id'  => $template['id'],
                'amount_total'        => $amount,
                'currency'            => 'idr',
                'status'              => $status,
                'stripe_session_id'   => null,
                'stripe_payment_intent' => null,
                'user_id'             => null,
                'wedding_id'          => null,
                'credentials_sent_at' => in_array($status, ['paid', 'fulfilled'], true) ? $created : null,
                'created_at'          => $created,
                'updated_at'          => $now,
            ]);
        }
    }
}
