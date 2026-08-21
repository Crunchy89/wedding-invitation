<?php

namespace App\Services;

use App\Entities\Wedding;
use App\Models\LoveStoryModel;
use App\Models\WeddingModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

/**
 * Couple invite editor: content, photos, music, and love-story CRUD.
 */
class InviteEditorService
{
    /**
     * Local demo defaults (checked in order).
     * Default track: public/music/1000_years.mp3
     */
    public const LOCAL_DEMO_MUSIC = 'music/1000_years.mp3';
    public const LOCAL_FALLBACK_MUSIC = 'music/demo-romantic.mp3';
    public const DEFAULT_MUSIC_URL = 'music/1000_years.mp3';

    /**
     * Wire wedding/story models and secure uploaders.
     */
    public function __construct(
        protected WeddingModel $weddings = new WeddingModel(),
        protected LoveStoryModel $stories = new LoveStoryModel(),
        protected SecureImageUploadService $uploader = new SecureImageUploadService(),
        protected SecureAudioUploadService $audio = new SecureAudioUploadService(),
        protected AppCacheService $cache = new AppCacheService(),
    ) {
    }

    /**
     * Persist invite copy, section flags, and optional cover upload.
     *
     * @param int $weddingId Couple wedding id
     * @param array{
     *   groom_name?:string,bride_name?:string,wedding_date?:string,
     *   hero_title?:string,hero_subtitle?:string,cover_image?:string,
     *   groom_bio?:string,bride_bio?:string,sections?:array<string,bool>
     * } $data Invite content fields
     * @param UploadedFile|null $coverFile Optional new cover image
     * @throws RuntimeException When the wedding is not editable or save fails
     * @return void
     */
    public function saveContent(int $weddingId, array $data, ?UploadedFile $coverFile = null): void
    {
        $this->assertEditableWedding($weddingId);

        $sections = $data['sections'] ?? [];
        $flags    = [];
        foreach (array_keys(Wedding::SECTION_KEYS) as $key) {
            $flags[$key] = ! empty($sections[$key]);
        }

        $payload = [
            'groom_name'      => $data['groom_name'] ?? '',
            'bride_name'      => $data['bride_name'] ?? '',
            'wedding_date'    => $data['wedding_date'] ?? null,
            'hero_title'      => $data['hero_title'] ?? '',
            'hero_subtitle'   => $data['hero_subtitle'] ?? '',
            'groom_bio'       => $data['groom_bio'] ?? '',
            'bride_bio'       => $data['bride_bio'] ?? '',
            'invite_sections' => json_encode($flags, JSON_UNESCAPED_UNICODE),
        ];

        if ($coverFile !== null && $coverFile->isValid() && ! $coverFile->hasMoved()) {
            $relative = $this->uploader->storeGalleryImage($coverFile, $weddingId);
            $payload['cover_image'] = base_url($relative);
        }

        $ok = $this->weddings->update($weddingId, $payload);

        if (! $ok) {
            throw new RuntimeException('Tidak dapat menyimpan undangan.');
        }

        $this->cache->forgetInviteByWeddingId($weddingId);
    }

    /**
     * Upload and set the wedding cover image URL.
     *
     * @param int $weddingId Couple wedding id
     * @param UploadedFile $file Cover image upload
     * @throws RuntimeException When the wedding is not editable or save fails
     * @return string Public cover image URL
     */
    public function uploadCoverImage(int $weddingId, UploadedFile $file): string
    {
        $this->assertEditableWedding($weddingId);
        $relative = $this->uploader->storeGalleryImage($file, $weddingId);
        $url      = base_url($relative);
        if (! $this->weddings->update($weddingId, ['cover_image' => $url])) {
            throw new RuntimeException('Tidak dapat menyimpan gambar sampul.');
        }

        $this->cache->forgetInviteByWeddingId($weddingId);

        return $url;
    }

