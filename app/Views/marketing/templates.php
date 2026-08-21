<?= $this->extend('layouts/marketing') ?>
<?= $this->section('content') ?>

<header class="sticky top-0 z-30 border-b border-white/10 bg-pine-deep/95 backdrop-blur-md">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3 sm:px-5 sm:py-4 lg:px-8">
        <a href="<?= site_url('/') ?>" class="font-display text-xl font-semibold tracking-tight text-white sm:text-2xl">Vows</a>
        <nav class="flex flex-wrap items-center justify-end gap-2 text-sm font-medium text-white/85 sm:gap-x-4">
            <a href="<?= site_url('templates') ?>" class="hover:text-white">Template</a>
            <a href="<?= site_url('/#pricing') ?>" class="hidden hover:text-white md:inline">Harga</a>
            <a href="<?= site_url('admin/login') ?>"
               class="rounded-full bg-white px-3 py-1.5 font-semibold text-pine-deep transition hover:-translate-y-0.5 sm:px-4 sm:py-2">
                Masuk
            </a>
        </nav>
    </div>
</header>

<section class="relative overflow-hidden bg-sand">
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,rgba(196,95,42,0.12),transparent_55%)]"></div>
    <div class="relative mx-auto max-w-6xl px-4 py-12 sm:px-5 sm:py-16 lg:px-8">
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-pine">Pesan undangan</p>
        <h1 class="mt-2 font-display text-4xl font-semibold tracking-tight text-ink sm:text-5xl">Pilih template</h1>
        <p class="mt-3 max-w-2xl text-mist">Pilih desain, bayar dengan Stripe, lalu kami kirim email login admin pasangan Anda.</p>

        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($templates as $t): ?>
                <article class="overflow-hidden rounded-2xl border border-pine/10 bg-white shadow-sm">
                    <div class="aspect-[4/3] overflow-hidden">
                        <img src="<?= esc($t['image']) ?>" alt="<?= esc($t['name']) ?>" class="h-full w-full object-cover">
                    </div>
                    <div class="p-5">
                        <h2 class="font-display text-xl font-semibold text-ink"><?= esc($t['name']) ?></h2>
                        <p class="mt-1 text-sm text-mist"><?= esc($t['style']) ?></p>
                        <p class="mt-3 text-sm text-ink/80"><?= esc($t['description']) ?></p>
                        <p class="mt-4 font-semibold text-pine"><?= esc($t['price_label']) ?></p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <a href="<?= site_url('templates/' . $t['slug'] . '/order') ?>"
                               class="inline-flex rounded-full bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-pine-deep">
                                Pesan
                            </a>
                            <a href="<?= esc($t['preview']) ?>" target="_blank" rel="noopener"
                               class="inline-flex rounded-full border border-pine/25 px-4 py-2 text-sm font-semibold text-pine hover:bg-leaf/40">
                                Pratinjau
                            </a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
