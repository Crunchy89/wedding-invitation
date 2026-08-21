<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\GuestModel;
use App\Services\WeddingService;

/**
 * Couple admin guest list management.
 */
class Guests extends BaseController
{
    /**
     * List guests for the wedding.
     *
     * @return string
     */
    public function index()
    {
        $data = (new WeddingService())->getPrimary();

        return view('admin/guests/index', [
            'title'   => 'Tamu',
            'wedding' => $data['wedding'],
            'guests'  => model(GuestModel::class)->forWedding((int) $data['wedding']->id),
        ]);
    }

    /**
     * Add a guest to the wedding guest list.
     *
     * @return ResponseInterface
     */
    public function store()
    {
        $data = (new WeddingService())->getPrimary();

        $rules = [
            'name'  => 'required|max_length[120]',
            'phone' => 'permit_empty|max_length[40]',
            'side'  => 'required|in_list[groom,bride,both]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        model(GuestModel::class)->createForWedding((int) $data['wedding']->id, [
            'name'  => (string) $this->request->getPost('name'),
            'phone' => $this->request->getPost('phone'),
            'side'  => (string) $this->request->getPost('side'),
        ]);

        return redirect()->to('/admin/guests')->with('success', 'Tamu ditambahkan.');
    }

    /**
     * Remove a guest from the wedding guest list.
     *
     * @param int $id Guest ID
     *
     * @return ResponseInterface
     */
    public function delete(int $id)
    {
        $data = (new WeddingService())->getPrimary();
        model(GuestModel::class)->deleteForWedding($id, (int) $data['wedding']->id);

        return redirect()->to('/admin/guests')->with('success', 'Tamu dihapus.');
    }
}
