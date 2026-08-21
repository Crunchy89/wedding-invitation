<?= $this->extend('layouts/invite') ?>
<?= $this->section('content') ?>
<?php
$w = $wedding;
$guestName = trim((string) ($guestName ?? ''));
$dateObj = $w->wedding_date instanceof \CodeIgniter\I18n\Time
    ? $w->wedding_date
    : \CodeIgniter\I18n\Time::parse((string) $w->wedding_date);
$isoDate = $dateObj->format('Y-m-d') . 'T18:00:00';

$hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$idDate = $hari[(int) $dateObj->format('w')] . ', ' . $dateObj->format('j') . ' ' . $bulan[(int) $dateObj->format('n')] . ' ' . $dateObj->format('Y');

$saveEvent = ! empty($events) ? $events[count($events) - 1] : null;
$inviteLine = trim((string) ($w->hero_subtitle ?: 'We invite you to celebrate our love'));
$coupleName = $w->coupleName();
$saveTitle = $inviteLine . ' — ' . $coupleName;
$inviteUrl = site_url('i/' . $w->slug);
$saveDetails = $inviteLine . "\n" . $coupleName . "\n\nUndangan: " . $inviteUrl;
if ($saveEvent) {
    $googleCalUrl = google_calendar_url(
        $saveTitle,
        (string) $saveEvent['event_date'],
        $saveEvent['start_time'] ?? null,
        $saveEvent['end_time'] ?? null,
        $saveDetails,
        trim(($saveEvent['venue'] ?? '') . ', ' . ($saveEvent['address'] ?? ''), ' ,')
    );
} else {
    $googleCalUrl = google_calendar_url(
        $saveTitle,
        $dateObj->format('Y-m-d'),
        null,
        null,
        $saveDetails
    );
}

$coverImage = $w->cover_image
    ?: demo_image('1606800052052');

$musicUrl = \App\Services\InviteEditorService::resolveMusicUrl($w);

$formatEventDate = static function (string $ymd) use ($hari, $bulan): string {
    $ts = strtotime($ymd);
    return $hari[(int) date('w', $ts)] . ', ' . date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
};
?>

<audio id="inviteMusic" src="<?= esc($musicUrl, 'attr') ?>" loop preload="auto" playsinline></audio>

<div class="invite-phone" id="invitePhone">
<!-- Cover / sampul — pola seperti IndoInvite -->
<div class="invite-cover" id="inviteCover" role="dialog" aria-modal="true" aria-labelledby="coverTitle">
    <div class="cover-bg" style="background-image:url('<?= esc($coverImage, 'attr') ?>')"></div>
    <div class="cover-shade"></div>
    <div class="cover-card">
        <p class="cover-kicker">The Wedding of</p>
        <h1 id="coverTitle" class="cover-names">
            <span class="cover-name cover-name-groom"><?= esc($w->groom_name) ?></span>
            <span class="cover-amp" aria-hidden="true">&amp;</span>
            <span class="cover-name cover-name-bride"><?= esc($w->bride_name) ?></span>
        </h1>
        <p class="cover-invite-line">Tanpa mengurangi rasa hormat, kami mengundang Bapak/Ibu/Saudara/i untuk hadir di acara kami.</p>
        <button type="button" class="btn-open" id="openCover">Buka Sampul</button>
        <p class="cover-date"><?= esc($idDate) ?></p>
    </div>
</div>

