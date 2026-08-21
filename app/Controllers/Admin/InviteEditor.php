<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Entities\Wedding;
use App\Services\InviteEditorService;
use App\Services\WeddingService;

/**
 * Couple admin invite content editor (copy, photos, music, love stories).
 */
class InviteEditor extends BaseController
{
    /**
     * Show the invite content editor.
     *
     * @return string
     */
    public function index()
    {
        $data = (new WeddingService())->getPrimary();

        return view('admin/invite_edit', array_merge($data, [
            'title'    => 'Edit undangan',
            'sections' => $data['wedding']->sectionFlags(),
            'labels'   => Wedding::SECTION_KEYS,
        ]));
    }

    /**
     * Save invite text content, sections, and optional cover image.
     *
     * @return ResponseInterface
     */
    public function save()
    {
        $data    = (new WeddingService())->getPrimary();
        $wedding = $data['wedding'];

        $rules = [
            'groom_name'    => 'required|max_length[120]',
            'bride_name'    => 'required|max_length[120]',
            'wedding_date'  => 'required|valid_date',
            'hero_title'    => 'permit_empty|max_length[255]',
            'hero_subtitle' => 'permit_empty|max_length[255]',
            'groom_bio'     => 'permit_empty|max_length[255]',
            'bride_bio'     => 'permit_empty|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $cover = $this->request->getFile('cover_image');
            (new InviteEditorService())->saveContent((int) $wedding->id, [
                'groom_name'    => $this->request->getPost('groom_name'),
                'bride_name'    => $this->request->getPost('bride_name'),
                'wedding_date'  => $this->request->getPost('wedding_date'),
                'hero_title'    => $this->request->getPost('hero_title'),
                'hero_subtitle' => $this->request->getPost('hero_subtitle'),
                'groom_bio'     => $this->request->getPost('groom_bio'),
                'bride_bio'     => $this->request->getPost('bride_bio'),
                'sections'      => $this->request->getPost('sections') ?? [],
            ], ($cover && $cover->isValid() && ! $cover->hasMoved()) ? $cover : null);
        } catch (\Throwable $e) {
            return redirect()->to('/edit')->with('error', $e->getMessage());
        }

        return redirect()->to('/edit')->with('success', 'Undangan diperbarui.');
    }

    /**
     * Upload a groom, bride, or couple photo.
     *
     * @param string $role Photo role (groom, bride, or couple)
     *
     * @return ResponseInterface
     */
    public function uploadPhoto(string $role)
    {
        $data = (new WeddingService())->getPrimary();
        $file = $this->request->getFile('photo');

        if ($file === null) {
            return redirect()->to('/edit')->with('error', 'Silakan pilih foto.');
        }

        try {
            (new InviteEditorService())->uploadCouplePhoto((int) $data['wedding']->id, $role, $file);
        } catch (\Throwable $e) {
            return redirect()->to('/edit')->with('error', $e->getMessage());
        }

        return redirect()->to('/edit')->with('success', match ($role) {
            'groom'  => 'Foto mempelai pria diperbarui.',
            'bride'  => 'Foto mempelai wanita diperbarui.',
            'couple' => 'Foto pasangan (busana pengantin) diperbarui.',
            default  => 'Foto diperbarui.',
        });
    }

    /**
     * Upload background music for the invite.
     *
     * @return ResponseInterface
     */
    public function uploadMusic()
    {
        $data = (new WeddingService())->getPrimary();
        $file = $this->request->getFile('music');

        if ($file === null) {
            return redirect()->to('/edit')->with('error', 'Silakan pilih file MP3.');
        }

        try {
            (new InviteEditorService())->uploadMusic((int) $data['wedding']->id, $file);
        } catch (\Throwable $e) {
            return redirect()->to('/edit')->with('error', $e->getMessage());
        }

        return redirect()->to('/edit')->with('success', 'Musik undangan diperbarui.');
    }

    /**
     * Clear custom music and restore the default track.
     *
     * @return ResponseInterface
     */
    public function clearMusic()
    {
        $data = (new WeddingService())->getPrimary();

        try {
            (new InviteEditorService())->clearMusic((int) $data['wedding']->id);
        } catch (\Throwable $e) {
            return redirect()->to('/edit')->with('error', $e->getMessage());
        }

        return redirect()->to('/edit')->with('success', 'Musik diganti ke default romantis.');
    }

    /**
     * Add a love-story entry with optional photo.
     *
     * @return ResponseInterface
     */
    public function addStory()
    {
        $data = (new WeddingService())->getPrimary();
        $file = $this->request->getFile('photo');

        $rules = [
            'year' => 'permit_empty|max_length[20]',
            'body' => 'required|max_length[4000]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->to('/edit?add=1#stories')->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            (new InviteEditorService())->addLoveStory((int) $data['wedding']->id, [
                'year' => (string) $this->request->getPost('year'),
                'body' => (string) $this->request->getPost('body'),
            ], $file);
        } catch (\Throwable $e) {
            return redirect()->to('/edit?add=1#stories')->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to('/edit#stories')->with('success', 'Cerita ditambahkan.');
    }

    /**
     * Update an existing love-story entry.
     *
     * @param int $id Love story ID
     *
     * @return ResponseInterface
     */
    public function updateStory(int $id)
    {
        $data = (new WeddingService())->getPrimary();
        $file = $this->request->getFile('photo');

        $rules = [
            'year' => 'permit_empty|max_length[20]',
            'body' => 'required|max_length[4000]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->to('/edit#stories')->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            (new InviteEditorService())->updateLoveStory((int) $data['wedding']->id, $id, [
                'year' => (string) $this->request->getPost('year'),
                'body' => (string) $this->request->getPost('body'),
            ], $file);
        } catch (\Throwable $e) {
            return redirect()->to('/edit#stories')->with('error', $e->getMessage());
        }

        return redirect()->to('/edit#stories')->with('success', 'Cerita diperbarui.');
    }

    /**
     * Delete a love-story entry.
     *
     * @param int $id Love story ID
     *
     * @return ResponseInterface
     */
    public function deleteStory(int $id)
    {
        $data = (new WeddingService())->getPrimary();

        try {
            (new InviteEditorService())->deleteLoveStory((int) $data['wedding']->id, $id);
        } catch (\Throwable $e) {
            return redirect()->to('/edit#stories')->with('error', $e->getMessage());
        }

        return redirect()->to('/edit#stories')->with('success', 'Cerita dihapus.');
    }
}
