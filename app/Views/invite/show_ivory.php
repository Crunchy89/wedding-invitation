<?= $this->extend('layouts/invite') ?>
<?= $this->section('content') ?>
<?php include __DIR__ . '/_boot.php'; ?>
<audio id="inviteMusic" src="<?= esc($musicUrl, 'attr') ?>" loop preload="auto" playsinline></audio>

<div class="invite-phone" id="invitePhone">
<div class="invite-phone-scroll" id="invitePhoneScroll">
<div class="ivory-root" id="inviteShell">
  <header class="ivory-rail" id="top">
    <p class="ivory-kicker">The Wedding</p>
    <h1 class="ivory-names"><?= esc($w->groom_name) ?> <em>&amp;</em> <?= esc($w->bride_name) ?></h1>
    <p class="ivory-date"><?= esc($idDate) ?></p>
  </header>

  <main class="ivory-main">
    <div class="ivory-hero">
      <img src="<?= esc($coverImage, 'attr') ?>" alt="">
      <div class="ivory-hero-copy">
        <p><?= esc($w->hero_subtitle ?: 'An intimate celebration of forever') ?></p>
        <a class="ivory-btn" href="<?= esc($googleCalUrl) ?>" target="_blank" rel="noopener">Simpan Tanggal</a>
      </div>
    </div>

    <?php if ($w->showsSection('couple')): ?>
    <section id="couple" class="ivory-block">
      <h2>Mempelai</h2>
      <div class="ivory-couple">
        <article>
          <img src="<?= esc($w->groomPhotoUrl(), 'attr') ?>" alt="">
          <h3><?= esc($w->groom_name) ?></h3>
          <p><?= esc($w->groomBioText()) ?></p>
        </article>
        <article>
          <img src="<?= esc($w->bridePhotoUrl(), 'attr') ?>" alt="">
          <h3><?= esc($w->bride_name) ?></h3>
          <p><?= esc($w->brideBioText()) ?></p>
        </article>
      </div>
    </section>
    <?php endif; ?>

    <?php if ($w->showsSection('events')): ?>
    <section id="events" class="ivory-block">
      <h2>Acara</h2>
      <?php foreach ($events as $event): ?>
        <div class="ivory-event">
          <p class="lab"><?= esc($event['title']) ?></p>
          <h3><?= esc($formatEventDate((string) $event['event_date'])) ?></h3>
          <p><?= esc($event['venue']) ?> · <?= esc(substr((string) $event['start_time'], 0, 5)) ?> WIB</p>
          <?php if (! empty($event['map_url'])): ?>
            <a href="<?= esc($event['map_url']) ?>" target="_blank" rel="noopener">Maps</a>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <?php if ($showStory): ?>
    <section id="story" class="ivory-block">
      <h2>Cerita</h2>
      <?php foreach ($storyRows as $story): ?>
        <article class="ivory-story">
          <?php if (! empty($story['year'])): ?><span><?= esc($story['year']) ?></span><?php endif; ?>
          <p><?= nl2br(esc($story['body'] ?? '')) ?></p>
        </article>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <?php if ($w->showsSection('gallery') && ! empty($galleries)): ?>
    <section id="gallery" class="ivory-block">
      <h2>Galeri</h2>
      <div class="ivory-gallery">
        <?php foreach ($galleries as $item): ?>
          <img src="<?= esc($item['image_url'], 'attr') ?>" alt="" loading="lazy">
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if ($w->showsSection('rsvp')): ?>
    <section id="rsvp" class="ivory-block">
      <h2>RSVP</h2>
      <form method="post" action="<?= site_url('i/' . $w->slug . '/rsvp') ?>" class="ivory-form">
        <?= csrf_field() ?>
        <input type="text" name="name" value="<?= esc(old('name', $guestName)) ?>" placeholder="Nama" required>
        <select name="attendance" required>
          <option value="yes">Hadir</option>
          <option value="maybe">Ragu</option>
          <option value="no">Tidak hadir</option>
        </select>
        <input type="number" name="guest_count" min="1" max="10" value="1" required>
        <textarea name="wish" rows="3" placeholder="Ucapan"></textarea>
        <button type="submit">Kirim</button>
      </form>
    </section>
    <?php endif; ?>

    <footer class="ivory-foot">Terima kasih · <?= esc($w->coupleName()) ?></footer>
  </main>
</div>
</div>
<?= $this->include('invite/partials/dock') ?>
</div>
<?= $this->endSection() ?>