    /**
     * Upload a groom, bride, or couple photo and replace any previous local file.
     *
     * @param int $weddingId Couple wedding id
     * @param 'groom'|'bride'|'couple' $role Photo role
     * @param UploadedFile $file Image upload
     * @throws RuntimeException When role/wedding is invalid or save fails
     * @return string Public photo URL
     */
    public function uploadCouplePhoto(int $weddingId, string $role, UploadedFile $file): string
    {
        $this->assertEditableWedding($weddingId);

        if (! in_array($role, ['groom', 'bride', 'couple'], true)) {
            throw new RuntimeException('Peran foto tidak valid.');
        }

        /** @var Wedding|null $wedding */
        $wedding = $this->weddings->find($weddingId);
        if ($wedding === null) {
            throw new RuntimeException('Pernikahan tidak ditemukan.');
        }

        $relative = $this->uploader->storeGalleryImage($file, $weddingId);
        $url      = base_url($relative);
        $field    = match ($role) {
            'groom'  => 'groom_photo',
            'bride'  => 'bride_photo',
            default  => 'couple_photo',
        };
        $previous = (string) ($wedding->{$field} ?? '');

        if (! $this->weddings->update($weddingId, [$field => $url])) {
            $this->uploader->deletePublicPath($relative);
            throw new RuntimeException('Tidak dapat menyimpan foto mempelai.');
        }

        $this->deleteIfLocalImage($previous);
        $this->cache->forgetInviteByWeddingId($weddingId);

        return $url;
    }

    /**
     * Upload invite background music (MP3) and replace any previous local file.
     *
     * @param int $weddingId Couple wedding id
     * @param UploadedFile $file MP3 upload
     * @throws RuntimeException When the wedding is missing/not editable or save fails
     * @return string Public music URL
     */
    public function uploadMusic(int $weddingId, UploadedFile $file): string
    {
        $this->assertEditableWedding($weddingId);

        /** @var Wedding|null $wedding */
        $wedding = $this->weddings->find($weddingId);
        if ($wedding === null) {
            throw new RuntimeException('Pernikahan tidak ditemukan.');
        }

        $relative = $this->audio->storeMp3($file, $weddingId);
        $url      = base_url($relative);
        $previous = (string) ($wedding->music_url ?? '');

        if (! $this->weddings->update($weddingId, ['music_url' => $url])) {
            $this->audio->deletePublicPath($relative);
            throw new RuntimeException('Tidak dapat menyimpan musik.');
        }

        $this->deleteIfLocalMusic($previous);
        $this->cache->forgetInviteByWeddingId($weddingId);

        return $url;
    }

    /**
     * Clear music_url and delete the previous local upload when present.
     *
     * @param int $weddingId Couple wedding id
     * @throws RuntimeException When the wedding is missing or not editable
     * @return void
     */
    public function clearMusic(int $weddingId): void
    {
        $this->assertEditableWedding($weddingId);

        /** @var Wedding|null $wedding */
        $wedding = $this->weddings->find($weddingId);
        if ($wedding === null) {
            throw new RuntimeException('Pernikahan tidak ditemukan.');
        }

        $previous = (string) ($wedding->music_url ?? '');
        $this->weddings->update($weddingId, ['music_url' => null]);
        $this->deleteIfLocalMusic($previous);
        $this->cache->forgetInviteByWeddingId($weddingId);
    }

    /**
     * Insert a love-story entry with optional photo.
     *
     * @param int $weddingId Couple wedding id
     * @param array{year?:string,body:string} $data Story fields
     * @param UploadedFile|null $photo Optional story photo
     * @throws RuntimeException When validation or insert fails
     * @return int New love_stories id
     */
    public function addLoveStory(int $weddingId, array $data, ?UploadedFile $photo = null): int
    {
        $this->assertEditableWedding($weddingId);

        $body = trim((string) ($data['body'] ?? ''));
        if ($body === '') {
            throw new RuntimeException('Cerita tidak boleh kosong.');
        }

        $year = trim((string) ($data['year'] ?? ''));
        if (mb_strlen($year) > 20) {
            throw new RuntimeException('Tahun terlalu panjang.');
        }

        $photoUrl = null;
        $relative = null;
        if ($photo !== null && $photo->isValid() && $photo->getError() !== UPLOAD_ERR_NO_FILE) {
            $relative = $this->uploader->storeGalleryImage($photo, $weddingId);
            $photoUrl = base_url($relative);
        }

        $id = $this->stories->insert([
            'wedding_id' => $weddingId,
            'year'       => $year !== '' ? $year : null,
            'body'       => $body,
            'photo_url'  => $photoUrl,
            'sort_order' => $this->stories->nextSortOrder($weddingId),
        ], true);

        if (! $id) {
            if ($relative) {
                $this->uploader->deletePublicPath($relative);
            }
            throw new RuntimeException('Tidak dapat menyimpan cerita.');
        }

        $this->cache->forgetInviteByWeddingId($weddingId);

        return (int) $id;
    }

