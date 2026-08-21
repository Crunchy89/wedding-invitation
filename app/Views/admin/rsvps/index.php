<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<h1>RSVP</h1>
<p class="subtitle">Respons yang dicatat melalui transaksi <code>RsvpService</code></p>

<div class="panel">
    <div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Kehadiran</th>
                <th>Tamu</th>
                <th>Pesan</th>
                <th>Waktu</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rsvps as $rsvp): ?>
            <tr>
                <td><?= esc($rsvp->name) ?></td>
                <td><span class="badge <?= esc($rsvp->attendance === 'yes' ? 'confirmed' : ($rsvp->attendance === 'no' ? 'rejected' : 'pending')) ?>"><?= esc($rsvp->attendance) ?></span></td>
                <td><?= (int) $rsvp->guest_count ?></td>
                <td><?= esc($rsvp->message ?? '—') ?></td>
                <td><?= esc((string) $rsvp->created_at) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?= $this->endSection() ?>
