<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

/** Requêtes de consultation de l'espace responsable (disponibilités, salles, structure académique). */
final class Consultation
{
    private static function filtresDispo(array $f): array
    {
        $w = ['1 = 1'];
        $p = [];
        foreach (['id_pers' => 'd.id_pers', 'jour' => 'd.jour', 'type_dispo' => 'd.type_dispo'] as $k => $col) {
            if (($f[$k] ?? '') !== '') {
                $w[] = "$col = ?";
                $p[] = $f[$k];
            }
        }
        return [implode(' AND ', $w), $p];
    }

    public static function compterDispos(array $f): int
    {
        [$w, $p] = self::filtresDispo($f);
        return (int) Database::val("SELECT COUNT(*) FROM dispo_active d WHERE $w", $p);
    }

    public static function dispos(array $f, int $limite, int $decalage): array
    {
        [$w, $p] = self::filtresDispo($f);
        $limite = max(1, $limite);
        $decalage = max(0, $decalage);
        return Database::all(
            "SELECT d.id_dispo AS id, CONCAT_WS(' ', NULLIF(e.grade, ''), UPPER(pe.nom), pe.prenom) AS enseignant, d.jour, d.heure_debut, d.heure_fin, d.type_dispo, d.commentaire
             FROM dispo_active d JOIN enseignant e ON e.id_pers = d.id_pers JOIN personne pe ON pe.id_pers = d.id_pers
             WHERE $w ORDER BY pe.nom, pe.prenom, FIELD(d.jour, 'LUNDI','MARDI','MERCREDI','JEUDI','VENDREDI','SAMEDI','DIMANCHE'), d.heure_debut
             LIMIT $limite OFFSET $decalage",
            $p
        );
    }

    public static function salles(): array
    {
        return Database::all(
            'SELECT s.id_salle AS id, s.libelle_salle, s.capacite, d.nom_depart,
                    (SELECT COUNT(*) FROM seance x JOIN emploi_temps e ON e.id_emploi = x.id_emploi WHERE x.id_salle = s.id_salle AND e.statut <> \'ARCHIVE\') AS nb_seances
             FROM salle s JOIN departement d ON d.id_depart = s.id_depart ORDER BY s.libelle_salle'
        );
    }

    /** Filières avec leur département, leurs formations et leurs niveaux. */
    public static function structure(): array
    {
        return Database::all(
            "SELECT fi.id_filiere AS id, fi.libelle_filiere, d.nom_depart,
                    (SELECT GROUP_CONCAT(fo.libelle_formation SEPARATOR ',') FROM appartenir a JOIN formation fo ON fo.id_formation = a.id_formation WHERE a.id_filiere = fi.id_filiere) AS formations,
                    (SELECT GROUP_CONCAT(n.libelle_niveau ORDER BY n.id_niveau SEPARATOR ',') FROM contenir c JOIN niveau n ON n.id_niveau = c.id_niveau WHERE c.id_filiere = fi.id_filiere) AS niveaux
             FROM filiere fi JOIN departement d ON d.id_depart = fi.id_depart ORDER BY d.nom_depart, fi.libelle_filiere"
        );
    }
}
