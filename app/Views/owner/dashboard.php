<?= $this->extend('layouts/owner') ?>

<?= $this->section('content') ?>
<?php
/** @var array $stats */
$fmt = $formatIdr;
$chart = $stats['chart'];
?>
<header class="owner-hero">
    <div>
        <p class="owner-kicker"><?= esc($stats['month_label']) ?></p>
        <h1>Ringkasan platform</h1>
        <p class="owner-sub">Pendapatan dari pembayaran paket dan berapa pasangan yang memakai Vows bulan ini.</p>
    </div>
</header>

<section class="owner-kpis" aria-label="Bulan ini">
    <article class="owner-kpi accent">
        <span>Profit bulan ini</span>
        <strong><?= esc($fmt($stats['profit_this_month'])) ?></strong>
    </article>
    <article class="owner-kpi">
        <span>Pasangan baru</span>
        <strong><?= (int) $stats['couples_this_month'] ?></strong>
    </article>
    <article class="owner-kpi">
        <span>Paket berbayar</span>
        <strong><?= (int) $stats['paying_this_month'] ?></strong>
    </article>
    <article class="owner-kpi">
        <span>Undangan diterbitkan</span>
        <strong><?= (int) $stats['published_this_month'] ?></strong>
    </article>
</section>

<section class="owner-totals" aria-label="Sepanjang waktu">
    <p>Sepanjang waktu ·
        <a href="<?= site_url('owner/users') ?>"><b><?= (int) $stats['totals']['couples'] ?></b> pengguna</a>
        (<b><?= (int) $stats['totals']['active'] ?></b> aktif ·
        <b><?= (int) $stats['totals']['inactive'] ?></b> nonaktif) ·
        <a href="<?= site_url('owner/orders') ?>"><b><?= (int) $stats['totals']['orders'] ?></b> pesanan</a> ·
        <b><?= (int) $stats['totals']['paid'] ?></b> berbayar ·
        <b><?= (int) $stats['totals']['published'] ?></b> live ·
        <b><?= esc($fmt($stats['totals']['revenue'])) ?></b> pendapatan</p>
</section>

<section class="owner-charts">
    <div class="owner-chart-panel">
        <h2>Profit (6 bulan)</h2>
        <div class="owner-chart-wrap">
            <canvas id="profitChart" aria-label="Grafik profit bulanan"></canvas>
        </div>
    </div>
    <div class="owner-chart-panel">
        <h2>Penggunaan layanan (6 bulan)</h2>
        <div class="owner-chart-wrap">
            <canvas id="usageChart" aria-label="Grafik penggunaan bulanan"></canvas>
        </div>
    </div>
</section>

<section class="owner-table-panel">
    <div class="owner-panel-head">
        <div>
            <h2>Aktivitas terbaru</h2>
            <p class="owner-panel-sub">Aksi yang bisa dilacak di seluruh platform</p>
        </div>
        <a class="owner-link-btn" href="<?= site_url('owner/activity') ?>">Lihat semua</a>
    </div>
    <div class="owner-table-wrap">
        <table>
            <thead>
            <tr>
                <th>Waktu</th>
                <th>Aksi</th>
                <th>Pasangan</th>
                <th>Detail</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($recentLogs)): ?>
                <tr><td colspan="4">Belum ada aktivitas tercatat.</td></tr>
            <?php else: ?>
                <?php foreach ($recentLogs as $row): ?>
                    <tr>
                        <td class="owner-mono"><?= esc($row['when_label'] ?? '—') ?></td>
                        <td>
                            <span class="owner-badge is-wait"><?= esc($row['action_label'] ?? '') ?></span>
                            <span class="owner-muted"><?= esc($row['entity_label'] ?? '') ?></span>
                        </td>
                        <td><?= esc($row['couple_label'] ?? '—') ?></td>
                        <td><?= esc($row['details'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(() => {
  if (typeof Chart === 'undefined') return;

  const labels = <?= json_encode($chart['labels'], JSON_UNESCAPED_UNICODE) ?>;
  const revenue = <?= json_encode($chart['revenue']) ?>;
  const signups = <?= json_encode($chart['signups']) ?>;
  const paid = <?= json_encode($chart['paid']) ?>;

  const ink = '#1a120e';
  const muted = '#8a7466';
  const grid = 'rgba(43,23,16,0.08)';

  new Chart(document.getElementById('profitChart'), {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        label: 'Pendapatan (Rp)',
        data: revenue,
        backgroundColor: '#c45f2a',
        borderRadius: 8,
        maxBarThickness: 42,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: (ctx) => 'Rp ' + Number(ctx.raw).toLocaleString('id-ID'),
          },
        },
      },
      scales: {
        x: { ticks: { color: muted }, grid: { display: false } },
        y: {
          ticks: {
            color: muted,
            callback: (v) => (v >= 1000 ? (v / 1000) + 'k' : v),
          },
          grid: { color: grid },
        },
      },
    },
  });

  new Chart(document.getElementById('usageChart'), {
    type: 'line',
    data: {
      labels,
      datasets: [
        {
          label: 'Pasangan baru',
          data: signups,
          borderColor: '#c45f2a',
          backgroundColor: 'rgba(196,95,42,0.12)',
          fill: true,
          tension: 0.35,
          pointRadius: 4,
          pointBackgroundColor: '#c45f2a',
        },
        {
          label: 'Paket berbayar',
          data: paid,
          borderColor: '#e8b86d',
          backgroundColor: 'transparent',
          tension: 0.35,
          pointRadius: 4,
          pointBackgroundColor: '#e8b86d',
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'bottom',
          labels: { color: ink, boxWidth: 12, usePointStyle: true },
        },
      },
      scales: {
        x: { ticks: { color: muted }, grid: { display: false } },
        y: {
          beginAtZero: true,
          ticks: { color: muted, stepSize: 1 },
          grid: { color: grid },
        },
      },
    },
  });
})();
</script>
<?= $this->endSection() ?>
