<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$locked = ! empty($lockStatus['locked']);
$retry  = (int) ($lockStatus['retry_after'] ?? 0);
$demoUser = 'admin@wedding.test';
$demoPass = 'admin123';
?>
<div class="login-card auth-card">
    <?= view('partials/auth_back', [
        'backUrl'   => site_url('/'),
        'backLabel' => 'Kembali ke beranda',
    ]) ?>

    <div class="auth-brand">Vows</div>
    <h1>Masuk</h1>
    <p class="subtitle">Pilih jenis akun, lalu masuk</p>

    <div class="login-role-switch" role="group" aria-label="Jenis akun">
        <a href="<?= site_url('admin/login') ?>" class="is-active" aria-current="page">Pasangan</a>
        <a href="<?= site_url('owner/login') ?>">Owner</a>
    </div>

    <form method="post" action="<?= site_url('admin/login') ?>" class="form-grid" <?= $locked ? 'aria-disabled="true"' : '' ?>>
        <?= csrf_field() ?>
        <label>
            Username
            <input type="text" name="username"
                   value="<?= esc(old('username', old('email', $demoUser))) ?>"
                   required autocomplete="username" <?= $locked ? 'readonly' : '' ?>>
        </label>
        <label>
            Kata sandi
            <input type="password" name="password"
                   value="<?= esc(old('password', $demoPass)) ?>"
                   required autocomplete="current-password" <?= $locked ? 'disabled' : '' ?>>
        </label>
        <button type="submit" <?= $locked ? 'disabled' : '' ?>>
            <?= $locked ? 'Terkunci — coba lagi nanti' : 'Masuk sebagai pasangan' ?>
        </button>
    </form>
    <?php if ($locked): ?>
        <p class="hint">Login terkunci sekitar <?= max(1, (int) ceil($retry / 60)) ?> menit setelah 3 kali salah kata sandi.</p>
    <?php endif; ?>
    <p class="hint"><a href="<?= site_url('admin/forgot') ?>">Lupa kata sandi?</a></p>
    <p class="hint auth-demo">Demo · <code><?= esc($demoUser) ?></code> / <code><?= esc($demoPass) ?></code></p>
    <p class="hint">Pasangan baru? <a href="<?= site_url('templates') ?>">Pesan undangan</a></p>
</div>
<?= $this->endSection() ?>
