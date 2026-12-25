<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Config\Config;
use RuntimeException;

/** Envoi réel des messages : e-mail (SMTP Gmail via PHPMailer) et WhatsApp (passerelle WAHA, open source). */
final class Messagerie
{
    /** Chiffres uniquement, avec indicatif pays ; null si le numéro est inexploitable. */
    public static function normaliserNumero(?string $phone): ?string
    {
        $n = preg_replace('/\D+/', '', (string) $phone) ?? '';
        if (str_starts_with($n, '00')) {
            $n = substr($n, 2);
        }
        // Numéro local camerounais sur 9 chiffres (6xxxxxxxx) : ajout de l'indicatif
        if (strlen($n) === 9 && $n[0] === '6') {
            $n = (string) Config::get('app.notifications.indicatif', '237') . $n;
        }
        return strlen($n) >= 10 && strlen($n) <= 15 ? $n : null;
    }

    public static function email(string $destinataire, string $sujet, string $corps): void
    {
        $c = (array) Config::get('app.notifications.mail');
        if (empty($c['actif'])) {
            throw new RuntimeException('Envoi e-mail désactivé dans la configuration.');
        }
        self::chargerPhpMailer();

        $m = new \PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $m->isSMTP();
            $m->Host       = (string) $c['host'];
            $m->Port       = (int) $c['port'];
            $m->SMTPAuth   = true;
            $m->Username   = (string) $c['user'];
            $m->Password   = (string) $c['password'];
            $m->SMTPSecure = ($c['secure'] ?? 'tls') === 'ssl'
                ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $m->CharSet    = 'UTF-8';
            $m->Timeout    = 15;
            $m->setFrom((string) ($c['from_email'] ?: $c['user']), (string) ($c['from_nom'] ?? 'EDT Universitaire'));
            $m->addAddress($destinataire);
            $m->Subject = $sujet;
            $m->Body    = $corps;
            $m->isHTML(false);
            $m->send();
        } catch (\Throwable $e) {
            throw new RuntimeException('E-mail : ' . $e->getMessage());
        }
    }

    public static function whatsapp(string $numero, string $texte): void
    {
        $c = (array) Config::get('app.notifications.whatsapp');
        if (empty($c['actif'])) {
            throw new RuntimeException('Envoi WhatsApp désactivé dans la configuration.');
        }
        if (!function_exists('curl_init')) {
            throw new RuntimeException('L\'extension PHP curl est requise pour WhatsApp.');
        }
        $ch = curl_init(rtrim((string) $c['url'], '/') . '/api/sendText');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json', 'X-Api-Key: ' . (string) ($c['cle_api'] ?? '')],
            CURLOPT_POSTFIELDS     => json_encode([
                'session' => (string) ($c['session'] ?? 'default'),
                'chatId'  => $numero . '@c.us',
                'text'    => $texte,
            ], JSON_UNESCAPED_UNICODE),
        ]);
        $reponse = curl_exec($ch);
        $code    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $erreur  = curl_error($ch);
        curl_close($ch);

        if ($reponse === false) {
            throw new RuntimeException('WhatsApp : passerelle injoignable (' . $erreur . ').');
        }
        if ($code < 200 || $code >= 300) {
            throw new RuntimeException('WhatsApp : HTTP ' . $code . ' ' . mb_substr((string) $reponse, 0, 120));
        }
    }

    /** SMS par le téléphone Android (SMS Gateway, modes Local et Cloud). Le numéro est en chiffres, indicatif inclus. */
    public static function sms(string $numero, string $texte): void
    {
        $c = (array) Config::get('app.notifications.sms');
        if (empty($c['actif'])) {
            throw new RuntimeException('Envoi SMS désactivé dans la configuration.');
        }
        if (!function_exists('curl_init')) {
            throw new RuntimeException('L\'extension PHP curl est requise pour les SMS.');
        }
        $telephone = '+' . $numero;
        $phrase    = (string) ($c['phrase_secrete'] ?? '');
        $donnees   = [];
        if ($phrase !== '') {
            $texte     = self::chiffrer($texte, $phrase);
            $telephone = self::chiffrer($telephone, $phrase);
            $donnees['isEncrypted'] = true;
        }
        $donnees += ['textMessage' => ['text' => $texte], 'phoneNumbers' => [$telephone]];

        $ch = curl_init((string) $c['url']);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_USERPWD        => ($c['user'] ?? '') . ':' . ($c['password'] ?? ''),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
        $reponse = curl_exec($ch);
        $code    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $erreur  = curl_error($ch);
        curl_close($ch);

        if ($reponse === false) {
            throw new RuntimeException('SMS : passerelle injoignable (' . $erreur . ').');
        }
        if ($code < 200 || $code >= 300) {
            throw new RuntimeException('SMS : HTTP ' . $code . ' ' . mb_substr((string) $reponse, 0, 120));
        }
    }

    /** Chiffrement de bout en bout attendu par SMS Gateway (même format que la bibliothèque officielle client-php). */
    private static function chiffrer(string $donnee, string $phrase): string
    {
        $sel = random_bytes(16);
        $cle = hash_pbkdf2('sha1', $phrase, $sel, 75000, 32, true);
        return sprintf('$aes-256-cbc/pbkdf2-sha1$i=%d$%s$%s',
            75000, base64_encode($sel), openssl_encrypt($donnee, 'aes-256-cbc', $cle, 0, $sel));
    }

    private static function chargerPhpMailer(): void
    {
        if (class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
            return;
        }
        $racine = dirname(__DIR__, 2);
        if (is_file("$racine/vendor/autoload.php")) {
            require_once "$racine/vendor/autoload.php";
        } elseif (is_file("$racine/app/lib/PHPMailer/src/PHPMailer.php")) {
            foreach (['Exception', 'PHPMailer', 'SMTP'] as $f) {
                require_once "$racine/app/lib/PHPMailer/src/$f.php";
            }
        }
        if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
            throw new RuntimeException('PHPMailer introuvable : exécutez « composer require phpmailer/phpmailer » à la racine du projet.');
        }
    }
}
