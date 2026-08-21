<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="login-card auth-card">
    <?= view('partials/auth_back', [
        'backUrl'   => site_url('admin/login'),
        'backLabel' => 'Kembali ke login',
    ]) ?>

    <div class="auth-brand">Vows</div>
    <h1>Lupa kata sandi</h1>
    <p class="subtitle">Kami akan mengirim tautan reset ke email akun pasanganmu.</p>
    <form method="post" action="<?= site_url('admin/forgot') ?>" class="form-grid">
        <?= csrf_field() ?>
        <label>
            Username
            <input type="text" name="email" value="<?= esc(old('email', 'admin@wedding.test')) ?>" required autocomplete="username">
        </label>
        <button type="submit">Kirim tautan reset</button>
    </form>
</div>
<?= $this->endSection() ?>
