<?php
declare(strict_types=1);

// Serveur de développement PHP : laisser passer les fichiers statiques
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Helpers\Router;

$router = new Router();
(require BASE_PATH . '/routes/web.php')($router);
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', request_path());
