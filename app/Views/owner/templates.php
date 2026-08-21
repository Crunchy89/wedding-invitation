<?= $this->extend('layouts/owner') ?>

<?= $this->section('content') ?>
<?php
/** @var list<array<string,mixed>> $templates */
/** @var array<string,string> $themeOptions */
/** @var array<string,mixed>|null $editTemplate */
$formatIdr = static function ($amount): string {
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
};
$openAdd  = ! empty($openAddModal);
$openEdit = ! empty($openEditModal) && is_array($editTemplate ?? null);
?>
<header class="owner-hero">
    <div>
        <p class="owner-kicker">Katalog</p>
        <h1>Template undangan</h1>
        <p class="owner-sub">Setiap template punya CSS/JS sendiri di <code>public/template/{slug}/</code>. Database hanya menyimpan path-nya.</p>
    </div>
</header>

<section class="owner-kpis" aria-label="Ringkasan template">
    <article class="owner-kpi accent">
        <span>Total</span>
        <strong><?= count($templates) ?></strong>
    </article>
    <article class="owner-kpi">
        <span>Ada path CSS</span>
        <strong><?= count(array_filter($templates, static fn ($t) => ! empty($t['has_css']))) ?></strong>
    </article>
    <article class="owner-kpi">
        <span>Ada path JS</span>
        <strong><?= count(array_filter($templates, static fn ($t) => ! empty($t['has_js']))) ?></strong>
    </article>
</section>

<section class="owner-table-panel">
    <div class="owner-panel-head owner-panel-head-actions">
        <div>
            <h2>Daftar template</h2>
            <p class="owner-panel-sub"><?= count($templates) ?> item di katalog</p>
        </div>
        <button type="button" class="owner-btn-primary" id="openAddTemplateModal" data-open-modal="addTemplateModal">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            <span>Tambah template</span>
        </button>
    </div>

    <div class="owner-table-wrap">
        <table>
            <thead>
            <tr>
                <th>Template</th>
                <th>Theme</th>
                <th>Aset DB</th>
                <th>Harga</th>
                <th>Status</th>
                <th class="owner-col-actions">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($templates === []): ?>
                <tr><td colspan="6">Belum ada template.</td></tr>
            <?php else: ?>
                <?php foreach ($templates as $row): ?>
                    <?php
                    $id = (int) ($row['id'] ?? 0);
                    $active = (int) ($row['is_active'] ?? 0) === 1;
                    $theme  = (string) ($row['theme_key'] ?? 'garden');
                    $canDelete = ((int) ($row['couples_count'] ?? 0) === 0) && ((int) ($row['orders_count'] ?? 0) === 0);
                        $editPayload = [
                        'id'           => $id,
                        'name'         => (string) ($row['name'] ?? ''),
                        'slug'         => (string) ($row['slug'] ?? ''),
                        'theme_key'    => $theme,
                        'style'        => (string) ($row['style'] ?? ''),
                        'price_amount' => (string) ($row['price_amount'] ?? ''),
                        'description'  => (string) ($row['description'] ?? ''),
                        'image_url'    => (string) ($row['image_url'] ?? ''),
                        'is_active'    => $active ? 1 : 0,
                        'css_path'     => (string) ($row['css_path'] ?? ''),
                        'js_path'      => (string) ($row['js_path'] ?? ''),
                        'update_url'   => site_url('owner/templates/' . $id . '/update'),
                    ];
                    ?>
                    <tr>
                        <td>
                            <strong><?= esc($row['name'] ?? '') ?></strong>
                            <div class="owner-muted">/<?= esc($row['slug'] ?? '') ?></div>
                            <?php if (! empty($row['preview_url'])): ?>
                                <a class="owner-inline-link" href="<?= esc($row['preview_url'], 'attr') ?>" target="_blank" rel="noopener">Preview</a>
                            <?php endif; ?>
                        </td>
                        <td><?= esc($themeOptions[$theme] ?? $theme) ?></td>
                        <td>
                            <div class="owner-asset-links">
                                <?php if (! empty($row['css_url'])): ?>
                                    <a class="owner-inline-link" href="<?= esc($row['css_url'], 'attr') ?>" target="_blank" rel="noopener">css</a>
                                <?php else: ?>
                                    <span class="owner-muted">css</span>
                                <?php endif; ?>
                                <?php if (! empty($row['js_url'])): ?>
                                    <a class="owner-inline-link" href="<?= esc($row['js_url'], 'attr') ?>" target="_blank" rel="noopener">js</a>
                                <?php else: ?>
                                    <span class="owner-muted">js</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><?= esc($formatIdr($row['price_amount'] ?? 0)) ?></td>
                        <td>
                            <span class="owner-pill<?= $active ? ' is-ok' : ' is-muted' ?>">
                                <?= $active ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td class="owner-row-actions">
                            <div class="owner-action-menu">
                                <button type="button"
                                        class="owner-icon-action owner-action-menu-toggle"
                                        aria-haspopup="menu"
                                        aria-expanded="false"
                                        aria-label="Aksi template"
                                        title="Aksi">
                                    <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                                </button>
                                <div class="owner-action-dropdown" role="menu" hidden>
                                    <form method="post" action="<?= site_url('owner/templates/' . $id . '/toggle') ?>" role="none">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="owner-action-item" role="menuitem">
                                            <?= $active ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                    <button type="button"
                                            class="owner-action-item"
                                            role="menuitem"
                                            data-edit-template='<?= esc(json_encode($editPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), 'attr') ?>'>
                                        Edit
                                    </button>
                                    <?php if ($canDelete): ?>
                                        <form method="post" action="<?= site_url('owner/templates/' . $id . '/delete') ?>" onsubmit="return confirm('Hapus template ini beserta demo preview-nya?');" role="none">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="owner-action-item is-danger" role="menuitem">Hapus</button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" class="owner-action-item is-danger" role="menuitem" disabled title="Masih dipakai undangan atau pesanan">Hapus</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Add modal -->
