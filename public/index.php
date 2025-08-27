<?php
// public/index.php - simple router for /register, /login, /logout, /verify, /me
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/controllers/AuthController.php';
require_once __DIR__ . '/../src/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../src/utils/Response.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$path = $_SERVER['PATH_INFO'] ?? parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$body = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$controller = new AuthController();

switch ([$method, rtrim($path, '/')]) {
    case ['POST','/register']:
    case ['POST','/index.php/register']:
        $controller->register($body);
        break;
    case ['POST','/login']:
    case ['POST','/index.php/login']:
        $controller->login($body);
        break;
    case ['POST','/logout']:
    case ['POST','/index.php/logout']:
        // token can be provided in Authorization header or in JSON {token}
        $auth = getallheaders()['Authorization'] ?? '';
        $token = null;
        if (str_starts_with($auth, 'Bearer ')) $token = substr($auth, 7);
        if (!$token && isset($body['token'])) $token = $body['token'];
        $controller->logout($token);
        break;
    case ['GET','/verify']:
    case ['GET','/index.php/verify']:
        $token = $_GET['token'] ?? null;
        $controller->verify($token);
        break;
    case ['GET','/me']:
    case ['GET','/index.php/me']:
        $user = AuthMiddleware::requireAuth();
        $controller->me($user);
        break;
    default:
        Response::json(['routes'=>[
            'POST /register','POST /login','POST /logout','GET /verify?token=...','GET /me (Bearer token)'
        ]], 404);
}
