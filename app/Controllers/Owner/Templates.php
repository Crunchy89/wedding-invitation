<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseController;
use App\Services\OwnerTemplateService;
use App\Services\TemplateAssetService;
use RuntimeException;

/**
 * Platform owner invite template catalog management.
 */
class Templates extends BaseController
{
    /**
     * List invite templates and optional add/edit modal state.
     *
     * @return string
     */
    public function index()
    {
        $service = new OwnerTemplateService();
        $openModal = session()->getFlashdata('open_template_modal');
        $editId    = session()->getFlashdata('edit_template_id');

        $editTemplate = null;
        if ($editId) {
            try {
                $editTemplate = $service->find((int) $editId);
            } catch (RuntimeException) {
                $editTemplate = null;
            }
        }

        return view('owner/templates', [
            'title'         => 'Template',
            'ownerNav'      => 'templates',
            'templates'     => $service->listAll(),
            'themeOptions'  => OwnerTemplateService::THEME_OPTIONS,
            'openAddModal'  => $openModal === 'add',
            'openEditModal' => $openModal === 'edit' && $editTemplate !== null,
            'editTemplate'  => $editTemplate,
        ]);
    }

    /**
     * Create a new invite template with optional CSS/JS assets.
     *
     * @return ResponseInterface
     */
    public function store()
    {
        $rules = [
            'name'         => 'required|min_length[2]|max_length[120]',
            'theme_key'    => 'required|in_list[garden,ivory,dusk,sakura,midnight]',
            'price_amount' => 'permit_empty|max_length[12]',
            'slug'         => 'permit_empty|max_length[80]',
            'style'        => 'permit_empty|max_length[120]',
            'description'  => 'permit_empty|max_length[500]',
            'sort_order'   => 'permit_empty|integer',
            'css_file'     => 'permit_empty|ext_in[css_file,css]|max_size[css_file,1536]',
            'js_file'      => 'permit_empty|ext_in[js_file,js]|max_size[js_file,1536]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('open_template_modal', 'add');
        }

        $themeKey = (string) $this->request->getPost('theme_key');
        $name     = (string) $this->request->getPost('name');
        $slugIn   = (string) $this->request->getPost('slug');
        $assets   = new TemplateAssetService();
        $slug     = $assets->safeSlug($slugIn !== '' ? $slugIn : $name);

        try {
            $paths = $assets->createAssetsForSlug(
                $slug,
                $themeKey,
                $this->request->getFile('css_file'),
                $this->request->getFile('js_file')
            );

            $imageUrl = '';
            $imageFile = $this->request->getFile('image_file');
            if ($imageFile && $imageFile->isValid() && ! $imageFile->hasMoved()) {
                $relative = (new \App\Services\SecureImageUploadService())->storeTemplateImage($imageFile, $slug);
                $imageUrl = base_url($relative);
            }

            (new OwnerTemplateService())->create([
                'name'         => $name,
                'slug'         => $slug,
                'theme_key'    => $themeKey,
                'style'        => (string) $this->request->getPost('style'),
                'description'  => (string) $this->request->getPost('description'),
                'image_url'    => $imageUrl,
                'price_amount' => (string) $this->request->getPost('price_amount'),
                'sort_order'   => (int) $this->request->getPost('sort_order'),
                'is_active'    => $this->request->getPost('is_active') ? 1 : 0,
                'groom_name'   => (string) $this->request->getPost('groom_name'),
                'bride_name'   => (string) $this->request->getPost('bride_name'),
            ], $paths);
        } catch (RuntimeException $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage())
                ->with('open_template_modal', 'add');
        }

        return redirect()->to('/owner/templates')->with('success', 'Template ditambahkan. CSS/JS disimpan di public/template/' . $slug . '/');
    }

    /**
     * Update an existing invite template and optional assets.
     *
     * @param int $id Template ID
     *
     * @return ResponseInterface
     */
    public function update(int $id)
    {
        $rules = [
            'name'         => 'required|min_length[2]|max_length[120]',
            'theme_key'    => 'required|in_list[garden,ivory,dusk,sakura,midnight]',
            'price_amount' => 'permit_empty|max_length[12]',
            'style'        => 'permit_empty|max_length[120]',
            'description'  => 'permit_empty|max_length[500]',
            'css_file'     => 'permit_empty|ext_in[css_file,css]|max_size[css_file,1536]',
            'js_file'      => 'permit_empty|ext_in[js_file,js]|max_size[js_file,1536]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('open_template_modal', 'edit')
                ->with('edit_template_id', $id);
        }

        $service = new OwnerTemplateService();
        try {
            $row = $service->find($id);
        } catch (RuntimeException $e) {
            return redirect()->to('/owner/templates')->with('error', $e->getMessage());
        }

        $themeKey = (string) $this->request->getPost('theme_key');
        $slug     = (string) ($row['slug'] ?? '');
        $assets   = new TemplateAssetService();
        $paths    = [];

        $cssFile = $this->request->getFile('css_file');
        if ($cssFile && $cssFile->isValid() && ! $cssFile->hasMoved()) {
            $paths += $assets->storeUploadedCss($slug, $cssFile, $themeKey);
        }
        $jsFile = $this->request->getFile('js_file');
        if ($jsFile && $jsFile->isValid() && ! $jsFile->hasMoved()) {
            $paths += $assets->storeUploadedJs($slug, $jsFile);
        }

        $imageUrl = '';
        $imageFile = $this->request->getFile('image_file');
        if ($imageFile && $imageFile->isValid() && ! $imageFile->hasMoved()) {
            try {
                $relative = (new \App\Services\SecureImageUploadService())->storeTemplateImage($imageFile, $slug);
                $imageUrl = base_url($relative);
            } catch (RuntimeException $e) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', $e->getMessage())
                    ->with('open_template_modal', 'edit')
                    ->with('edit_template_id', $id);
            }
        }

        try {
            $service->update($id, [
                'name'         => (string) $this->request->getPost('name'),
                'theme_key'    => $themeKey,
                'style'        => (string) $this->request->getPost('style'),
                'description'  => (string) $this->request->getPost('description'),
                'image_url'    => $imageUrl,
                'price_amount' => (string) $this->request->getPost('price_amount'),
                'is_active'    => $this->request->getPost('is_active') ? 1 : 0,
            ], $paths);
        } catch (RuntimeException $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage())
                ->with('open_template_modal', 'edit')
                ->with('edit_template_id', $id);
        }

        return redirect()->to('/owner/templates')->with('success', 'Template diperbarui.');
    }

    /**
     * Delete an invite template.
     *
     * @param int $id Template ID
     *
     * @return ResponseInterface
     */
    public function delete(int $id)
    {
        try {
            (new OwnerTemplateService())->delete($id);
        } catch (RuntimeException $e) {
            return redirect()->to('/owner/templates')->with('error', $e->getMessage());
        }

        return redirect()->to('/owner/templates')->with('success', 'Template dihapus.');
    }

    /**
     * Toggle whether a template is active in the catalog.
     *
     * @param int $id Template ID
     *
     * @return ResponseInterface
     */
    public function toggle(int $id)
    {
        try {
            (new OwnerTemplateService())->toggleActive($id);
        } catch (RuntimeException $e) {
            return redirect()->to('/owner/templates')->with('error', $e->getMessage());
        }

        return redirect()->to('/owner/templates')->with('success', 'Status template diperbarui.');
    }
}
