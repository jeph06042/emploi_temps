<?php
class Securite
{
    /** APP_KEY : 64 caractères hexadécimaux, en variable d'environnement. */
    private static function cle(): string {
        $k = getenv('APP_KEY') ?: '';
        if (!preg_match('/^[0-9a-f]{64}$/i', $k)) throw new RuntimeException('APP_KEY absente ou invalide');
        return hex2bin($k);
    }
    public static function chiffrer(string $clair): string {
        $iv = random_bytes(12);
        $c = openssl_encrypt($clair, 'aes-256-gcm', self::cle(), OPENSSL_RAW_DATA, $iv, $tag);
        return $iv . $tag . $c;
    }
    public static function dechiffrer(string $b): string {
        $r = openssl_decrypt(substr($b, 28), 'aes-256-gcm', self::cle(), OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16));
        if ($r === false) throw new RuntimeException('Donnée chiffrée altérée');
        return $r;
    }
    private const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    public static function nouveauSecret(): string {
        $s = '';
        for ($i = 0; $i < 32; $i++) $s .= self::B32[random_int(0, 31)];
        return $s;
    }
    public static function totp(string $secret, int $pas): string {
        $bits = '';
        foreach (str_split($secret) as $c) $bits .= str_pad(decbin(strpos(self::B32, $c)), 5, '0', STR_PAD_LEFT);
        $bin = '';
        foreach (str_split($bits, 8) as $o) if (strlen($o) === 8) $bin .= chr(bindec($o));
        $h = hash_hmac('sha1', pack('J', $pas), $bin, true);
        $n = unpack('N', substr($h, ord($h[19]) & 15, 4))[1] & 0x7fffffff;
        return str_pad((string)($n % 1000000), 6, '0', STR_PAD_LEFT);
    }
    /** Retourne le pas utilisé (anti-rejeu) ou null. */
    public static function verifierTotp(string $secret, string $code, int $dernier): ?int {
        $t = intdiv(time(), 30);
        foreach ([$t - 1, $t, $t + 1] as $p)
            if ($p > $dernier && hash_equals(self::totp($secret, $p), $code)) return $p;
        return null;
    }
    public static function csrf(): string {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }
    public static function exigerCsrf(): void {
        if (!hash_equals(self::csrf(), (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Formulaire expiré'); }
    }
}
