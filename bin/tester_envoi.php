<?php
/**
 * Diagnostic des envois — à lancer à la main :
 *   php bin/tester_envoi.php etat                      état de la configuration et de la file d'envoi
 *   php bin/tester_envoi.php email  moi@gmail.com      envoie un e-mail de test
 *   php bin/tester_envoi.php whatsapp 237690000000     envoie un WhatsApp de test (numéro avec indicatif)
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Réservé à la ligne de commande.');
}
$racine = dirname(__DIR__);
spl_autoload_register(static function (string $classe) use ($racine): void {
    if (str_starts_with($classe, 'App\\')) {
        $seg = explode('\\', substr($classe, 4));
        $f = array_pop($seg);
        $chemin = $racine . '/app/' . strtolower(implode('/', $seg)) . '/' . $f . '.php';
        if (is_file($chemin)) {
            require $chemin;
        }
    }
});

use App\Config\Config;
use App\Config\Database;
use App\Helpers\Messagerie;

Config::load($racine . '/app/config');
date_default_timezone_set((string) Config::get('app.timezone', 'Africa/Douala'));

$ok = static fn (bool $b): string => $b ? '[ OK ]' : '[ !! ]';
$cmd = $argv[1] ?? 'etat';

if ($cmd === 'etat') {
    $mail = (array) Config::get('app.notifications.mail');
    $wa   = (array) Config::get('app.notifications.whatsapp');
    echo "== PHP ==\n";
    echo $ok(extension_loaded('openssl')) . " extension openssl (obligatoire pour Gmail)\n";
    echo $ok(extension_loaded('curl'))    . " extension curl (obligatoire pour WhatsApp)\n";
    echo $ok(extension_loaded('mbstring')) . " extension mbstring\n";
    $phpmailer = is_file("$racine/vendor/autoload.php") || is_file("$racine/app/lib/PHPMailer/src/PHPMailer.php");
    echo $ok($phpmailer) . " PHPMailer installé\n";
    echo "\n== Configuration (app/config/local.php) ==\n";
    echo $ok(!empty($mail['actif'])) . " e-mail actif ; compte : " . ($mail['user'] ?: '(vide)') . " ; mot de passe : " . (!empty($mail['password']) ? 'renseigné' : '(vide)') . "\n";
    echo $ok(!empty($wa['actif'])) . " WhatsApp actif ; passerelle : " . ($wa['url'] ?? '') . " ; clé API : " . (!empty($wa['cle_api']) ? 'renseignée' : '(vide)') . "\n";
    echo "     url_application : " . Config::get('app.notifications.url_application') . "\n";
    echo "\n== Passerelle WhatsApp ==\n";
    if (!empty($wa['url']) && function_exists('curl_init')) {
        $ch = curl_init(rtrim((string) $wa['url'], '/') . '/api/sessions');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_HTTPHEADER => ['X-Api-Key: ' . ($wa['cle_api'] ?? '')]]);
        $r = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        echo $ok($r !== false && $code === 200) . ' WAHA répond (HTTP ' . $code . ($r === false ? ', ' . curl_error($ch) : '') . ")\n";
        if ($r !== false && $code === 200) {
            echo '     ' . mb_substr((string) $r, 0, 300) . "\n     (la session doit être au statut WORKING)\n";
        }
        curl_close($ch);
    }
    echo "\n== File d'envoi ==\n";
    try {
        foreach (Database::all('SELECT canal, statut, COUNT(*) AS n FROM envoi_notification GROUP BY canal, statut ORDER BY canal, statut') as $l) {
            echo "     {$l['canal']} {$l['statut']} : {$l['n']}\n";
        }
        foreach (Database::all("SELECT id_envoi, canal, destinataire, erreur FROM envoi_notification WHERE erreur IS NOT NULL ORDER BY id_envoi DESC LIMIT 5") as $l) {
            echo "     dernière erreur #{$l['id_envoi']} {$l['canal']} {$l['destinataire']} : {$l['erreur']}\n";
        }
    } catch (Throwable $e) {
        echo $ok(false) . ' table envoi_notification introuvable : la migration SQL a-t-elle été exécutée ? (' . $e->getMessage() . ")\n";
    }
    exit(0);
}

try {
    if ($cmd === 'email' && isset($argv[2])) {
        Messagerie::email($argv[2], 'Test EDT Universitaire', "Ceci est un e-mail de test envoyé par l'application EDT.\nSi vous le lisez, la configuration Gmail fonctionne.");
        echo "E-mail envoyé à {$argv[2]}. Vérifiez la boîte de réception et les spams.\n";
    } elseif ($cmd === 'sms' && isset($argv[2])) {
        $n = Messagerie::normaliserNumero($argv[2]);
        if (!$n) {
            exit("Numéro invalide : utilisez l'indicatif, ex. 237690000000.\n");
        }
        Messagerie::sms($n, "Test EDT ENSPD");
        echo "Demande acceptée par la passerelle pour $n. Vérifiez la réception sur le téléphone.\n";
    } elseif ($cmd === 'whatsapp' && isset($argv[2])) {
        $n = Messagerie::normaliserNumero($argv[2]);
        if (!$n) {
            exit("Numéro invalide : utilisez l'indicatif, ex. 237690000000.\n");
        }
        Messagerie::whatsapp($n, "Test EDT Universitaire : si vous lisez ce message, WhatsApp fonctionne.");
        echo "WhatsApp envoyé à $n.\n";
    } else {
        echo "Usage : php bin/tester_envoi.php etat | email adresse | sms numero | whatsapp numero\n";
    }
} catch (Throwable $e) {
    echo "ÉCHEC : " . $e->getMessage() . "\nVoir docs/GUIDE_MAIL_WHATSAPP.md, section Dépannage.\n";
    exit(1);
}
