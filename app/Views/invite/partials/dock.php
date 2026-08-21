<?php
/** Shared floating dock — used by every invite layout */
$storyRows = $stories ?? [];
$showStory = ($wedding ?? $w)->showsSection('story') && ! empty($storyRows);
$ww = $wedding ?? $w;
?>
<nav class="invite-dock" id="inviteDock" <?= empty($noCover) ? 'hidden' : '' ?> aria-label="Pintasan undangan">
    <a href="#top" class="dock-item" data-dock="home" aria-label="Beranda">
        <span class="material-symbols-outlined" aria-hidden="true">home</span>
    </a>
    <?php if ($ww->showsSection('couple')): ?>
    <a href="#couple" class="dock-item" data-dock="couple" aria-label="Mempelai">
        <span class="material-symbols-outlined" aria-hidden="true">favorite</span>
    </a>
    <?php endif; ?>
    <?php if ($ww->showsSection('events')): ?>
    <a href="#events" class="dock-item" data-dock="events" aria-label="Acara">
        <span class="material-symbols-outlined" aria-hidden="true">calendar_month</span>
    </a>
    <?php endif; ?>
    <?php if ($ww->showsSection('rsvp')): ?>
    <a href="#rsvp" class="dock-item" data-dock="rsvp" aria-label="Kehadiran">
        <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
    </a>
    <?php endif; ?>
    <?php if ($ww->showsSection('gift')): ?>
    <a href="#gift" class="dock-item" data-dock="gift" aria-label="Hadiah">
        <span class="material-symbols-outlined" aria-hidden="true">card_giftcard</span>
    </a>
    <?php elseif ($showStory): ?>
    <a href="#story" class="dock-item" data-dock="story" aria-label="Cerita">
        <span class="material-symbols-outlined" aria-hidden="true">auto_stories</span>
    </a>
    <?php endif; ?>
    <button type="button" class="dock-item" id="toggleMusic" aria-pressed="false" aria-label="Musik">
        <span class="material-symbols-outlined icon-music" aria-hidden="true">music_note</span>
    </button>
    <button type="button" class="dock-item" id="toggleAutoScroll" aria-pressed="false" aria-label="Auto scroll">
        <span class="material-symbols-outlined" aria-hidden="true">swap_vert</span>
    </button>
</nav>