    /**
     * Update an owned love-story entry, optionally replacing its photo.
     *
     * @param int $weddingId Couple wedding id
     * @param int $storyId love_stories.id
     * @param array{year?:string,body:string} $data Story fields
     * @param UploadedFile|null $photo Optional replacement photo
     * @throws RuntimeException When the story is missing or update fails
     * @return void
     */
    public function updateLoveStory(int $weddingId, int $storyId, array $data, ?UploadedFile $photo = null): void
    {
        $this->assertEditableWedding($weddingId);

        $row = $this->stories->findOwned($storyId, $weddingId);
        if ($row === null) {
            throw new RuntimeException('Cerita tidak ditemukan.');
        }

        $body = trim((string) ($data['body'] ?? ''));
        if ($body === '') {
            throw new RuntimeException('Cerita tidak boleh kosong.');
        }

        $year = trim((string) ($data['year'] ?? ''));
        if (mb_strlen($year) > 20) {
            throw new RuntimeException('Tahun terlalu panjang.');
        }

        $payload = [
            'year' => $year !== '' ? $year : null,
            'body' => $body,
        ];

        $relative = null;
        $previous = (string) ($row['photo_url'] ?? '');
        if ($photo !== null && $photo->isValid() && $photo->getError() !== UPLOAD_ERR_NO_FILE) {
            $relative = $this->uploader->storeGalleryImage($photo, $weddingId);
            $payload['photo_url'] = base_url($relative);
        }

        if (! $this->stories->update($storyId, $payload)) {
            if ($relative) {
                $this->uploader->deletePublicPath($relative);
            }
            throw new RuntimeException('Tidak dapat memperbarui cerita.');
        }

        if ($relative !== null) {
            $this->deleteIfLocalImage($previous);
        }

        $this->cache->forgetInviteByWeddingId($weddingId);
    }

    /**
     * Delete an owned love-story entry and its local photo when present.
     *
     * @param int $weddingId Couple wedding id
     * @param int $storyId love_stories.id
     * @throws RuntimeException When the story is missing or delete fails
     * @return void
     */
    public function deleteLoveStory(int $weddingId, int $storyId): void
    {
        $this->assertEditableWedding($weddingId);

        $row = $this->stories->findOwned($storyId, $weddingId);
        if ($row === null) {
            throw new RuntimeException('Cerita tidak ditemukan.');
        }

        if (! $this->stories->deleteOwned($storyId, $weddingId)) {
            throw new RuntimeException('Tidak dapat menghapus cerita.');
        }

        $this->deleteIfLocalImage((string) ($row['photo_url'] ?? ''));
        $this->cache->forgetInviteByWeddingId($weddingId);
    }

    /**
     * Resolve the playable music URL, falling back to bundled demo tracks.
     *
     * @param Wedding|null $wedding Wedding entity (may be null)
     * @return string Absolute music URL
     */
    public static function resolveMusicUrl(?Wedding $wedding): string
    {
        $url = trim((string) ($wedding->music_url ?? ''));
        if ($url !== '') {
            return $url;
        }

        // Prefer local default track if present (1000_years.mp3).
        foreach ([self::LOCAL_DEMO_MUSIC, self::LOCAL_FALLBACK_MUSIC] as $relative) {
            if (is_file(FCPATH . $relative)) {
                return base_url($relative);
            }
        }

        return base_url(self::DEFAULT_MUSIC_URL);
    }

    /**
     * Ensure the wedding exists and is not an immutable template.
     *
     * @param int $weddingId Wedding id
     * @throws RuntimeException When missing or a template wedding
     * @return void
     */
    protected function assertEditableWedding(int $weddingId): void
    {
        /** @var Wedding|null $wedding */
        $wedding = $this->weddings->find($weddingId);
        if ($wedding === null) {
            throw new RuntimeException('Pernikahan tidak ditemukan.');
        }
        if ($wedding->isTemplate()) {
            throw new RuntimeException('Undangan template tidak dapat diubah. Perubahan pasangan hanya tersimpan pada salinan mereka.');
        }
    }

    /**
     * Delete a local gallery upload referenced by a public URL, if applicable.
     *
     * @param string $url Public image URL
     * @return void
     */
    protected function deleteIfLocalImage(string $url): void
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return;
        }

        $relative = ltrim($path, '/');
        if (str_starts_with($relative, 'uploads/galleries/')) {
            $this->uploader->deletePublicPath($relative);
        }
    }

    /**
     * Delete a local music upload referenced by a public URL, if applicable.
     *
     * @param string $url Public music URL
     * @return void
     */
    protected function deleteIfLocalMusic(string $url): void
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return;
        }

        $relative = ltrim($path, '/');
        if (str_starts_with($relative, 'uploads/music/')) {
            $this->audio->deletePublicPath($relative);
        }
    }
}
