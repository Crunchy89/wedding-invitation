<?php

namespace App\Services;

use App\Models\GalleryModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

/**
 * Manages wedding gallery image uploads, bulk operations, and deletions.
 */
class GalleryService
{
    /**
     * Wire gallery model and secure image uploader.
     */
    public function __construct(
        protected GalleryModel $galleries = new GalleryModel(),
        protected SecureImageUploadService $uploader = new SecureImageUploadService(),
        protected AppCacheService $cache = new AppCacheService(),
    ) {
    }

    /**
     * Store one gallery image and create a gallery row.
     *
     * @param int $weddingId Wedding id
     * @param UploadedFile $file Uploaded image file
     * @param string|null $caption Optional caption
     * @throws RuntimeException When the gallery row cannot be saved
     * @return array{id:int,url:string}
     */
    public function upload(int $weddingId, UploadedFile $file, ?string $caption = null): array
    {
        $relative = $this->uploader->storeGalleryImage($file, $weddingId);
        $url      = base_url($relative);

        $maxSort = $this->galleries->nextSortOrder($weddingId);

        $id = $this->galleries->addForWedding($weddingId, [
            'image_url'  => $url,
            'caption'    => $caption,
            'sort_order' => $maxSort,
        ]);

        if (! $id) {
            $this->uploader->deletePublicPath($relative);
            throw new RuntimeException('Tidak dapat menyimpan item galeri.');
        }

        $this->cache->forgetInviteByWeddingId($weddingId);

        return ['id' => (int) $id, 'url' => $url];
    }

    /**
     * Upload multiple gallery images, collecting successes and failures.
     *
     * @param int $weddingId Wedding id
     * @param list<UploadedFile> $files Uploaded image files
     * @param string|null $caption Optional caption applied to each success
     * @return array{ok:int,fail:int,errors:list<string>}
     */
    public function uploadMany(int $weddingId, array $files, ?string $caption = null): array
    {
        $ok     = 0;
        $fail   = 0;
        $errors = [];

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            if (! $file->isValid() || $file->hasMoved()) {
                $fail++;
                $errors[] = ($file->getClientName() ?: 'file') . ': ' . ($file->getErrorString() ?: 'tidak valid');
                continue;
            }

            try {
                $this->upload($weddingId, $file, $caption);
                $ok++;
            } catch (\Throwable $e) {
                $fail++;
                $errors[] = ($file->getClientName() ?: 'file') . ': ' . $e->getMessage();
            }
        }

        return ['ok' => $ok, 'fail' => $fail, 'errors' => $errors];
    }

    /**
     * Delete many gallery items owned by a wedding; skips failures quietly.
     *
     * @param list<int> $ids Gallery row ids
     * @param int $weddingId Owning wedding id
     * @return int Number of successfully deleted items
     */
    public function deleteMany(array $ids, int $weddingId): int
    {
        $deleted = 0;
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id <= 0) {
                continue;
            }
            try {
                $this->delete($id, $weddingId);
                $deleted++;
            } catch (\Throwable) {
                // skip missing / unauthorized
            }
        }

        return $deleted;
    }

    /**
     * Delete one gallery item and its local upload file when present.
     *
     * @param int $galleryId Gallery row id
     * @param int $weddingId Owning wedding id
     * @throws RuntimeException When the gallery item is missing or not owned
     * @return void
     */
    public function delete(int $galleryId, int $weddingId): void
    {
        $row = $this->galleries->findOwned($galleryId, $weddingId);
        if ($row === null) {
            throw new RuntimeException('Foto galeri tidak ditemukan.');
        }

        $relative = $this->urlToRelativePath((string) $row['image_url']);
        $this->galleries->deleteOwned($galleryId, $weddingId);
        $this->uploader->deletePublicPath($relative);
        $this->cache->forgetInviteByWeddingId($weddingId);
    }

    /**
     * Convert a public gallery URL into a relative uploads path, if local.
     *
     * @param string $url Absolute or site image URL
     * @return string|null Relative path under uploads/galleries/, or null
     */
    protected function urlToRelativePath(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return null;
        }

        $path = ltrim($path, '/');
        if (str_starts_with($path, 'uploads/galleries/')) {
            return $path;
        }

        return null;
    }
}
