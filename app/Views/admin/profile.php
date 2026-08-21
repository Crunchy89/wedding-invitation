<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php /** @var array $user */ ?>
<h1>Profil</h1>
<p class="subtitle">Kelola nama tampilan dan kata sandi akun pasangan.</p>

<div class="panel" style="max-width:520px">
    <h2>Detail akun</h2>
    <p class="muted" style="margin-top:-0.35rem"><?= esc($user['email'] ?? '') ?></p>

    <form method="post" action="<?= site_url('admin/profile') ?>" class="form-grid" style="margin-top:1rem">
        <?= csrf_field() ?>
        <label>
            Nama
            <input type="text" name="name" value="<?= esc(old('name', $user['name'] ?? '')) ?>" required maxlength="120">
        </label>
        <label>
            Username (email)
            <input type="text" value="<?= esc($user['email'] ?? '') ?>" readonly disabled>
        </label>
        <label>
            Kata sandi baru
            <input type="password" name="password" minlength="6" autocomplete="new-password" placeholder="Kosongkan jika tidak diganti">
        </label>
        <label>
            Konfirmasi kata sandi
            <input type="password" name="password_confirm" minlength="6" autocomplete="new-password" placeholder="Ulangi kata sandi baru">
        </label>
        <div>
            <button type="submit">Simpan profil</button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
