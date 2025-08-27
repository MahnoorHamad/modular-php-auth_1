<?php
// src/middleware/Validation.php
require_once __DIR__ . '/../utils/Response.php';

class Validation {
    public static function sanitize(string $s): string {
        return trim($s);
    }

    public static function email(string $email): ?string {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Invalid email format';
        }
        return null;
    }

    public static function password_strength(string $password): ?string {
        // min 8 chars, at least one letter and one number
        if (strlen($password) < 8) return 'Password must be at least 8 characters';
        if (!preg_match('/[A-Za-z]/', $password)) return 'Password must contain a letter';
        if (!preg_match('/\d/', $password)) return 'Password must contain a number';
        return null;
    }

    public static function require_fields(array $data, array $fields): ?string {
        foreach ($fields as $f) {
            if (!isset($data[$f]) || $data[$f] === '') return "Missing field: $f";
        }
        return null;
    }
}
