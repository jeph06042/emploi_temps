<?php
declare(strict_types=1);

use App\Config\Config;

/** Échappe une valeur pour l'affichage HTML (protection XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url(): string
{
    $configured = Config::get('app.base_url');
    if (is_string($configured)) {
        return rtrim($configured, '/');
    }
    if (PHP_SAPI === 'cli-server') {
        return '';
    }
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    return $dir === '.' ? '' : $dir;
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Chemin demandé, sans le préfixe d'installation ni la query string. */
function request_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = base_url();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    $path = preg_replace('#^/(index|login)\.php#', '', $path) ?: '/';
    return '/' . trim($path, '/');
}

function client_ip(): string
{
    // Pas de confiance aveugle en X-Forwarded-For : à configurer derrière un reverse proxy connu
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/** Rend une vue dans un layout ("app" ou "guest"). */
function render(string $view, array $data = [], string $layout = 'app'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require VIEW_PATH . '/' . $view . '.php';
    $content = ob_get_clean();
    require VIEW_PATH . '/layouts/' . $layout . '.php';
}

function abort(int $code): never
{
    http_response_code($code);
    $titles = [403 => 'Accès refusé', 404 => 'Page introuvable', 405 => 'Méthode non autorisée', 419 => 'Session expirée'];
    $view   = in_array($code, [403, 404], true) ? "errors/$code" : 'errors/generic';
    render($view, ['title' => $titles[$code] ?? 'Erreur', 'code' => $code], 'guest');
    exit;
}

/** Valeur d'un champ de formulaire conservée après une erreur de validation. */
function old(string $key, string $default = ''): string
{
    return e($_SESSION['_old'][$key] ?? $default);
}

function date_fr(?DateTimeInterface $date = null): string
{
    $date ??= new DateTimeImmutable();
    $jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    $mois  = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    return sprintf('%s %d %s %d', $jours[(int) $date->format('w')], (int) $date->format('j'), $mois[(int) $date->format('n') - 1], (int) $date->format('Y'));
}

/** Carte statistique du tableau de bord. */
function stat_card(string $icon, string $label, int|string $value, string $tone = 'navy'): string
{
    $tones = [
        'navy'  => 'bg-navy-50 text-navy-700',
        'gold'  => 'bg-gold-100 text-gold-700',
        'green' => 'bg-emerald-50 text-emerald-700',
        'rose'  => 'bg-rose-50 text-rose-700',
    ];
    $cls = $tones[$tone] ?? $tones['navy'];
    return '<div class="flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">'
        . '<span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg ' . $cls . '"><i class="fa-solid ' . e($icon) . ' text-lg" aria-hidden="true"></i></span>'
        . '<div><p class="text-2xl font-bold text-navy-900">' . e($value) . '</p><p class="text-sm text-slate-500">' . e($label) . '</p></div></div>';
}

/** 2026-11-09 (ou 2026-11-09 07:30:00) => 09/11/2026 */
function date_courte(?string $date): string
{
    if ($date === null || $date === '') {
        return '—';
    }
    $d = date_create($date);
    return $d ? $d->format('d/m/Y') : $date;
}
