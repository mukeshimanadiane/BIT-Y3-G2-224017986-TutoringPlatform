<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Support/functions.php';
require_once __DIR__ . '/Models/User.php';
require_once __DIR__ . '/Models/Tutor.php';
require_once __DIR__ . '/Models/Session.php';
require_once __DIR__ . '/Controllers/AuthController.php';
require_once __DIR__ . '/Controllers/TutorController.php';
require_once __DIR__ . '/Controllers/SessionController.php';

$secureCookie = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'httponly' => true,
    'secure' => $secureCookie,
    'samesite' => 'Lax',
]);
session_start();
