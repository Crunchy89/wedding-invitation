<?= $this->extend('layouts/invite') ?>
<?= $this->section('content') ?>
<?php include __DIR__ . '/_boot.php'; ?>
<audio id="inviteMusic" src="<?= esc($musicUrl, 'attr') ?>" loop preload="auto" playsinline></audio>

<div class="invite-phone" id="invitePhone">
<div class="invite-phone-scroll" id="invitePhoneScroll">
<div class="dusk-root" id="inviteShell">
  <header class="dusk-hero" id="top">
    <div class="dusk-hero-bg" style="background-image:url('<?= esc($coverImage, 'attr') ?>')"></div>
    <div class="dusk-hero-shade"></div>
    <div class="dusk-hero-inner">
      <p class="dusk-eyebrow">Golden Hour Wedding</p>
      <h1><?= esc($w->hero_title ?: $w->coupleName()) ?></h1>
      <p class="dusk-sub"><?= esc($w->hero_subtitle) ?></p>
      <p class="dusk-date"><?= esc($idDate) ?></p>
      <div class="countdown dusk-count" data-date="<?= esc($isoDate, 'attr') ?>">
        <div><span data-days>0</span><small>hari</small></div>
        <div><span data-hours>0</span><small>jam</small></div>
        <div><span data-mins>0</span><small>mnt</small></div>
        <div><span data-secs>0</span><small>dtk</small></div>
      </div>
    </div>
  </header>

  <?php if ($w->showsSection('couple')): ?>
  <section id="couple" class="dusk-split">
    <div class="dusk-split-media" style="background-image:url('<?= esc($w->couplePhotoUrl(), 'attr') ?>')"></div>
    <div class="dusk-split-copy">
      <p class="dusk-label">Mempelai</p>
      <h2><?= esc($w->groom_name) ?></h2>
      <p><?= esc($w->groomBioText()) ?></p>
      <hr>
      <h2><?= esc($w->bride_name) ?></h2>
      <p><?= esc($w->brideBioText()) ?></p>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($w->showsSection('events')): ?>
  <section id="events" class="dusk-band">
    <p class="dusk-label">Acara</p>
    <div class="dusk-events">
      <?php foreach ($events as $event): ?>
        <article>
          <h3><?= esc($event['title']) ?></h3>
          <p><?= esc($formatEventDate((string) $event['event_date'])) ?></p>
          <p><?= esc($event['venue']) ?></p>
          <p><?= esc(substr((string) $event['start_time'], 0, 5)) ?> WIB</p>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($showStory): ?>
  <section id="story" class="dusk-band dusk-story">
    <p class="dusk-label">Cerita</p>
    <?php foreach ($storyRows as $story): ?>
      <blockquote>
        <?php if (! empty($story['year'])): ?><strong><?= esc($story['year']) ?></strong><?php endif; ?>
        <p><?= nl2br(esc($story['body'] ?? '')) ?></p>
      </blockquote>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <?php if ($w->showsSection('gallery') && ! empty($galleries)): ?>
  <section id="gallery" class="dusk-film">
    <?php foreach ($galleries as $item): ?>
      <img src="<?= esc($item['image_url'], 'attr') ?>" alt="" loading="lazy">
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <?php if ($w->showsSection('rsvp')): ?>
  <section id="rsvp" class="dusk-band">
    <p class="dusk-label">RSVP</p>
    <form method="post" action="<?= site_url('i/' . $w->slug . '/rsvp') ?>" class="dusk-form">
      <?= csrf_field() ?>
      <input type="text" name="name" placeholder="Nama" value="<?= esc(old('name', $guestName)) ?>" required>
      <select name="attendance"><option value="yes">Hadir</option><option value="maybe">Ragu</option><option value="no">Tidak</option></select>
      <input type="number" name="guest_count" min="1" max="10" value="1">
      <textarea name="wish" rows="2" placeholder="Ucapan"></textarea>
      <button type="submit">Kirim</button>
    </form>
  </section>
  <?php endif; ?>
</div>
</div>
<?= $this->include('invite/partials/dock') ?>
</div>
<?= $this->endSection() ?>
