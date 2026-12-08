<?php
declare(strict_types=1);

namespace App\Helpers;

/** Mots de passe provisoires : aléatoires cryptographiquement, sans caractères ambigus (0/O, 1/l/I). */
final class Password
{
    public static function temporaire(int $longueur = 12): string
    {
        $groupes = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnpqrstuvwxyz', '23456789', '#@$%*+-'];
        $tous    = implode('', $groupes);
        $chars   = [];
        foreach ($groupes as $g) {          // au moins un caractère de chaque famille
            $chars[] = $g[random_int(0, strlen($g) - 1)];
        }
        while (count($chars) < $longueur) {
            $chars[] = $tous[random_int(0, strlen($tous) - 1)];
        }
        for ($i = count($chars) - 1; $i > 0; $i--) {   // mélange de Fisher-Yates avec source sûre
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }
        return implode('', $chars);
    }

    /** Mémorise les identifiants à afficher UNE fois à l'administrateur (jamais journalisés). */
    public static function afficherUneFois(string $nom, string $login, string $motDePasse): void
    {
        $_SESSION['_credentials'][] = ['nom' => $nom, 'login' => $login, 'mdp' => $motDePasse];
    }
}
