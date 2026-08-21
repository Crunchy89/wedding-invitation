<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
/** @var list<array<string,mixed>> $banks */
$openAdd = ! empty($openAddForm);
?>
<div class="crud-page-head">
    <div>
        <h1>Rekening bank</h1>
        <p class="subtitle">Rekening untuk bagian hadiah / transfer di undangan.</p>
    </div>
    <button type="button" class="btn" id="openBankModal">Tambah rekening</button>
</div>

<div class="panel">
    <?php if ($banks === []): ?>
        <p class="muted" style="margin:0">Belum ada rekening. Klik <strong>Tambah rekening</strong> untuk menambahkan.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Bank</th>
                    <th>Atas nama</th>
                    <th>Nomor rekening</th>
                    <th class="col-actions">Aksi</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($banks as $bank): ?>
                    <?php
                    $payload = [
                        'id'             => (int) ($bank['id'] ?? 0),
                        'bank_name'      => (string) ($bank['bank_name'] ?? ''),
                        'account_name'   => (string) ($bank['account_name'] ?? ''),
                        'account_number' => (string) ($bank['account_number'] ?? ''),
                    ];
                    ?>
                    <tr>
                        <td><?= esc($bank['bank_name']) ?></td>
                        <td><?= esc($bank['account_name']) ?></td>
                        <td><?= esc($bank['account_number']) ?></td>
                        <td class="col-actions">
                            <div class="table-actions">
                                <button type="button"
                                        class="icon-action"
                                        title="Edit"
                                        aria-label="Edit rekening"
                                        data-edit-bank='<?= esc(json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), 'attr') ?>'>
                                    <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                                </button>
                                <form method="post"
                                      action="<?= site_url('admin/banks/' . (int) $bank['id'] . '/delete') ?>"
                                      onsubmit="return confirm('Hapus rekening ini?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="icon-action is-danger" title="Hapus" aria-label="Hapus rekening">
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

<div class="admin-modal" id="bankModal" <?= $openAdd ? '' : 'hidden' ?>>
    <div class="admin-modal-backdrop" data-close-bank-modal></div>
    <div class="admin-modal-card" role="dialog" aria-modal="true" aria-labelledby="bankFormTitle">
        <div class="admin-modal-head">
            <div>
                <h2 id="bankFormTitle">Tambah rekening</h2>
                <p class="muted" style="margin:0.25rem 0 0">Detail rekening untuk transfer undangan.</p>
            </div>
            <button type="button" class="admin-modal-close" data-close-bank-modal aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="<?= site_url('admin/banks') ?>" class="form-grid two" id="bankForm">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="bank_id" value="<?= esc(old('id', '')) ?>">
            <label>Nama bank<input name="bank_name" id="bank_bank_name" value="<?= esc(old('bank_name')) ?>" required></label>
            <label>Nama rekening<input name="account_name" id="bank_account_name" value="<?= esc(old('account_name')) ?>" required></label>
            <label style="grid-column:1/-1">Nomor rekening<input name="account_number" id="bank_account_number" value="<?= esc(old('account_number')) ?>" required></label>
            <div class="admin-modal-actions" style="grid-column:1/-1">
                <button type="button" class="btn ghost" data-close-bank-modal>Batal</button>
                <button type="submit" class="btn" id="bankSubmitBtn">Simpan bank</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(() => {
  const modal = document.getElementById('bankModal');
  const openBtn = document.getElementById('openBankModal');
  const formTitle = document.getElementById('bankFormTitle');
  const submitBtn = document.getElementById('bankSubmitBtn');

  const fields = {
    id: document.getElementById('bank_id'),
    bank_name: document.getElementById('bank_bank_name'),
    account_name: document.getElementById('bank_account_name'),
    account_number: document.getElementById('bank_account_number'),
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
    Object.values(fields).forEach((el) => { if (el) el.value = ''; });
    if (formTitle) formTitle.textContent = 'Tambah rekening';
    if (submitBtn) submitBtn.textContent = 'Simpan bank';
  };

  const fillEdit = (data) => {
    if (fields.id) fields.id.value = data.id || '';
    if (fields.bank_name) fields.bank_name.value = data.bank_name || '';
    if (fields.account_name) fields.account_name.value = data.account_name || '';
    if (fields.account_number) fields.account_number.value = data.account_number || '';
    if (formTitle) formTitle.textContent = 'Edit rekening';
    if (submitBtn) submitBtn.textContent = 'Perbarui rekening';
  };

  openBtn?.addEventListener('click', () => {
    resetCreate();
    openModal();
  });
  modal?.querySelectorAll('[data-close-bank-modal]').forEach((el) => {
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

  document.querySelectorAll('[data-edit-bank]').forEach((btn) => {
    btn.addEventListener('click', () => {
      let data = {};
      try { data = JSON.parse(btn.getAttribute('data-edit-bank') || '{}'); } catch (_) {}
      fillEdit(data);
      openModal();
    });
  });

  <?php if ($openAdd): ?>
  openModal();
  <?php if (old('id')): ?>
  if (formTitle) formTitle.textContent = 'Edit rekening';
  if (submitBtn) submitBtn.textContent = 'Perbarui rekening';
  <?php endif; ?>
  <?php endif; ?>
})();
</script>
<?= $this->endSection() ?>
