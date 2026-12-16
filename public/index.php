<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Ho_Chi_Minh');

if (PHP_SAPI === 'cli-server') {
    $requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    if ($requestPath === '/favicon.ico' && is_file(__DIR__ . '/favicon.svg')) {
        header('Content-Type: image/svg+xml');
        header('Cache-Control: public, max-age=86400');
        readfile(__DIR__ . '/favicon.svg');
        exit;
    }
    $publicRoot = realpath(__DIR__);
    $publicFile = $publicRoot !== false ? realpath($publicRoot . $requestPath) : false;
    if ($requestPath !== '/' && $publicFile !== false && $publicRoot !== false
        && str_starts_with($publicFile, $publicRoot . DIRECTORY_SEPARATOR)
        && is_file($publicFile)
        && pathinfo($publicFile, PATHINFO_EXTENSION) !== 'php') {
        return false;
    }
}


$hostingPath = dirname(__DIR__) . '/private/hotel';

define(
    'BASE_PATH',
    is_dir($hostingPath . '/app')
        ? $hostingPath
        : dirname(__DIR__)
);

$scriptDir = PHP_SAPI === 'cli-server'
    ? ''
    : str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$requestUriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($scriptDir !== '' && str_ends_with($scriptDir, '/public') && !str_starts_with($requestUriPath, $scriptDir . '/') && $requestUriPath !== $scriptDir) {
    $scriptDir = substr($scriptDir, 0, -strlen('/public'));
}
define('BASE_URL', ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/'));

function asset_url(?string $path, string $default = 'assets/images/hotel-banner.png'): string
{
    $path = trim((string)$path);
    if ($path === '') {
        $path = $default;
    }

    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
        return $path;
    }

    $cleanPath = ltrim($path, '/\\');
    $fullPath = __DIR__ . '/' . $cleanPath;

    $version = '';
    if (is_file($fullPath)) {
        $version = '?v=' . filemtime($fullPath);
    }

    return BASE_URL . '/' . $cleanPath . $version;
}

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

require BASE_PATH . '/app/Core/Database.php';
require BASE_PATH . '/app/Core/Controller.php';
require BASE_PATH . '/app/Core/Model.php';
require BASE_PATH . '/app/Core/Router.php';
require BASE_PATH . '/app/Core/Auth.php';
require BASE_PATH . '/app/Core/Csrf.php';

spl_autoload_register(function (string $class): void {
    $directories = [
        BASE_PATH . '/app/Core/',
        BASE_PATH . '/app/Models/',
        BASE_PATH . '/app/Controllers/',
    ];
    foreach ($directories as $dir) {
        $file = $dir . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

require BASE_PATH . '/app/Models/Dashboard.php';
require BASE_PATH . '/app/Models/Booking.php';
require BASE_PATH . '/app/Models/Hotel.php';
require BASE_PATH . '/app/Models/RoomType.php';
require BASE_PATH . '/app/Models/Room.php';
require BASE_PATH . '/app/Models/Customer.php';
require BASE_PATH . '/app/Models/Payment.php';
require BASE_PATH . '/app/Controllers/AuthController.php';
require BASE_PATH . '/app/Controllers/DashboardController.php';
require BASE_PATH . '/app/Controllers/BookingController.php';
require BASE_PATH . '/app/Controllers/HotelController.php';
require BASE_PATH . '/app/Controllers/RoomTypeController.php';
require BASE_PATH . '/app/Controllers/RoomController.php';
require BASE_PATH . '/app/Controllers/CustomerController.php';
require BASE_PATH . '/app/Controllers/PaymentController.php';

$router = new Router();
require BASE_PATH . '/routes/web.php';
$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
