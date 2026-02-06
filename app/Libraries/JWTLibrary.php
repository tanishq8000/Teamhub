<?php

namespace App\Libraries;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

/**
 * JWT Library for token generation and validation
 */
class JWTLibrary
{
    private string $secret;
    private string $algorithm;
    private int $expiry;

    public function __construct()
    {
        $this->secret = getenv('jwt.secret') ?: 'your-secret-key-change-this-in-production';
        $this->algorithm = getenv('jwt.algorithm') ?: 'HS256';
        $this->expiry = (int) (getenv('jwt.expiry') ?: 86400); // 24 hours default
    }

    /**
     * Generate JWT token for a user
     *
     * @param int $userId
     * @param string $email
     * @param array $additionalData
     * @return string
     */
    public function generateToken(int $userId, string $email, array $additionalData = []): string
    {
        $issuedAt = time();
        $expirationTime = $issuedAt + $this->expiry;

        $payload = array_merge([
            'iat' => $issuedAt,
            'exp' => $expirationTime,
            'user_id' => $userId,
            'email' => $email,
        ], $additionalData);

        return JWT::encode($payload, $this->secret, $this->algorithm);
    }

    /**
     * Validate and decode JWT token
     *
     * @param string $token
     * @return object|null
     */
    public function validateToken(string $token): ?object
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secret, $this->algorithm));
            return $decoded;
        } catch (Exception $e) {
            log_message('error', 'JWT validation failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Extract token from Authorization header
     *
     * @param string|null $authHeader
     * @return string|null
     */
    public function extractTokenFromHeader(?string $authHeader): ?string
    {
        if (!$authHeader) {
            return null;
        }

        // Expected format: "Bearer <token>"
        if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
