<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Vows') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            fontFamily: {
              display: ['"Cormorant Garamond"', 'Georgia', 'serif'],
              sans: ['Outfit', 'system-ui', 'sans-serif'],
            },
            colors: {
              ink: '#1a120e',
              pine: { DEFAULT: '#c45f2a', deep: '#2b1710', soft: '#e07a3d' },
              mist: '#8a7466',
              leaf: '#f0c27a',
              sand: '#f4ebe3',
              blush: '#efe4d8',
              champagne: '#e8b86d',
              ember: '#8b3a18',
            },
          },
        },
      };
    </script>
    <link rel="stylesheet" href="<?= base_url('css/marketing.css') ?>">
</head>
<body class="font-sans text-ink antialiased bg-sand">
<?= $this->renderSection('content') ?>
<?= $this->include('partials/whatsapp_float') ?>
<script src="<?= base_url('js/marketing.js') ?>"></script>
<?= $this->include('partials/toasts') ?>
</body>
</html>
