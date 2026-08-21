<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/** @var list<array<string,mixed>> $events */
$openAdd = ! empty($openAddForm);
?>
<div class="crud-page-head">
    <div>
        <h1>Acara</h1>
        <p class="subtitle">Jadwal acara yang tampil di undangan publik.</p>
    </div>
    <button type="button" class="btn" id="openEventModal">Tambah acara</button>
</div>

<div class="panel">
    <?php if ($events === []): ?>
        <p class="muted" style="margin:0">Belum ada acara. Klik <strong>Tambah acara</strong> untuk menambahkan.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Judul</th>
                    <th>Tanggal</th>
                    <th>Tempat</th>
                    <th>Peta</th>
                    <th class="col-actions">Aksi</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($events as $event): ?>
                    <?php
                    $payload = [
                        'id'         => (int) ($event['id'] ?? 0),
                        'title'      => (string) ($event['title'] ?? ''),
                        'sort_order' => (string) ($event['sort_order'] ?? '1'),
                        'event_date' => (string) ($event['event_date'] ?? ''),
                        'start_time' => substr((string) ($event['start_time'] ?? ''), 0, 5),
                        'end_time'   => substr((string) ($event['end_time'] ?? ''), 0, 5),
                        'venue'      => (string) ($event['venue'] ?? ''),
                        'address'    => (string) ($event['address'] ?? ''),
                        'map_url'    => (string) ($event['map_url'] ?? ''),
                    ];
                    ?>
                    <tr>
                        <td><?= esc($event['title']) ?></td>
                        <td><?= esc($event['event_date']) ?> <?= esc(substr((string) $event['start_time'], 0, 5)) ?></td>
                        <td><?= esc($event['venue']) ?></td>
                        <td>
                            <?php if (! empty($event['map_url'])): ?>
                                <a href="<?= esc($event['map_url'], 'attr') ?>" target="_blank" rel="noopener">Peta</a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td class="col-actions">
                            <div class="table-actions">
                                <button type="button"
                                        class="icon-action"
                                        title="Edit"
                                        aria-label="Edit acara"
                                        data-edit-event='<?= esc(json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), 'attr') ?>'>
                                    <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                                </button>
                                <form method="post"
                                      action="<?= site_url('admin/events/' . (int) $event['id'] . '/delete') ?>"
                                      onsubmit="return confirm('Hapus acara ini?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="icon-action is-danger" title="Hapus" aria-label="Hapus acara">
                                        <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="admin-modal" id="eventModal" <?= $openAdd ? '' : 'hidden' ?>>
    <div class="admin-modal-backdrop" data-close-event-modal></div>
    <div class="admin-modal-card" role="dialog" aria-modal="true" aria-labelledby="eventFormTitle">
        <div class="admin-modal-head">
            <div>
                <h2 id="eventFormTitle">Tambah acara</h2>
                <p class="muted" style="margin:0.25rem 0 0">Isi detail jadwal untuk undangan.</p>
            </div>
            <button type="button" class="admin-modal-close" data-close-event-modal aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="<?= site_url('admin/events') ?>" class="form-grid two" id="eventForm">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="event_id" value="<?= esc(old('id', '')) ?>">
            <label>Judul<input name="title" id="event_title" value="<?= esc(old('title')) ?>" required></label>
            <label>Urutan<input type="number" name="sort_order" id="event_sort_order" value="<?= esc(old('sort_order', '1')) ?>"></label>
            <label>Tanggal<input type="date" name="event_date" id="event_event_date" value="<?= esc(old('event_date')) ?>" required></label>
            <label>Mulai<input type="time" name="start_time" id="event_start_time" value="<?= esc(old('start_time')) ?>"></label>
            <label>Selesai<input type="time" name="end_time" id="event_end_time" value="<?= esc(old('end_time')) ?>"></label>
            <label>Tempat<input name="venue" id="event_venue" value="<?= esc(old('venue')) ?>" required></label>
            <label style="grid-column:1/-1">Alamat<input name="address" id="event_address" value="<?= esc(old('address')) ?>"></label>
            <label style="grid-column:1/-1">URL peta<input name="map_url" id="event_map_url" value="<?= esc(old('map_url')) ?>"></label>
            <div class="admin-modal-actions" style="grid-column:1/-1">
                <button type="button" class="btn ghost" data-close-event-modal>Batal</button>
                <button type="submit" class="btn" id="eventSubmitBtn">Simpan acara</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
  const modal = document.getElementById('eventModal');
  const openBtn = document.getElementById('openEventModal');
  const formTitle = document.getElementById('eventFormTitle');
  const submitBtn = document.getElementById('eventSubmitBtn');

  const fields = {
    id: document.getElementById('event_id'),
    title: document.getElementById('event_title'),
    sort_order: document.getElementById('event_sort_order'),
    event_date: document.getElementById('event_event_date'),
    start_time: document.getElementById('event_start_time'),
    end_time: document.getElementById('event_end_time'),
    venue: document.getElementById('event_venue'),
    address: document.getElementById('event_address'),
    map_url: document.getElementById('event_map_url'),
  };

  const openModal = () => {
    if (!modal) return;
    modal.hidden = false;
    document.body.classList.add('admin-modal-lock');
  };
  const closeModal = () => {
    if (!modal) return;
    modal.hidden = true;
    document.body.classList.remove('admin-modal-lock');
  };

  const resetCreate = () => {
    if (fields.id) fields.id.value = '';
    Object.entries(fields).forEach(([key, el]) => {
      if (!el || key === 'id') return;
      el.value = key === 'sort_order' ? '1' : '';
    });
    if (formTitle) formTitle.textContent = 'Tambah acara';
    if (submitBtn) submitBtn.textContent = 'Simpan acara';
  };

  const fillEdit = (data) => {
    if (fields.id) fields.id.value = data.id || '';
    if (fields.title) fields.title.value = data.title || '';
    if (fields.sort_order) fields.sort_order.value = data.sort_order || '1';
    if (fields.event_date) fields.event_date.value = data.event_date || '';
    if (fields.start_time) fields.start_time.value = data.start_time || '';
    if (fields.end_time) fields.end_time.value = data.end_time || '';
    if (fields.venue) fields.venue.value = data.venue || '';
    if (fields.address) fields.address.value = data.address || '';
    if (fields.map_url) fields.map_url.value = data.map_url || '';
    if (formTitle) formTitle.textContent = 'Edit acara';
    if (submitBtn) submitBtn.textContent = 'Perbarui acara';
  };

  openBtn?.addEventListener('click', () => {
    resetCreate();
    openModal();
  });
  modal?.querySelectorAll('[data-close-event-modal]').forEach((el) => {
    el.addEventListener('click', () => {
      resetCreate();
      closeModal();
    });
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal && !modal.hidden) {
      resetCreate();
      closeModal();
    }
  });

  document.querySelectorAll('[data-edit-event]').forEach((btn) => {
    btn.addEventListener('click', () => {
      let data = {};
      try { data = JSON.parse(btn.getAttribute('data-edit-event') || '{}'); } catch (_) {}
      fillEdit(data);
      openModal();
    });
  });

  <?php if ($openAdd): ?>
  openModal();
  <?php if (old('id')): ?>
  if (formTitle) formTitle.textContent = 'Edit acara';
  if (submitBtn) submitBtn.textContent = 'Perbarui acara';
  <?php endif; ?>
  <?php endif; ?>
})();
</script>
<?= $this->endSection() ?>
