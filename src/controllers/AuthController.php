<?php
// src/controllers/AuthController.php
require_once __DIR__ . '/../middleware/Validation.php';
require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/JWT.php';
require_once __DIR__ . '/../../config/config.php';

class AuthController {
    private UserService $users;
    public function __construct() { $this->users = new UserService(); }

    public function register(array $input): void {
        $err = Validation::require_fields($input, ['full_name','email','password','confirm_password']);
        if ($err) Response::json(['error'=>$err], 422);

        $full_name = Validation::sanitize($input['full_name']);
        $email = Validation::sanitize($input['email']);
        $password = $input['password'];
        $confirm = $input['confirm_password'];

        if ($msg = Validation::email($email)) Response::json(['error'=>$msg], 422);
        if ($msg = Validation::password_strength($password)) Response::json(['error'=>$msg], 422);
        if ($password !== $confirm) Response::json(['error'=>'Passwords do not match'], 422);

        if ($this->users->findByEmail($email)) {
            Response::json(['error'=>'Email already registered'], 409);
        }
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $verification_token = bin2hex(random_bytes(16));
        $id = $this->users->create($full_name, $email, $hash, $verification_token);

        $verify_link = APP_URL . '/index.php/verify?token=' . $verification_token;
        Response::json([
            'message'=>'Registered successfully. Please verify your email using the link.',
            'verify_link'=>$verify_link,
            'user_id'=>$id
        ], 201);
    }

    public function login(array $input): void {
        $err = Validation::require_fields($input, ['email','password']);
        if ($err) Response::json(['error'=>$err], 422);

        $email = Validation::sanitize($input['email']);
        $password = $input['password'];
        $remember = isset($input['remember']) ? boolval($input['remember']) : false;

        if ($msg = Validation::email($email)) Response::json(['error'=>$msg], 422);
        $user = $this->users->findByEmail($email);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            Response::json(['error'=>'Invalid credentials'], 401);
        }
        if (!(int)$user['is_verified']) {
            Response::json(['error'=>'Email not verified'], 403);
        }

        $ttl = $remember ? JWT_REMEMBER_TTL : JWT_TTL;
        $payload = [
            'sub' => $user['id'],
            'email' => $user['email'],
            'name' => $user['full_name'],
            'iat' => time(),
            'exp' => time() + $ttl
        ];
        $token = JWT::encode($payload, APP_KEY);

        // Remember Me cookie if requested
        if ($remember) {
            setcookie('remember_token', $token, [
                'expires' => time() + $ttl,
                'path' => '/',
                'secure' => false,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        }

        Response::json(['message'=>'Login successful','token'=>$token,'expires_in'=>$ttl]);
    }

    public function logout(?string $token): void {
        if (!$token) Response::json(['error'=>'Token required for logout'], 400);
        // put in blacklist until it would naturally expire
        try {
            $payload = JWT::decode($token, APP_KEY);
            $ttl = max(0, $payload['exp'] - time());
        } catch (Exception $e) {
            // If token already invalid/expired, just respond success
            $ttl = 0;
        }
        $this->users->storeBlacklistedToken($token, $ttl);
        // delete remember cookie
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/');
        }
        Response::json(['message'=>'Logged out successfully']);
    }

    public function verify(?string $token): void {
        if (!$token) Response::json(['error'=>'Verification token missing'], 400);
        $ok = $this->users->markVerified($token);
        if ($ok) {
            Response::json(['message'=>'Email verified. You can now login.']);
        } else {
            Response::json(['error'=>'Invalid or used verification token'], 400);
        }
    }

    public function me(array $authUser): void {
        Response::json(['user'=>$authUser]);
    }
}
