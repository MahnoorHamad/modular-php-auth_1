<?php
// src/middleware/AuthMiddleware.php
require_once __DIR__ . '/../utils/JWT.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../database/Database.php';

class AuthMiddleware {
    public static function requireAuth(): array {
        $headers = getallheaders();
        $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        if (!str_starts_with($auth, 'Bearer ')) {
            Response::json(['error' => 'Authorization header missing or invalid'], 401);
        }
        $token = substr($auth, 7);
        // Check blacklist
        $pdo = Database::conn();
        $stmt = $pdo->prepare('SELECT 1 FROM token_blacklist WHERE token = :t AND expires_at > NOW()');
        $stmt->execute([':t'=>$token]);
        if ($stmt->fetch()) {
            Response::json(['error'=>'Token is invalidated'], 401);
        }
        try {
            $payload = JWT::decode($token, APP_KEY);
            return $payload;
        } catch (Exception $e) {
            Response::json(['error'=>$e->getMessage()], 401);
        }
    }
}
