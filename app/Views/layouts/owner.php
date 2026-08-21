<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Pemilik') ?> · Vows</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('css/owner.css') ?>">
    <?= $this->renderSection('head') ?>
</head>
<body class="owner-body<?= uri_string() === 'owner/login' ? ' is-auth' : '' ?>">
<?php
$authPages = ['owner/login'];
$isAuthPage = in_array(uri_string(), $authPages, true);
$ownerName  = (string) (session('owner_name') ?? 'Pemilik');
$ownerEmail = (string) (session('owner_email') ?? '');
$initials   = mb_strtoupper(mb_substr(trim($ownerName) !== '' ? trim($ownerName) : 'O', 0, 1));
$nav        = $ownerNav ?? '';
?>
<?php if (! $isAuthPage): ?>
<aside class="owner-sidebar" id="ownerSidebar">
    <div class="owner-sidebar-top">
        <div class="owner-brand">Vows<span>HQ</span></div>
        <button type="button" class="owner-menu-btn" id="ownerMenuBtn" aria-expanded="false" aria-label="Buka menu">
            <span></span><span></span><span></span>
        </button>
    </div>
    <nav id="ownerNav">
        <a href="<?= site_url('owner') ?>" class="<?= $nav === 'overview' ? 'active' : '' ?>">Ringkasan</a>
        <a href="<?= site_url('owner/users') ?>" class="<?= $nav === 'users' ? 'active' : '' ?>">Pengguna</a>
        <a href="<?= site_url('owner/orders') ?>" class="<?= $nav === 'orders' ? 'active' : '' ?>">Pesanan</a>
        <a href="<?= site_url('owner/templates') ?>" class="<?= $nav === 'templates' ? 'active' : '' ?>">Template</a>
        <a href="<?= site_url('owner/activity') ?>" class="<?= $nav === 'activity' ? 'active' : '' ?>">Aktivitas</a>
        <a href="<?= site_url('/') ?>">Situs pemasaran</a>
    </nav>
</aside>
<div class="owner-workspace">
    <header class="owner-topbar">
        <div class="owner-topbar-title">
            <p class="owner-topbar-kicker">Vows HQ</p>
            <strong><?= esc($title ?? 'Dasbor') ?></strong>
        </div>

        <div class="owner-profile" id="ownerProfile">
            <button type="button"
                    class="owner-profile-btn"
                    id="ownerProfileBtn"
                    aria-expanded="false"
                    aria-haspopup="menu"
                    aria-controls="ownerProfileMenu">
                <span class="owner-avatar" aria-hidden="true"><?= esc($initials) ?></span>
                <span class="owner-profile-meta">
                    <span class="owner-profile-name"><?= esc($ownerName) ?></span>
                    <?php if ($ownerEmail !== ''): ?>
                        <span class="owner-profile-email"><?= esc($ownerEmail) ?></span>
                    <?php endif; ?>
                </span>
                <svg class="owner-profile-caret" viewBox="0 0 20 20" width="16" height="16" aria-hidden="true">
                    <path fill="currentColor" d="M5.5 7.5 10 12l4.5-4.5"/>
                </svg>
            </button>
            <div class="owner-profile-menu" id="ownerProfileMenu" role="menu" hidden>
                <a href="<?= site_url('owner/profile') ?>" role="menuitem">Profil</a>
                <a href="<?= site_url('owner/logout') ?>" role="menuitem" class="is-danger">Keluar</a>
            </div>
        </div>
    </header>
    <main class="owner-main">
        <?= $this->renderSection('content') ?>
    </main>
</div>
<?php else: ?>
<main class="owner-main-full">
    <?= $this->renderSection('content') ?>
</main>
<?php endif; ?>
<script>
(() => {
  const sidebar = document.getElementById('ownerSidebar');
  const toggle = document.getElementById('ownerMenuBtn');
  if (sidebar && toggle) {
    toggle.addEventListener('click', () => {
      const open = sidebar.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  const wrap = document.getElementById('ownerProfile');
  const btn = document.getElementById('ownerProfileBtn');
  const menu = document.getElementById('ownerProfileMenu');
  if (!wrap || !btn || !menu) return;

  const setOpen = (open) => {
    menu.hidden = !open;
    wrap.classList.toggle('is-open', open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  };

  btn.addEventListener('click', (e) => {
    e.stopPropagation();
    setOpen(menu.hidden);
  });

  document.addEventListener('click', (e) => {
    if (!wrap.contains(e.target)) setOpen(false);
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') setOpen(false);
  });
})();
</script>
<?= $this->renderSection('scripts') ?>
<script src="<?= base_url('js/image-preview.js') ?>" defer></script>
<?= $this->include('partials/toasts') ?>
</body>
</html>
