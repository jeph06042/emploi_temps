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
                'ip' => client_ip(),
                'ua' => mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
            ]);
        } catch (Throwable $e) {
            error_log('Journal indisponible : ' . $e->getMessage());
        }
    }
}
