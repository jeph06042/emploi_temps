<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

/** Vue d'administration des séances. La programmation elle-même relève du module 4. */
final class Seance
{
    private static function filtres(array $f): array
    {
        $w = ['1 = 1'];
        $p = [];
        if (($f['id_emploi'] ?? '') !== '') {
            $w[] = 's.id_emploi = ?';
            $p[] = (int) $f['id_emploi'];
        }
        if (($f['q'] ?? '') !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $w[]  = '(c.code_cours LIKE ? OR c.libelle_cours LIKE ? OR sa.libelle_salle LIKE ?)';
            array_push($p, $like, $like, $like);
        }
        return [implode(' AND ', $w), $p];
    }

    public static function compter(array $f): int
    {
        [$w, $p] = self::filtres($f);
        return (int) Database::val(
            "SELECT COUNT(*) FROM seance s JOIN cours c ON c.id_cours = s.id_cours JOIN salle sa ON sa.id_salle = s.id_salle WHERE $w",
            $p
        );
    }

    public static function lister(array $f, int $limite, int $decalage): array
    {
        [$w, $p] = self::filtres($f);
        $limite = max(1, $limite);
        $decalage = max(0, $decalage);
        return Database::all(
            "SELECT s.id_seance AS id, s.date_seance, s.heure_debut, s.heure_fin, s.type_seance,
                    c.code_cours, c.libelle_cours, sa.libelle_salle, e.statut,
                    (SELECT GROUP_CONCAT(CONCAT(p.nom, ' ', p.prenom) SEPARATOR ',') FROM seance_enseignant se JOIN personne p ON p.id_pers = se.id_pers WHERE se.id_seance = s.id_seance) AS enseignants
             FROM seance s
             JOIN cours c ON c.id_cours = s.id_cours
             JOIN salle sa ON sa.id_salle = s.id_salle
             JOIN emploi_temps e ON e.id_emploi = s.id_emploi
             WHERE $w ORDER BY s.date_seance, s.heure_debut LIMIT $limite OFFSET $decalage",
            $p
        );
    }

    public static function optionsEmplois(): array
    {
        return Referentiel::options(
            "SELECT e.id_emploi AS v,
                    CONCAT(fi.libelle_filiere, ' – S', sm.numero, ' – du ', DATE_FORMAT(e.date_debut, '%d/%m/%Y'), ' au ', DATE_FORMAT(e.date_fin, '%d/%m/%Y'), ' (', e.statut, ')') AS l
             FROM emploi_temps e
             JOIN filiere fi ON fi.id_filiere = e.id_filiere
             JOIN semestre sm ON sm.id_semestre = e.id_semestre
             ORDER BY e.date_debut DESC, fi.libelle_filiere"
        );
    }

    /** Statut de l'emploi d'une séance, ou null si elle n'existe pas. */
    public static function statutEmploi(int $id): ?string
    {
        $s = Database::val('SELECT e.statut FROM seance s JOIN emploi_temps e ON e.id_emploi = s.id_emploi WHERE s.id_seance = ?', [$id]);
        return $s === null ? null : (string) $s;
    }

    public static function supprimer(int $id): bool
    {
        return Database::exec('DELETE FROM seance WHERE id_seance = ?', [$id]) > 0;
    }
}
