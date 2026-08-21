<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="login-card auth-card auth-card-wide">
    <?= view('partials/auth_back', [
        'backUrl'   => site_url('admin/login'),
        'backLabel' => 'Kembali ke login',
    ]) ?>

    <div class="auth-brand">Vows</div>
    <h1>Daftar pasangan</h1>
    <p class="subtitle">Buat akun pasangan, lalu kelola undangan dari dasbor</p>

    <form method="post" action="<?= site_url('admin/register') ?>" class="form-grid two">
        <?= csrf_field() ?>
        <label style="grid-column:1/-1">Nama kamu
            <input type="text" name="name" value="<?= esc(old('name')) ?>" required>
        </label>
        <label>Username (email)
            <input type="email" name="email" value="<?= esc(old('email')) ?>" required autocomplete="username">
        </label>
        <label>Kata sandi
            <input type="password" name="password" required minlength="6" autocomplete="new-password">
        </label>
        <label>Nama mempelai pria
            <input type="text" name="groom_name" value="<?= esc(old('groom_name')) ?>" required>
        </label>
        <label>Nama mempelai wanita
            <input type="text" name="bride_name" value="<?= esc(old('bride_name')) ?>" required>
        </label>
        <label style="grid-column:1/-1">Tanggal pernikahan
            <input type="date" name="wedding_date" value="<?= esc(old('wedding_date')) ?>" required>
        </label>
        <div style="grid-column:1/-1"><button type="submit">Buat akun</button></div>
    </form>
    <p class="hint">Sudah punya akun? <a href="<?= site_url('admin/login') ?>">Login pasangan</a></p>
</div>
<?= $this->endSection() ?>
