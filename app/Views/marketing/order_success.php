<?= $this->extend('layouts/marketing') ?>
<?= $this->section('content') ?>

<header class="sticky top-0 z-30 border-b border-white/10 bg-pine-deep/95 backdrop-blur-md">
    <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3 lg:px-8">
        <a href="<?= site_url('/') ?>" class="font-display text-xl font-semibold text-white">Vows</a>
        <a href="<?= site_url('admin/login') ?>" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-pine-deep">Masuk pasangan</a>
    </div>
</header>

<section class="bg-sand">
    <div class="mx-auto max-w-lg px-4 py-16 text-center">
        <div class="rounded-2xl border border-pine/10 bg-white p-8 shadow-sm">
            <?php if ($ok): ?>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-pine">Berhasil</p>
                <h1 class="mt-2 font-display text-3xl font-semibold text-ink">Semuanya siap</h1>
            <?php else: ?>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-red-700">Ada masalah</p>
                <h1 class="mt-2 font-display text-3xl font-semibold text-ink">Masalah pembayaran</h1>
            <?php endif; ?>
            <p class="mt-3 text-mist"><?= esc($message) ?></p>
            <p class="mt-4 text-sm text-mist">Kredensial juga disimpan di <code>writable/emails/</code> saat pengembangan.</p>
            <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-center">
                <a href="<?= site_url('admin/login') ?>" class="rounded-full bg-pine px-5 py-3 text-sm font-semibold text-white">Buka masuk pasangan</a>
                <a href="<?= site_url('templates') ?>" class="rounded-full border border-pine/25 px-5 py-3 text-sm font-semibold text-pine">Lihat template</a>
            </div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
