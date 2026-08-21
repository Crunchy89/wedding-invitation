<?php
/** @var \App\Entities\Wedding $wedding */
$w = $wedding;
$guestName = trim((string) ($guestName ?? ''));
$stories = $stories ?? [];
$events = $events ?? [];
$galleries = $galleries ?? [];
$banks = $banks ?? [];

$dateObj = $w->wedding_date instanceof \CodeIgniter\I18n\Time
    ? $w->wedding_date
    : \CodeIgniter\I18n\Time::parse((string) $w->wedding_date);
$isoDate = $dateObj->format('Y-m-d') . 'T18:00:00';

$hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$idDate = $hari[(int) $dateObj->format('w')] . ', ' . $dateObj->format('j') . ' ' . $bulan[(int) $dateObj->format('n')] . ' ' . $dateObj->format('Y');

$saveEvent = ! empty($events) ? $events[count($events) - 1] : null;
$inviteLine = trim((string) ($w->hero_subtitle ?: 'We invite you to celebrate our love'));
$coupleName = $w->coupleName();
$saveTitle = $inviteLine . ' — ' . $coupleName;
$inviteUrl = site_url('i/' . $w->slug);
$saveDetails = $inviteLine . "\n" . $coupleName . "\n\nUndangan: " . $inviteUrl;
if ($saveEvent) {
    $googleCalUrl = google_calendar_url(
        $saveTitle,
        (string) $saveEvent['event_date'],
        $saveEvent['start_time'] ?? null,
        $saveEvent['end_time'] ?? null,
        $saveDetails,
        trim(($saveEvent['venue'] ?? '') . ', ' . ($saveEvent['address'] ?? ''), ' ,')
    );
} else {
    $googleCalUrl = google_calendar_url($saveTitle, $dateObj->format('Y-m-d'), null, null, $saveDetails);
}

$coverImage = $w->cover_image
    ?: demo_image('1606800052052');
$musicUrl = \App\Services\InviteEditorService::resolveMusicUrl($w);

$formatEventDate = static function (string $ymd) use ($hari, $bulan): string {
    $ts = strtotime($ymd);
    return $hari[(int) date('w', $ts)] . ', ' . date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
};

$storyRows = $stories;
$showStory = $w->showsSection('story') && ! empty($storyRows);
$themeKey = $themeKey ?? $w->themeKey();
?>
