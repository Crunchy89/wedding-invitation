<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php /** @var list<array<string,mixed>> $galleries */ ?>
<div class="gallery-page-head">
    <div>
        <h1>Galeri</h1>
        <p class="subtitle">Foto untuk bagian Galeri di undangan. JPG, PNG, atau WebP (maks. 20 MB per file).</p>
    </div>
    <div class="gallery-page-actions">
        <button type="submit" form="galleryDeleteForm" class="btn ghost" id="galleryDeleteBtn" disabled
                onclick="return confirm('Hapus foto yang dipilih?')">
            Hapus dipilih
        </button>
        <button type="button" class="btn" id="openGalleryUpload">Tambah foto</button>
    </div>
</div>

<form method="post" action="<?= site_url('admin/gallery/delete') ?>" id="galleryDeleteForm">
    <?= csrf_field() ?>
    <?php if ($galleries === []): ?>
        <div class="panel">
            <p class="muted" style="margin:0">Belum ada foto. Klik <strong>Tambah foto</strong> untuk mengunggah.</p>
        </div>
    <?php else: ?>
        <div class="admin-gallery-toolbar">
            <label class="admin-gallery-select-all">
                <input type="checkbox" id="gallerySelectAll">
                <span>Pilih semua</span>
            </label>
            <span class="muted" id="gallerySelectedCount">0 dipilih</span>
        </div>
        <div class="admin-gallery-grid" id="adminGalleryGrid">
            <?php foreach ($galleries as $item): ?>
                <label class="admin-gallery-card">
                    <input type="checkbox" name="ids[]" value="<?= (int) $item['id'] ?>" class="gallery-check">
                    <span class="admin-gallery-thumb">
                        <img src="<?= esc($item['image_url'], 'attr') ?>" alt="Galeri" loading="lazy">
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</form>

<div class="admin-modal" id="galleryUploadModal" hidden>
    <div class="admin-modal-backdrop" data-close-gallery-modal></div>
    <div class="admin-modal-card" role="dialog" aria-modal="true" aria-labelledby="galleryUploadTitle">
        <div class="admin-modal-head">
            <div>
                <h2 id="galleryUploadTitle">Tambah foto</h2>
                <p class="muted" style="margin:0.25rem 0 0">Bisa unggah banyak sekaligus (maks. 20). Seret &amp; lepas atau pilih file.</p>
            </div>
            <button type="button" class="admin-modal-close" data-close-gallery-modal aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="<?= site_url('admin/gallery/upload') ?>" enctype="multipart/form-data" id="galleryUploadForm">
            <?= csrf_field() ?>
            <div class="gallery-dropzone" id="galleryDropzone">
                <input type="file" name="photos[]" id="galleryPhotosInput" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple hidden>
                <div class="gallery-dropzone-inner">
                    <p class="gallery-dropzone-title">Seret foto ke sini</p>
                    <p class="muted">atau</p>
                    <button type="button" class="btn ghost" id="galleryBrowseBtn">Pilih file</button>
                    <p class="muted" style="margin-top:0.75rem;font-size:0.85rem">JPG, PNG, WebP · maks. 20 MB / file</p>
                </div>
            </div>
            <div class="gallery-upload-previews" id="galleryUploadPreviews" hidden></div>
            <div class="admin-modal-actions">
                <button type="button" class="btn ghost" data-close-gallery-modal>Batal</button>
                <button type="submit" class="btn" id="galleryUploadSubmit" disabled>Unggah</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
  const modal = document.getElementById('galleryUploadModal');
  const openBtn = document.getElementById('openGalleryUpload');
  const dropzone = document.getElementById('galleryDropzone');
  const input = document.getElementById('galleryPhotosInput');
  const browseBtn = document.getElementById('galleryBrowseBtn');
  const previews = document.getElementById('galleryUploadPreviews');
  const submitBtn = document.getElementById('galleryUploadSubmit');
  const deleteBtn = document.getElementById('galleryDeleteBtn');
  const selectAll = document.getElementById('gallerySelectAll');
  const countEl = document.getElementById('gallerySelectedCount');
  const checks = () => Array.from(document.querySelectorAll('.gallery-check'));

  const openModal = () => {
    if (!modal) return;
    modal.hidden = false;
    document.body.classList.add('admin-modal-lock');
  };
  const closeModal = () => {
    if (!modal) return;
    modal.hidden = true;
    document.body.classList.remove('admin-modal-lock');
  };

  openBtn?.addEventListener('click', openModal);
  modal?.querySelectorAll('[data-close-gallery-modal]').forEach((el) => {
    el.addEventListener('click', closeModal);
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal && !modal.hidden) closeModal();
  });

  browseBtn?.addEventListener('click', () => input?.click());
  dropzone?.addEventListener('click', (e) => {
    if (e.target === browseBtn) return;
    if (e.target.closest('button')) return;
    input?.click();
  });

  const syncFiles = (fileList) => {
    if (!input || !previews || !submitBtn) return;
    const files = Array.from(fileList || []).filter((f) => /^image\/(jpeg|png|webp)$/i.test(f.type) || /\.(jpe?g|png|webp)$/i.test(f.name));
    const dt = new DataTransfer();
    files.slice(0, 20).forEach((f) => dt.items.add(f));
    input.files = dt.files;

    previews.innerHTML = '';
    if (dt.files.length === 0) {
      previews.hidden = true;
      submitBtn.disabled = true;
      return;
    }
    previews.hidden = false;
    submitBtn.disabled = false;
    Array.from(dt.files).forEach((file) => {
      const url = URL.createObjectURL(file);
      const fig = document.createElement('figure');
      fig.className = 'gallery-upload-thumb';
      fig.innerHTML = '<img alt="">';
      fig.querySelector('img').src = url;
      previews.appendChild(fig);
    });
  };

  input?.addEventListener('change', () => syncFiles(input.files));

  ;['dragenter', 'dragover'].forEach((ev) => {
    dropzone?.addEventListener(ev, (e) => {
      e.preventDefault();
      e.stopPropagation();
      dropzone.classList.add('is-dragover');
    });
  });
  ;['dragleave', 'drop'].forEach((ev) => {
    dropzone?.addEventListener(ev, (e) => {
      e.preventDefault();
      e.stopPropagation();
      dropzone.classList.remove('is-dragover');
    });
  });
  dropzone?.addEventListener('drop', (e) => {
    const files = e.dataTransfer?.files;
    if (files?.length) syncFiles(files);
  });

  const syncSelection = () => {
    const list = checks();
    const selected = list.filter((c) => c.checked).length;
    if (deleteBtn) deleteBtn.disabled = selected === 0;
    if (countEl) countEl.textContent = selected + ' dipilih';
    if (selectAll) {
      selectAll.checked = list.length > 0 && selected === list.length;
      selectAll.indeterminate = selected > 0 && selected < list.length;
    }
  };

  document.getElementById('adminGalleryGrid')?.addEventListener('change', syncSelection);
  selectAll?.addEventListener('change', () => {
    checks().forEach((c) => { c.checked = selectAll.checked; });
    syncSelection();
  });
  syncSelection();
})();
</script>
<?= $this->endSection() ?>
