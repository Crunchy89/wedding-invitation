<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<h1>Hadiah</h1>
<p class="subtitle">Konfirmasi/tolak menjalankan transaksi DB (hadiah + ledger + statistik + audit)</p>

<div class="panel">
    <table>
        <thead>
            <tr>
                <th>Pengirim</th>
                <th>Jumlah</th>
                <th>Catatan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($gifts as $gift): ?>
            <tr>
                <td><?= esc($gift->sender_name) ?></td>
                <td>Rp <?= number_format((float) $gift->amount, 0, ',', '.') ?></td>
                <td><?= esc($gift->note ?? '—') ?></td>
                <td><span class="badge <?= esc($gift->status) ?>"><?= esc($gift->status) ?></span></td>
                <td class="actions">
                    <?php if ($gift->status === 'pending'): ?>
                        <form method="post" action="<?= site_url('admin/gifts/' . $gift->id . '/confirm') ?>">
                            <?= csrf_field() ?>
                            <button class="btn ok" type="submit">Konfirmasi</button>
                        </form>
                        <form method="post" action="<?= site_url('admin/gifts/' . $gift->id . '/reject') ?>">
                            <?= csrf_field() ?>
                            <button class="btn bad" type="submit">Tolak</button>
                        </form>
                    <?php else: ?>
                        <span class="muted">—</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
