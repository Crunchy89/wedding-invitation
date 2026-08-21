<?php
$toasts = [];

if ($success = session()->getFlashdata('success')) {
    $toasts[] = ['type' => 'success', 'message' => (string) $success];
}

if ($error = session()->getFlashdata('error')) {
    $toasts[] = ['type' => 'error', 'message' => (string) $error];
}

if ($errors = session()->getFlashdata('errors')) {
    $list = is_array($errors) ? array_values($errors) : [(string) $errors];
    $toasts[] = [
        'type'     => 'error',
        'message'  => count($list) === 1 ? $list[0] : $list,
        'duration' => 6500,
    ];
}
?>
<link rel="stylesheet" href="<?= base_url('css/toast.css') ?>">
<script>
  window.__FLASH_TOASTS = <?= json_encode($toasts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= base_url('js/toast.js') ?>" defer></script>
