<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="login-card auth-card">
    <?= view('partials/auth_back', [
        'backUrl'   => site_url('admin/login'),
        'backLabel' => 'Kembali ke login',
    ]) ?>

    <div class="auth-brand">Vows</div>
    <h1>Atur ulang kata sandi</h1>
    <p class="subtitle">Pilih kata sandi baru untuk <?= esc($email) ?></p>
    <form method="post" action="<?= site_url('admin/reset-password/' . $token) ?>" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="email" value="<?= esc($email) ?>">
        <label>
            Kata sandi baru
            <input type="password" name="password" required minlength="6" autocomplete="new-password">
        </label>
        <label>
            Konfirmasi kata sandi
            <input type="password" name="password_confirm" required minlength="6" autocomplete="new-password">
        </label>
        <button type="submit">Perbarui kata sandi</button>
    </form>
</div>
<?= $this->endSection() ?>
