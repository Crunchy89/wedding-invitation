<?= $this->extend('layouts/owner') ?>

<?= $this->section('content') ?>
<?php
/** @var array $couples */
/** @var array $counts */
$status = $couples['status'];
$q      = $couples['q'];
?>
<header class="owner-hero">
    <div>
        <p class="owner-kicker">Pengguna</p>
        <h1>Pasangan di Vows</h1>
        <p class="owner-sub">Lihat berapa pasangan yang memakai layanan, filter aktif/nonaktif, dan cari akun.</p>
    </div>
</header>

<section class="owner-kpis" aria-label="Status pengguna">
    <article class="owner-kpi accent">
        <span>Total pasangan</span>
        <strong><?= (int) $counts['total'] ?></strong>
    </article>
    <article class="owner-kpi">
        <span>Aktif</span>
        <strong><?= (int) $counts['active'] ?></strong>
    </article>
    <article class="owner-kpi">
        <span>Nonaktif</span>
        <strong><?= (int) $counts['inactive'] ?></strong>
    </article>
</section>

<section class="owner-table-panel">
    <div class="owner-panel-head">
        <div>
            <h2>Daftar pengguna</h2>
            <p class="owner-panel-sub"><?= (int) $couples['total'] ?> hasil</p>
        </div>
    </div>

    <form method="get" action="<?= site_url('owner/users') ?>" class="owner-filters" role="search">
        <label class="owner-search">
            <span class="visually-hidden">Cari pengguna</span>
            <input type="search" name="q" value="<?= esc($q) ?>" placeholder="Cari nama, email, atau slug…">
        </label>
        <div class="owner-status-tabs" role="group" aria-label="Filter status">
            <?php foreach (['all' => 'Semua', 'active' => 'Aktif', 'inactive' => 'Nonaktif'] as $key => $label): ?>
                <label class="owner-status-tab<?= $status === $key ? ' is-active' : '' ?>">
                    <input type="radio" name="status" value="<?= esc($key) ?>" <?= $status === $key ? 'checked' : '' ?> onchange="this.form.submit()">
                    <?= esc($label) ?>
                    <?php if ($key === 'active'): ?>
                        <em><?= (int) $counts['active'] ?></em>
                    <?php elseif ($key === 'inactive'): ?>
                        <em><?= (int) $counts['inactive'] ?></em>
                    <?php else: ?>
                        <em><?= (int) $counts['total'] ?></em>
                    <?php endif; ?>
                </label>
            <?php endforeach; ?>
        </div>
        <button type="submit">Cari</button>
    </form>

    <div class="owner-table-wrap">
        <table>
            <thead>
            <tr>
                <th>Pasangan</th>
                <th>Email</th>
                <th>Paket</th>
                <th>Status</th>
                <th>Gabung</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($couples['rows'] === []): ?>
                <tr><td colspan="5">Tidak ada pengguna yang cocok.</td></tr>
            <?php else: ?>
                <?php foreach ($couples['rows'] as $row): ?>
                    <?php
                    $pair = trim(($row['groom_name'] ?? '') . ' & ' . ($row['bride_name'] ?? ''), ' &');
                    if ($pair === '') {
                        $pair = (string) ($row['name'] ?? '—');
                    }
                    $active = (int) ($row['is_active'] ?? 0) === 1;
                    ?>
                    <tr>
                        <td>
                            <strong><?= esc($pair) ?></strong>
                            <?php if (! empty($row['slug'])): ?>
                                <span class="owner-muted">/i/<?= esc($row['slug']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= esc($row['email'] ?? '—') ?></td>
                        <td><?= esc($row['plan_name'] ?? '—') ?></td>
                        <td>
                            <span class="owner-badge <?= $active ? 'is-on' : 'is-off' ?>">
                                <?= $active ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td><?= esc(! empty($row['created_at']) ? date('d M Y', strtotime($row['created_at'])) : '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($couples['total'] > $couples['per_page']): ?>
        <nav class="owner-pager" aria-label="Halaman pengguna">
            <?= $couples['pager']->links('couples', 'default_full') ?>
        </nav>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>
