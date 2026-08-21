<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Marketing extends BaseConfig
{
    /** Digits only, country code included (e.g. 6281234567890). */
    public string $whatsappNumber = '6281234567890';

    public string $whatsappMessage = 'Halo Vows, saya ingin bertanya / memesan undangan pernikahan online.';

    public function __construct()
    {
        parent::__construct();

        $this->whatsappNumber  = preg_replace('/\D+/', '', (string) env('marketing.whatsappNumber', $this->whatsappNumber)) ?? $this->whatsappNumber;
        $this->whatsappMessage = (string) env('marketing.whatsappMessage', $this->whatsappMessage);
    }

    public function whatsappUrl(): string
    {
        return 'https://wa.me/' . $this->whatsappNumber
            . '?text=' . rawurlencode($this->whatsappMessage);
    }
}
