<?= $this->extend('layouts/invite') ?>
<?= $this->section('content') ?>
<?php include __DIR__ . '/_boot.php'; ?>
<audio id="inviteMusic" src="<?= esc($musicUrl, 'attr') ?>" loop preload="auto" playsinline></audio>

<div class="invite-phone" id="invitePhone">
<div class="invite-phone-scroll" id="invitePhoneScroll">
<div class="mid-root" id="inviteShell">
  <header class="mid-hero" id="top">
    <p class="mid-kicker">Black Tie Wedding</p>
    <h1><?= esc($w->groom_name) ?></h1>
    <p class="mid-amp">&amp;</p>
    <h1><?= esc($w->bride_name) ?></h1>
    <div class="mid-rule"></div>
    <p class="mid-date"><?= esc($idDate) ?></p>
    <p class="mid-sub"><?= esc($w->hero_subtitle) ?></p>
  </header>

  <figure class="mid-portrait">
    <img src="<?= esc($w->couplePhotoUrl(), 'attr') ?>" alt="<?= esc($w->coupleName()) ?>">
  </figure>

  <?php if ($w->showsSection('couple')): ?>
  <section id="couple" class="mid-section">
    <p class="mid-label">The Couple</p>
    <div class="mid-pair">
      <div>
        <img src="<?= esc($w->groomPhotoUrl(), 'attr') ?>" alt="">
        <h2><?= esc($w->groom_name) ?></h2>
        <p><?= esc($w->groomBioText()) ?></p>
      </div>
      <div>
        <img src="<?= esc($w->bridePhotoUrl(), 'attr') ?>" alt="">
        <h2><?= esc($w->bride_name) ?></h2>
        <p><?= esc($w->brideBioText()) ?></p>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($w->showsSection('events')): ?>
  <section id="events" class="mid-section">
    <p class="mid-label">Events</p>
    <?php foreach ($events as $event): ?>
      <div class="mid-event">
        <h3><?= esc($event['title']) ?></h3>
        <p><?= esc($formatEventDate((string) $event['event_date'])) ?></p>
        <p><?= esc($event['venue']) ?></p>
        <p><?= esc(substr((string) $event['start_time'], 0, 5)) ?> WIB</p>
      </div>
    <?php endforeach; ?>
    <a class="mid-link" href="<?= esc($googleCalUrl) ?>" target="_blank" rel="noopener">Add to calendar</a>
  </section>
  <?php endif; ?>

  <?php if ($showStory): ?>
  <section id="story" class="mid-section">
    <p class="mid-label">Story</p>
    <?php foreach ($storyRows as $story): ?>
      <p class="mid-story">
        <?php if (! empty($story['year'])): ?><em><?= esc($story['year']) ?> — </em><?php endif; ?>
        <?= esc($story['body'] ?? '') ?>
      </p>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <?php if ($w->showsSection('gallery') && ! empty($galleries)): ?>
  <section id="gallery" class="mid-section mid-gallery">
    <?php foreach ($galleries as $item): ?>
      <img src="<?= esc($item['image_url'], 'attr') ?>" alt="" loading="lazy">
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <?php if ($w->showsSection('rsvp')): ?>
  <section id="rsvp" class="mid-section">
    <p class="mid-label">RSVP</p>
    <form method="post" action="<?= site_url('i/' . $w->slug . '/rsvp') ?>" class="mid-form">
      <?= csrf_field() ?>
      <input type="text" name="name" placeholder="Full name" value="<?= esc(old('name', $guestName)) ?>" required>
      <select name="attendance"><option value="yes">Attending</option><option value="maybe">Maybe</option><option value="no">Declined</option></select>
      <input type="number" name="guest_count" min="1" max="10" value="1">
      <textarea name="wish" rows="3" placeholder="Message"></textarea>
      <button type="submit">Send</button>
    </form>
  </section>
  <?php endif; ?>

  <footer class="mid-foot">With love · <?= esc($w->coupleName()) ?></footer>
</div>
</div>
<?= $this->include('invite/partials/dock') ?>
</div>
<?= $this->endSection() ?>
