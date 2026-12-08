<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;

/**
 * Routeur minimal. Chaque route déclare : méthode, chemin ({id} accepté), contrôleur et options
 *   'auth'  => false pour une route publique (défaut : true)
 *   'roles' => ['ADMIN', ...] pour restreindre l'accès (contrôlé côté serveur)
 *   'args'  => [...] paramètres fixes transmis au contrôleur (ex. le nom d'un référentiel)
 * Toute requête POST passe par la vérification CSRF.
 */
final class Router
{
    private array $routes = [];

    public function get(string $path, array $handler, array $options = []): void
    {
        $this->add('GET', $path, $handler, $options);
    }

    public function post(string $path, array $handler, array $options = []): void
    {
        $this->add('POST', $path, $handler, $options);
    }

    private function add(string $method, string $path, array $handler, array $options): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[0-9]+)', $path) . '$#';
        $this->routes[] = compact('method', 'regex', 'handler', 'options');
    }

    public function dispatch(string $method, string $path): void
    {
        $pathMatched = false;
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $method) {
                continue;
            }
            $opts   = $route['options'];
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            $params = array_map(static fn ($v) => ctype_digit($v) ? (int) $v : $v, $params) + ($opts['args'] ?? []);

            if ($method === 'POST') {
                Csrf::check();
            }
            if (($opts['auth'] ?? true) === true) {
                AuthMiddleware::handle();
                if (!empty($opts['roles'])) {
                    RoleMiddleware::handle(...$opts['roles']);
                }
            }
            [$class, $action] = $route['handler'];
            (new $class())->$action($params);
            return;
        }
        abort($pathMatched ? 405 : 404);
    }
}
