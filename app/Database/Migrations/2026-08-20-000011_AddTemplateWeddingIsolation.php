<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Separate immutable template weddings from couple invitation copies.
 * Couple edits only touch their own wedding_id — never the template original.
 */
class AddTemplateWeddingIsolation extends Migration
{
    public function up()
    {
        $this->forge->addColumn('weddings', [
            'is_template' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
                'after'      => 'invite_template_id',
            ],
            'cloned_from_wedding_id' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'is_template',
            ],
        ]);

        $this->forge->addColumn('invite_templates', [
            'template_wedding_id' => [
                'type'       => 'INT',
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'preview_path',
            ],
        ]);

        $db  = $this->db;
        $now = date('Y-m-d H:i:s');

        // Prefer the primary demo invite as the immutable template master.
        $master = $db->table('weddings')
            ->where('slug', 'andi-sari')
            ->get()
            ->getRowArray();

        if ($master === null) {
            $master = $db->table('weddings')
                ->orderBy('id', 'ASC')
                ->get()
                ->getRowArray();
        }

        if ($master === null) {
            return;
        }

        $masterId = (int) $master['id'];
        $ownerId  = $master['user_id'] !== null ? (int) $master['user_id'] : null;

        $db->table('weddings')->where('id', $masterId)->update([
            'is_template' => 1,
            'user_id'     => null,
            'updated_at'  => $now,
        ]);

        // Give the previous couple owner an editable clone so /edit does not mutate the template.
        if ($ownerId !== null) {
            $cloneSlug = $this->uniqueSlug($db, (string) $master['groom_name'], (string) $master['bride_name'], (string) $master['wedding_date']);
            $cloneData = $master;
            unset($cloneData['id']);
            $cloneData['user_id']               = $ownerId;
            $cloneData['slug']                  = $cloneSlug;
            $cloneData['is_template']           = 0;
            $cloneData['cloned_from_wedding_id']= $masterId;
            $cloneData['is_published']          = 0;
            $cloneData['published_at']          = null;
            $cloneData['created_at']            = $now;
            $cloneData['updated_at']            = $now;

            $db->table('weddings')->insert($cloneData);
            $cloneId = (int) $db->insertID();

            $this->cloneChildren($db, $masterId, $cloneId, $now);

            if (! $db->table('wedding_stats')->where('wedding_id', $cloneId)->countAllResults()) {
                $db->table('wedding_stats')->insert([
                    'wedding_id'          => $cloneId,
                    'rsvp_yes_count'      => 0,
                    'rsvp_no_count'       => 0,
                    'rsvp_maybe_count'    => 0,
                    'seats_reserved'      => 0,
                    'gifts_confirmed_sum' => 0,
                    'updated_at'          => $now,
                ]);
            }
        }

        // Point catalog templates at the master wedding for preview + future clones.
        $db->table('invite_templates')->update([
            'template_wedding_id' => $masterId,
            'preview_path'        => 'i/' . $master['slug'],
            'updated_at'          => $now,
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('invite_templates', 'template_wedding_id');
        $this->forge->dropColumn('weddings', 'cloned_from_wedding_id');
        $this->forge->dropColumn('weddings', 'is_template');
    }

    protected function uniqueSlug($db, string $groom, string $bride, string $date): string
    {
        $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $groom . '-' . $bride), '-'));
        if ($base === '') {
            $base = 'couple';
        }
        $suffix = preg_replace('/\D+/', '', $date) ?: date('Ymd');
        $slug   = $base . '-' . $suffix;
        $i      = 2;
        while ($db->table('weddings')->where('slug', $slug)->countAllResults() > 0) {
            $slug = $base . '-' . $suffix . '-' . $i;
            $i++;
        }

        return $slug;
    }

    protected function cloneChildren($db, int $fromId, int $toId, string $now): void
    {
        foreach (['events', 'galleries', 'bank_accounts', 'love_stories'] as $table) {
            if (! $db->tableExists($table)) {
                continue;
            }
            $rows = $db->table($table)->where('wedding_id', $fromId)->get()->getResultArray();
            foreach ($rows as $row) {
                unset($row['id']);
                $row['wedding_id'] = $toId;
                if (array_key_exists('created_at', $row)) {
                    $row['created_at'] = $now;
                }
                if (array_key_exists('updated_at', $row)) {
                    $row['updated_at'] = $now;
                }
                $db->table($table)->insert($row);
            }
        }
    }
}
