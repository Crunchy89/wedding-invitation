<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\GalleryService;
use App\Services\WeddingService;

/**
 * Couple admin photo gallery management.
 */
class Gallery extends BaseController
{
    /**
     * Show the wedding photo gallery.
     *
     * @return string
     */
    public function index()
    {
        $data = (new WeddingService())->getPrimary();

        return view('admin/gallery/index', array_merge($data, [
            'title' => 'Galeri',
        ]));
    }

    /**
     * Upload one or more gallery photos.
     *
     * @return ResponseInterface
     */
    public function upload()
    {
        $data    = (new WeddingService())->getPrimary();
        $wedding = $data['wedding'];
        $files   = $this->request->getFileMultiple('photos') ?? [];

        // Fallback if browser sent a single file under photos
        if ($files === []) {
            $single = $this->request->getFile('photos');
            if ($single !== null) {
                $files = [$single];
            }
        }

        $valid = array_values(array_filter(
            $files,
            static fn ($f) => $f && $f->isValid() && ! $f->hasMoved()
        ));

        if ($valid === []) {
            return redirect()->to('/admin/gallery')->with('error', 'Silakan pilih satu atau beberapa foto.');
        }

        if (count($valid) > 20) {
            return redirect()->to('/admin/gallery')->with('error', 'Maksimal 20 foto per unggahan.');
        }

        $result = (new GalleryService())->uploadMany(
            (int) $wedding->id,
            $valid,
            null
        );

        if ($result['ok'] === 0) {
            $msg = $result['errors'][0] ?? 'Unggahan gagal.';
            return redirect()->to('/admin/gallery')->with('error', $msg);
        }

        $msg = $result['ok'] . ' foto berhasil diunggah.';
        if ($result['fail'] > 0) {
            $msg .= ' ' . $result['fail'] . ' gagal.';
        }

        return redirect()->to('/admin/gallery')->with('success', $msg);
    }

    /**
     * Delete selected gallery photos.
     *
     * @return ResponseInterface
     */
    public function deleteSelected()
    {
        $data = (new WeddingService())->getPrimary();
        $ids  = $this->request->getPost('ids');

        if (! is_array($ids) || $ids === []) {
            return redirect()->to('/admin/gallery')->with('error', 'Pilih foto yang ingin dihapus.');
        }

        $ids = array_map('intval', $ids);
        $deleted = (new GalleryService())->deleteMany($ids, (int) $data['wedding']->id);

        if ($deleted === 0) {
            return redirect()->to('/admin/gallery')->with('error', 'Tidak ada foto yang dihapus.');
        }

        return redirect()->to('/admin/gallery')->with('success', $deleted . ' foto dihapus.');
    }
}
