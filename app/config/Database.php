<?php
declare(strict_types=1);

namespace App\Config;

use App\Helpers\RegleMetierException;
use PDO;
use PDOException;
use RuntimeException;

/** Connexion PDO unique (singleton) : requêtes préparées natives, exceptions, UTF-8. */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c   = (array) Config::get('database');
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $c['host'], $c['port'], $c['name'], $c['charset']);
            try {
                self::$pdo = new PDO($dsn, (string) $c['user'], (string) $c['password'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,   // vraies requêtes préparées côté serveur
                ]);
            } catch (PDOException $e) {
                // Ne jamais exposer l'hôte ou les identifiants dans le message
                error_log('Connexion BD impossible : ' . $e->getMessage());
                throw new RuntimeException('Connexion à la base de données impossible.');
            }
        }
        return self::$pdo;
    }

    /** Toutes les lignes d'une requête préparée. */
    public static function all(string $sql, array $params = []): array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function row(string $sql, array $params = []): ?array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    public static function val(string $sql, array $params = []): mixed
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        $v = $stmt->fetchColumn();
        return $v === false ? null : $v;
    }

    /** Exécute une écriture et renvoie le nombre de lignes touchées. */
    public static function exec(string $sql, array $params = []): int
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /** Exécute $fn dans une transaction (réutilise celle en cours le cas échéant). */
    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        if ($pdo->inTransaction()) {
            return $fn($pdo);
        }
        $pdo->beginTransaction();
        try {
            $out = $fn($pdo);
            $pdo->commit();
            return $out;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Exécute $fn en détenant un verrou nommé (GET_LOCK). Sert à sérialiser « vérifier les conflits puis écrire » :
     * deux planificateurs ne peuvent pas valider en même temps des séances qui se chevauchent.
     */
    public static function avecVerrou(string $nom, int $delai, callable $fn): mixed
    {
        if ((int) self::val('SELECT GET_LOCK(?, ?)', [$nom, $delai]) !== 1) {
            throw new RegleMetierException('Un autre planificateur enregistre des séances à cet instant. Réessayez dans quelques secondes.');
        }
        try {
            return $fn();
        } finally {
            self::val('SELECT RELEASE_LOCK(?)', [$nom]);
        }
    }
}