<div class="owner-modal<?= $openAdd ? ' is-open' : '' ?>" id="addTemplateModal" role="dialog" aria-modal="true" aria-labelledby="addTemplateTitle" <?= $openAdd ? '' : 'hidden' ?>>
    <div class="owner-modal-backdrop" data-close-modal></div>
    <div class="owner-modal-card">
        <div class="owner-modal-head">
            <div>
                <h2 id="addTemplateTitle">Tambah template</h2>
                <p class="owner-panel-sub">File disimpan di <code>public/template/{slug}/</code>. Path dicatat di database.</p>
            </div>
            <button type="button" class="owner-modal-close" data-close-modal aria-label="Tutup">
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <form method="post" action="<?= site_url('owner/templates') ?>" class="owner-form owner-modal-form" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="owner-form-grid">
                <label>
                    Nama template
                    <input type="text" name="name" value="<?= esc(old('name')) ?>" required maxlength="120" placeholder="Contoh: Romansa Taman">
                </label>
                <label>
                    Slug (opsional)
                    <input type="text" name="slug" value="<?= esc(old('slug')) ?>" maxlength="80" placeholder="garden-romance">
                </label>
                <label>
                    Theme UI
                    <select name="theme_key" required>
                        <?php foreach ($themeOptions as $key => $label): ?>
                            <option value="<?= esc($key) ?>" <?= old('theme_key', 'garden') === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Harga (IDR)
                    <input type="text" name="price_amount" value="<?= esc(old('price_amount', '299000')) ?>" inputmode="numeric" placeholder="299000">
                </label>
                <label class="owner-span-2">
                    Style singkat
                    <input type="text" name="style" value="<?= esc(old('style')) ?>" maxlength="120" placeholder="Hijau hutan · aksen emas">
                </label>
                <label class="owner-span-2">
                    Deskripsi
                    <textarea name="description" rows="3" maxlength="500" placeholder="Nuansa floral lembut…"><?= esc(old('description')) ?></textarea>
                </label>
                <div class="owner-span-2">
                    <label>Gambar cover katalog
                        <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" data-preview="#addTemplateImagePreview">
                        <span class="owner-field-hint">JPG, PNG, atau WebP (maks. 20 MB). Opsional.</span>
                    </label>
                    <img id="addTemplateImagePreview" class="owner-upload-preview" alt="" hidden>
                </div>
                <label>
                    Upload CSS
                    <input type="file" name="css_file" accept=".css,text/css">
                    <span class="owner-field-hint">Opsional</span>
                </label>
                <label>
                    Upload JS
                    <input type="file" name="js_file" accept=".js,text/javascript,application/javascript">
                    <span class="owner-field-hint">Opsional</span>
                </label>
                <label class="owner-check owner-span-2">
                    <input type="checkbox" name="is_active" value="1" <?= old('is_active', '1') ? 'checked' : '' ?>>
                    <span>Aktif di katalog pemasaran</span>
                </label>
            </div>
            <div class="owner-modal-actions">
                <button type="button" class="owner-btn-ghost" data-close-modal>Batal</button>
                <button type="submit" class="owner-btn-primary">
                    <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                    <span>Simpan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit modal -->
