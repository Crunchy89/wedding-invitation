<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<h1>Tamu</h1>
<p class="subtitle">Daftar tamu undangan untuk <?= esc($wedding->coupleName()) ?></p>

<div class="panel">
    <form method="post" action="<?= site_url('admin/guests') ?>" class="form-grid two">
        <?= csrf_field() ?>
        <label>Nama<input name="name" required></label>
        <label>Telepon<input name="phone"></label>
        <label>Sisi
            <select name="side">
                <option value="both">Keduanya</option>
                <option value="groom">Mempelai pria</option>
                <option value="bride">Mempelai wanita</option>
            </select>
        </label>
        <div style="align-self:end"><button type="submit">Tambah tamu</button></div>
    </form>
</div>

<div class="panel">
    <div class="table-wrap">
    <table>
        <thead><tr><th>Nama</th><th>Sisi</th><th>Telepon</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($guests as $guest): ?>
            <tr>
                <td><?= esc($guest['name']) ?></td>
                <td><?= esc($guest['side']) ?></td>
                <td><?= esc($guest['phone'] ?? '—') ?></td>
                <td>
                    <form method="post" action="<?= site_url('admin/guests/' . $guest['id'] . '/delete') ?>" onsubmit="return confirm('Hapus tamu?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn bad">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?= $this->endSection() ?>
