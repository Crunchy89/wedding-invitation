<?php

namespace App\Services;

use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

/**
 * Validates and re-encodes image uploads so disguised malware
 * (e.g. shell.php.jpg, backdoor.img, polyglot files) cannot be stored as executable content.
 */
class SecureImageUploadService
{
    public const MAX_BYTES = 20_971_520; // 20 MB

    /** Client extensions we accept (never trust alone). */
    protected array $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

    /** Dangerous name fragments / extensions always rejected. */
    protected array $blockedExtensions = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8',
        'cgi', 'pl', 'py', 'asp', 'aspx', 'jsp', 'htaccess', 'shtml',
        'exe', 'sh', 'bash', 'cmd', 'bat', 'js', 'svg', 'html', 'htm',
        'img', 'iso', 'bin', 'dll', 'so', 'dylib',
    ];

    protected array $mimeToExt = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    protected array $imageTypeToExt = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];

    /**
     * Store a safe, re-encoded gallery image. Returns public URL path.
     *
     * @param UploadedFile $file Uploaded image
     * @param int $weddingId Wedding id used for the storage folder
     * @throws RuntimeException When validation or processing fails
     * @return string Relative path under public/
     */
    public function storeGalleryImage(UploadedFile $file, int $weddingId): string
    {
        return $this->storeUnder('uploads/galleries/' . $weddingId, $file);
    }

    /**
     * Catalog / cover images for owner templates (not tied to a wedding gallery).
     *
     * @param UploadedFile $file Uploaded image
     * @param string $slug Template slug used for the storage folder
     * @throws RuntimeException When validation or processing fails
     * @return string Relative path under public/
     */
    public function storeTemplateImage(UploadedFile $file, string $slug): string
    {
        $slug = preg_replace('/[^a-z0-9\-]+/', '', strtolower($slug)) ?: 'template';

        return $this->storeUnder('uploads/templates/' . $slug, $file);
    }

    /**
     * Validate, re-encode, and store an image under a relative public directory.
     *
     * @param string $relativeDir Relative directory under public/
     * @param UploadedFile $file Uploaded image
     * @throws RuntimeException When validation, directory creation, or processing fails
     * @return string Relative path under public/
     */
    protected function storeUnder(string $relativeDir, UploadedFile $file): string
    {
        $this->assertValidUpload($file);

        $tmpPath     = $file->getTempName();
        $detectedExt = $this->detectSafeImageExtension($tmpPath, (string) $file->getClientName());

        $relativeDir = trim(str_replace('\\', '/', $relativeDir), '/');
        $dir         = FCPATH . $relativeDir;
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new RuntimeException('Tidak dapat membuat direktori unggahan.');
        }

        $this->ensureUploadHardening();

        $filename = $this->makeTimestampFilename($detectedExt);
        $dest     = $dir . DIRECTORY_SEPARATOR . $filename;

        // Rare same-microsecond collision: bump until free
        $attempt = 0;
        while (is_file($dest) && $attempt < 20) {
            usleep(1);
            $filename = $this->makeTimestampFilename($detectedExt);
            $dest     = $dir . DIRECTORY_SEPARATOR . $filename;
            $attempt++;
        }

        $this->reencodeToFile($tmpPath, $dest, $detectedExt);

        if (! is_file($dest) || filesize($dest) < 32) {
            @unlink($dest);
            throw new RuntimeException('Pemrosesan gambar gagal.');
        }

        $this->detectSafeImageExtension($dest, $filename);

        return $relativeDir . '/' . $filename;
    }

    /**
     * Unique upload name from wall-clock time: YmdHis_microseconds.ext
     * Example: 20260821_111430_847291.jpg
     *
     * @param string $ext Normalized extension (jpg|png|webp)
     * @return string
     */
    protected function makeTimestampFilename(string $ext): string
    {
        $now   = microtime(true);
        $micro = sprintf('%06d', (int) (($now - floor($now)) * 1_000_000));

        return date('YmdHis', (int) $now) . '_' . $micro . '.' . $ext;
    }

    /**
     * Delete a local gallery/template upload when the path matches the expected pattern.
     *
     * @param string|null $relativePath Relative path under public/
     * @return void
     */
    public function deletePublicPath(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }

        // Only allow deleting under uploads/galleries/ or uploads/templates/
        // Accepts timestamp names (current) and legacy 32-char hex names.
        $relativePath = str_replace('\\', '/', $relativePath);
        if (! preg_match(
            '#^uploads/(galleries/\d+|templates/[a-z0-9\-]+)/([a-f0-9]{32}|\d{14}_\d{6})\.(jpg|png|webp)$#',
            $relativePath
        )) {
            return;
        }

        $full = FCPATH . $relativePath;
        if (is_file($full)) {
            @unlink($full);
        }
    }

    /**
     * Validate size, client name, and allowed extensions before processing.
     *
     * @param UploadedFile $file Uploaded image
     * @throws RuntimeException When the upload is invalid or unsafe
     * @return void
     */
    protected function assertValidUpload(UploadedFile $file): void
    {
        if (! $file->isValid()) {
            throw new RuntimeException('Unggahan gagal: ' . $file->getErrorString());
        }

        if ($file->getSize() <= 0 || $file->getSize() > self::MAX_BYTES) {
            throw new RuntimeException('Gambar harus antara 1 byte dan 20 MB.');
        }

        $clientName = (string) $file->getClientName();
        if ($clientName === '' || str_contains($clientName, "\0")) {
            throw new RuntimeException('Nama file tidak valid.');
        }

        $base = strtolower(basename($clientName));
        if (preg_match('/\.(php|phtml|phar|cgi|pl|py|asp|aspx|jsp|htaccess|svg|html|htm|js|exe|sh)(\.|$)/i', $base)) {
            throw new RuntimeException('Jenis file tidak diizinkan.');
        }

        // Reject double extensions like photo.php.jpg or malware.img.jpg
        $parts = explode('.', $base);
        if (count($parts) > 2) {
            foreach (array_slice($parts, 0, -1) as $part) {
                if (in_array($part, $this->blockedExtensions, true)) {
                    throw new RuntimeException('Nama file mencurigakan ditolak.');
                }
            }
        }

        $clientExt = strtolower((string) $file->getClientExtension());
        if ($clientExt === '' || ! in_array($clientExt, $this->allowedExtensions, true)) {
            throw new RuntimeException('Hanya gambar JPG, PNG, dan WebP yang diizinkan. File seperti .img diblokir.');
        }

        if (in_array($clientExt, $this->blockedExtensions, true)) {
            throw new RuntimeException('Jenis file tidak diizinkan.');
        }
    }

    /**
     * Detect image type from file contents (magic bytes + structure), not the extension.
     *
     * @param string $path Absolute filesystem path
     * @param string $originalName Original client filename
     * @throws RuntimeException When content is not a safe supported image
     * @return string Normalized extension (jpg|png|webp)
     */
    protected function detectSafeImageExtension(string $path, string $originalName): string
    {
        if (! is_readable($path)) {
            throw new RuntimeException('File yang diunggah tidak dapat dibaca.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($path) ?: '';

        if (! isset($this->mimeToExt[$mime])) {
            throw new RuntimeException('Konten file bukan jenis gambar yang aman (terdeteksi ' . $mime . ').');
        }

        $info = @getimagesize($path);
        if ($info === false || empty($info[2])) {
            throw new RuntimeException('File bukan gambar yang valid.');
        }

        $type = (int) $info[2];
        if (! isset($this->imageTypeToExt[$type])) {
            throw new RuntimeException('Format gambar tidak didukung.');
        }

        $extFromMime = $this->mimeToExt[$mime];
        $extFromType = $this->imageTypeToExt[$type];

        // JPEG can be reported as jpg from both; align jpeg/jpg
        $normalize = static fn (string $e): string => $e === 'jpeg' ? 'jpg' : $e;
        if ($normalize($extFromMime) !== $normalize($extFromType)) {
            throw new RuntimeException('Metadata gambar tidak cocok — unggahan ditolak.');
        }

        // Reject if claimed client extension conflicts with content (when provided as .ext)
        $claimed = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($claimed !== '' && in_array($claimed, $this->allowedExtensions, true)) {
            if ($normalize($claimed) !== $normalize($extFromType)) {
                throw new RuntimeException('Ekstensi file tidak sesuai dengan konten gambar.');
            }
        }

        return $normalize($extFromType);
    }

    /**
     * Re-encode via GD so embedded scripts / polyglot payloads are stripped.
     *
     * @param string $source Absolute source path
     * @param string $dest Absolute destination path
     * @param string $ext Target extension (jpg|png|webp)
     * @throws RuntimeException When decode/encode fails or dimensions are invalid
     * @return void
     */
    protected function reencodeToFile(string $source, string $dest, string $ext): void
    {
        $image = match ($ext) {
            'jpg'  => @imagecreatefromjpeg($source),
            'png'  => @imagecreatefrompng($source),
            'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            default => false,
        };

        if ($image === false) {
            throw new RuntimeException('Tidak dapat mendekode gambar — kemungkinan malware atau file rusak.');
        }

        // Flatten truecolor / strip weird palettes
        $width  = imagesx($image);
        $height = imagesy($image);
        if ($width < 1 || $height < 1 || $width > 8000 || $height > 8000) {
            imagedestroy($image);
            throw new RuntimeException('Dimensi gambar tidak diizinkan.');
        }

        $canvas = imagecreatetruecolor($width, $height);
        if ($canvas === false) {
            imagedestroy($image);
            throw new RuntimeException('Tidak dapat memproses gambar.');
        }

        if ($ext === 'png') {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $width, $height, $transparent);
        } else {
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefilledrectangle($canvas, 0, 0, $width, $height, $white);
        }

        imagecopy($canvas, $image, 0, 0, 0, 0, $width, $height);
        imagedestroy($image);

        $ok = match ($ext) {
            'jpg'  => imagejpeg($canvas, $dest, 85),
            'png'  => imagepng($canvas, $dest, 6),
            'webp' => function_exists('imagewebp') ? imagewebp($canvas, $dest, 85) : false,
            default => false,
        };

        imagedestroy($canvas);

        if (! $ok) {
            @unlink($dest);
            throw new RuntimeException('Tidak dapat menyimpan gambar yang diproses.');
        }

        @chmod($dest, 0644);
    }

    /**
     * Ensure uploads directories, index.html, and .htaccess hardening exist.
     *
     * @return void
     */
    protected function ensureUploadHardening(): void
    {
        $root = FCPATH . 'uploads';
        if (! is_dir($root)) {
            @mkdir($root, 0755, true);
        }

        $ht = $root . '/.htaccess';
        if (! is_file($ht)) {
            @file_put_contents($ht, <<<'HT'
# Block script execution in uploads
Options -Indexes -ExecCGI
<IfModule mod_authz_core.c>
    Require all granted
</IfModule>
<FilesMatch "(?i)\.(php|phtml|phar|php[0-9]|cgi|pl|py|asp|aspx|jsp|shtml|htaccess|svg)$">
    <IfModule mod_authz_core.c>
        Require all denied
    </IfModule>
</FilesMatch>
<IfModule mod_php.c>
    php_flag engine off
</IfModule>
<IfModule mod_php7.c>
    php_flag engine off
</IfModule>
<IfModule mod_php8.c>
    php_flag engine off
</IfModule>
HT);
        }

        $index = $root . '/index.html';
        if (! is_file($index)) {
            @file_put_contents($index, '');
        }

        foreach (['galleries', 'templates'] as $sub) {
            $dir = $root . '/' . $sub;
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (! is_file($dir . '/index.html')) {
                @file_put_contents($dir . '/index.html', '');
            }
            if (! is_file($dir . '/.htaccess')) {
                @copy($ht, $dir . '/.htaccess');
            }
        }
    }
}
