<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;
use CodeIgniter\I18n\Time;

class Wedding extends Entity
{
    protected $dates = ['wedding_date', 'published_at', 'created_at', 'updated_at'];
    protected $casts = [
        'id'                     => 'integer',
        'user_id'                => 'integer',
        'pricing_plan_id'        => 'integer',
        'invite_template_id'     => 'integer',
        'is_template'            => 'integer',
        'cloned_from_wedding_id' => 'integer',
        'guest_capacity'         => 'integer',
        'is_published'           => 'integer',
    ];

    public const SECTION_KEYS = [
        'opening' => 'Pembuka',
        'couple'  => 'Mempelai',
        'events'  => 'Acara',
        'story'   => 'Cerita',
        'gallery' => 'Galeri',
        'rsvp'    => 'Kehadiran',
        'gift'    => 'Hadiah',
        'wishes'  => 'Ucapan',
    ];

    public function coupleName(): string
    {
        return trim($this->groom_name . ' & ' . $this->bride_name);
    }

    public function isTemplate(): bool
    {
        return (int) ($this->is_template ?? 0) === 1;
    }

    /** Visual theme / layout key for invite CSS + view. */
    public function themeKey(): string
    {
        $key = strtolower(trim((string) ($this->theme_key ?? 'garden')));
        $allowed = ['garden', 'ivory', 'dusk', 'sakura', 'midnight'];

        return in_array($key, $allowed, true) ? $key : 'garden';
    }

    /** Which invite view file to render (different layouts per template). */
    public function inviteView(): string
    {
        return match ($this->themeKey()) {
            'ivory'    => 'invite/show_ivory',
            'dusk'     => 'invite/show_dusk',
            'sakura'   => 'invite/show_sakura',
            'midnight' => 'invite/show_midnight',
            default    => 'invite/show',
        };
    }

    public function inviteStylesheet(): string
    {
        return match ($this->themeKey()) {
            'ivory'    => 'css/invite-ivory.css',
            'dusk'     => 'css/invite-dusk.css',
            'sakura'   => 'css/invite-sakura.css',
            'midnight' => 'css/invite-midnight.css',
            default    => 'css/invite.css',
        };
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function weddingDateString(): string
    {
        if ($this->wedding_date instanceof Time) {
            return $this->wedding_date->format('Y-m-d');
        }

        return substr((string) $this->wedding_date, 0, 10);
    }

    /** Invitation is past the wedding calendar day. */
    public function isExpired(): bool
    {
        return $this->weddingDateString() < date('Y-m-d');
    }

    public function isLive(): bool
    {
        return (int) $this->is_published === 1 && ! $this->isExpired();
    }

    public function canPublish(): bool
    {
        return $this->isPaid()
            && (int) $this->is_published !== 1
            && ! $this->isExpired();
    }

    public function publicStatusLabel(): string
    {
        if ($this->isExpired()) {
            return 'Kadaluarsa';
        }
        if ((int) $this->is_published === 1) {
            return 'Terbit';
        }

        return 'Draf';
    }

    /** @return array<string,bool> */
    public function sectionFlags(): array
    {
        $defaults = array_fill_keys(array_keys(self::SECTION_KEYS), true);
        $raw      = $this->attributes['invite_sections'] ?? null;

        if (! is_string($raw) || trim($raw) === '') {
            return $defaults;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        foreach ($defaults as $key => $on) {
            if (array_key_exists($key, $decoded)) {
                $defaults[$key] = (bool) $decoded[$key];
            }
        }

        return $defaults;
    }

    public function showsSection(string $key): bool
    {
        return $this->sectionFlags()[$key] ?? true;
    }

    public function groomPhotoUrl(): string
    {
        return $this->groom_photo
            ?: demo_image('1507003211169');
    }

    public function bridePhotoUrl(): string
    {
        return $this->bride_photo
            ?: demo_image('1494790108377');
    }

    /** Full couple photo in wedding attire. */
    public function couplePhotoUrl(): string
    {
        return $this->couple_photo
            ?: demo_image('1563808599481');
    }

    public function groomBioText(): string
    {
        return trim((string) ($this->groom_bio ?: 'Putra dari keluarga besar'));
    }

    public function brideBioText(): string
    {
        return trim((string) ($this->bride_bio ?: 'Putri dari keluarga besar'));
    }

    /**
     * SEO / social share fields for the public invitation page.
     * Prefers couple wedding-dress photo and wedding-focused copy.
     *
     * @return array{
     *   title:string,description:string,keywords:string,author:string,
     *   ogTitle:string,ogImage:string,ogImageAlt:string,canonicalUrl:string
     * }
     */
    public function inviteSeo(?string $canonicalUrl = null): array
    {
        $couple = $this->coupleName();
        $date   = $this->weddingDateString();
        $ts     = strtotime($date) ?: time();
        $bulan  = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $idDate = date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);

        $subtitle = trim((string) ($this->hero_subtitle ?: ''));
        if ($subtitle === '') {
            $subtitle = 'Dengan penuh sukacita kami mengundang Anda merayakan hari bahagia kami.';
        }

        $title = trim((string) ($this->hero_title ?: ''));
        if ($title === '') {
            $title = 'The Wedding of ' . $couple;
        }

        $pageTitle = $title . ' · Undangan Pernikahan Resmi';
        $description = sprintf(
            'Undangan pernikahan %s dalam busana pengantin. %s Acara berlangsung pada %s. Buka undangan digital untuk detail acara, RSVP, dan ucapan.',
            $couple,
            rtrim($subtitle, '.') . '.',
            $idDate
        );
        if (mb_strlen($description) > 160) {
            $description = mb_substr($description, 0, 157) . '…';
        }

        $ogImage = trim((string) ($this->couple_photo ?: ''));
        if ($ogImage === '') {
            $ogImage = trim((string) ($this->cover_image ?: ''));
        }
        if ($ogImage === '') {
            $ogImage = $this->couplePhotoUrl();
        }
        if ($ogImage !== '' && ! preg_match('#^https?://#i', $ogImage)) {
            $ogImage = base_url(ltrim($ogImage, '/'));
        }

        $canonical = $canonicalUrl ?: site_url('i/' . $this->slug);

        return [
            'title'       => $pageTitle,
            'description' => $description,
            'keywords'    => implode(', ', [
                'undangan pernikahan',
                $couple,
                'busana pengantin',
                'wedding invitation',
                'foto pasangan',
                $idDate,
            ]),
            'author'      => $couple,
            'ogTitle'     => $title . ' — Pernikahan & Busana Pengantin',
            'ogImage'     => $ogImage,
            'ogImageAlt'  => 'Foto ' . $couple . ' dalam busana pengantin',
            'canonicalUrl'=> $canonical,
        ];
    }
}
