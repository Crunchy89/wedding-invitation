<?= $this->extend('layouts/marketing') ?>
<?= $this->section('content') ?>

<header class="sticky top-0 z-30 border-b border-white/10 bg-pine-deep/95 backdrop-blur-md">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3 sm:px-5 lg:px-8">
        <a href="<?= site_url('/') ?>" class="font-display text-xl font-semibold text-white">Vows</a>
        <a href="<?= site_url('templates') ?>" class="text-sm font-medium text-white/85 hover:text-white">Semua template</a>
    </div>
</header>

<section class="bg-sand">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:px-5 lg:grid-cols-[1.05fr_0.95fr] lg:px-8 lg:py-14">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-pine">Checkout</p>
            <h1 class="mt-2 font-display text-3xl font-semibold text-ink sm:text-4xl">Pesan <?= esc($template['name']) ?></h1>
            <p class="mt-2 text-mist"><?= esc($template['description'] ?: $template['style']) ?></p>
            <div class="mt-6 overflow-hidden rounded-2xl border border-pine/10 bg-white">
                <img src="<?= esc($template['image']) ?>" alt="" class="aspect-[16/10] w-full object-cover">
                <div class="flex items-center justify-between px-4 py-3">
                    <span class="text-sm text-mist">Desain</span>
                    <strong class="text-pine"><?= esc($template['price_label']) ?></strong>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-pine/10 bg-white p-5 shadow-sm sm:p-6">
            <form method="post" action="<?= site_url('templates/checkout') ?>" class="grid gap-4" id="orderForm">
                <?= csrf_field() ?>
                <input type="hidden" name="invite_template_id" value="<?= (int) $template['id'] ?>">

                <label class="grid gap-1 text-sm font-medium text-ink">Nama Anda
                    <input class="rounded-xl border border-pine/20 px-3 py-2.5" type="text" name="name" value="<?= esc(old('name')) ?>" required>
                </label>
                <label class="grid gap-1 text-sm font-medium text-ink">Email (untuk masuk)
                    <input class="rounded-xl border border-pine/20 px-3 py-2.5" type="email" name="email" value="<?= esc(old('email')) ?>" required>
                </label>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="grid gap-1 text-sm font-medium text-ink">Mempelai pria
                        <input class="rounded-xl border border-pine/20 px-3 py-2.5" type="text" name="groom_name" value="<?= esc(old('groom_name')) ?>" required>
                    </label>
                    <label class="grid gap-1 text-sm font-medium text-ink">Mempelai wanita
                        <input class="rounded-xl border border-pine/20 px-3 py-2.5" type="text" name="bride_name" value="<?= esc(old('bride_name')) ?>" required>
                    </label>
                </div>
                <label class="grid gap-1 text-sm font-medium text-ink">Tanggal pernikahan
                    <input class="rounded-xl border border-pine/20 px-3 py-2.5" type="date" name="wedding_date" value="<?= esc(old('wedding_date')) ?>" min="<?= date('Y-m-d') ?>" required>
                </label>

                <?php if ($addons !== []): ?>
                    <fieldset class="mt-1">
                        <legend class="text-sm font-semibold text-ink">Add-on</legend>
                        <div class="mt-2 grid gap-2">
                            <?php foreach ($addons as $addon): ?>
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-pine/15 px-3 py-2.5 hover:bg-sand/60">
                                    <input type="checkbox" name="addons[]" value="<?= (int) $addon['id'] ?>"
                                           data-amount="<?= (int) $addon['price_amount'] ?>"
                                           class="addon-check mt-1"
                                           <?= in_array((string) $addon['id'], (array) old('addons'), true) ? 'checked' : '' ?>>
                                    <span class="flex-1">
                                        <span class="block font-medium text-ink"><?= esc($addon['name']) ?></span>
                                        <span class="block text-xs text-mist"><?= esc($addon['description']) ?></span>
                                    </span>
                                    <span class="text-sm font-semibold text-pine"><?= esc($addon['price_label']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endif; ?>

                <div class="mt-2 flex items-center justify-between rounded-xl bg-leaf/50 px-4 py-3">
                    <span class="text-sm font-medium text-ink">Total</span>
                    <strong id="orderTotal" class="text-lg text-pine"
                            data-base="<?= (int) $template['price_amount'] ?>">
                        <?= esc($template['price_label']) ?>
                    </strong>
                </div>

                <button type="submit"
                        class="mt-1 rounded-full bg-pine px-5 py-3 text-sm font-semibold text-white hover:bg-pine-deep">
                    Bayar dengan Stripe
                </button>
                <p class="text-center text-xs text-mist">Setelah pembayaran, kami kirim email tautan login admin, nama pengguna, dan kata sandi. Akun tetap aktif hingga tanggal pernikahan.</p>
            </form>
        </div>
    </div>
</section>

<script>
(() => {
  const totalEl = document.getElementById('orderTotal');
  if (!totalEl) return;
  const base = Number(totalEl.dataset.base || 0);
  const checks = document.querySelectorAll('.addon-check');
  const fmt = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');
  const refresh = () => {
    let sum = base;
    checks.forEach((c) => { if (c.checked) sum += Number(c.dataset.amount || 0); });
    totalEl.textContent = fmt(sum);
  };
  checks.forEach((c) => c.addEventListener('change', refresh));
  refresh();
})();
</script>

<?= $this->endSection() ?>