<div class="invite-phone-scroll" id="invitePhoneScroll">
<div class="invite-shell" id="inviteShell" hidden>
    <nav class="invite-nav" id="inviteNav">
        <div class="nav-bar">
            <a class="nav-brand" href="#top"><?= esc($w->groom_name) ?> <span>&amp;</span> <?= esc($w->bride_name) ?></a>
            <button type="button" class="nav-toggle" id="navToggle" aria-expanded="false" aria-controls="navLinks" aria-label="Buka menu">
                <span></span><span></span><span></span>
            </button>
            <div class="nav-links" id="navLinks">
                <?php if ($w->showsSection('opening')): ?><a href="#opening">Pembuka</a><?php endif; ?>
                <?php if ($w->showsSection('couple')): ?><a href="#couple">Mempelai</a><?php endif; ?>
                <?php if ($w->showsSection('events')): ?><a href="#events">Acara</a><?php endif; ?>
                <?php if ($w->showsSection('story') && ! empty($stories)): ?><a href="#story">Cerita</a><?php endif; ?>
                <?php if ($w->showsSection('gallery') && ! empty($galleries)): ?><a href="#gallery">Galeri</a><?php endif; ?>
                <?php if ($w->showsSection('rsvp')): ?><a href="#rsvp">Kehadiran</a><?php endif; ?>
                <?php if ($w->showsSection('gift')): ?><a href="#gift">Hadiah</a><?php endif; ?>
            </div>
        </div>
    </nav>

    <header id="top" class="hero">
        <div class="hero-bg" style="background-image:url('<?= esc($coverImage, 'attr') ?>')"></div>
        <div class="hero-overlay"></div>
        <div class="hero-content reveal">
            <p class="eyebrow">Happy Wedding</p>
            <h1 class="hero-names">
                <span class="hero-name"><?= esc($w->groom_name) ?></span>
                <span class="hero-amp" aria-hidden="true">&amp;</span>
                <span class="hero-name"><?= esc($w->bride_name) ?></span>
            </h1>
            <p class="subtitle"><?= esc($w->hero_subtitle ?: 'Dengan penuh sukacita kami mengundang Anda.') ?></p>
            <p class="hero-date"><?= esc($idDate) ?></p>
            <div class="countdown" data-date="<?= esc($isoDate, 'attr') ?>">
                <div><span data-days>0</span><small>hari</small></div>
                <div><span data-hours>0</span><small>jam</small></div>
                <div><span data-mins>0</span><small>mnt</small></div>
                <div><span data-secs>0</span><small>dtk</small></div>
            </div>
            <div class="hero-actions">
                <a class="btn-primary" href="<?= esc($googleCalUrl) ?>" target="_blank" rel="noopener noreferrer">Simpan Tanggal</a>
            </div>
        </div>
    </header>

    <?php if ($w->showsSection('opening')): ?>
    <section id="opening" class="section opening">
        <div class="container narrow">
            <figure class="couple-portrait reveal">
                <img src="<?= esc($w->couplePhotoUrl(), 'attr') ?>" alt="<?= esc($w->coupleName()) ?> — busana pengantin" loading="lazy">
            </figure>
            <p class="arabic reveal" lang="ar" dir="rtl">وَمِنْ اٰيٰتِهٖٓ اَنْ خَلَقَ لَكُمْ مِّنْ اَنْفُسِكُمْ اَزْوَاجًا لِّتَسْكُنُوْٓا اِلَيْهَا وَجَعَلَ بَيْنَكُمْ مَّوَدَّةً وَّرَحْمَةًۗ</p>
            <p class="lead reveal">Di antara tanda-tanda kebesaran-Nya ialah Dia menciptakan pasangan-pasangan untukmu dari jenismu sendiri agar kamu merasa tenteram kepadanya, dan Dia menjadikan di antaramu rasa kasih dan sayang.</p>
            <p class="verse-cite reveal">Ar-Rum · Ayat 21</p>
            <p class="salam reveal">Assalamu’alaikum Warahmatullahi Wabarakatuh</p>
            <p class="lead reveal">Atas rahmat Tuhan Yang Maha Esa, kami bermaksud mengundang Anda di acara kami. Merupakan suatu kehormatan apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.</p>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($w->showsSection('couple')): ?>
    <section id="couple" class="section couple">
        <div class="container narrow">
            <p class="section-kicker reveal">Mempelai</p>
            <h2 class="reveal couple-names">
                <span class="couple-name"><?= esc($w->groom_name) ?></span>
                <span class="couple-amp" aria-hidden="true">&amp;</span>
                <span class="couple-name"><?= esc($w->bride_name) ?></span>
            </h2>
            <div class="couple-stack">
                <article class="person-card reveal">
                    <img class="person-photo" src="<?= esc($w->groomPhotoUrl(), 'attr') ?>" alt="<?= esc($w->groom_name) ?>" loading="lazy">
                    <p class="person-role">Mempelai Pria</p>
                    <h3><?= esc($w->groom_name) ?></h3>
                    <p><?= esc($w->groomBioText()) ?></p>
                </article>
                <div class="amp reveal" aria-hidden="true">&amp;</div>
                <article class="person-card reveal">
                    <img class="person-photo" src="<?= esc($w->bridePhotoUrl(), 'attr') ?>" alt="<?= esc($w->bride_name) ?>" loading="lazy">
                    <p class="person-role">Mempelai Wanita</p>
                    <h3><?= esc($w->bride_name) ?></h3>
                    <p><?= esc($w->brideBioText()) ?></p>
                </article>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($w->showsSection('events')): ?>
    <section id="events" class="section events">
        <div class="container narrow">
            <div class="events-head reveal">
                <h2>Detail Acara</h2>
                <span class="events-ornament" aria-hidden="true"></span>
            </div>
            <div class="event-grid">
                <?php foreach ($events as $event): ?>
                    <article class="event-card reveal">
                        <p class="event-label"><?= esc($event['title']) ?></p>
                        <h3><?= esc($formatEventDate((string) $event['event_date'])) ?></h3>
                        <p class="time">
                            <span class="time-label">Pukul</span>
                            <?= esc(substr((string) $event['start_time'], 0, 5)) ?> WIB
                            <?php if (! empty($event['end_time'])): ?>
                                <span class="time-sep">–</span>
                                <?= esc(substr((string) $event['end_time'], 0, 5)) ?> WIB
                            <?php endif; ?>
                        </p>
                        <div class="event-divider" aria-hidden="true"></div>
                        <p class="venue"><?= esc($event['venue']) ?></p>
                        <p class="address"><?= esc($event['address']) ?></p>
                        <div class="event-links">
                            <?php if (! empty($event['map_url'])): ?>
                                <a class="event-action" href="<?= esc($event['map_url']) ?>" target="_blank" rel="noopener">
                                    Maps
                                </a>
                            <?php endif; ?>
                            <?php
                            $eventCalUrl = google_calendar_url(
                                $saveTitle,
                                (string) $event['event_date'],
                                $event['start_time'] ?? null,
                                $event['end_time'] ?? null,
                                $saveDetails,
                                trim(($event['venue'] ?? '') . ', ' . ($event['address'] ?? ''), ' ,')
                            );
                            ?>
                            <a class="event-action event-action-ghost" href="<?= esc($eventCalUrl) ?>" target="_blank" rel="noopener noreferrer">
                                Kalender
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="events-note reveal">Besar harapan kami jika Bapak/Ibu/Saudara/i berkenan hadir. Atas perhatiannya, terima kasih.</p>
        </div>
    </section>
    <?php endif; ?>

    <?php
    $storyRows = $stories ?? [];
    $showStory = $w->showsSection('story') && ! empty($storyRows);
    ?>
    <?php if ($showStory): ?>
    <section id="story" class="section story">
        <div class="container narrow">
            <h2 class="reveal">Momen indah kami</h2>
            <div class="story-timeline">
                <?php foreach ($storyRows as $story): ?>
                    <article class="story-card reveal">
                        <?php if (! empty($story['year'])): ?>
                            <p class="story-year"><?= esc($story['year']) ?></p>
                        <?php endif; ?>
                        <?php if (! empty($story['photo_url'])): ?>
                            <figure class="story-photo">
                                <img src="<?= esc($story['photo_url'], 'attr') ?>" alt="" loading="lazy">
                            </figure>
                        <?php endif; ?>
                        <p class="story-body"><?= nl2br(esc($story['body'] ?? '')) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($w->showsSection('gallery') && ! empty($galleries)): ?>
    <section id="gallery" class="section gallery">
        <div class="container">
            <h2 class="reveal">Galeri</h2>
            <div class="gallery-grid">
                <?php foreach ($galleries as $item): ?>
                    <figure class="reveal">
                        <img src="<?= esc($item['image_url']) ?>" alt="Galeri" loading="lazy">
                    </figure>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($w->showsSection('rsvp')): ?>
    <section id="rsvp" class="section rsvp">
        <div class="container narrow">
            <div class="rsvp-head">
                <h2 class="reveal">Konfirmasi Kehadiran</h2>
                <span class="rsvp-ornament reveal" aria-hidden="true"></span>
                <p class="lead reveal light">Mohon konfirmasi agar kami dapat menyiapkan tempat terbaik untuk Anda.</p>
            </div>

            <form class="invite-form reveal" method="post" action="<?= site_url('i/' . $w->slug . '/rsvp') ?>">
                <?= csrf_field() ?>
                <label class="form-field">
                    <span class="field-label">Nama</span>
                    <input type="text" name="name" value="<?= esc(old('name', $guestName)) ?>" placeholder="Nama lengkap" required>
                </label>
                <label class="form-field">
                    <span class="field-label">Kehadiran</span>
                    <select name="attendance" required>
                        <option value="yes" <?= old('attendance') === 'yes' ? 'selected' : '' ?>>Hadir</option>
                        <option value="maybe" <?= old('attendance') === 'maybe' ? 'selected' : '' ?>>Masih ragu</option>
                        <option value="no" <?= old('attendance') === 'no' ? 'selected' : '' ?>>Tidak hadir</option>
                    </select>
                </label>
                <label class="form-field">
                    <span class="field-label">Jumlah orang yang hadir</span>
                    <input type="number" name="guest_count" min="1" max="10" value="<?= esc(old('guest_count', '1')) ?>" required>
                </label>
                <label class="form-field">
                    <span class="field-label">Catatan <em>(opsional)</em></span>
                    <textarea name="message" rows="2" placeholder="Contoh: datang bersama pasangan"><?= esc(old('message')) ?></textarea>
                </label>
                <label class="form-field">
                    <span class="field-label">Ucapan</span>
                    <textarea name="wish" rows="3" placeholder="Tulis doa atau ucapan…"><?= esc(old('wish')) ?></textarea>
                </label>
                <button type="submit" class="btn-rsvp">Kirim Konfirmasi</button>
            </form>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($w->showsSection('gift')): ?>
    <section id="gift" class="section gift">
        <div class="container narrow">
            <h2 class="reveal">Amplop Digital</h2>
            <p class="lead reveal">Doa restu Anda sudah sangat berarti. Jika berkenan memberi tanda kasih secara cashless, silakan gunakan rekening berikut.</p>

            <button type="button" class="btn-secondary dark reveal" id="revealBanks">Tampilkan Nomor Rekening</button>

            <div class="bank-list is-hidden" id="bankList">
                <?php if (empty($banks)): ?>
                    <p class="muted">Rekening belum ditambahkan oleh pasangan.</p>
                <?php endif; ?>
                <?php foreach ($banks as $i => $bank): ?>
                    <?php
                    $rawAccount = (string) ($bank['account_number'] ?? '');
                    $digits = preg_replace('/\D+/', '', $rawAccount) ?: $rawAccount;
                    $displayAccount = trim(chunk_split($digits, 4, ' '));
                    $tone = ((int) $i % 2 === 0) ? 'forest' : 'gold';
                    ?>
                    <article class="bank-mock bank-mock--<?= esc($tone, 'attr') ?> reveal">
                        <div class="bank-mock-top">
                            <span class="bank-chip" aria-hidden="true">
                                <span></span><span></span><span></span><span></span>
                            </span>
                            <strong class="bank-brand"><?= esc($bank['bank_name']) ?></strong>
                        </div>
                        <p class="bank-number account" data-account="<?= esc($rawAccount, 'attr') ?>"><?= esc($displayAccount) ?></p>
                        <div class="bank-mock-bottom">
                            <div class="bank-holder-wrap">
                                <span class="bank-meta">Atas nama</span>
                                <p class="bank-holder"><?= esc($bank['account_name']) ?></p>
                            </div>
                            <button type="button" class="btn-copy" data-copy="<?= esc($rawAccount, 'attr') ?>">Salin</button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($w->showsSection('wishes')): ?>
    <section id="wishes" class="section wishes">
        <div class="container narrow">
            <h2 class="reveal">Ucapan &amp; Doa</h2>
            <?php if (empty($wishes)): ?>
                <p class="muted wish-empty">Belum ada ucapan. Jadilah yang pertama.</p>
            <?php else: ?>
            <div class="wish-carousel reveal" data-wish-carousel>
                <div class="wish-carousel-stage">
                    <?php if (count($wishes) > 1): ?>
                    <button type="button" class="wish-nav wish-nav-prev" data-wish-prev aria-label="Ucapan sebelumnya">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                    </button>
                    <?php endif; ?>
                    <div class="wish-carousel-viewport">
                        <div class="wish-carousel-track" tabindex="0" aria-label="Daftar ucapan"<?= count($wishes) > 1 ? ' data-wish-swipe' : '' ?>>
                            <?php foreach ($wishes as $i => $wish): ?>
                                <blockquote class="wish-slide" data-index="<?= (int) $i ?>">
                                    <p><?= esc($wish['message']) ?></p>
                                    <cite>— <?= esc($wish['name']) ?></cite>
                                </blockquote>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php if (count($wishes) > 1): ?>
                    <button type="button" class="wish-nav wish-nav-next" data-wish-next aria-label="Ucapan berikutnya">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
                    </button>
                    <?php endif; ?>
                </div>
                <?php if (count($wishes) > 1): ?>
                <div class="wish-dots" data-wish-dots role="tablist" aria-label="Navigasi ucapan"></div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <footer class="invite-footer">
        <p class="footer-kicker">Dengan penuh kasih</p>
        <p class="footer-thanks">Terima kasih</p>
        <span class="footer-ornament" aria-hidden="true"></span>
        <strong><?= esc($w->coupleName()) ?></strong>
        <p class="footer-note">Merupakan suatu kebahagiaan bagi kami atas kehadiran Anda.</p>
    </footer>
</div>
</div>

    <?= $this->include('invite/partials/dock') ?>
</div>
<?= $this->endSection() ?>
