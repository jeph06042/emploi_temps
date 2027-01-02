<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Config\Database;
use Throwable;

/** Journalisation des opérations sensibles dans la table journal_action. Ne doit jamais bloquer l'application. */
final class Logger
{
    public static function log(string $action, ?string $entite = null, ?int $idEntite = null, array $details = [], ?int $idUtilisateur = null): void
    {
        try {
            $idUtilisateur ??= Auth::id();
            $stmt = Database::pdo()->prepare(
                'INSERT INTO journal_action (id_utilisateur, action, entite, id_entite, details, adresse_ip, user_agent)
                 VALUES (:u, :a, :e, :i, :d, :ip, :ua)'
            );
            $stmt->execute([
                'u'  => $idUtilisateur,
                'a'  => $action,
                'e'  => $entite,
                'i'  => $idEntite,
                'd'  => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
                'ip' => self::ipClient(),
                'ua' => mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
            ]);
        } catch (Throwable $e) {
            error_log('Journal indisponible : ' . $e->getMessage());
        }
    }

    /** Adresse du visiteur, même derrière le proxy interne de l'hébergeur. */
    private static function ipClient(): string
    {
        $directe = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $public  = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;

        // Les en-têtes ne sont lus que si la requête vient d'une adresse interne (proxy)
        if (!filter_var($directe, FILTER_VALIDATE_IP, $public)) {
            $liste = explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
            array_unshift($liste, (string) ($_SERVER['HTTP_X_REAL_IP'] ?? ''));
            foreach (array_reverse($liste) as $ip) { // de droite à gauche : moins falsifiable
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, $public)) {
                    return $ip;
                }
            }
        }
        return client_ip();
    }
}