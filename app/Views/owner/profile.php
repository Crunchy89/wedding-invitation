<?= $this->extend('layouts/owner') ?>

<?= $this->section('content') ?>
<?php /** @var array $user */ ?>
<header class="owner-hero">
    <div>
        <p class="owner-kicker">Akun</p>
        <h1>Profil owner</h1>
        <p class="owner-sub">Kelola nama tampilan dan kata sandi akun HQ.</p>
    </div>
</header>

<section class="owner-table-panel" style="max-width:520px">
    <div class="owner-panel-head">
        <div>
            <h2>Detail akun</h2>
            <p class="owner-panel-sub"><?= esc($user['email'] ?? '') ?></p>
        </div>
    </div>

    <form method="post" action="<?= site_url('owner/profile') ?>" class="owner-form" style="margin-top:0">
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
        <button type="submit">Simpan profil</button>
    </form>
</section>
<?= $this->endSection() ?>
