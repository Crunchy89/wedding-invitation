<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<h1>Dasbor</h1>
<p class="subtitle"><?= esc($wedding->coupleName()) ?> · <code>/i/<?= esc($wedding->slug) ?></code></p>

<div class="panel">
    <h2>Terbitkan undangan</h2>
    <p>
        Status:
        <strong><?= esc($wedding->publicStatusLabel()) ?></strong>
        · Tanggal pernikahan: <strong><?= esc($wedding->weddingDateString()) ?></strong>
    </p>

    <?php if ($wedding->isExpired()): ?>
        <div class="alert error" style="margin-top:0.75rem">
            Undangan ini kedaluwarsa setelah <?= esc($wedding->weddingDateString()) ?>. Tamu tidak lagi bisa membuka tautan publik.
        </div>
    <?php endif; ?>

    <div class="actions" style="margin-top:1rem">
        <?php if ($wedding->isLive()): ?>
            <a class="btn" href="<?= site_url('i/' . $wedding->slug) ?>" target="_blank">Buka undangan live</a>
            <form method="post" action="<?= site_url('admin/unpublish') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn ghost">Batalkan terbit</button>
            </form>
        <?php elseif ((int) $wedding->is_published === 1 && $wedding->isExpired()): ?>
            <button type="button" class="btn" disabled>Kedaluwarsa</button>
            <a class="btn ghost" href="<?= site_url('admin/preview') ?>" target="_blank">Pratinjau (privat)</a>
        <?php else: ?>
            <a class="btn ghost" href="<?= site_url('admin/preview') ?>" target="_blank">Pratinjau (privat)</a>
            <?php if ($wedding->canPublish()): ?>
                <form method="post" action="<?= site_url('admin/publish') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn ok">Terbitkan undangan</button>
                </form>
            <?php elseif ($wedding->isExpired()): ?>
                <button type="button" class="btn" disabled title="Tanggal pernikahan sudah lewat">Terbitkan undangan</button>
            <?php elseif ($wedding->payment_status !== 'paid'): ?>
                <button type="button" class="btn" disabled title="Selesaikan pesanan undangan terlebih dahulu">Terbitkan undangan</button>
            <?php else: ?>
                <button type="button" class="btn" disabled>Terbitkan undangan</button>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php if ($wedding->payment_status !== 'paid' && ! $wedding->isExpired()): ?>
        <p class="muted" style="margin-top:0.75rem">Terbit terkunci sampai pesanan undangan sudah dibayar.</p>
    <?php endif; ?>
    <?php if (! $wedding->isExpired()): ?>
        <p class="muted" style="margin-top:0.5rem">Undangan publik otomatis kedaluwarsa sehari setelah tanggal pernikahan.</p>
    <?php endif; ?>
</div>

<div class="cards">
    <div class="card">
        <div class="label">Hadir</div>
        <div class="value"><?= (int) ($summary['attending'] ?? 0) ?></div>
    </div>
    <div class="card">
        <div class="label">Tidak hadir</div>
        <div class="value"><?= (int) ($summary['not_attending'] ?? 0) ?></div>
    </div>
    <div class="card">
        <div class="label">Mungkin</div>
        <div class="value"><?= (int) ($summary['maybe_attending'] ?? 0) ?></div>
    </div>
    <div class="card">
        <div class="label">Kursi dipesan</div>
        <div class="value"><?= (int) ($summary['total_seats'] ?? 0) ?>/<?= (int) ($summary['guest_capacity'] ?? 0) ?></div>
    </div>
</div>
<?= $this->endSection() ?>
