<?php

namespace App\Services;

use App\Entities\Wedding;
use App\Models\InviteTemplateModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

/**
 * Per-template CSS/JS live under public/template/{slug}/.
 * invite_templates only stores relative paths (css_path / js_path).
 */
class TemplateAssetService
{
    public const PUBLIC_ROOT = 'template';

    /**
     * Wire invite template model for asset path updates.
     */
    public function __construct(
        protected InviteTemplateModel $templates = new InviteTemplateModel(),
    ) {
    }

    /**
     * Build default CSS by concatenating base invite.css with a theme override.
     *
     * @param string $themeKey Theme key (garden, ivory, dusk, sakura, midnight)
     * @throws RuntimeException When a required public CSS file is missing
     * @return string Combined CSS source
     */
    public function defaultCssForTheme(string $themeKey): string
    {
        $base = $this->readPublicFile('css/invite.css');
        $extra = match (strtolower($themeKey)) {
            'ivory'    => $this->readPublicFile('css/invite-ivory.css'),
            'dusk'     => $this->readPublicFile('css/invite-dusk.css'),
            'sakura'   => $this->readPublicFile('css/invite-sakura.css'),
            'midnight' => $this->readPublicFile('css/invite-midnight.css'),
            default    => '',
        };

        if ($extra === '') {
            return $base;
        }

        return rtrim($base) . "\n\n/* === theme: {$themeKey} === */\n" . $extra;
    }

    /**
     * Load the default invite JavaScript from public/js/invite.js.
     *
     * @throws RuntimeException When the public JS file is missing
     * @return string JS source
     */
    public function defaultJs(): string
    {
        return $this->readPublicFile('js/invite.js');
    }

    /**
     * Write default theme CSS/JS into public/template/{slug}/ and return DB paths.
     *
     * @param string $slug Template slug
     * @param string $themeKey Theme key for default CSS
     * @param bool $overwrite When true, rewrite existing files
     * @throws RuntimeException When the directory cannot be created or assets are missing
     * @return array{css_path:string,js_path:string}
     */
    public function ensureDefaultFiles(string $slug, string $themeKey, bool $overwrite = false): array
    {
        $slug = $this->safeSlug($slug);
        $dir  = $this->absoluteDir($slug);
        $this->ensureDir($dir);

        $cssRel = $this->relativePath($slug, 'style.css');
        $jsRel  = $this->relativePath($slug, 'script.js');
        $cssAbs = $this->absolutePath($cssRel);
        $jsAbs  = $this->absolutePath($jsRel);

        if ($overwrite || ! is_file($cssAbs)) {
            file_put_contents($cssAbs, $this->defaultCssForTheme($themeKey));
        }
        if ($overwrite || ! is_file($jsAbs)) {
            file_put_contents($jsAbs, $this->defaultJs());
        }

        return [
            'css_path' => $cssRel,
            'js_path'  => $jsRel,
        ];
    }

    /**
     * Seed / refresh public files + css_path/js_path for every catalog template.
     *
     * @param bool $overwrite When true, rewrite existing asset files
     * @return int Number of templates updated
     */
    public function seedAllFromFiles(bool $overwrite = true): int
    {
        $rows    = $this->templates->findAll();
        $updated = 0;

        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }

            $slug  = $this->safeSlug((string) ($row['slug'] ?? ('tpl-' . $id)));
            $theme = (string) ($row['theme_key'] ?? 'garden');
            $paths = $this->ensureDefaultFiles($slug, $theme, $overwrite);

