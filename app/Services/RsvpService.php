<?php

namespace App\Services;

use App\Models\GuestModel;
use App\Models\RsvpModel;
use App\Models\WishModel;
use App\Models\WeddingModel;
use RuntimeException;

/**
 * Accepts guest RSVPs with capacity checks and optional wish messages.
 */
class RsvpService
{
    /**
     * Wire RSVP, guest, wish, and wedding models.
     */
    public function __construct(
        protected RsvpModel $rsvps = new RsvpModel(),
        protected GuestModel $guests = new GuestModel(),
        protected WishModel $wishes = new WishModel(),
        protected WeddingModel $weddings = new WeddingModel(),
    ) {
    }

    /**
     * Submit RSVP (+ optional wish) inside a DB transaction with capacity check.
     *
     * @param array{wedding_id:int,name:string,attendance:string,guest_count:int,message?:string,wish?:string} $data RSVP payload
     * @throws RuntimeException When wedding is missing, capacity is exceeded, or the transaction fails
     * @throws \Throwable Re-thrown after rolling back the transaction
     * @return int New RSVP id
     */
    public function submit(array $data): int
    {
        $db = db_connect();
        $db->transStart();

        try {
            $wedding = $this->weddings->find($data['wedding_id']);
            if ($wedding === null) {
                throw new RuntimeException('Pernikahan tidak ditemukan.');
            }

            $guestCount = max(1, (int) ($data['guest_count'] ?? 1));
            $attendance = $data['attendance'] ?? 'yes';

            if ($attendance === 'yes') {
                $reserved = (int) $db->table('rsvps')
                    ->selectSum('guest_count')
                    ->where('wedding_id', $wedding->id)
                    ->where('attendance', 'yes')
                    ->get()
                    ->getRow()
                    ->guest_count;

                if (($reserved + $guestCount) > (int) $wedding->guest_capacity) {
                    throw new RuntimeException('Kapasitas tamu terlampaui. Kurangi jumlah tamu atau hubungi pasangan.');
                }
            }

            // Upsert guest by name for this wedding
            $existingGuest = $this->guests
                ->where('wedding_id', $wedding->id)
                ->where('name', $data['name'])
                ->first();

            if ($existingGuest) {
                $guestId = (int) $existingGuest['id'];
            } else {
                $guestId = $this->guests->insert([
                    'wedding_id' => $wedding->id,
                    'name'       => $data['name'],
                    'side'       => 'both',
                ], true);
            }

            $rsvpId = $this->rsvps->insert([
                'wedding_id'  => $wedding->id,
                'guest_id'    => $guestId,
                'name'        => $data['name'],
                'attendance'  => $attendance,
                'guest_count' => $guestCount,
                'message'     => $data['message'] ?? null,
            ], true);

            if (! $rsvpId) {
                throw new RuntimeException('Gagal menyimpan RSVP.');
            }

            $wishText = trim((string) ($data['wish'] ?? ''));
            if ($wishText !== '') {
                $this->wishes->insert([
                    'wedding_id' => $wedding->id,
                    'rsvp_id'    => $rsvpId,
                    'name'       => $data['name'],
                    'message'    => $wishText,
                ]);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi RSVP gagal.');
            }

            return (int) $rsvpId;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }
}
