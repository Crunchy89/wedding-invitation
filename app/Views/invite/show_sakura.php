<?= $this->extend('layouts/invite') ?>
<?= $this->section('content') ?>
<?php include __DIR__ . '/_boot.php'; ?>
<audio id="inviteMusic" src="<?= esc($musicUrl, 'attr') ?>" loop preload="auto" playsinline></audio>

<div class="invite-phone" id="invitePhone">
<div class="invite-phone-scroll" id="invitePhoneScroll">
<div class="sakura-root" id="inviteShell">
  <header class="sakura-top" id="top">
    <p>Undangan Pernikahan</p>
    <h1><?= esc($w->groom_name) ?> <span>&amp;</span> <?= esc($w->bride_name) ?></h1>
    <p class="sakura-date"><?= esc($idDate) ?></p>
    <img class="sakura-cover" src="<?= esc($w->couplePhotoUrl(), 'attr') ?>" alt="">
  </header>

  <?php if ($showStory): ?>
  <section id="story" class="sakura-section">
    <h2>Perjalanan Kami</h2>
    <div class="sakura-timeline">
      <?php foreach ($storyRows as $story): ?>
        <div class="sakura-node">
          <div class="sakura-year"><?= esc($story['year'] ?? '·') ?></div>
          <div class="sakura-card">
            <?php if (! empty($story['photo_url'])): ?>
              <img src="<?= esc($story['photo_url'], 'attr') ?>" alt="" loading="lazy">
            <?php endif; ?>
            <p><?= nl2br(esc($story['body'] ?? '')) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($w->showsSection('couple')): ?>
  <section id="couple" class="sakura-section">
    <h2>Mempelai</h2>
    <div class="sakura-people">
      <figure>
        <img src="<?= esc($w->groomPhotoUrl(), 'attr') ?>" alt="">
        <figcaption><strong><?= esc($w->groom_name) ?></strong><span><?= esc($w->groomBioText()) ?></span></figcaption>
      </figure>
      <figure>
        <img src="<?= esc($w->bridePhotoUrl(), 'attr') ?>" alt="">
        <figcaption><strong><?= esc($w->bride_name) ?></strong><span><?= esc($w->brideBioText()) ?></span></figcaption>
      </figure>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($w->showsSection('events')): ?>
  <section id="events" class="sakura-section sakura-events">
    <h2>Detail Acara</h2>
    <?php foreach ($events as $event): ?>
      <article>
        <h3><?= esc($event['title']) ?></h3>
        <p><?= esc($formatEventDate((string) $event['event_date'])) ?></p>
        <p><?= esc($event['venue']) ?></p>
        <p>Pukul <?= esc(substr((string) $event['start_time'], 0, 5)) ?> WIB</p>
      </article>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <?php if ($w->showsSection('gallery') && ! empty($galleries)): ?>
  <section id="gallery" class="sakura-section">
    <h2>Galeri</h2>
    <div class="sakura-gallery">
      <?php foreach ($galleries as $item): ?>
        <img src="<?= esc($item['image_url'], 'attr') ?>" alt="" loading="lazy">
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($w->showsSection('rsvp')): ?>
  <section id="rsvp" class="sakura-section">
    <h2>Konfirmasi</h2>
    <form method="post" action="<?= site_url('i/' . $w->slug . '/rsvp') ?>" class="sakura-form">
      <?= csrf_field() ?>
      <input type="text" name="name" placeholder="Nama lengkap" value="<?= esc(old('name', $guestName)) ?>" required>
      <select name="attendance"><option value="yes">Hadir</option><option value="maybe">Ragu</option><option value="no">Tidak</option></select>
      <input type="number" name="guest_count" min="1" max="10" value="1">
      <textarea name="wish" rows="3" placeholder="Doa & ucapan"></textarea>
      <button type="submit">Kirim RSVP</button>
    </form>
  </section>
  <?php endif; ?>

  <footer class="sakura-foot">Dengan penuh cinta,<br><strong><?= esc($w->coupleName()) ?></strong></footer>
</div>
</div>
<?= $this->include('invite/partials/dock') ?>
</div>
<?= $this->endSection() ?>
