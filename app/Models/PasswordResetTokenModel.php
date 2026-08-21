<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Persists password-reset tokens (hashed) and expiry / usage metadata.
 */
class PasswordResetTokenModel extends Model
{
    protected $table            = 'password_reset_tokens';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = ['email', 'token_hash', 'expires_at', 'used_at', 'created_at'];
    protected $createdField     = 'created_at';
}
