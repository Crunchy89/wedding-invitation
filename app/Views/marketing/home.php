<?= $this->extend('layouts/marketing') ?>
<?= $this->section('content') ?>

<header class="sticky top-0 z-30 border-b border-white/10 bg-[#1a100c]/95 backdrop-blur-md">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3 sm:px-5 sm:py-4 lg:px-8">
        <a href="<?= site_url('/') ?>" class="font-display text-xl font-semibold italic tracking-tight text-leaf sm:text-2xl">Vows</a>
        <nav class="flex flex-wrap items-center justify-end gap-2 text-sm font-medium text-white/85 sm:gap-x-4">
            <a href="#fitur" class="hidden hover:text-leaf md:inline">Fitur</a>
            <a href="#ulasan" class="hidden hover:text-leaf lg:inline">Ulasan</a>
            <a href="<?= site_url('templates') ?>" class="hidden hover:text-leaf md:inline">Template</a>
            <a href="#pricing" class="hidden hover:text-leaf md:inline">Harga</a>
            <a href="<?= site_url('templates') ?>"
               class="rounded-full border border-champagne/35 px-3 py-1.5 font-semibold text-leaf transition hover:bg-white/10 sm:px-4 sm:py-2">
                Pesan undangan
            </a>
            <a href="<?= site_url('admin/login') ?>"
               class="rounded-full bg-pine-soft px-3 py-1.5 font-semibold text-white transition hover:-translate-y-0.5 hover:bg-pine sm:px-4 sm:py-2">
                Masuk
            </a>
        </nav>
    </div>
</header>

<!-- Hero: text left, image right (stacked on mobile) -->
<section class="relative isolate min-h-[88svh] overflow-hidden lg:min-h-[90vh]">
    <div class="absolute inset-0 -z-20 overflow-hidden">
        <img
            src="<?= demo_image('1520854221256') ?>"
            alt=""
            class="hero-bg-img h-full w-full object-cover object-[center_40%]"
        >
    </div>
    <div class="absolute inset-0 -z-10 bg-[#1a100c]/72"></div>
    <div class="absolute inset-0 -z-10 bg-gradient-to-br from-[#1a100c]/85 via-[#3d1f12]/55 to-[#1a120e]/80"></div>
    <div class="candle-glow absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_30%_20%,rgba(224,122,61,0.28),transparent_55%)]"></div>
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_bottom,rgba(139,58,24,0.35),transparent_55%)]"></div>

    <div class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-12 sm:gap-10 sm:px-5 sm:py-16 lg:grid-cols-2 lg:gap-12 lg:px-8 lg:py-20">
        <div class="text-white">
            <p class="hero-anim mb-3 font-display text-5xl font-semibold italic tracking-tight text-center md:text-left text-leaf sm:mb-4 sm:text-6xl" style="--hero-delay:80ms">Vows</p>
            <p class="hero-anim mb-3 text-[11px] text-center md:text-left font-semibold uppercase tracking-[0.22em] text-champagne sm:mb-4 sm:text-xs" style="--hero-delay:180ms">Undangan pernikahan online</p>
            <h1 class="hero-anim font-display text-[2.15rem] font-semibold leading-[1.08] tracking-tight text-center md:text-left text-white/95 sm:text-4xl lg:text-5xl" style="--hero-delay:280ms">
                Undangan yang indah. Mudah untuk tamu Anda.
            </h1>
            <p class="hero-anim mt-4 max-w-xl text-center md:text-left text-[0.98rem] leading-relaxed text-white/75 sm:mt-5 sm:text-lg" style="--hero-delay:400ms">
                Pilih desain, bagikan satu tautan, dan kumpulkan RSVP — lalu kelola semuanya dari dasbor pasangan Anda.
            </p>
            <div class="hero-anim mt-7 flex w-full max-w-md flex-col gap-3 sm:mt-8 sm:max-w-none sm:flex-row sm:flex-wrap" style="--hero-delay:520ms">
                <a href="<?= site_url('i/tpl-garden-romance') ?>"
                   target="_blank"
                   rel="noopener"
                   class="mkt-btn inline-flex items-center justify-center rounded-full bg-pine-soft px-5 py-3 text-sm font-semibold text-white hover:bg-pine">
                    Lihat demo langsung
                </a>
                <a href="<?= site_url('admin/login') ?>"
                   class="mkt-btn inline-flex items-center justify-center rounded-full border border-champagne/40 px-5 py-3 text-sm font-semibold text-leaf hover:border-leaf hover:bg-white/5">
                    Masuk
                </a>
            </div>
        </div>

        <div class="hero-anim-right mx-auto w-full max-w-md lg:max-w-none" style="--hero-delay:360ms">
            <div class="relative">
                <div class="candle-glow pointer-events-none absolute -inset-4 rounded-full bg-[radial-gradient(circle,rgba(224,122,61,0.22),transparent_65%)] blur-2xl"></div>
                <img
                    src="<?= base_url('image/hero.png') ?>"
                    alt="Pratinjau undangan Vows"
                    class="relative mx-auto h-auto w-full max-h-[70vh] object-contain drop-shadow-2xl lg:max-h-[78vh]"
                >
            </div>
        </div>
    </div>
