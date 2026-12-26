<?php
/**
 * Envoi des e-mails et messages WhatsApp en attente + résumé du journal pour les administrateurs.
 * À planifier chaque minute (cron ou Planificateur de tâches Windows) :
 *     php bin/envoyer_notifications.php
 * Un verrou empêche deux exécutions simultanées.
 *
 * Modifications par rapport à la version précédente :
 *  - journalisation de chaque message (OK / ECHEC) avec l'erreur exacte, visible dans storage\worker.log ;
 *  - les e-mails d'un lot partent AVANT les WhatsApp (chaque WhatsApp fait une pause de 4 à 6 s) ;
 *  - une erreur au démarrage (config, base de données) est affichée au lieu de disparaître en silence ;
 *  - le verrou MySQL est pris dans le try : il est toujours libéré ;
 *  - canal inconnu : échec explicite au lieu d'un envoi WhatsApp par défaut.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    // En production, le worker peut être déclenché par GitHub Actions via une URL protégée.
    // Le secret est stocké dans EthioDeploy (CRON_SECRET), jamais dans le dépôt Git.
    $secret = (string) (getenv('CRON_SECRET') ?: '');
    $authorization = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
    $methode = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

    if ($methode !== 'POST' || $secret === '' || !hash_equals('Bearer ' . $secret, $authorization)) {
        http_response_code(403);
        exit("Accès refusé.\n");
    }

    header('Content-Type: text/plain; charset=utf-8');
    ignore_user_abort(true); // le traitement continue même si GitHub coupe la connexion
    @set_time_limit(120);
}

$racine = dirname(__DIR__);

// Chargement automatique : App\Models\Envoi -> app/models/Envoi.php
spl_autoload_register(static function (string $classe) use ($racine): void {
    if (!str_starts_with($classe, 'App\\')) {
        return;
    }
    $segments = explode('\\', substr($classe, 4));
    $fichier  = array_pop($segments);
    $chemin   = $racine . '/app/' . strtolower(implode('/', $segments)) . '/' . $fichier . '.php';
    if (is_file($chemin)) {
        require $chemin;
    }
});

use App\Config\Config;
use App\Config\Database;
use App\Helpers\Messagerie;
use App\Models\Envoi;

/** Une ligne de log horodatée sur la sortie standard (redirigée vers storage\worker.log par la tâche planifiée). */
function journaliser(string $message): void
{
    echo '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
}

$verrouPris = false;

try {
    Config::load($racine . '/app/config');
    date_default_timezone_set((string) Config::get('app.timezone', 'Africa/Douala'));

    if ((int) Database::val('SELECT GET_LOCK(?, 0)', ['edt_envoi']) !== 1) {
        exit(0); // une autre exécution est en cours
    }
    $verrouPris = true;
} catch (Throwable $e) {
    journaliser('ERREUR AU DÉMARRAGE : ' . $e->getMessage());
    exit(1);
}

$debut   = time();
$budget  = (int) Config::get('app.notifications.duree_max_s', 50);
if (PHP_SAPI !== 'cli') {
    $budget = min($budget, 40); // en HTTP, nginx coupe à 60 s : on garde de la marge
}
$maxTent = (int) Config::get('app.notifications.max_tentatives', 3);
$pauseWa = (int) Config::get('app.notifications.pause_whatsapp_s', 4);
$envoyes = 0;
$echecs  = 0;

try {
    try {
        $r = Envoi::diffuserReponses();
        if ($r > 0) {
            journaliser("réponses de disponibilité : $r mise(s) en file");
        }
    } catch (Throwable $e) {
        journaliser('ERREUR diffusion des réponses : ' . $e->getMessage());
        error_log('Diffusion des réponses : ' . $e->getMessage());
    }
    try {
        $rappels = \App\Models\DemandeDisponibilite::rappelerResponsables();
        if ($rappels > 0) {
            journaliser("disponibilités : $rappels rappel(s) au responsable");
        }
    } catch (Throwable $e) {
        journaliser('ERREUR rappel des disponibilités : ' . $e->getMessage());
        error_log('Rappel des disponibilités : ' . $e->getMessage());
    }
    try {
        $n = Envoi::resumeJournal();
        if ($n > 0) {
            journaliser("journal : $n ligne(s) résumée(s) pour les administrateurs");
        }
    } catch (Throwable $e) {
        journaliser('ERREUR résumé du journal : ' . $e->getMessage());
        error_log('Résumé du journal : ' . $e->getMessage());
    }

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
                journaliser("OK     #$id {$m['canal']} -> {$m['destinataire']}");
            } catch (Throwable $e) {
                Envoi::marquerEchec($id, $e->getMessage(), $maxTent);
                $echecs++;
                journaliser("ECHEC  #$id {$m['canal']} -> {$m['destinataire']} : " . $e->getMessage());
                error_log("Envoi #$id ({$m['canal']}) : " . $e->getMessage());
            }
        }
    }
} catch (Throwable $e) {
    journaliser('ERREUR FATALE : ' . $e->getMessage());
    error_log('Envoi des notifications : ' . $e->getMessage());
    exit(1);
} finally {
    if ($verrouPris) {
        try {
            Database::val('SELECT RELEASE_LOCK(?)', ['edt_envoi']);
        } catch (Throwable $e) {
            // le verrou MySQL est de toute façon libéré à la fermeture de la connexion
        }
    }
}

if ($envoyes || $echecs) {
    journaliser("terminé : $envoyes envoyé(s), $echecs échec(s)");
}