<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Controllers\AuthController;
use App\Controllers\SessionController;
use App\Controllers\TutorController;

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($basePath !== '' && str_starts_with($path, $basePath)) {
    $path = substr($path, strlen($basePath));
}
$route = trim((string) ($_GET['route'] ?? $path), '/');
$pdo = App\Database::connection();

try {
    switch ($route) {
        case '':
        case 'tutors':
            (new TutorController($pdo))->index();
            break;
        case 'api/tutors':
            (new TutorController($pdo))->search();
            break;
        case 'register':
            (new AuthController($pdo))->register();
            break;
        case 'login':
            (new AuthController($pdo))->login();
            break;
        case 'logout':
            (new AuthController($pdo))->logout();
            break;
        case 'profile':
            (new TutorController($pdo))->profile();
            break;
        case 'tutor/delete':
            (new TutorController($pdo))->delete();
            break;
        case 'sessions':
            (new SessionController($pdo))->index();
            break;
        case 'sessions/create':
            (new SessionController($pdo))->create();
            break;
        case 'sessions/update':
            (new SessionController($pdo))->update();
            break;
        case 'sessions/delete':
            (new SessionController($pdo))->delete();
            break;
        case 'sessions/pay':
            (new SessionController($pdo))->pay();
            break;
        case 'sessions/status':
            (new SessionController($pdo))->updateStatus();
            break;
        case 'student':
        case 'dashboard':
            (new SessionController($pdo))->dashboard();
            break;
        default:
            (new TutorController($pdo))->index();
    }
} catch (Throwable $exception) {
    error_log((string) $exception);
    http_response_code(500);
    render('errors/500', ['title' => 'Something went wrong']);
}
