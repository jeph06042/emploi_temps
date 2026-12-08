<?php
declare(strict_types=1);

// Point d'entrée direct de la page de connexion (compatible hébergements sans réécriture d'URL)
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\AuthController;
use App\Helpers\Csrf;

$controller = new AuthController();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    Csrf::check();
    $controller->login();
} else {
    $controller->showLogin();
}
