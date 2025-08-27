<?php
// src/services/UserService.php
require_once __DIR__ . '/../database/Database.php';

class UserService {
    private PDO $pdo;
    public function __construct() { $this->pdo = Database::conn(); }

    public function findByEmail(string $email): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email'=>$email]);
        $u = $stmt->fetch();
        return $u ?: null;
    }

    public function create(string $full_name, string $email, string $password_hash, string $verification_token): int {
        $stmt = $this->pdo->prepare('INSERT INTO users (full_name, email, password_hash, verification_token) VALUES (:n,:e,:p,:v)');
        $stmt->execute([':n'=>$full_name, ':e'=>$email, ':p'=>$password_hash, ':v'=>$verification_token]);
        return intval($this->pdo->lastInsertId());
    }

    public function markVerified(string $token): bool {
        $stmt = $this->pdo->prepare('UPDATE users SET is_verified = 1, verification_token = NULL WHERE verification_token = :t');
        $stmt->execute([':t'=>$token]);
        return $stmt->rowCount() > 0;
    }

    public function storeBlacklistedToken(string $token, int $ttl): void {
        $stmt = $this->pdo->prepare('INSERT INTO token_blacklist (token, expires_at) VALUES (:t, DATE_ADD(NOW(), INTERVAL :sec SECOND))');
        $stmt->execute([':t'=>$token, ':sec'=>$ttl]);
    }
}
