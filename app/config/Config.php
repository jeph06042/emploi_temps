<?php
declare(strict_types=1);

namespace App\Config;

/** Accès aux fichiers de configuration par notation pointée : Config::get('app.session.name'). */
final class Config
{
    private static array $items = [];

    public static function load(string $dir): void
    {
        foreach (['app', 'database', 'menu', 'referentiels'] as $name) {
            self::$items[$name] = require "$dir/$name.php";
        }
        // Surcharge locale (identifiants BD, etc.) : app/config/local.php, non versionné
        $local = "$dir/local.php";
        if (is_file($local)) {
            self::$items = array_replace_recursive(self::$items, (array) require $local);
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }
}
