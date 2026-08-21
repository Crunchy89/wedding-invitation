<?php

namespace App\Services;

/**
 * Tracks failed couple login attempts and temporary lockouts (cache-backed).
 */
class LoginGuardService
{
    public const MAX_ATTEMPTS = 3;

    public const LOCK_SECONDS = 300; // 5 minutes

    /**
     * Wire cache store used for attempt and lockout keys.
     */
    public function __construct(
        protected $cache = null,
    ) {
        $this->cache ??= cache();
    }

    /**
     * Return current lockout and attempt counters for an email/IP pair.
     *
     * @param string $email Couple email
     * @param string $ip Client IP address
     * @return array{locked:bool,retry_after:int,attempts:int,remaining:int}
     */
    public function status(string $email, string $ip): array
    {
        $email = $this->normalizeEmail($email);
        $lockKey = $this->lockKey($email, $ip);
        $failKey = $this->failKey($email, $ip);

        $lockedUntil = (int) ($this->cache->get($lockKey) ?? 0);
        $now         = time();

        if ($lockedUntil > $now) {
            return [
                'locked'      => true,
                'retry_after' => $lockedUntil - $now,
                'attempts'    => self::MAX_ATTEMPTS,
                'remaining'   => 0,
            ];
        }

        $attempts = (int) ($this->cache->get($failKey) ?? 0);

        return [
            'locked'      => false,
            'retry_after' => 0,
            'attempts'    => $attempts,
            'remaining'   => max(0, self::MAX_ATTEMPTS - $attempts),
        ];
    }

    /**
     * Whether the email/IP pair is currently locked out.
     *
     * @param string $email Couple email
     * @param string $ip Client IP address
     * @return bool
     */
    public function isLocked(string $email, string $ip): bool
    {
        return $this->status($email, $ip)['locked'];
    }

    /**
     * Record a failed password attempt. Locks after MAX_ATTEMPTS.
     *
     * @param string $email Couple email
     * @param string $ip Client IP address
     * @return array{locked:bool,retry_after:int,attempts:int,remaining:int}
     */
    public function recordFailure(string $email, string $ip): array
    {
        $email   = $this->normalizeEmail($email);
        $failKey = $this->failKey($email, $ip);
        $lockKey = $this->lockKey($email, $ip);

        $attempts = (int) ($this->cache->get($failKey) ?? 0) + 1;
        $this->cache->save($failKey, $attempts, self::LOCK_SECONDS);

        if ($attempts >= self::MAX_ATTEMPTS) {
            $until = time() + self::LOCK_SECONDS;
            $this->cache->save($lockKey, $until, self::LOCK_SECONDS);

            return [
                'locked'      => true,
                'retry_after' => self::LOCK_SECONDS,
                'attempts'    => $attempts,
                'remaining'   => 0,
            ];
        }

        return [
            'locked'      => false,
            'retry_after' => 0,
            'attempts'    => $attempts,
            'remaining'   => max(0, self::MAX_ATTEMPTS - $attempts),
        ];
    }

    /**
     * Clear failure and lock cache keys after a successful login.
     *
     * @param string $email Couple email
     * @param string $ip Client IP address
     * @return void
     */
    public function clear(string $email, string $ip): void
    {
        $email = $this->normalizeEmail($email);
        $this->cache->delete($this->failKey($email, $ip));
        $this->cache->delete($this->lockKey($email, $ip));
    }

    /**
     * Normalize an email for consistent cache keys.
     *
     * @param string $email Raw email
     * @return string
     */
    protected function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    /**
     * Cache key for failed-attempt counters.
     *
     * @param string $email Normalized email
     * @param string $ip Client IP address
     * @return string
     */
    protected function failKey(string $email, string $ip): string
    {
        return 'login_fail_' . md5($email . '|' . $ip);
    }

    /**
     * Cache key for lockout expiry timestamps.
     *
     * @param string $email Normalized email
     * @param string $ip Client IP address
     * @return string
     */
    protected function lockKey(string $email, string $ip): string
    {
        return 'login_lock_' . md5($email . '|' . $ip);
    }
}