</section>

<!-- Service features -->
<section id="fitur" class="relative overflow-hidden bg-sand py-14 sm:py-20 lg:py-24">
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_10%_0%,rgba(224,122,61,0.1),transparent_40%),radial-gradient(circle_at_90%_80%,rgba(240,194,122,0.14),transparent_45%)]"></div>
    <div class="relative mx-auto max-w-6xl px-5 lg:px-8">
        <div class="reveal mx-auto mb-12 max-w-2xl text-center">
            <h2 class="font-display text-3xl font-semibold tracking-tight text-ink sm:text-4xl">Semua yang dibutuhkan undangan Anda</h2>
            <p class="mt-3 text-mist">Dari desain hingga RSVP — satu tautan untuk tamu, satu dasbor untuk pasangan.</p>
        </div>

        <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3 lg:gap-10">
            <?php
            $features = [
                [
                    'title' => 'Template elegan',
                    'body'  => 'Pilih gaya undangan yang siap pakai, lalu sesuaikan nama, tanggal, dan cerita Anda.',
                    'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 6.75A2.75 2.75 0 016.75 4h10.5A2.75 2.75 0 0120 6.75v10.5A2.75 2.75 0 0117.25 20H6.75A2.75 2.75 0 014 17.25V6.75z"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 9h8M8 12.5h8M8 16h5"/>',
                ],
                [
                    'title' => 'Bagikan satu tautan',
                    'body'  => 'Kirim URL pribadi ke tamu via WhatsApp atau chat — tanpa unduh aplikasi.',
                    'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.91a4.13 4.13 0 010 5.84l-2.12 2.12a4.13 4.13 0 01-5.84-5.84l.88-.88"/><path stroke-linecap="round" stroke-linejoin="round" d="M10.81 15.09a4.13 4.13 0 010-5.84l2.12-2.12a4.13 4.13 0 015.84 5.84l-.88.88"/>',
                ],
                [
                    'title' => 'RSVP & tamu',
                    'body'  => 'Kumpulkan konfirmasi hadir, jumlah kursi, dan ucapan langsung di undangan.',
                    'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75l2 2 4-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 100-18 9 9 0 000 18z"/>',
                ],
                [
                    'title' => 'Musik & suasana',
                    'body'  => 'Tambahkan lagu latar dan foto pasangan agar undangan terasa lebih hangat.',
                    'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 18V6l10-2v12"/><circle cx="7" cy="18" r="2.5"/><circle cx="17" cy="16" r="2.5"/>',
                ],
                [
                    'title' => 'Dasbor pasangan',
                    'body'  => 'Kelola isi undangan, daftar tamu, dan pembayaran dari satu tempat yang aman.',
                    'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5"/>',
                ],
                [
                    'title' => 'Siap dibagikan',
                    'body'  => 'Publikasikan saat siap — undangan live dengan slug unik untuk pasangan Anda.',
                    'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M6 12l4 4 8-8"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6l1.4 1.4M17 17l1.4 1.4M5.6 18.4L7 17M17 7l1.4-1.4"/>',
                ],
            ];
            foreach ($features as $feature):
            ?>
                <article class="reveal reveal-scale flex gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-pine/10 text-pine ring-1 ring-pine/15">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <?= $feature['icon'] ?>
                        </svg>
                    </span>
                    <div>
                        <h3 class="font-display text-xl font-semibold text-ink"><?= esc($feature['title']) ?></h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-mist"><?= esc($feature['body']) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Couple story / why Vows -->
