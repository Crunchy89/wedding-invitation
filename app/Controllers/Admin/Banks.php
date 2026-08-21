<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\BankAccountModel;
use App\Services\AppCacheService;
use App\Services\WeddingService;

/**
 * Couple admin bank account management for gifts.
 */
class Banks extends BaseController
{
    /**
     * List bank accounts for the wedding.
     *
     * @return string
     */
    public function index()
    {
        $data = (new WeddingService())->getPrimary();

        return view('admin/banks/index', array_merge($data, [
            'title'       => 'Rekening bank',
            'openAddForm' => (bool) session()->getFlashdata('open_bank_form'),
        ]));
    }

    /**
     * Create or update a bank account for the wedding.
     *
     * @return ResponseInterface
     */
    public function store()
    {
        $data = (new WeddingService())->getPrimary();
        $id   = $this->request->getPost('id');

        $rules = [
            'bank_name'      => 'required|max_length[120]',
            'account_name'   => 'required|max_length[120]',
            'account_number' => 'required|max_length[60]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('open_bank_form', true);
        }

        $bankId = $id ? (int) $id : null;
        if ($bankId) {
            $owned = model(BankAccountModel::class)->findOwned($bankId, (int) $data['wedding']->id);
            if ($owned === null) {
                return redirect()->to('/admin/banks')->with('error', 'Rekening tidak ditemukan.');
            }
        }

        model(BankAccountModel::class)->saveForWedding((int) $data['wedding']->id, [
            'bank_name'      => $this->request->getPost('bank_name'),
            'account_name'   => $this->request->getPost('account_name'),
            'account_number' => $this->request->getPost('account_number'),
        ], $bankId);

        (new AppCacheService())->forgetInviteByWeddingId((int) $data['wedding']->id);

        return redirect()->to('/admin/banks')->with(
            'success',
            $bankId ? 'Rekening diperbarui.' : 'Rekening ditambahkan.'
        );
    }

    /**
     * Delete a bank account owned by the wedding.
     *
     * @param int $id Bank account ID
     *
     * @return ResponseInterface
     */
    public function delete(int $id)
    {
        $data = (new WeddingService())->getPrimary();

        $ok = model(BankAccountModel::class)->deleteOwned($id, (int) $data['wedding']->id);
        if (! $ok) {
            return redirect()->to('/admin/banks')->with('error', 'Rekening tidak ditemukan.');
        }

        (new AppCacheService())->forgetInviteByWeddingId((int) $data['wedding']->id);

        return redirect()->to('/admin/banks')->with('success', 'Rekening dihapus.');
    }
}
