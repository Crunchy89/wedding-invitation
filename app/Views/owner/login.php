<?= $this->extend('layouts/owner') ?>
<?= $this->section('content') ?>
<?php
$demoUser = 'owner@vows.test';
$demoPass = 'owner123';
?>
<div class="owner-login auth-card">
    <?= view('partials/auth_back', [
        'backUrl'   => site_url('/'),
        'backLabel' => 'Kembali ke beranda',
    ]) ?>

    <div class="auth-brand">Vows</div>
    <h1>Masuk</h1>
    <p class="owner-sub auth-sub">Pilih jenis akun, lalu masuk</p>

    <div class="login-role-switch" role="group" aria-label="Jenis akun">
        <a href="<?= site_url('admin/login') ?>">Pasangan</a>
        <a href="<?= site_url('owner/login') ?>" class="is-active" aria-current="page">Owner</a>
    </div>

    <form method="post" action="<?= site_url('owner/login') ?>" class="owner-form">
        <?= csrf_field() ?>
        <label>
            Username
            <input type="text" name="username" value="<?= esc(old('username', old('email', $demoUser))) ?>" required autocomplete="username">
        </label>
        <label>
            Kata sandi
            <input type="password" name="password" value="<?= esc(old('password', $demoPass)) ?>" required autocomplete="current-password">
        </label>
        <button type="submit">Masuk sebagai owner</button>
    </form>
    <p class="owner-hint auth-demo">Demo · <code><?= esc($demoUser) ?></code> / <code><?= esc($demoPass) ?></code></p>
</div>
<?= $this->endSection() ?>
