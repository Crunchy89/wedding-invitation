<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light only">
    <meta name="theme-color" content="<?= esc($themeColor ?? '#1e332a', 'attr') ?>">
    <title><?= esc($title ?? 'Undangan Pernikahan') ?></title>
    <?php if (! empty($metaDescription)): ?>
    <meta name="description" content="<?= esc($metaDescription, 'attr') ?>">
    <?php endif; ?>
    <?php if (! empty($metaKeywords)): ?>
    <meta name="keywords" content="<?= esc($metaKeywords, 'attr') ?>">
    <?php endif; ?>
    <meta name="author" content="<?= esc($metaAuthor ?? 'VowsCouple', 'attr') ?>">
    <meta name="robots" content="<?= esc($metaRobots ?? 'index, follow', 'attr') ?>">
    <?php if (! empty($canonicalUrl)): ?>
    <link rel="canonical" href="<?= esc($canonicalUrl, 'attr') ?>">
    <?php endif; ?>

    <!-- Open Graph -->
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="VowsCouple">
    <meta property="og:title" content="<?= esc($ogTitle ?? $title ?? 'Undangan Pernikahan', 'attr') ?>">
    <?php if (! empty($metaDescription)): ?>
    <meta property="og:description" content="<?= esc($metaDescription, 'attr') ?>">
    <?php endif; ?>
    <?php if (! empty($ogImage)): ?>
    <meta property="og:image" content="<?= esc($ogImage, 'attr') ?>">
    <meta property="og:image:alt" content="<?= esc($ogImageAlt ?? ($ogTitle ?? 'Foto mempelai dalam busana pengantin'), 'attr') ?>">
    <?php endif; ?>
    <?php if (! empty($canonicalUrl)): ?>
    <meta property="og:url" content="<?= esc($canonicalUrl, 'attr') ?>">
    <?php endif; ?>

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= esc($ogTitle ?? $title ?? 'Undangan Pernikahan', 'attr') ?>">
    <?php if (! empty($metaDescription)): ?>
    <meta name="twitter:description" content="<?= esc($metaDescription, 'attr') ?>">
    <?php endif; ?>
    <?php if (! empty($ogImage)): ?>
    <meta name="twitter:image" content="<?= esc($ogImage, 'attr') ?>">
    <?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,500,0,0&family=Outfit:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ! empty($inviteCssUrl) ? esc($inviteCssUrl, 'attr') : base_url('css/invite.css') ?>">
    <?php if (empty($inviteCssUrl) && ! empty($inviteCss) && $inviteCss !== 'css/invite.css'): ?>
    <link rel="stylesheet" href="<?= base_url($inviteCss) ?>">
    <?php endif; ?>
</head>
<body class="invite-page <?= ! empty($noCover) ? '' : 'is-locked ' ?>layout-<?= esc($themeKey ?? 'garden', 'attr') ?> theme-<?= esc($themeKey ?? 'garden', 'attr') ?>">
<?= $this->renderSection('content') ?>
<script src="<?= ! empty($inviteJsUrl) ? esc($inviteJsUrl, 'attr') : base_url('js/invite.js') ?>"></script>
<?= $this->include('partials/toasts') ?>
</body>
</html>