<div class="owner-modal<?= $openEdit ? ' is-open' : '' ?>" id="editTemplateModal" role="dialog" aria-modal="true" aria-labelledby="editTemplateTitle" <?= $openEdit ? '' : 'hidden' ?>>
    <div class="owner-modal-backdrop" data-close-modal></div>
    <div class="owner-modal-card">
        <div class="owner-modal-head">
            <div>
                <h2 id="editTemplateTitle">Edit template</h2>
                <p class="owner-panel-sub">Upload CSS/JS diganti di folder public. Path di database ikut diperbarui.</p>
            </div>
            <button type="button" class="owner-modal-close" data-close-modal aria-label="Tutup">
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <form method="post" id="editTemplateForm" action="<?= $openEdit ? site_url('owner/templates/' . (int) ($editTemplate['id'] ?? 0) . '/update') : '#' ?>" class="owner-form owner-modal-form" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="owner-form-grid">
                <label>
                    Nama template
                    <input type="text" name="name" id="edit_name" value="<?= esc(old('name', $editTemplate['name'] ?? '')) ?>" required maxlength="120">
                </label>
                <label>
                    Slug
                    <input type="text" id="edit_slug" value="<?= esc($editTemplate['slug'] ?? '') ?>" readonly disabled>
                </label>
                <label>
                    Theme UI
                    <select name="theme_key" id="edit_theme_key" required>
                        <?php foreach ($themeOptions as $key => $label): ?>
                            <option value="<?= esc($key) ?>" <?= old('theme_key', $editTemplate['theme_key'] ?? 'garden') === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Harga (IDR)
                    <input type="text" name="price_amount" id="edit_price_amount" value="<?= esc(old('price_amount', (string) ($editTemplate['price_amount'] ?? ''))) ?>" inputmode="numeric">
                </label>
                <label class="owner-span-2">
                    Style singkat
                    <input type="text" name="style" id="edit_style" value="<?= esc(old('style', $editTemplate['style'] ?? '')) ?>" maxlength="120">
                </label>
                <label class="owner-span-2">
                    Deskripsi
                    <textarea name="description" id="edit_description" rows="3" maxlength="500"><?= esc(old('description', $editTemplate['description'] ?? '')) ?></textarea>
                </label>
                <div class="owner-span-2">
                    <label>Ganti gambar cover
                        <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" data-preview="#editTemplateImagePreview">
                        <span class="owner-field-hint" id="edit_image_hint">Kosongkan jika tidak diganti</span>
                    </label>
                    <img id="editTemplateImagePreview" class="owner-upload-preview" alt="" <?= empty($editTemplate['image_url'] ?? '') ? 'hidden' : '' ?>
                         src="<?= esc((string) ($editTemplate['image_url'] ?? ''), 'attr') ?>">
                </div>
                <label>
                    Ganti CSS
                    <input type="file" name="css_file" accept=".css,text/css">
                    <span class="owner-field-hint" id="edit_css_hint">Kosongkan jika tidak diganti</span>
                </label>
                <label>
                    Ganti JS
                    <input type="file" name="js_file" accept=".js,text/javascript,application/javascript">
                    <span class="owner-field-hint" id="edit_js_hint">Kosongkan jika tidak diganti</span>
                </label>
                <label class="owner-check owner-span-2">
                    <input type="checkbox" name="is_active" id="edit_is_active" value="1" <?= old('is_active', (string) ((int) ($editTemplate['is_active'] ?? 1))) ? 'checked' : '' ?>>
                    <span>Aktif di katalog pemasaran</span>
                </label>
            </div>
            <div class="owner-modal-actions">
                <button type="button" class="owner-btn-ghost" data-close-modal>Batal</button>
                <button type="submit" class="owner-btn-primary">
                    <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/></svg>
                    <span>Simpan perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
  const openModal = (el) => {
    if (!el) return;
    el.hidden = false;
    requestAnimationFrame(() => el.classList.add('is-open'));
    document.body.classList.add('owner-modal-lock');
  };
  const closeModal = (el) => {
    if (!el) return;
    el.classList.remove('is-open');
    document.body.classList.remove('owner-modal-lock');
    window.setTimeout(() => { el.hidden = true; }, 180);
  };

  document.querySelectorAll('[data-open-modal]').forEach((btn) => {
    btn.addEventListener('click', () => openModal(document.getElementById(btn.getAttribute('data-open-modal'))));
  });

  document.querySelectorAll('.owner-modal').forEach((modal) => {
    modal.querySelectorAll('[data-close-modal]').forEach((btn) => {
      btn.addEventListener('click', () => closeModal(modal));
    });
  });

  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    document.querySelectorAll('.owner-modal.is-open').forEach((modal) => closeModal(modal));
  });

  const editModal = document.getElementById('editTemplateModal');
  const editForm = document.getElementById('editTemplateForm');
  const closeAllActionMenus = () => {
    document.querySelectorAll('.owner-action-menu.is-open').forEach((menu) => {
      menu.classList.remove('is-open');
      const toggle = menu.querySelector('.owner-action-menu-toggle');
      const panel = menu.querySelector('.owner-action-dropdown');
      if (toggle) toggle.setAttribute('aria-expanded', 'false');
      if (panel) panel.hidden = true;
    });
  };

  document.querySelectorAll('.owner-action-menu').forEach((menu) => {
    const toggle = menu.querySelector('.owner-action-menu-toggle');
    const panel = menu.querySelector('.owner-action-dropdown');
    if (!toggle || !panel) return;
    toggle.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      const willOpen = !menu.classList.contains('is-open');
      closeAllActionMenus();
      if (!willOpen) return;
      menu.classList.add('is-open');
      toggle.setAttribute('aria-expanded', 'true');
      panel.hidden = false;
    });
    panel.addEventListener('click', (e) => e.stopPropagation());
  });

  document.addEventListener('click', (e) => {
    if (e.target.closest('.owner-action-menu')) return;
    closeAllActionMenus();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeAllActionMenus();
  });

  document.querySelectorAll('[data-edit-template]').forEach((btn) => {
    btn.addEventListener('click', () => {
      closeAllActionMenus();
      let data = {};
      try { data = JSON.parse(btn.getAttribute('data-edit-template') || '{}'); } catch (_) {}
      if (!editForm || !editModal) return;
      editForm.action = data.update_url || '#';
      const set = (id, val) => { const el = document.getElementById(id); if (el) el.value = val ?? ''; };
      set('edit_name', data.name);
      set('edit_slug', data.slug);
      set('edit_style', data.style);
      set('edit_price_amount', data.price_amount);
      set('edit_description', data.description);
      const imgPreview = document.getElementById('editTemplateImagePreview');
      const imgHint = document.getElementById('edit_image_hint');
      if (imgPreview) {
        if (data.image_url) {
          imgPreview.src = data.image_url;
          imgPreview.hidden = false;
        } else {
          imgPreview.removeAttribute('src');
          imgPreview.hidden = true;
        }
      }
      if (imgHint) imgHint.textContent = data.image_url ? 'Kosongkan jika tidak diganti' : 'Belum ada gambar — unggah untuk menambah';
      const theme = document.getElementById('edit_theme_key');
      if (theme) theme.value = data.theme_key || 'garden';
      const active = document.getElementById('edit_is_active');
      if (active) active.checked = Number(data.is_active) === 1;
      const cssHint = document.getElementById('edit_css_hint');
      const jsHint = document.getElementById('edit_js_hint');
      if (cssHint) cssHint.textContent = data.css_path ? ('Saat ini: ' + data.css_path) : 'Kosongkan jika tidak diganti';
      if (jsHint) jsHint.textContent = data.js_path ? ('Saat ini: ' + data.js_path) : 'Kosongkan jika tidak diganti';
      openModal(editModal);
    });
  });

  <?php if ($openAdd): ?>
  openModal(document.getElementById('addTemplateModal'));
  <?php endif; ?>
  <?php if ($openEdit): ?>
  openModal(document.getElementById('editTemplateModal'));
  <?php endif; ?>
})();
</script>
<?= $this->endSection() ?>
