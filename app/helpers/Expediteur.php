<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Config\Config;
use App\Config\Database;
use App\Models\Envoi;
use RuntimeException;
use Throwable;

/**
 * Vide la file d'envoi. Utilisé par le worker (bin/envoyer_notifications.php) et, juste après la réponse
 * à une page web, par planifier() : les messages partent sans attendre la tâche planifiée.
 */
final class Expediteur
{
    private static bool $planifie = false;

    /** Demande l'envoi dès que la page aura répondu (sans effet en ligne de commande). */
    public static function planifier(): void
    {
        if (self::$planifie || PHP_SAPI === 'cli') {
            return;
        }
        self::$planifie = true;
        register_shutdown_function([self::class, 'apresReponse']);
    }

    public static function apresReponse(): void
    {
        ignore_user_abort(true);
        @set_time_limit(90);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close(); // sinon la page suivante attendrait la fin des envois
        }
        // Libère le navigateur avant de commencer les envois
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        } else {
            if (!headers_sent() && http_response_code() >= 300 && http_response_code() < 400) {
                header('Connection: close');
                header('Content-Length: 0');
            }
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
            flush();
        }

        $verrou = false;
        try {
            // Même verrou que le worker : jamais deux envois du même message
            $verrou = (int) Database::val('SELECT GET_LOCK(?, 0)', ['edt_envoi']) === 1;
            if (!$verrou) {
                return;
            }
            Envoi::diffuserReponses();
            self::envoyerLots(time(), 40, static function (string $ligne): void {
                if (str_starts_with($ligne, 'ECHEC')) {
                    error_log('Envoi immédiat : ' . strtok($ligne, ' ') . ' (détail dans envoi_notification)');
                }
            });
        } catch (Throwable $e) {
            error_log('Envoi immédiat : ' . $e->getMessage()); // la tâche planifiée reprendra
        } finally {
            if ($verrou) {
                Database::val('SELECT RELEASE_LOCK(?)', ['edt_envoi']);
            }
        }
    }

    /** @return array{0:int,1:int} envoyés, échecs */
    public static function envoyerLots(int $debut, int $budget, callable $log): array
    {
        $maxTent = (int) Config::get('app.notifications.max_tentatives', 3);
        $pauseWa = (int) Config::get('app.notifications.pause_whatsapp_s', 4);
        $envoyes = 0;
        $echecs  = 0;

    $dernier = 0;
    while (time() - $debut < $budget) {
        $lot = Envoi::prochains($dernier, 20, $maxTent);
        if (!$lot) {
            break;
        }

        // Curseur = plus grand id du lot. Si le budget de temps coupe l'exécution, les messages
        // non traités restent EN_ATTENTE et seront repris à la minute suivante (le curseur repart de 0).
        $dernier = max(array_map(static fn(array $m): int => (int) $m['id_envoi'], $lot));

        // E-mails d'abord, WhatsApp ensuite (tri stable : l'ordre d'id est conservé dans chaque canal).
        usort($lot, static fn(array $a, array $b): int => ($a['canal'] === 'EMAIL' ? 0 : 1) <=> ($b['canal'] === 'EMAIL' ? 0 : 1));

    foreach ($lot as $m) {
            if (time() - $debut >= $budget) {
                break 2;
            }
            $id = (int) $m['id_envoi'];
            try {
                if ($m['canal'] === 'EMAIL') {
                    Messagerie::email($m['destinataire'], $m['sujet'], $m['corps']);
                    usleep(300000);
                } elseif ($m['canal'] === 'SMS') {
                    Messagerie::sms($m['destinataire'], $m['corps']);
                    sleep(2); // évite les rafales côté téléphone et opérateur
                } elseif ($m['canal'] === 'WHATSAPP') {
                    Messagerie::whatsapp($m['destinataire'], $m['corps']);
                    sleep(max(1, $pauseWa) + random_int(0, 2)); // cadence « humaine » : limite le risque de blocage du numéro
                } else {
                    throw new RuntimeException('Canal inconnu : ' . $m['canal']);
                }
                Envoi::marquerEnvoye($id);
                $envoyes++;
                $log("OK     #$id {$m['canal']} -> {$m['destinataire']}");
            } catch (Throwable $e) {
                Envoi::marquerEchec($id, $e->getMessage(), $maxTent);
                $echecs++;
                $log("ECHEC  #$id {$m['canal']} -> {$m['destinataire']} : " . $e->getMessage());
                error_log("Envoi #$id ({$m['canal']}) : " . $e->getMessage());
            }
        }
    }

        return [$envoyes, $echecs];
    }
}
