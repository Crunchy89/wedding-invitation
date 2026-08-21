<?= $this->extend('layouts/admin') ?>
<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('vendor/cropperjs/cropper.min.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$w = $wedding;
$dateValue = $w->wedding_date instanceof \CodeIgniter\I18n\Time
    ? $w->wedding_date->format('Y-m-d')
    : substr((string) $w->wedding_date, 0, 10);
?>
<h1>Edit undangan</h1>
<p class="subtitle">Ubah teks, foto mempelai, musik, dan bagian undangan. Kelola foto galeri lewat menu <a href="<?= site_url('admin/gallery') ?>">Galeri</a>.</p>

<div class="panel">
    <h2>Foto mempelai</h2>
    <p class="muted" style="margin:0 0 1rem">Setelah memilih foto, sesuaikan potongan agar pas dengan bingkai di undangan (oval pasangan / bulat pria &amp; wanita).</p>
    <div style="margin-bottom:1.25rem">
        <p class="muted" style="margin-bottom:0.5rem">Foto pasangan (busana pengantin)</p>
        <img src="<?= esc($w->couplePhotoUrl(), 'attr') ?>" alt="" id="couplePhotoPreview"
             class="upload-preview photo-frame-couple">
        <form method="post" action="<?= site_url('edit/photo/couple') ?>" enctype="multipart/form-data" class="stack">
            <?= csrf_field() ?>
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required
                   data-preview="#couplePhotoPreview"
                   data-crop="1" data-crop-role="couple" data-crop-aspect="3/4" data-crop-shape="oval">
            <button type="submit" class="btn">Unggah foto pasangan</button>
        </form>
    </div>
    <div class="form-grid two">
        <div>
            <p class="muted" style="margin-bottom:0.5rem">Mempelai pria</p>
            <img src="<?= esc($w->groomPhotoUrl(), 'attr') ?>" alt="" id="groomPhotoPreview"
                 class="upload-preview photo-frame-person">
            <form method="post" action="<?= site_url('edit/photo/groom') ?>" enctype="multipart/form-data" class="stack">
                <?= csrf_field() ?>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required
                       data-preview="#groomPhotoPreview"
                       data-crop="1" data-crop-role="groom" data-crop-aspect="1" data-crop-shape="circle">
                <button type="submit" class="btn">Unggah foto pria</button>
            </form>
        </div>
        <div>
            <p class="muted" style="margin-bottom:0.5rem">Mempelai wanita</p>
            <img src="<?= esc($w->bridePhotoUrl(), 'attr') ?>" alt="" id="bridePhotoPreview"
                 class="upload-preview photo-frame-person">
            <form method="post" action="<?= site_url('edit/photo/bride') ?>" enctype="multipart/form-data" class="stack">
                <?= csrf_field() ?>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required
                       data-preview="#bridePhotoPreview"
                       data-crop="1" data-crop-role="bride" data-crop-aspect="1" data-crop-shape="circle">
                <button type="submit" class="btn">Unggah foto wanita</button>
            </form>
        </div>
    </div>
</div>

<div class="admin-modal" id="photoCropModal" hidden>
    <div class="admin-modal-backdrop" data-close-photo-crop></div>
    <div class="admin-modal-card photo-crop-card" role="dialog" aria-modal="true" aria-labelledby="photoCropTitle">
        <div class="admin-modal-head">
            <div>
                <h2 id="photoCropTitle">Sesuaikan foto</h2>
                <p class="muted" style="margin:0.25rem 0 0" id="photoCropHint">Geser dan perbesar agar wajah pas di bingkai undangan.</p>
            </div>
            <button type="button" class="admin-modal-close" data-close-photo-crop aria-label="Tutup">&times;</button>
        </div>
        <div class="photo-crop-stage">
            <img id="photoCropImage" alt="Pratinjau potong foto">
        </div>
        <p class="photo-crop-hint">Gunakan bingkai sebagai panduan — hasil unggahan mengikuti bentuk di undangan.</p>
        <div class="admin-modal-actions">
            <button type="button" class="btn ghost" data-close-photo-crop>Batal</button>
            <button type="button" class="btn" id="photoCropApply">Pakai potongan ini</button>
        </div>
    </div>
</div>

<div class="panel">
    <h2>Musik undangan</h2>
    <p class="muted">
        Default: <code>public/music/1000_years.mp3</code>.
        Atau unggah MP3 khusus pasangan di bawah (maks. 32 MB).
    </p>
    <?php
    $musicPreview = \App\Services\InviteEditorService::resolveMusicUrl($w);
    $hasCustomMusic = trim((string) ($w->music_url ?? '')) !== '';
    $hasLocalDemo = is_file(FCPATH . \App\Services\InviteEditorService::LOCAL_DEMO_MUSIC);
    ?>
    <audio controls src="<?= esc($musicPreview, 'attr') ?>" style="width:100%;max-width:420px;margin:0.75rem 0;display:block"></audio>
    <p class="muted" style="margin-bottom:0.75rem">
        <?php if ($hasCustomMusic): ?>
            Sedang memakai musik unggahan pasangan.
        <?php elseif ($hasLocalDemo): ?>
            Sedang memakai <code>music/1000_years.mp3</code> (default).
        <?php else: ?>
            File default belum ada. Letakkan <code>1000_years.mp3</code> di folder <code>public/music/</code>.
        <?php endif; ?>
    </p>
    <form method="post" action="<?= site_url('edit/music') ?>" enctype="multipart/form-data" class="stack" style="margin-bottom:0.75rem">
        <?= csrf_field() ?>
        <input type="file" name="music" accept="audio/mpeg,audio/mp3,.mp3" required>
        <button type="submit" class="btn">Unggah MP3</button>
    </form>
    <?php if ($hasCustomMusic): ?>
        <form method="post" action="<?= site_url('edit/music/clear') ?>" onsubmit="return confirm('Kembali ke musik default / file lokal?')">
            <?= csrf_field() ?>
            <button type="submit" class="btn ghost">Hapus unggahan</button>
        </form>
    <?php endif; ?>
</div>

<div class="panel" id="stories">
    <?php
    $storyRows = $stories ?? [];
    $showAddStory = service('request')->getGet('add') === '1';
    ?>
    <div class="story-panel-head">
        <div>
            <h2>Cerita (timeline)</h2>
            <p class="muted" style="margin:0.35rem 0 0">Tambah beberapa momen: tahun, cerita, dan foto. Jika kosong, bagian Cerita disembunyikan di undangan.</p>
        </div>
        <button type="button"
                class="story-add-fab<?= $showAddStory ? ' is-open' : '' ?>"
                id="storyAddToggle"
                aria-expanded="<?= $showAddStory ? 'true' : 'false' ?>"
                aria-controls="story-add"
                data-tooltip-add="Tambah cerita baru"
                data-tooltip-close="Tutup form tambah cerita">
            <svg class="story-icon story-icon-plus" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">
                <path fill="currentColor" d="M11 5h2v6h6v2h-6v6h-2v-6H5v-2h6V5z"/>
            </svg>
            <svg class="story-icon story-icon-close" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">
                <path fill="currentColor" d="M6.4 5l5.6 5.6L17.6 5 19 6.4 13.4 12l5.6 5.6-1.4 1.4-5.6-5.6L6.4 19 5 17.6 10.6 12 5 6.4 6.4 5z"/>
            </svg>
            <span class="story-add-tooltip" role="tooltip"><?= $showAddStory ? 'Tutup form tambah cerita' : 'Tambah cerita baru' ?></span>
        </button>
    </div>

    <?php if (empty($storyRows)): ?>
        <p class="muted" style="margin:0.75rem 0 1rem">Belum ada cerita. Klik tombol + untuk menambahkan.</p>
    <?php else: ?>
        <div class="story-cards">
            <?php foreach ($storyRows as $story): ?>
                <div class="story-edit-card">
                    <form method="post" action="<?= site_url('edit/stories/' . (int) $story['id']) ?>" enctype="multipart/form-data" class="form-grid two">
                        <?= csrf_field() ?>
                        <label>Tahun<input type="text" name="year" value="<?= esc($story['year'] ?? '') ?>" placeholder="2019" maxlength="20"></label>
                        <label>Foto baru (opsional)
                            <?php if (! empty($story['photo_url'])): ?>
                                <img src="<?= esc($story['photo_url'], 'attr') ?>" alt="" id="storyPreview<?= (int) $story['id'] ?>"
                                     class="upload-preview"
                                     style="width:100%;max-width:220px;height:140px;object-fit:cover;border-radius:10px;border:1px solid var(--line);display:block;margin:0.45rem 0">
                            <?php else: ?>
                                <img id="storyPreview<?= (int) $story['id'] ?>" class="upload-preview is-empty" alt="" hidden
                                     style="width:100%;max-width:220px;height:140px;object-fit:cover;border-radius:10px;border:1px solid var(--line);display:block;margin:0.45rem 0">
                            <?php endif; ?>
                            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="#storyPreview<?= (int) $story['id'] ?>">
                        </label>
                        <label style="grid-column:1/-1">Cerita
                            <textarea name="body" rows="4" required><?= esc($story['body'] ?? '') ?></textarea>
                        </label>
                        <div class="story-card-actions">
                            <button type="submit" form="story-delete-<?= (int) $story['id'] ?>" class="btn ghost story-btn-delete">Hapus</button>
                            <button type="submit" class="btn">Simpan cerita</button>
                        </div>
                    </form>
                    <form id="story-delete-<?= (int) $story['id'] ?>" method="post"
                          action="<?= site_url('edit/stories/' . (int) $story['id'] . '/delete') ?>"
                          onsubmit="return confirm('Hapus cerita ini?')" hidden>
                        <?= csrf_field() ?>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div id="story-add" class="story-add-block<?= $showAddStory ? ' is-open' : '' ?>"<?= $showAddStory ? '' : ' hidden' ?>>
        <div class="story-add-head">
            <h3>Tambah cerita baru</h3>
            <button type="button" class="story-add-close" id="storyAddClose" aria-label="Tutup form tambah cerita" title="Tutup">
                <svg class="story-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">
                    <path fill="currentColor" d="M6.4 5l5.6 5.6L17.6 5 19 6.4 13.4 12l5.6 5.6-1.4 1.4-5.6-5.6L6.4 19 5 17.6 10.6 12 5 6.4 6.4 5z"/>
                </svg>
            </button>
        </div>
        <form method="post" action="<?= site_url('edit/stories') ?>" enctype="multipart/form-data" class="form-grid two">
            <?= csrf_field() ?>
            <label>Tahun<input type="text" name="year" value="<?= esc(old('year')) ?>" placeholder="2019" maxlength="20"></label>
            <label>Foto
                <img id="storyAddPreview" class="upload-preview is-empty" alt="" hidden
                     style="width:100%;max-width:220px;height:140px;object-fit:cover;border-radius:10px;border:1px solid var(--line);display:block;margin:0.45rem 0">
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="#storyAddPreview">
            </label>
            <label style="grid-column:1/-1">Cerita
                <textarea name="body" rows="4" required placeholder="Ceritakan momen ini…"><?= esc(old('body')) ?></textarea>
            </label>
            <div class="story-card-actions">
                <button type="submit" class="btn">Tambah cerita</button>
            </div>
        </form>
    </div>
</div>

<div class="panel">
    <h2>Teks &amp; bagian</h2>
    <form method="post" action="<?= site_url('edit') ?>" class="form-grid two" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label>Nama mempelai pria<input type="text" name="groom_name" value="<?= esc(old('groom_name', $w->groom_name)) ?>" required></label>
        <label>Nama mempelai wanita<input type="text" name="bride_name" value="<?= esc(old('bride_name', $w->bride_name)) ?>" required></label>
        <label>Bio mempelai pria<input type="text" name="groom_bio" value="<?= esc(old('groom_bio', $w->groom_bio ?: $w->groomBioText())) ?>" placeholder="Putra dari …"></label>
        <label>Bio mempelai wanita<input type="text" name="bride_bio" value="<?= esc(old('bride_bio', $w->bride_bio ?: $w->brideBioText())) ?>" placeholder="Putri dari …"></label>
        <label>Tanggal pernikahan<input type="date" name="wedding_date" value="<?= esc(old('wedding_date', $dateValue)) ?>" required></label>
        <label>Judul hero<input type="text" name="hero_title" value="<?= esc(old('hero_title', $w->hero_title)) ?>"></label>
        <label style="grid-column:1/-1">Subjudul hero<input type="text" name="hero_subtitle" value="<?= esc(old('hero_subtitle', $w->hero_subtitle)) ?>"></label>
        <div style="grid-column:1/-1">
            <p class="muted" style="margin-bottom:0.5rem">Gambar sampul</p>
            <?php
            $coverPreview = $w->cover_image ?: demo_image('1606800052052');
            ?>
            <img id="coverPreview" class="upload-preview" src="<?= esc($coverPreview, 'attr') ?>" alt=""
                 style="width:100%;max-width:420px;height:180px;object-fit:cover;border-radius:12px;border:1px solid var(--line);display:block;margin-bottom:0.75rem">
            <label>Unggah gambar sampul
                <input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" data-preview="#coverPreview">
            </label>
            <p class="muted" style="margin-top:0.35rem">JPG, PNG, atau WebP (maks. 20 MB). Kosongkan jika tidak diganti.</p>
        </div>

        <div class="sections-panel" style="grid-column:1/-1">
            <h3 class="sections-panel-title">Bagian yang ditampilkan</h3>
            <p class="muted sections-panel-hint">Centang untuk menampilkan. Hilangkan centang untuk menyembunyikan bagian di undangan publik.</p>
            <div class="sections-check-grid">
                <?php foreach ($labels as $key => $label): ?>
                    <label class="sections-check">
                        <input type="checkbox" name="sections[<?= esc($key, 'attr') ?>]" value="1"
                            <?= ! empty($sections[$key]) ? 'checked' : '' ?>>
                        <span><?= esc($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div style="grid-column:1/-1;display:flex;flex-wrap:wrap;gap:0.75rem">
            <button type="submit">Simpan undangan</button>
            <a class="btn ghost" href="<?= site_url('admin/preview') ?>" target="_blank">Pratinjau</a>
            <?php if ($w->isLive()): ?>
                <a class="btn ghost" href="<?= site_url('i/' . $w->slug) ?>" target="_blank">Buka undangan live</a>
            <?php endif; ?>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('vendor/cropperjs/cropper.min.js') ?>"></script>
<script src="<?= base_url('js/photo-crop.js') ?>"></script>
<?= $this->endSection() ?>
