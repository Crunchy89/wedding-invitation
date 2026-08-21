<?php
/**
 * @var string $backUrl
 * @var string $backLabel
 */
$backUrl   = $backUrl ?? site_url('/');
$backLabel = $backLabel ?? 'Kembali';
?>
<a href="<?= esc($backUrl) ?>" class="auth-back" aria-label="<?= esc($backLabel) ?>" title="<?= esc($backLabel) ?>">
    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">
        <path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/>
    </svg>
</a>
