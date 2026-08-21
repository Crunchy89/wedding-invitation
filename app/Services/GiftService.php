<?php

namespace App\Services;

use App\Models\GiftLedgerModel;
use App\Models\GiftModel;
use App\Models\WeddingStatsModel;
use RuntimeException;

/**
 * Handles guest gift submissions and admin confirm/reject workflows.
 */
class GiftService
{
    /**
     * Wire gift, ledger, and wedding stats models.
     */
    public function __construct(
        protected GiftModel $gifts = new GiftModel(),
        protected GiftLedgerModel $ledger = new GiftLedgerModel(),
        protected WeddingStatsModel $stats = new WeddingStatsModel(),
    ) {
    }

    /**
     * Guest submits a gift confirmation (pending).
     *
     * @param array{wedding_id:int,sender_name:string,amount:mixed,bank_account_id?:int|null,note?:string|null} $data Gift payload
     * @throws RuntimeException When the gift row cannot be inserted
     * @return int New gift id
     */
    public function submit(array $data): int
    {
        $id = $this->gifts->insert([
            'wedding_id'      => $data['wedding_id'],
            'sender_name'     => $data['sender_name'],
            'amount'          => $data['amount'],
            'bank_account_id' => $data['bank_account_id'] ?? null,
            'note'            => $data['note'] ?? null,
            'status'          => 'pending',
        ], true);

        if (! $id) {
            throw new RuntimeException('Gagal menyimpan konfirmasi hadiah.');
        }

        return (int) $id;
    }

    /**
     * Admin confirms or rejects a gift inside a DB transaction.
     * Confirm writes gift_ledger and updates wedding_stats gifts sum.
     *
     * @param int $giftId Gift id
     * @param string $action Either "confirmed" or "rejected"
     * @param string|null $note Optional admin note
     * @throws RuntimeException When action/gift is invalid or the transaction fails
     * @throws \Throwable Re-thrown after rolling back the transaction
     * @return void
     */
    public function resolve(int $giftId, string $action, ?string $note = null): void
    {
        if (! in_array($action, ['confirmed', 'rejected'], true)) {
            throw new RuntimeException('Aksi hadiah tidak valid.');
        }

        $db = db_connect();
        $db->transStart();

        try {
            $gift = $this->gifts->find($giftId);
            if ($gift === null) {
                throw new RuntimeException('Hadiah tidak ditemukan.');
            }

            if ($gift->status !== 'pending') {
                throw new RuntimeException('Hanya hadiah berstatus menunggu yang dapat diperbarui.');
            }

            $updated = $this->gifts->update($giftId, [
                'status' => $action,
                'note'   => $note ?? $gift->note,
            ]);

            if (! $updated) {
                throw new RuntimeException('Gagal memperbarui status hadiah.');
            }

            $this->ledger->insert([
                'gift_id'    => $giftId,
                'wedding_id' => $gift->wedding_id,
                'action'     => $action,
                'amount'     => $gift->amount,
                'note'       => $note ?? ('Hadiah ' . $action),
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            if ($action === 'confirmed') {
                $existing = $this->stats->find($gift->wedding_id);
                if ($existing) {
                    $this->stats->update($gift->wedding_id, [
                        'gifts_confirmed_sum' => ((float) $existing['gifts_confirmed_sum']) + (float) $gift->amount,
                        'updated_at'          => date('Y-m-d H:i:s'),
                    ]);
                } else {
                    $this->stats->insert([
                        'wedding_id'          => $gift->wedding_id,
                        'gifts_confirmed_sum' => $gift->amount,
                        'updated_at'          => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            // App-level audit (trigger covers RSVP; gifts get explicit audit here)
            (new AuditService())->log(
                (int) $gift->wedding_id,
                'gift',
                $action,
                sprintf('Hadiah dari %s — Rp %s (%s)', $gift->sender_name, number_format((float) $gift->amount, 0, ',', '.'), $action),
                $giftId
            );

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new RuntimeException('Transaksi hadiah gagal.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }
}
