<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\WeddingService;

/**
 * Couple admin wedding details editing.
 */
class Wedding extends BaseController
{
    /**
     * Show the wedding details edit form.
     *
     * @return string
     */
    public function edit()
    {
        $data = (new WeddingService())->getPrimary();

        return view('admin/wedding/edit', array_merge($data, [
            'title' => 'Pernikahan',
        ]));
    }

    /**
     * Update wedding details and optional cover image.
     *
     * @return ResponseInterface
     */
    public function update()
    {
        $data    = (new WeddingService())->getPrimary();
        $wedding = $data['wedding'];

        $rules = [
            'groom_name'     => 'required|max_length[120]',
            'bride_name'     => 'required|max_length[120]',
            'wedding_date'   => 'required|valid_date',
            'hero_title'     => 'permit_empty|max_length[255]',
            'hero_subtitle'  => 'permit_empty|max_length[255]',
            'story'          => 'permit_empty',
            'guest_capacity' => 'required|integer|greater_than[0]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $payload = [
            'groom_name'     => $this->request->getPost('groom_name'),
            'bride_name'     => $this->request->getPost('bride_name'),
            'wedding_date'   => $this->request->getPost('wedding_date'),
            'hero_title'     => $this->request->getPost('hero_title'),
            'hero_subtitle'  => $this->request->getPost('hero_subtitle'),
            'story'          => $this->request->getPost('story'),
            'guest_capacity' => (int) $this->request->getPost('guest_capacity'),
        ];

        $cover = $this->request->getFile('cover_image');
        if ($cover && $cover->isValid() && ! $cover->hasMoved()) {
            try {
                $relative = (new \App\Services\SecureImageUploadService())->storeGalleryImage($cover, (int) $wedding->id);
                $payload['cover_image'] = base_url($relative);
            } catch (\Throwable $e) {
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }
        }

        (new WeddingService())->updateWedding((int) $wedding->id, $payload);

        return redirect()->to('/admin/wedding')->with('success', 'Detail pernikahan diperbarui.');
    }
}
