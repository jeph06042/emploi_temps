<?php
declare(strict_types=1);

use App\Config\Config;
use App\Helpers\Session;

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', __DIR__);
define('VIEW_PATH', BASE_PATH . '/views');
define('STORAGE_PATH', BASE_PATH . '/storage');

// Autoloader PSR-4 allégé : App\Models\Utilisateur => app/models/Utilisateur.php
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $parts = explode('\\', substr($class, strlen($prefix)));
    $file  = array_pop($parts);
    $dir   = $parts ? strtolower(implode('/', $parts)) . '/' : '';
    $path  = APP_PATH . '/' . $dir . $file . '.php';
    if (is_file($path)) {
        require $path;
    }
});

require APP_PATH . '/helpers/functions.php';

Config::load(APP_PATH . '/config');
date_default_timezone_set((string) Config::get('app.timezone', 'Africa/Douala'));

// Gestion des erreurs : jamais d'affichage en production, journalisation dans storage/logs
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');
ini_set('display_errors', Config::get('app.debug') ? '1' : '0');
error_reporting(E_ALL);

set_exception_handler(static function (Throwable $e): void {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (Config::get('app.debug')) {
        echo '<pre style="padding:1rem;white-space:pre-wrap">' . e((string) $e) . '</pre>';
        return;
    }
    render('errors/500', ['title' => 'Erreur serveur'], 'guest');
});

// En-têtes de sécurité
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

Session::start();
