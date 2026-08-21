<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\GiftModel;
use App\Services\GiftService;
use App\Services\WeddingService;

/**
 * Couple admin gift confirmations and rejections.
 */
class Gifts extends BaseController
{
    /**
     * List gift submissions for the wedding.
     *
     * @return string
     */
    public function index()
    {
        $data = (new WeddingService())->getPrimary();

        return view('admin/gifts/index', [
            'title'   => 'Hadiah',
            'wedding' => $data['wedding'],
            'gifts'   => model(GiftModel::class)->forWedding((int) $data['wedding']->id),
        ]);
    }

    /**
     * Confirm a gift submission.
     *
     * @param int $id Gift ID
     *
     * @return ResponseInterface
     */
    public function confirm(int $id)
    {
        try {
            (new GiftService())->resolve($id, 'confirmed', 'Dikonfirmasi oleh admin');
        } catch (\Throwable $e) {
            return redirect()->to('/admin/gifts')->with('error', $e->getMessage());
        }

        return redirect()->to('/admin/gifts')->with('success', 'Hadiah dikonfirmasi (transaksi + buku besar).');
    }

    /**
     * Reject a gift submission.
     *
     * @param int $id Gift ID
     *
     * @return ResponseInterface
     */
    public function reject(int $id)
    {
        try {
            (new GiftService())->resolve($id, 'rejected', 'Ditolak oleh admin');
        } catch (\Throwable $e) {
            return redirect()->to('/admin/gifts')->with('error', $e->getMessage());
        }

        return redirect()->to('/admin/gifts')->with('success', 'Hadiah ditolak.');
    }
}
