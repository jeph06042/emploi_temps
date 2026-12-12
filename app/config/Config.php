<?php
declare(strict_types=1);

namespace App\Config;
//171c9836cf596cef615cee9eb79cca77f45169770423ab444cb2da89d6b42145
/** Accès aux fichiers de configuration par notation pointée : Config::get('app.session.name'). */
final class Config
{
    private static array $items = [];

    public static function load(string $dir): void
    {
        foreach (['app', 'database', 'menu', 'referentiels'] as $name) {
            self::$items[$name] = require "$dir/$name.php";
        }

        // Configuration de la base : variables d'environnement (production).
        // database.php est une classe (il ne retourne pas de tableau), on définit donc les valeurs ici.
        self::$items['database'] = [
            'host'     => getenv('DB_HOST')     ?: 'localhost',
            'port'     => (int) (getenv('DB_PORT') ?: 3306),
            'name'     => getenv('DB_NAME')     ?: 'emploi_temps',
            'user'     => getenv('DB_USER')     ?: 'root',
            'password' => getenv('DB_PASSWORD') ?: '',
            'charset'  => 'utf8mb4',
        ];

        // Surcharge locale (XAMPP) : app/config/local.php, non versionné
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
