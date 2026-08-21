<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Admin') ?> · Admin Pernikahan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('css/admin.css') ?>">
    <?= $this->renderSection('head') ?>
</head>
<body class="admin-body<?= (in_array(uri_string(), ['admin/login', 'admin/register', 'admin/forgot'], true) || str_starts_with(uri_string(), 'admin/reset-password')) ? ' is-auth' : '' ?>">
<?php
$authPages = ['admin/login', 'admin/register', 'admin/forgot'];
$isAuthPage = in_array(uri_string(), $authPages, true)
    || str_starts_with(uri_string(), 'admin/reset-password');
$adminName  = (string) (session('admin_name') ?? 'Pasangan');
$adminEmail = (string) (session('admin_email') ?? '');
$initials   = mb_strtoupper(mb_substr(trim($adminName) !== '' ? trim($adminName) : 'P', 0, 1));
$pageTitle  = (string) ($title ?? 'Dasbor');
$uri        = uri_string();
?>
<?php if (! $isAuthPage): ?>
<aside class="sidebar" id="adminSidebar">
    <div class="sidebar-top">
        <div class="brand">Vows<span>Couple</span></div>
        <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-expanded="false" aria-controls="sidebarNav" aria-label="Buka menu">
            <span></span><span></span><span></span>
        </button>
    </div>
    <nav id="sidebarNav">
        <a href="<?= site_url('admin') ?>" class="<?= $uri === 'admin' ? 'active' : '' ?>">Dasbor</a>
        <a href="<?= site_url('edit') ?>" class="<?= $uri === 'edit' || str_starts_with($uri, 'edit/') ? 'active' : '' ?>">Edit undangan</a>
        <a href="<?= site_url('admin/wedding') ?>" class="<?= str_starts_with($uri, 'admin/wedding') ? 'active' : '' ?>">Pernikahan</a>
        <a href="<?= site_url('admin/events') ?>" class="<?= str_starts_with($uri, 'admin/events') ? 'active' : '' ?>">Acara</a>
        <a href="<?= site_url('admin/gallery') ?>" class="<?= str_starts_with($uri, 'admin/gallery') ? 'active' : '' ?>">Galeri</a>
        <a href="<?= site_url('admin/banks') ?>" class="<?= str_starts_with($uri, 'admin/banks') ? 'active' : '' ?>">Rekening bank</a>
        <a href="<?= site_url('admin/rsvps') ?>" class="<?= str_starts_with($uri, 'admin/rsvps') ? 'active' : '' ?>">RSVP</a>
        <a href="<?= site_url('admin/preview') ?>" target="_blank">Pratinjau</a>
    </nav>
</aside>
<div class="admin-workspace">
    <header class="admin-topbar">
        <div class="admin-topbar-title">
            <p class="admin-topbar-kicker">Vows Couple</p>
            <strong><?= esc($pageTitle) ?></strong>
        </div>

        <div class="admin-profile" id="adminProfile">
            <button type="button"
                    class="admin-profile-btn"
                    id="adminProfileBtn"
                    aria-expanded="false"
                    aria-haspopup="menu"
                    aria-controls="adminProfileMenu">
                <span class="admin-avatar" aria-hidden="true"><?= esc($initials) ?></span>
                <span class="admin-profile-meta">
                    <span class="admin-profile-name"><?= esc($adminName) ?></span>
                    <?php if ($adminEmail !== ''): ?>
                        <span class="admin-profile-email"><?= esc($adminEmail) ?></span>
                    <?php endif; ?>
                </span>
                <svg class="admin-profile-caret" viewBox="0 0 20 20" width="16" height="16" aria-hidden="true">
                    <path fill="currentColor" d="M5.5 7.5 10 12l4.5-4.5"/>
                </svg>
            </button>
            <div class="admin-profile-menu" id="adminProfileMenu" role="menu" hidden>
                <a href="<?= site_url('admin/profile') ?>" role="menuitem">Profil</a>
                <a href="<?= site_url('admin/logout') ?>" role="menuitem" class="is-danger">Keluar</a>
            </div>
        </div>
    </header>
    <main class="admin-main">
        <?= $this->renderSection('content') ?>
    </main>
</div>
<?php else: ?>
<main class="admin-main-full">
    <?= $this->renderSection('content') ?>
</main>
<?php endif; ?>
<script>
(() => {
  const sidebar = document.getElementById('adminSidebar');
  const toggle = document.getElementById('sidebarToggle');
  if (sidebar && toggle) {
    toggle.addEventListener('click', () => {
      const open = sidebar.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    });
  }

  const wrap = document.getElementById('adminProfile');
  const btn = document.getElementById('adminProfileBtn');
  const menu = document.getElementById('adminProfileMenu');
  if (wrap && btn && menu) {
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
  }

  const addToggle = document.getElementById('storyAddToggle');
  const addBlock = document.getElementById('story-add');
  const addClose = document.getElementById('storyAddClose');
  if (addToggle && addBlock) {
    const setOpen = (open) => {
      addBlock.hidden = !open;
      addBlock.classList.toggle('is-open', open);
      addToggle.classList.toggle('is-open', open);
      addToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      const tip = addToggle.querySelector('.story-add-tooltip');
      if (tip) {
        tip.textContent = open
          ? (addToggle.dataset.tooltipClose || 'Tutup form tambah cerita')
          : (addToggle.dataset.tooltipAdd || 'Tambah cerita baru');
      }
      if (open) {
        addBlock.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        const first = addBlock.querySelector('input, textarea');
        if (first) first.focus({ preventScroll: true });
      }
    };
    addToggle.addEventListener('click', () => {
      setOpen(addBlock.hidden);
    });
    if (addClose) {
      addClose.addEventListener('click', () => setOpen(false));
    }
  }
})();
</script>
<?= $this->renderSection('scripts') ?>
<script src="<?= base_url('js/image-preview.js') ?>" defer></script>
<?= $this->include('partials/toasts') ?>
</body>
</html>
