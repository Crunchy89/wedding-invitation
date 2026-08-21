<?= $this->extend('layouts/owner') ?>

<?= $this->section('content') ?>
<?php
/** @var array $activity */
/** @var list<array{entity:string,total:int}> $entityCounts */
$entity = $activity['entity'];
$q      = $activity['q'];
?>
<header class="owner-hero">
    <div>
        <p class="owner-kicker">Audit</p>
        <h1>Log aktivitas</h1>
        <p class="owner-sub">Semua aksi penting di platform — pesanan, pembayaran, publikasi, RSVP, dan login.</p>
    </div>
</header>

<section class="owner-table-panel">
    <div class="owner-panel-head">
        <div>
            <h2>Riwayat</h2>
            <p class="owner-panel-sub"><?= (int) $activity['total'] ?> entri</p>
        </div>
    </div>

    <form method="get" action="<?= site_url('owner/activity') ?>" class="owner-filters" role="search">
        <label class="owner-search">
            <span class="visually-hidden">Cari aktivitas</span>
            <input type="search" name="q" value="<?= esc($q) ?>" placeholder="Cari detail, aksi, atau nama pasangan…">
        </label>
        <div class="owner-status-tabs" role="group" aria-label="Filter entitas">
            <label class="owner-status-tab<?= $entity === 'all' ? ' is-active' : '' ?>">
                <input type="radio" name="entity" value="all" <?= $entity === 'all' ? 'checked' : '' ?> onchange="this.form.submit()">
                Semua
                <em><?= (int) $trackedTotal ?></em>
            </label>
            <?php foreach ($entityCounts as $row): ?>
                <?php $key = $row['entity']; ?>
                <label class="owner-status-tab<?= $entity === $key ? ' is-active' : '' ?>">
                    <input type="radio" name="entity" value="<?= esc($key) ?>" <?= $entity === $key ? 'checked' : '' ?> onchange="this.form.submit()">
                    <?= esc($entityLabels[$key] ?? $key) ?>
                    <em><?= (int) $row['total'] ?></em>
                </label>
            <?php endforeach; ?>
        </div>
        <button type="submit">Cari</button>
    </form>

    <div class="owner-table-wrap">
        <table>
            <thead>
            <tr>
                <th>Waktu</th>
                <th>Jenis</th>
                <th>Aksi</th>
                <th>Pasangan</th>
                <th>Detail</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($activity['rows'] === []): ?>
                <tr><td colspan="5">Belum ada aktivitas yang cocok.</td></tr>
            <?php else: ?>
                <?php foreach ($activity['rows'] as $row): ?>
                    <?php
                    $badgeClass = match ((string) ($row['action'] ?? '')) {
                        'paid', 'fulfilled', 'published', 'confirmed', 'registered' => 'is-on',
                        'checkout_failed', 'rejected', 'unpublished' => 'is-off',
                        default => 'is-wait',
                    };
                    ?>
                    <tr>
                        <td class="owner-mono"><?= esc($row['when_label'] ?? '—') ?></td>
                        <td><?= esc($row['entity_label'] ?? '') ?></td>
                        <td>
                            <span class="owner-badge <?= $badgeClass ?>">
                                <?= esc($row['action_label'] ?? '') ?>
                            </span>
                        </td>
                        <td>
                            <?php if (! empty($row['couple_label'])): ?>
                                <strong><?= esc($row['couple_label']) ?></strong>
                                <?php if (! empty($row['slug'])): ?>
                                    <span class="owner-muted">/i/<?= esc($row['slug']) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="owner-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td><?= esc($row['details'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($activity['total'] > $activity['per_page']): ?>
        <nav class="owner-pager" aria-label="Halaman aktivitas">
            <?= $activity['pager']->links('activity', 'default_full') ?>
        </nav>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