            $this->templates->update($id, $paths);
            $updated++;
        }

        return $updated;
    }

    /**
     * Store uploaded CSS under public/template/{slug}/style.css (or write theme defaults).
     *
     * @param string $slug Template slug
     * @param UploadedFile|null $file Optional CSS upload
     * @param string $themeKey Theme key used when writing defaults
     * @throws RuntimeException When the upload is invalid or the directory cannot be created
     * @return array{css_path:string}
     */
    public function storeUploadedCss(string $slug, ?UploadedFile $file, string $themeKey): array
    {
        $slug = $this->safeSlug($slug);
        $dir  = $this->absoluteDir($slug);
        $this->ensureDir($dir);

        $cssRel = $this->relativePath($slug, 'style.css');
        $cssAbs = $this->absolutePath($cssRel);

        if ($file !== null && $file->isValid() && ! $file->hasMoved()) {
            $this->assertCssUpload($file);
            $file->move($dir, 'style.css', true);
        } elseif (! is_file($cssAbs)) {
            file_put_contents($cssAbs, $this->defaultCssForTheme($themeKey));
        }

        return ['css_path' => $cssRel];
    }

    /**
     * Store uploaded JS under public/template/{slug}/script.js (or write defaults).
     *
     * @param string $slug Template slug
     * @param UploadedFile|null $file Optional JS upload
     * @throws RuntimeException When the upload is invalid or the directory cannot be created
     * @return array{js_path:string}
     */
    public function storeUploadedJs(string $slug, ?UploadedFile $file): array
    {
        $slug = $this->safeSlug($slug);
        $dir  = $this->absoluteDir($slug);
        $this->ensureDir($dir);

        $jsRel = $this->relativePath($slug, 'script.js');
        $jsAbs = $this->absolutePath($jsRel);

        if ($file !== null && $file->isValid() && ! $file->hasMoved()) {
            $this->assertJsUpload($file);
            $file->move($dir, 'script.js', true);
        } elseif (! is_file($jsAbs)) {
            file_put_contents($jsAbs, $this->defaultJs());
        }

        return ['js_path' => $jsRel];
    }

    /**
     * Create both assets for a new template (upload or theme defaults).
     *
     * @param string $slug Template slug
     * @param string $themeKey Theme key used when writing CSS defaults
     * @param UploadedFile|null $cssFile Optional CSS upload
     * @param UploadedFile|null $jsFile Optional JS upload
     * @throws RuntimeException When uploads are invalid or directories cannot be created
     * @return array{css_path:string,js_path:string}
     */
    public function createAssetsForSlug(string $slug, string $themeKey, ?UploadedFile $cssFile, ?UploadedFile $jsFile): array
    {
        $css = $this->storeUploadedCss($slug, $cssFile, $themeKey);
        $js  = $this->storeUploadedJs($slug, $jsFile);

        return $css + $js;
    }

    /**
     * Delete style.css / script.js for a slug and remove the folder if empty.
     *
     * @param string $slug Template slug
     * @return void
     */
    public function deleteAssetsForSlug(string $slug): void
    {
        $slug = $this->safeSlug($slug);
        $dir  = $this->absoluteDir($slug);
        if (! is_dir($dir)) {
            return;
        }

        foreach (['style.css', 'script.js'] as $name) {
            $path = $dir . DIRECTORY_SEPARATOR . $name;
            if (is_file($path)) {
                @unlink($path);
            }
        }

        $left = glob($dir . DIRECTORY_SEPARATOR . '*') ?: [];
        if ($left === []) {
            @rmdir($dir);
        }
    }

    /**
     * Resolve the catalog template row linked to a wedding (or by theme fallback).
     *
     * @param Wedding $wedding Wedding entity
     * @return array<string, mixed>|null
     */
    public function templateForWedding(Wedding $wedding): ?array
    {
        $tplId = (int) ($wedding->invite_template_id ?? 0);
        if ($tplId > 0) {
            $row = $this->templates->find($tplId);
            if (is_array($row)) {
                return $row;
            }
        }

        $weddingId = (int) ($wedding->id ?? 0);
        if ($weddingId > 0) {
            $row = $this->templates->where('template_wedding_id', $weddingId)->first();
            if (is_array($row)) {
                return $row;
            }
        }

        $theme = $wedding->themeKey();
        $row   = $this->templates
            ->where('theme_key', $theme)
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->first();

        return is_array($row) ? $row : null;
    }

    /**
     * Resolve invite CSS/JS URLs for layout rendering, with entity stylesheet fallback.
     *
     * @param Wedding $wedding Wedding entity
     * @return array{inviteCssUrl:?string,inviteJsUrl:?string,inviteCss:?string}
     */
    public function layoutAssetsForWedding(Wedding $wedding): array
    {
        $tpl = $this->templateForWedding($wedding);
        $cssUrl = null;
        $jsUrl  = null;

        if ($tpl !== null) {
            $cssPath = $this->normalizePublicPath((string) ($tpl['css_path'] ?? ''));
            $jsPath  = $this->normalizePublicPath((string) ($tpl['js_path'] ?? ''));

            if ($cssPath !== '' && is_file($this->absolutePath($cssPath))) {
                $cssUrl = base_url($cssPath);
            }
            if ($jsPath !== '' && is_file($this->absolutePath($jsPath))) {
                $jsUrl = base_url($jsPath);
            }
        }

        return [
            'inviteCssUrl' => $cssUrl,
            'inviteJsUrl'  => $jsUrl,
            'inviteCss'    => $cssUrl ? null : $wedding->inviteStylesheet(),
        ];
    }

    /**
     * Sanitize a template slug for filesystem use.
     *
     * @param string $slug Raw slug
     * @return string Safe slug
     */
    public function safeSlug(string $slug): string
    {
        $slug = strtolower(trim($slug));
        $slug = preg_replace('/[^a-z0-9\-]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');

        return $slug !== '' ? $slug : ('tpl-' . substr(uniqid('', true), -6));
    }

    /**
     * Build a relative public path for a template asset file.
     *
     * @param string $slug Safe slug
     * @param string $filename Asset filename
     * @return string
     */
    protected function relativePath(string $slug, string $filename): string
    {
        return self::PUBLIC_ROOT . '/' . $slug . '/' . $filename;
    }

    /**
     * Absolute filesystem directory for a template slug.
     *
     * @param string $slug Safe slug
     * @return string
     */
    protected function absoluteDir(string $slug): string
    {
        return rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . self::PUBLIC_ROOT . DIRECTORY_SEPARATOR . $slug;
    }

    /**
     * Absolute filesystem path for a relative public asset path.
     *
     * @param string $relative Relative path under public/
     * @return string
     */
    protected function absolutePath(string $relative): string
    {
        return rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($relative, '/\\'));
    }

    /**
     * Normalize and validate a stored public asset path under template/.
     *
     * @param string $path Raw path from DB
     * @return string Normalized relative path, or empty string when invalid
     */
    protected function normalizePublicPath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        $path = ltrim($path, '/');
        if ($path === '' || str_contains($path, '..')) {
            return '';
        }
        if (! str_starts_with($path, self::PUBLIC_ROOT . '/')) {
            return '';
        }

        return $path;
    }

    /**
     * Create a directory recursively when missing.
     *
     * @param string $dir Absolute directory path
     * @throws RuntimeException When the directory cannot be created
     * @return void
     */
    protected function ensureDir(string $dir): void
    {
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new RuntimeException('Tidak bisa membuat folder template: ' . $dir);
        }
    }

    /**
     * Validate an uploaded CSS file size and extension.
     *
     * @param UploadedFile $file CSS upload
     * @throws RuntimeException When size or extension is invalid
     * @return void
     */
    protected function assertCssUpload(UploadedFile $file): void
    {
        if ($file->getSize() > 1_500_000) {
            throw new RuntimeException('File CSS terlalu besar (maks 1.5MB).');
        }
        $ext  = strtolower($file->getExtension() ?: '');
        $name = strtolower($file->getClientName() ?: '');
        if ($ext !== 'css' && ! str_ends_with($name, '.css')) {
            throw new RuntimeException('Upload CSS harus berkas .css');
        }
    }

    /**
     * Validate an uploaded JS file size and extension.
     *
     * @param UploadedFile $file JS upload
     * @throws RuntimeException When size or extension is invalid
     * @return void
     */
    protected function assertJsUpload(UploadedFile $file): void
    {
        if ($file->getSize() > 1_500_000) {
            throw new RuntimeException('File JS terlalu besar (maks 1.5MB).');
        }
        $ext  = strtolower($file->getExtension() ?: '');
        $name = strtolower($file->getClientName() ?: '');
        if ($ext !== 'js' && ! str_ends_with($name, '.js')) {
            throw new RuntimeException('Upload JS harus berkas .js');
        }
    }

    /**
     * Read a public asset file by relative path.
     *
     * @param string $relative Relative path under public/
     * @throws RuntimeException When the file is missing or unreadable
     * @return string File contents
     */
    protected function readPublicFile(string $relative): string
    {
        $path = $this->absolutePath($relative);
        if (! is_file($path)) {
            throw new RuntimeException('Berkas aset tidak ditemukan: ' . $relative);
        }

        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('Gagal membaca aset: ' . $relative);
        }

        return $content;
    }
}
