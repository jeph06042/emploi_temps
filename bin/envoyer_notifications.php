<?php
/**
 * Envoi des e-mails et messages WhatsApp en attente + résumé du journal pour les administrateurs.
 * À planifier chaque minute (cron ou Planificateur de tâches Windows) :
 *     php bin/envoyer_notifications.php
 * Un verrou empêche deux exécutions simultanées.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script réservé à la ligne de commande.');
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

Config::load($racine . '/app/config');
date_default_timezone_set((string) Config::get('app.timezone', 'Africa/Douala'));

if ((int) Database::val('SELECT GET_LOCK(?, 0)', ['edt_envoi']) !== 1) {
    exit(0); // une autre exécution est en cours
}

$debut   = time();
$budget  = (int) Config::get('app.notifications.duree_max_s', 50);
$maxTent = (int) Config::get('app.notifications.max_tentatives', 3);
$pauseWa = (int) Config::get('app.notifications.pause_whatsapp_s', 4);
$envoyes = 0;
$echecs  = 0;

try {
    try {
        $n = Envoi::resumeJournal();
        if ($n > 0) {
            echo date('c') . " journal : $n ligne(s) résumée(s) pour les administrateurs\n";
        }
    } catch (Throwable $e) {
        error_log('Résumé du journal : ' . $e->getMessage());
    }

    $dernier = 0;
    while (time() - $debut < $budget) {
        $lot = Envoi::prochains($dernier, 20, $maxTent);
        if (!$lot) {
            break;
        }
        foreach ($lot as $m) {
            if (time() - $debut >= $budget) {
                break 2;
            }
            $dernier = (int) $m['id_envoi'];
            try {
                if ($m['canal'] === 'EMAIL') {
                    Messagerie::email($m['destinataire'], $m['sujet'], $m['corps']);
                    usleep(300000);
                } else {
                    Messagerie::whatsapp($m['destinataire'], $m['corps']);
                    sleep(max(1, $pauseWa) + random_int(0, 2)); // cadence « humaine » : limite le risque de blocage du numéro
                }
                Envoi::marquerEnvoye($dernier);
                $envoyes++;
            } catch (Throwable $e) {
                Envoi::marquerEchec($dernier, $e->getMessage(), $maxTent);
                $echecs++;
                error_log("Envoi #$dernier ({$m['canal']}) : " . $e->getMessage());
            }
        }
    }
} finally {
    Database::val('SELECT RELEASE_LOCK(?)', ['edt_envoi']);
}

if ($envoyes || $echecs) {
    echo date('c') . " envoyés : $envoyes, échecs : $echecs\n";
}