<section id="cerita" class="relative overflow-hidden py-14 sm:py-20 lg:py-24" style="background:#f3e6d6">
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_left,rgba(224,122,61,0.14),transparent_45%),radial-gradient(ellipse_at_bottom_right,rgba(232,184,109,0.2),transparent_50%)]"></div>
    <div class="relative mx-auto grid max-w-6xl items-center gap-10 px-5 lg:grid-cols-2 lg:gap-14 lg:px-8">
        <div class="reveal reveal-left">
            <img
                src="<?= base_url('image/couple_section.png') ?>"
                alt="Pasangan bahagia yang memakai Vows"
                loading="lazy"
                class="h-auto w-full"
            >
        </div>
        <div class="reveal reveal-right">
            <h2 class="font-display text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
                Seperti mereka — undangan yang membuat hati tersenyum
            </h2>
            <p class="mt-4 text-mist leading-relaxed">
                Banyak pasangan memilih Vows karena undangan terasa personal dan hangat, sementara RSVP serta
                daftar tamu tetap rapi. Hari bahagia mereka jadi lebih ringan — dan tamu ikut merasakan sukacitanya.
            </p>
            <ul class="mt-6 space-y-3 text-sm text-ink/85">
                <li class="flex gap-3">
                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-pine"></span>
                    <span>Cerita cinta &amp; foto pasangan tampil manis di setiap undangan.</span>
                </li>
                <li class="flex gap-3">
                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-pine"></span>
                    <span>Tamu mudah konfirmasi hadir — pasangan fokus menikmati momen.</span>
                </li>
                <li class="flex gap-3">
                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-pine"></span>
                    <span>Satu tautan dibagikan, satu dasbor untuk mengelola semuanya.</span>
                </li>
            </ul>
            <div class="mt-8">
                <a href="<?= site_url('templates') ?>"
                   class="mkt-btn inline-flex w-full md:w-auto justify-center md:justify-start rounded-full bg-pine px-6 py-3 text-sm font-semibold text-white hover:bg-ember">
                    Mulai pesan undangan
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Reviews carousel -->
<?php $reviews = $reviews ?? []; ?>
<?php if ($reviews !== []): ?>
<section id="ulasan" class="relative overflow-hidden bg-blush py-14 sm:py-20 lg:py-24">
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top,rgba(196,95,42,0.08),transparent_50%)]"></div>
    <div class="relative mx-auto max-w-6xl px-5 lg:px-8">
        <div class="reveal mx-auto mb-10 max-w-2xl text-center">
            <h2 class="font-display text-3xl font-semibold tracking-tight text-ink sm:text-4xl">Kata mereka yang sudah bahagia</h2>
            <p class="mt-3 text-mist">Cerita singkat dari pasangan yang memakai Vows untuk hari spesial mereka.</p>
        </div>

        <div class="reveal review-carousel" data-review-carousel>
            <div class="review-viewport" data-review-viewport>
                <div class="review-track" data-review-track>
                    <?php foreach ($reviews as $review): ?>
                        <article class="review-slide">
                            <div class="review-card">
                                <p class="review-quote">“<?= esc($review['quote']) ?>”</p>
                                <div class="review-author">
                                    <div>
                                        <p class="review-name"><?= esc($review['couple']) ?></p>
                                        <?php if ($review['location'] !== ''): ?>
                                            <p class="review-loc"><?= esc($review['location']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="review-controls">
                <button type="button" class="review-nav" data-review-prev aria-label="Ulasan sebelumnya">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <div class="review-dots" data-review-dots role="tablist" aria-label="Navigasi ulasan"></div>
                <button type="button" class="review-nav" data-review-next aria-label="Ulasan berikutnya">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Pricing -->
<section id="pricing" class="relative overflow-hidden bg-pine-deep py-14 text-white sm:py-20 lg:py-24">
    <div class="pointer-events-none absolute inset-0 opacity-30"
         style="background-image: url('<?= esc(demo_image('1606800052052'), 'attr') ?>'); background-size: cover; background-position: center;"></div>
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-[#1a100c] via-[#2b1710]/95 to-ink"></div>
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_center,rgba(224,122,61,0.32),transparent_60%)]"></div>

    <div class="relative mx-auto max-w-6xl px-5 lg:px-8">
        <div class="reveal mx-auto mb-12 max-w-2xl text-center">
            <h2 class="font-display text-3xl font-semibold tracking-tight sm:text-4xl">Harga sederhana</h2>
            <p class="mt-3 text-white/70">Satu pernikahan, satu paket yang jelas. Tanpa kejutan bulanan.</p>
        </div>

        <div class="grid items-stretch gap-4 sm:gap-5 md:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($plans as $plan): ?>
                <?php $featured = ! empty($plan['featured']); ?>
                <article class="reveal reveal-scale mkt-card relative flex flex-col rounded-2xl border p-6 <?= $featured
                    ? 'border-champagne/45 bg-sand text-ink shadow-xl shadow-black/30 lg:-translate-y-3'
                    : 'border-white/12 bg-white/5 backdrop-blur-sm text-white' ?>">
                    <?php if ($featured): ?>
                        <span class="absolute right-4 top-4 rounded-full bg-pine px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-white">
                            Paling dipilih
                        </span>
                    <?php endif; ?>

                    <h3 class="font-display text-2xl font-semibold italic"><?= esc($plan['name']) ?></h3>
                    <p class="mt-3 flex items-baseline gap-1.5">
                        <span class="text-sm opacity-70">Rp</span>
                        <span class="font-display text-4xl font-semibold tracking-tight"><?= esc($plan['price']) ?></span>
                    </p>
                    <p class="mt-1 text-sm <?= $featured ? 'text-mist' : 'text-white/65' ?>"><?= esc($plan['period']) ?></p>

                    <ul class="mt-6 flex-1 space-y-3 text-sm <?= $featured ? 'text-ink/80' : 'text-white/80' ?>">
                        <?php foreach ($plan['features'] as $feature): ?>
                            <li class="flex gap-2">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full <?= $featured ? 'bg-pine' : 'bg-leaf' ?>"></span>
                                <span><?= esc($feature) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <a href="<?= site_url('templates') ?>"
                       class="mkt-btn mt-8 inline-flex w-full items-center justify-center rounded-full px-4 py-3 text-sm font-semibold <?= $featured
                           ? 'bg-pine text-white hover:bg-ember'
                           : 'border border-champagne/35 text-leaf hover:bg-white/10' ?>">
                        Pesan template
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Couple login -->
<section class="relative overflow-hidden bg-sand py-14 sm:py-20 lg:py-24">
    <div class="pointer-events-none absolute inset-0 opacity-20"
         style="background-image: url('<?= esc(demo_image('1522673607200'), 'attr') ?>'); background-size: cover; background-position: center;"></div>
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-sand via-sand/94 to-blush/85"></div>
    <div class="pointer-events-none absolute -left-10 top-1/2 h-56 w-56 -translate-y-1/2 rounded-full bg-pine/15 blur-3xl"></div>
    <div class="pointer-events-none absolute right-0 top-0 h-48 w-48 rounded-full bg-champagne/25 blur-3xl"></div>

    <div class="relative mx-auto max-w-6xl px-5 lg:px-8">
        <div class="reveal reveal-scale flex flex-col items-start justify-between gap-6 rounded-3xl border border-ember/15 bg-white/80 p-8 shadow-sm backdrop-blur-md sm:flex-row sm:items-center sm:p-10">
            <div>
                <h2 class="font-display text-3xl font-semibold tracking-tight text-ink italic">Sudah jadi pasangan di Vows?</h2>
                <p class="mt-2 max-w-xl text-mist">
                    Masuk untuk mengelola tamu, RSVP, dan isi undangan Anda — atau buat akun baru untuk memulai.
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="<?= site_url('templates') ?>"
                   class="mkt-btn inline-flex shrink-0 rounded-full border border-pine/35 px-6 py-3 text-sm font-semibold text-pine">
                    Pesan undangan
                </a>
                <a href="<?= site_url('admin/login') ?>"
                   class="mkt-btn inline-flex shrink-0 rounded-full bg-pine px-6 py-3 text-sm font-semibold text-white hover:bg-ember">
                    Masuk
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="relative overflow-hidden bg-ink text-white">
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_bottom_left,rgba(196,95,42,0.35),transparent_50%)]"></div>
    <div class="relative mx-auto flex max-w-6xl flex-col justify-between gap-8 px-5 py-12 sm:flex-row sm:items-end lg:px-8">
        <div>
            <p class="font-display text-3xl font-semibold italic text-leaf">Vows</p>
            <p class="mt-2 max-w-sm text-sm text-white/60">Undangan pernikahan online untuk pasangan modern.</p>
        </div>
        <div class="flex flex-wrap gap-x-5 gap-y-2 text-sm font-medium text-white/75">
            <a href="<?= site_url('templates') ?>" class="hover:text-leaf">Template</a>
            <a href="#pricing" class="hover:text-leaf">Harga</a>
            <a href="<?= site_url('admin/login') ?>" class="hover:text-leaf">Masuk</a>
        </div>
    </div>
</footer>

<?= $this->endSection() ?>
