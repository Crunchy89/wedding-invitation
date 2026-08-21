<?php

namespace App\Services;

use App\Models\UserModel;
use App\Models\WeddingModel;

/**
 * Handles couple and owner authentication, session lifecycle, and lock status.
 */
class AuthService
{
    /**
     * Wire the login guard used for couple lockouts.
     */
    public function __construct(
        protected LoginGuardService $guard = new LoginGuardService(),
    ) {
    }

    /**
     * Attempt couple login with password verification and lockout handling.
     *
     * @param string $email Couple email
     * @param string $password Plain password
     * @param string|null $ip Client IP used for lock tracking (defaults to request IP)
     * @return true|'expired'|'locked'|false Success, expired wedding, locked out, or invalid credentials
     */
    public function attempt(string $email, string $password, ?string $ip = null): bool|string
    {
        $ip = $ip ?: (service('request')->getIPAddress() ?: 'unknown');

        if ($this->guard->isLocked($email, $ip)) {
            return 'locked';
        }

        $user = model(UserModel::class)->findByEmail($email);

        $invalid = function () use ($email, $ip): bool|string {
            $status = $this->guard->recordFailure($email, $ip);

            return $status['locked'] ? 'locked' : false;
        };

        if ($user === null || ! password_verify($password, $user['password'])) {
            return $invalid();
        }

        $role = $user['role'] ?? 'couple';
        if ($role !== 'couple') {
            return $invalid();
        }

        $wedding = model(WeddingModel::class)->findByUserId((int) $user['id']);
        if ($wedding === null) {
            return $invalid();
        }

        if ($wedding->isExpired()) {
            // Do not count expiry as a failed password attempt
            return 'expired';
        }

        $this->guard->clear($email, $ip);

        session()->remove(['owner_logged_in', 'owner_id', 'owner_name', 'owner_email', 'owner_role']);
        session()->set([
            'admin_logged_in' => true,
            'admin_id'        => $user['id'],
            'admin_name'      => $user['name'],
            'admin_email'     => $user['email'],
            'admin_role'      => 'couple',
            'wedding_id'      => $wedding->id,
        ]);

        (new AuditService())->log(
            (int) $wedding->id,
            'auth',
            'login',
            'Pasangan masuk: ' . $user['email'],
            (int) $user['id']
        );

        return true;
    }

    /**
     * Attempt owner (platform admin) login and set owner session keys.
     *
     * @param string $email Owner email
     * @param string $password Plain password
     * @return bool Whether credentials and role are valid
     */
    public function attemptOwner(string $email, string $password): bool
    {
        $user = model(UserModel::class)->findByEmail($email);

        if ($user === null || ! password_verify($password, $user['password'])) {
            return false;
        }

        if (($user['role'] ?? '') !== 'owner') {
            return false;
        }

        session()->remove([
            'admin_logged_in', 'admin_id', 'admin_name', 'admin_email', 'admin_role', 'wedding_id',
        ]);
        session()->set([
            'owner_logged_in' => true,
            'owner_id'        => $user['id'],
            'owner_name'      => $user['name'],
            'owner_email'     => $user['email'],
            'owner_role'      => 'owner',
        ]);

        (new AuditService())->log(
            null,
            'auth',
            'login',
            'Owner masuk: ' . $user['email'],
            (int) $user['id']
        );

        return true;
    }

    /**
     * Establish a session for a user id (owner or non-expired couple).
     *
     * @param int $userId User id to log in as
     * @return void
     */
    public function loginByUserId(int $userId): void
    {
        $user = model(UserModel::class)->find($userId);
        if ($user === null) {
            return;
        }

        if (($user['role'] ?? 'couple') === 'owner') {
            session()->remove([
                'admin_logged_in', 'admin_id', 'admin_name', 'admin_email', 'admin_role', 'wedding_id',
            ]);
            session()->set([
                'owner_logged_in' => true,
                'owner_id'        => $user['id'],
                'owner_name'      => $user['name'],
                'owner_email'     => $user['email'],
                'owner_role'      => 'owner',
            ]);

            return;
        }

        $wedding = model(WeddingModel::class)->findByUserId($userId);
        if ($wedding === null || $wedding->isExpired()) {
            return;
        }

        session()->remove(['owner_logged_in', 'owner_id', 'owner_name', 'owner_email', 'owner_role']);
        session()->set([
            'admin_logged_in' => true,
            'admin_id'        => $user['id'],
            'admin_name'      => $user['name'],
            'admin_email'     => $user['email'],
            'admin_role'      => 'couple',
            'wedding_id'      => $wedding->id,
        ]);
    }

    /**
     * Clear couple and owner session keys.
     *
     * @return void
     */
    public function logout(): void
    {
        session()->remove([
            'admin_logged_in', 'admin_id', 'admin_name', 'admin_email', 'admin_role', 'wedding_id',
            'owner_logged_in', 'owner_id', 'owner_name', 'owner_email', 'owner_role',
        ]);
    }

    /**
     * Whether a couple admin session is active.
     *
     * @return bool
     */
    public function check(): bool
    {
        return (bool) session('admin_logged_in') && session('admin_role') === 'couple';
    }

    /**
     * Whether an owner session is active.
     *
     * @return bool
     */
    public function checkOwner(): bool
    {
        return (bool) session('owner_logged_in') && session('owner_role') === 'owner';
    }

    /**
     * Couple account is active only while wedding date has not passed.
     *
     * @param int|null $userId Couple user id (defaults to session admin_id)
     * @return bool
     */
    public function coupleIsActive(?int $userId = null): bool
    {
        $userId = $userId ?? (int) session('admin_id');
        if ($userId <= 0) {
            return false;
        }

        $wedding = model(WeddingModel::class)->findByUserId($userId);

        return $wedding !== null && ! $wedding->isExpired();
    }

    /**
     * Return login lockout status for an email/IP pair.
     *
     * @param string $email Couple email
     * @param string|null $ip Client IP (defaults to request IP)
     * @return array{locked:bool,retry_after:int,attempts:int,remaining:int}
     */
    public function lockStatus(string $email, ?string $ip = null): array
    {
        $ip = $ip ?: (service('request')->getIPAddress() ?: 'unknown');

        return $this->guard->status($email, $ip);
    }
}
