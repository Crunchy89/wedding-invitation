<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EventModel;
use App\Services\AppCacheService;
use App\Services\WeddingService;

/**
 * Couple admin CRUD for wedding ceremony/reception events.
 */
class Events extends BaseController
{
    /**
     * List events for the couple's wedding.
     *
     * @return string
     */
    public function index()
    {
        $data = (new WeddingService())->getPrimary();

        return view('admin/events/index', array_merge($data, [
            'title'       => 'Acara',
            'openAddForm' => (bool) session()->getFlashdata('open_event_form'),
        ]));
    }

    /**
     * Create or update an event owned by the wedding.
     *
     * @return ResponseInterface
     */
    public function store()
    {
        $data = (new WeddingService())->getPrimary();
        $id   = $this->request->getPost('id');

        $rules = [
            'title'      => 'required|max_length[120]',
            'event_date' => 'required|valid_date',
            'venue'      => 'required|max_length[255]',
            'sort_order' => 'permit_empty|integer',
            'start_time' => 'permit_empty',
            'end_time'   => 'permit_empty',
            'address'    => 'permit_empty|max_length[500]',
            'map_url'    => 'permit_empty|max_length[500]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('open_event_form', true);
        }

        $eventId = $id ? (int) $id : null;
        if ($eventId) {
            $owned = model(EventModel::class)->findOwned($eventId, (int) $data['wedding']->id);
            if ($owned === null) {
                return redirect()->to('/admin/events')->with('error', 'Acara tidak ditemukan.');
            }
        }

        model(EventModel::class)->saveForWedding((int) $data['wedding']->id, [
            'title'      => $this->request->getPost('title'),
            'event_date' => $this->request->getPost('event_date'),
            'start_time' => $this->request->getPost('start_time'),
            'end_time'   => $this->request->getPost('end_time'),
            'venue'      => $this->request->getPost('venue'),
            'address'    => $this->request->getPost('address'),
            'map_url'    => $this->request->getPost('map_url'),
            'sort_order' => (int) ($this->request->getPost('sort_order') ?: 1),
        ], $eventId);

        (new AppCacheService())->forgetInviteByWeddingId((int) $data['wedding']->id);

        return redirect()->to('/admin/events')->with(
            'success',
            $eventId ? 'Acara diperbarui.' : 'Acara ditambahkan.'
        );
    }

    /**
     * Delete an event owned by the wedding.
     *
     * @param int $id Event ID
     *
     * @return ResponseInterface
     */
    public function delete(int $id)
    {
        $data = (new WeddingService())->getPrimary();

        $ok = model(EventModel::class)->deleteOwned($id, (int) $data['wedding']->id);
        if (! $ok) {
            return redirect()->to('/admin/events')->with('error', 'Acara tidak ditemukan.');
        }

        (new AppCacheService())->forgetInviteByWeddingId((int) $data['wedding']->id);

        return redirect()->to('/admin/events')->with('success', 'Acara dihapus.');
    }
}
