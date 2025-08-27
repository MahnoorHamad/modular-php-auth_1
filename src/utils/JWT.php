<?php
// src/utils/JWT.php - minimal HS256 JWT implementation (no external libs)
require_once __DIR__ . '/../../config/config.php';

class JWT {
    private static function b64url_encode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    private static function b64url_decode(string $data): string {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }

    public static function encode(array $payload, string $secret, string $alg = 'HS256'): string {
        $header = ['typ'=>'JWT','alg'=>$alg];
        $segments = [
            self::b64url_encode(json_encode($header)),
            self::b64url_encode(json_encode($payload)),
        ];
        $signing_input = implode('.', $segments);
        $signature = hash_hmac('sha256', $signing_input, $secret, true);
        $segments[] = self::b64url_encode($signature);
        return implode('.', $segments);
    }

    public static function decode(string $jwt, string $secret): array {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new Exception('Invalid token structure');
        }
        [$h, $p, $s] = $parts;
        $header = json_decode(self::b64url_decode($h), true);
        $payload = json_decode(self::b64url_decode($p), true);
        $sig = self::b64url_decode($s);
        $valid = hash_equals($sig, hash_hmac('sha256', $h.'.'.$p, $secret, true));
        if (!$valid) {
            throw new Exception('Invalid signature');
        }
        if (isset($payload['exp']) && time() >= $payload['exp']) {
            throw new Exception('Token expired');
        }
        return $payload;
    }
}
