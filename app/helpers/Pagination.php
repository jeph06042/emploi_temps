<?php
declare(strict_types=1);

namespace App\Helpers;

final class Pagination
{
    public static function page(): int
    {
        return max(1, (int) ($_GET['page'] ?? 1));
    }

    public static function decalage(int $page, int $parPage): int
    {
        return ($page - 1) * $parPage;
    }

    /** URL de la page $n en conservant les filtres de la requête courante. */
    public static function lien(int $n): string
    {
        $q = $_GET;
        $q['page'] = $n;
        return url(ltrim(request_path(), '/')) . '?' . http_build_query($q);
    }
}
