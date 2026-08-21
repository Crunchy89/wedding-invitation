<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $w = $wedding; ?>
<h1>Pernikahan</h1>
<p class="subtitle">Detail pasangan dan teks utama undangan. Kelola <a href="<?= site_url('admin/events') ?>">acara</a> dan <a href="<?= site_url('admin/banks') ?>">rekening bank</a> dari menu terpisah.</p>

<div class="panel">
    <h2>Pasangan &amp; teks undangan</h2>
    <form method="post" action="<?= site_url('admin/wedding') ?>" class="form-grid two" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label>Nama mempelai pria<input type="text" name="groom_name" value="<?= esc($w->groom_name) ?>" required></label>
        <label>Nama mempelai wanita<input type="text" name="bride_name" value="<?= esc($w->bride_name) ?>" required></label>
        <label>Tanggal pernikahan<input type="date" name="wedding_date" value="<?= esc($w->wedding_date instanceof \CodeIgniter\I18n\Time ? $w->wedding_date->format('Y-m-d') : $w->wedding_date) ?>" required></label>
        <label>Kapasitas tamu<input type="number" name="guest_capacity" value="<?= (int) $w->guest_capacity ?>" required></label>
        <label>Judul hero<input type="text" name="hero_title" value="<?= esc($w->hero_title) ?>"></label>
        <label>Subjudul hero<input type="text" name="hero_subtitle" value="<?= esc($w->hero_subtitle) ?>"></label>
        <div style="grid-column:1/-1">
            <p class="muted" style="margin-bottom:0.5rem">Gambar sampul</p>
            <?php $coverPreview = $w->cover_image ?: demo_image('1606800052052'); ?>
            <img id="weddingCoverPreview" class="upload-preview" src="<?= esc($coverPreview, 'attr') ?>" alt=""
                 style="width:100%;max-width:420px;height:180px;object-fit:cover;border-radius:12px;border:1px solid var(--line);display:block;margin-bottom:0.75rem">
            <label>Unggah gambar sampul
                <input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" data-preview="#weddingCoverPreview">
            </label>
            <p class="muted" style="margin-top:0.35rem">JPG, PNG, atau WebP (maks. 20 MB). Kosongkan jika tidak diganti.</p>
        </div>
        <label style="grid-column:1/-1">Cerita<textarea name="story" rows="6"><?= esc($w->story) ?></textarea></label>
        <div style="grid-column:1/-1"><button type="submit">Simpan pernikahan</button></div>
    </form>
</div>
<?= $this->endSection() ?>
