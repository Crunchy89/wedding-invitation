<?php

namespace App\Services;

use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

/**
 * Validates and stores wedding invite MP3 uploads.
 */
class SecureAudioUploadService
{
    public const MAX_BYTES = 33_554_432; // 32 MB

    protected array $blockedExtensions = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8',
        'cgi', 'pl', 'py', 'asp', 'aspx', 'jsp', 'htaccess', 'shtml',
        'exe', 'sh', 'bash', 'cmd', 'bat', 'js', 'svg', 'html', 'htm',
        'img', 'iso', 'bin', 'dll', 'so', 'dylib',
    ];

    /**
     * Store a safe MP3. Returns relative public path.
     *
     * @param UploadedFile $file Uploaded audio file
     * @param int $weddingId Wedding id used for the storage folder
     * @throws RuntimeException When validation or storage fails
     * @return string Relative path under public/
     */
    public function storeMp3(UploadedFile $file, int $weddingId): string
    {
        $this->assertValidUpload($file);

        $dir = FCPATH . 'uploads/music/' . $weddingId;
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new RuntimeException('Tidak dapat membuat direktori musik.');
        }

        $this->ensureUploadHardening();

        $filename = bin2hex(random_bytes(16)) . '.mp3';
        $dest     = $dir . DIRECTORY_SEPARATOR . $filename;

        if (! $file->move($dir, $filename, true)) {
            throw new RuntimeException('Gagal menyimpan file MP3.');
        }

        // Re-check written file
        $this->assertMp3File($dest);

        return 'uploads/music/' . $weddingId . '/' . $filename;
    }

    /**
     * Delete a local music upload when the path matches the expected pattern.
     *
     * @param string|null $relativePath Relative path under public/
     * @return void
     */
    public function deletePublicPath(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }

        $relativePath = str_replace('\\', '/', $relativePath);
        if (! preg_match('#^uploads/music/\d+/[a-f0-9]{32}\.mp3$#', $relativePath)) {
            return;
        }

        $full = FCPATH . $relativePath;
        if (is_file($full)) {
            @unlink($full);
        }
    }

    /**
     * Validate client metadata, MIME, and magic bytes for an MP3 upload.
     *
     * @param UploadedFile $file Uploaded audio file
     * @throws RuntimeException When the upload is invalid or unsafe
     * @return void
     */
    protected function assertValidUpload(UploadedFile $file): void
    {
        if (! $file->isValid()) {
            $code = $file->getError();
            if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
                throw new RuntimeException(
                    'File terlalu besar untuk batas PHP (upload_max_filesize='
                    . ini_get('upload_max_filesize')
                    . '). Jalankan server lewat scripts/serve.sh agar batas naik ke 32MB.'
                );
            }

            throw new RuntimeException('Unggahan gagal: ' . $file->getErrorString());
        }

        if ($file->getSize() <= 0 || $file->getSize() > self::MAX_BYTES) {
            throw new RuntimeException('File MP3 harus antara 1 byte dan 32 MB.');
        }

        $clientName = (string) $file->getClientName();
        if ($clientName === '' || str_contains($clientName, "\0")) {
            throw new RuntimeException('Nama file tidak valid.');
        }

        $base = strtolower(basename($clientName));
        if (preg_match('/\.(php|phtml|phar|cgi|pl|py|asp|aspx|jsp|htaccess|svg|html|htm|js|exe|sh)(\.|$)/i', $base)) {
            throw new RuntimeException('Jenis file tidak diizinkan.');
        }

        $parts = explode('.', $base);
        if (count($parts) > 2) {
            foreach (array_slice($parts, 0, -1) as $part) {
                if (in_array($part, $this->blockedExtensions, true)) {
                    throw new RuntimeException('Nama file mencurigakan ditolak.');
                }
            }
        }

        $ext = strtolower((string) $file->getClientExtension());
        if ($ext !== 'mp3') {
            throw new RuntimeException('Hanya file MP3 yang diizinkan.');
        }

        $mime = (string) $file->getMimeType();
        $allowedMimes = [
            'audio/mpeg',
            'audio/mp3',
            'audio/mpeg3',
            'audio/x-mpeg-3',
            'audio/x-mp3',
            'application/octet-stream', // some browsers
        ];
        if ($mime !== '' && ! in_array($mime, $allowedMimes, true)) {
            // Still allow if magic bytes look like MP3
            $tmp = $file->getTempName();
            if (! is_string($tmp) || ! $this->looksLikeMp3($tmp)) {
                throw new RuntimeException('MIME audio tidak valid (harus MP3).');
            }
        }

        $tmp = $file->getTempName();
        if (! is_string($tmp) || ! is_file($tmp) || ! $this->looksLikeMp3($tmp)) {
            throw new RuntimeException('Konten file bukan MP3 yang valid.');
        }
    }

    /**
     * Re-validate a written MP3 file and delete it if invalid.
     *
     * @param string $path Absolute filesystem path
     * @throws RuntimeException When the stored file is not a valid MP3
     * @return void
     */
    protected function assertMp3File(string $path): void
    {
        if (! is_file($path) || filesize($path) < 64 || ! $this->looksLikeMp3($path)) {
            @unlink($path);
            throw new RuntimeException('File MP3 tersimpan tidak valid.');
        }
    }

    /**
     * Detect ID3 headers or MPEG frame sync bytes.
     *
     * @param string $path Absolute filesystem path
     * @return bool
     */
    protected function looksLikeMp3(string $path): bool
    {
        $fh = @fopen($path, 'rb');
        if ($fh === false) {
            return false;
        }

        $head = fread($fh, 10) ?: '';
        fclose($fh);

        // ID3 tag or MPEG frame sync
        if (str_starts_with($head, 'ID3')) {
            return true;
        }

        $bytes = unpack('C*', substr($head, 0, 2));
        if (! is_array($bytes) || count($bytes) < 2) {
            return false;
        }

        // 0xFFEx / 0xFFFx frame sync
        return $bytes[1] === 0xFF && ($bytes[2] & 0xE0) === 0xE0;
    }

    /**
     * Ensure uploads/music directories and .htaccess hardening exist.
     *
     * @return void
     */
    protected function ensureUploadHardening(): void
    {
        $root = FCPATH . 'uploads';
        $music = $root . '/music';
        foreach ([$root, $music] as $dir) {
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
        }

        $ht = $music . '/.htaccess';
        if (! is_file($ht)) {
            @file_put_contents($ht, <<<'HT'
Options -Indexes -ExecCGI
<FilesMatch "(?i)\.(php|phtml|phar|php[0-9]|cgi|pl|py|asp|aspx|jsp|shtml|htaccess)$">
    Require all denied
</FilesMatch>
<IfModule mod_php.c>
    php_flag engine off
</IfModule>
HT);
        }
    }
}
