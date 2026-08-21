<?php

namespace App\Services;

use App\Models\PasswordResetTokenModel;
use App\Models\UserModel;
use App\Models\WeddingModel;
use RuntimeException;

/**
 * Issues and consumes couple password-reset tokens, sending reset emails.
 */
class PasswordResetService
{
    public const TOKEN_TTL_MINUTES = 60;

    /**
     * Wire user, wedding, token, and mail dependencies.
     */
    public function __construct(
        protected UserModel $users = new UserModel(),
        protected WeddingModel $weddings = new WeddingModel(),
        protected PasswordResetTokenModel $tokens = new PasswordResetTokenModel(),
        protected MailService $mail = new MailService(),
    ) {
    }

    /**
     * Always returns quietly (no email enumeration). Sends mail only for couple accounts.
     *
     * @param string $email Requested account email
     * @return void
     */
    public function requestReset(string $email): void
    {
        $email = strtolower(trim($email));
        $user  = $this->users->findCoupleByEmail($email);

        if ($user === null) {
            return;
        }

        $wedding = $this->weddings->findByUserId((int) $user['id']);
        if ($wedding !== null && $wedding->isExpired()) {
            // Still allow reset email so they can manage account later if needed,
            // but note expiry in the message body.
        }

        // Invalidate previous unused tokens for this email
        $this->tokens
            ->where('email', $email)
            ->where('used_at', null)
            ->set(['used_at' => date('Y-m-d H:i:s')])
            ->update();

        $plain = bin2hex(random_bytes(32));
        $hash  = hash('sha256', $plain);

        $this->tokens->insert([
            'email'      => $email,
            'token_hash' => $hash,
            'expires_at' => date('Y-m-d H:i:s', time() + self::TOKEN_TTL_MINUTES * 60),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $resetUrl = site_url('admin/reset-password/' . $plain);

        $this->mail->sendPasswordReset([
            'to'        => $email,
            'name'      => $user['name'],
            'reset_url' => $resetUrl,
            'minutes'   => self::TOKEN_TTL_MINUTES,
        ]);
    }

    /**
     * Look up an unused, unexpired reset token by its plain value.
     *
     * @param string $plainToken Token from the reset URL
     * @return array{email:string,token_id:int}|null
     */
    public function findValidToken(string $plainToken): ?array
    {
        if ($plainToken === '' || strlen($plainToken) < 32) {
            return null;
        }

        $hash  = hash('sha256', $plainToken);
        $row   = $this->tokens
            ->where('token_hash', $hash)
            ->where('used_at', null)
            ->where('expires_at >=', date('Y-m-d H:i:s'))
            ->first();

        if ($row === null) {
            return null;
        }

        return [
            'email'    => $row['email'],
            'token_id' => (int) $row['id'],
        ];
    }

    /**
     * Set a new password using a valid reset token and invalidate open tokens.
     *
     * @param string $plainToken Token from the reset URL
     * @param string $newPassword New plain password
     * @throws RuntimeException When the token is invalid/expired or the update fails
     * @throws \Throwable Re-thrown after rolling back the transaction
     * @return void
     */
    public function resetPassword(string $plainToken, string $newPassword): void
    {
        $valid = $this->findValidToken($plainToken);
        if ($valid === null) {
            throw new RuntimeException('Tautan reset ini tidak valid atau sudah kedaluwarsa.');
        }

        $user = $this->users->findCoupleByEmail($valid['email']);
        if ($user === null) {
            throw new RuntimeException('Tautan reset ini tidak valid atau sudah kedaluwarsa.');
        }

        $db = db_connect();
        $db->transStart();

        try {
            $this->users->update($user['id'], [
                'password' => password_hash($newPassword, PASSWORD_DEFAULT),
            ]);

            $this->tokens->update($valid['token_id'], [
                'used_at' => date('Y-m-d H:i:s'),
            ]);

            // Invalidate any other open tokens
            $this->tokens
                ->where('email', $valid['email'])
                ->where('used_at', null)
                ->set(['used_at' => date('Y-m-d H:i:s')])
                ->update();

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new RuntimeException('Tidak dapat memperbarui kata sandi.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }
}
