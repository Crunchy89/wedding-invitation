<?= $this->extend('layouts/owner') ?>

<?= $this->section('content') ?>
<?php
/** @var array $orders */
/** @var array $counts */
$fmt    = $formatIdr;
$status = $orders['status'];
$q      = $orders['q'];
$statusLabels = [
    'pending'   => 'Pending',
    'paid'      => 'Dibayar',
    'failed'    => 'Gagal',
    'fulfilled' => 'Selesai',
];
?>
<header class="owner-hero">
    <div>
        <p class="owner-kicker">Pesanan</p>
        <h1>Order template</h1>
        <p class="owner-sub">Pantau pesanan undangan, filter status, dan cari kode atau nama pasangan.</p>
    </div>
</header>

<section class="owner-kpis" aria-label="Status pesanan">
    <article class="owner-kpi accent">
        <span>Total pesanan</span>
        <strong><?= (int) $counts['total'] ?></strong>
    </article>
    <article class="owner-kpi">
        <span>Pending</span>
        <strong><?= (int) $counts['pending'] ?></strong>
    </article>
    <article class="owner-kpi">
        <span>Dibayar / selesai</span>
        <strong><?= (int) $counts['paid'] + (int) $counts['fulfilled'] ?></strong>
    </article>
    <article class="owner-kpi">
        <span>Gagal</span>
        <strong><?= (int) $counts['failed'] ?></strong>
    </article>
</section>

<section class="owner-table-panel">
    <div class="owner-panel-head">
        <div>
            <h2>Daftar pesanan</h2>
            <p class="owner-panel-sub"><?= (int) $orders['total'] ?> hasil</p>
        </div>
    </div>

    <form method="get" action="<?= site_url('owner/orders') ?>" class="owner-filters" role="search">
        <label class="owner-search">
            <span class="visually-hidden">Cari pesanan</span>
            <input type="search" name="q" value="<?= esc($q) ?>" placeholder="Cari kode, email, atau nama…">
        </label>
        <div class="owner-status-tabs" role="group" aria-label="Filter status">
            <?php
            $tabs = [
                'all'       => ['Semua', $counts['total']],
                'pending'   => ['Pending', $counts['pending']],
                'paid'      => ['Dibayar', $counts['paid']],
                'fulfilled' => ['Selesai', $counts['fulfilled']],
                'failed'    => ['Gagal', $counts['failed']],
            ];
            foreach ($tabs as $key => [$label, $count]):
            ?>
                <label class="owner-status-tab<?= $status === $key ? ' is-active' : '' ?>">
                    <input type="radio" name="status" value="<?= esc($key) ?>" <?= $status === $key ? 'checked' : '' ?> onchange="this.form.submit()">
                    <?= esc($label) ?>
                    <em><?= (int) $count ?></em>
                </label>
            <?php endforeach; ?>
        </div>
        <button type="submit">Cari</button>
    </form>

    <div class="owner-table-wrap">
        <table>
            <thead>
            <tr>
                <th>Kode</th>
                <th>Pasangan</th>
                <th>Template</th>
                <th>Jumlah</th>
                <th>Status</th>
                <th>Tanggal</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($orders['rows'] === []): ?>
                <tr><td colspan="6">Tidak ada pesanan yang cocok.</td></tr>
            <?php else: ?>
                <?php foreach ($orders['rows'] as $row): ?>
                    <?php
                    $pair = trim(($row['groom_name'] ?? '') . ' & ' . ($row['bride_name'] ?? ''), ' &');
                    $st   = (string) ($row['status'] ?? 'pending');
                    $badgeClass = match ($st) {
                        'fulfilled', 'paid' => 'is-on',
                        'failed'            => 'is-off',
                        default             => 'is-wait',
                    };
                    ?>
                    <tr>
                        <td><strong><?= esc($row['order_code'] ?? '—') ?></strong></td>
                        <td>
                            <strong><?= esc($pair !== '' ? $pair : ($row['name'] ?? '—')) ?></strong>
                            <span class="owner-muted"><?= esc($row['email'] ?? '') ?></span>
                        </td>
                        <td><?= esc($row['template_name'] ?? '—') ?></td>
                        <td><?= esc($fmt((int) ($row['amount_total'] ?? 0))) ?></td>
                        <td>
                            <span class="owner-badge <?= $badgeClass ?>">
                                <?= esc($statusLabels[$st] ?? ucfirst($st)) ?>
                            </span>
                        </td>
                        <td><?= esc(! empty($row['created_at']) ? date('d M Y', strtotime($row['created_at'])) : '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($orders['total'] > $orders['per_page']): ?>
        <nav class="owner-pager" aria-label="Halaman pesanan">
            <?= $orders['pager']->links('orders', 'default_full') ?>
        </nav>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
