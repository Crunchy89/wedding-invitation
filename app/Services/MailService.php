<?php

namespace App\Services;

use Config\Email as EmailConfig;

/**
 * Sends transactional emails (credentials, password reset) with local file fallback.
 */
class MailService
{
    /**
     * Send couple login credentials after successful payment.
     * Falls back to writing a file under writable/emails when SMTP is not configured.
     *
     * @param array{
     *   to:string,name:string,email:string,password:string,
     *   login_url:string,couple:string,wedding_date:string,order_code:string
     * } $data Credential email payload
     * @return bool Whether the SMTP send succeeded
     */
    public function sendCoupleCredentials(array $data): bool
    {
        $subject = 'Akun pasangan Vows Anda siap digunakan';
        $body    = $this->credentialsBody($data);

        $email = \Config\Services::email();
        $cfg   = config(EmailConfig::class);

        $from = $cfg->fromEmail !== '' ? $cfg->fromEmail : 'noreply@vows.test';
        $name = $cfg->fromName !== '' ? $cfg->fromName : 'Vows';

        $email->setFrom($from, $name);
        $email->setTo($data['to']);
        $email->setSubject($subject);
        $email->setMessage(nl2br(esc($body)));
        $email->setMailType('html');

        $sent = false;
        try {
            $sent = $email->send(false);
        } catch (\Throwable) {
            $sent = false;
        }

        // Always keep a local copy for demo/debug
        $this->writeLocalCopy($data['to'], $subject, $body);

        return $sent;
    }

    /**
     * Send a password-reset link email to a couple account.
     *
     * @param array{to:string,name:string,reset_url:string,minutes:int} $data Reset email payload
     * @return bool Whether the SMTP send succeeded
     */
    public function sendPasswordReset(array $data): bool
    {
        $subject = 'Reset kata sandi akun pasangan Vows Anda';
        $body    = $this->resetBody($data);

        $email = \Config\Services::email();
        $cfg   = config(EmailConfig::class);

        $from = $cfg->fromEmail !== '' ? $cfg->fromEmail : 'noreply@vows.test';
        $name = $cfg->fromName !== '' ? $cfg->fromName : 'Vows';

        $email->setFrom($from, $name);
        $email->setTo($data['to']);
        $email->setSubject($subject);
        $email->setMessage(nl2br(esc($body)));
        $email->setMailType('html');

        $sent = false;
        try {
            $sent = $email->send(false);
        } catch (\Throwable) {
            $sent = false;
        }

        $this->writeLocalCopy($data['to'], $subject, $body);

        return $sent;
    }

    /**
     * Build the plain-text body for couple credential emails.
     *
     * @param array<string, mixed> $data Credential fields used in the template
     * @return string
     */
    protected function credentialsBody(array $data): string
    {
        return <<<TXT
Halo {$data['name']},

Terima kasih telah memesan undangan Vows untuk {$data['couple']} ({$data['wedding_date']}).
Pembayaran untuk pesanan {$data['order_code']} berhasil.

Masuk untuk mengelola undangan Anda:
{$data['login_url']}

Nama pengguna (email): {$data['email']}
Kata sandi: {$data['password']}

Akun Anda tetap aktif hingga tanggal pernikahan. Setelah tanggal tersebut, login dinonaktifkan.

Dengan penuh kasih,
Vows
TXT;
    }

    /**
     * Build the plain-text body for password-reset emails.
     *
     * @param array{to:string,name:string,reset_url:string,minutes:int} $data Reset fields used in the template
     * @return string
     */
    protected function resetBody(array $data): string
    {
        return <<<TXT
Halo {$data['name']},

Kami menerima permintaan untuk mereset kata sandi akun pasangan Vows Anda.

Buka tautan ini untuk memilih kata sandi baru (berlaku {$data['minutes']} menit):
{$data['reset_url']}

Jika Anda tidak meminta ini, Anda dapat mengabaikan email ini.

Dengan penuh kasih,
Vows
TXT;
    }

    /**
     * Persist a local debug copy of an outbound email under writable/emails.
     *
     * @param string $to Recipient address
     * @param string $subject Email subject
     * @param string $body Plain-text body
     * @return void
     */
    protected function writeLocalCopy(string $to, string $subject, string $body): void
    {
        $dir = WRITEPATH . 'emails';
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $file = $dir . '/' . date('Ymd_His') . '_' . preg_replace('/[^a-z0-9]+/i', '_', $to) . '.txt';
        @file_put_contents($file, "To: {$to}\nSubject: {$subject}\n\n{$body}\n");
    }
}
