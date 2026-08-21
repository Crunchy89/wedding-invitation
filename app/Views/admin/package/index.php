<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $w = $wedding; ?>
<h1>Paket & pembayaran</h1>
<p class="subtitle">Pilih paket, bayar dengan Stripe, lalu terbitkan undanganmu</p>

<div class="panel">
    <h2>Status saat ini</h2>
    <p>
        Paket:
        <strong><?= $plan ? esc($plan['name']) . ' (Rp ' . esc($plan['price_label']) . ')' : 'Belum dipilih' ?></strong>
    </p>
    <p>
        Pembayaran:
        <span class="badge <?= $w->payment_status === 'paid' ? 'confirmed' : 'pending' ?>">
            <?= esc($w->payment_status) ?>
        </span>
    </p>
    <p>
        Diterbitkan:
        <strong><?= esc($w->publicStatusLabel()) ?></strong>
        <?php if ((int) $w->is_published === 1 && ! $w->isExpired()): ?>
            — live di <code>/i/<?= esc($w->slug) ?></code>
        <?php endif; ?>
    </p>
</div>

<?php if ($w->payment_status !== 'paid'): ?>
<div class="panel">
    <h2>1. Pilih paket</h2>
    <form method="post" action="<?= site_url('admin/package/select') ?>" class="form-grid">
        <?= csrf_field() ?>
        <label>Paket
            <select name="pricing_plan_id" required>
                <?php foreach ($plans as $row): ?>
                    <option value="<?= (int) $row['id'] ?>"
                        <?= (int) ($w->pricing_plan_id ?? 0) === (int) $row['id'] ? 'selected' : '' ?>>
                        <?= esc($row['name']) ?> — Rp <?= esc($row['price_label']) ?>
                        <?= (int) $row['is_featured'] ? '(Paling dipilih)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit">Simpan paket</button>
    </form>
</div>

<?php if (! empty($w->pricing_plan_id)): ?>
<div class="panel">
    <h2>2. Bayar paket</h2>
    <p class="muted">
        <?= ! empty($stripeLive) ? 'Kamu akan dialihkan ke Stripe Checkout.' : 'Kunci Stripe belum diatur — pembayaran demo lokal akan digunakan. Tambahkan stripe.secretKey di .env untuk Checkout live.' ?>
    </p>
    <form method="post" action="<?= site_url('admin/package/pay') ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn ok">
            <?= ! empty($stripeLive) ? 'Bayar dengan Stripe' : 'Bayar sekarang (demo Stripe)' ?> — Rp <?= esc($plan['price_label'] ?? '0') ?>
        </button>
    </form>
</div>
<?php endif; ?>
<?php else: ?>
<div class="panel">
    <h2>Pembayaran selesai</h2>
    <p class="muted">Paketmu sudah dibayar. Buka dasbor untuk menerbitkan saat siap.</p>
    <a class="btn" href="<?= site_url('admin') ?>">Buka dasbor</a>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
