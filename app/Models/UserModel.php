<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists application user accounts (couples, admins) and auth lookups.
 */
class UserModel extends Model
{
    protected $table         = 'users';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['name', 'email', 'password', 'role', 'is_active'];

    /**
     * Find a user by email address.
     *
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $row = $this->where('email', $email)->first();

        return is_array($row) ? $row : null;
    }

    /**
     * Find a couple-role user by email address.
     *
     * @return array<string, mixed>|null
     */
    public function findCoupleByEmail(string $email): ?array
    {
        $row = $this->where('email', $email)->where('role', 'couple')->first();

        return is_array($row) ? $row : null;
    }

    /**
     * Whether any user already uses the given email.
     */
    public function emailExists(string $email): bool
    {
        return $this->where('email', $email)->first() !== null;
    }

    /**
     * Count users with the couple role.
     */
    public function countCouples(): int
    {
        return $this->where('role', 'couple')->countAllResults();
    }

    /**
     * Count couple users created within an inclusive datetime range.
     */
    public function countCouplesBetween(string $from, string $to): int
    {
        return $this->where('role', 'couple')
            ->where('created_at >=', $from)
            ->where('created_at <=', $to)
            ->countAllResults();
    }
}
