<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use App\Helpers\Duree;
use App\Helpers\RegleMetierException;

/** Emplois du temps : création, cycle de vie BROUILLON → PUBLIE → ARCHIVE, révision et notifications. */
final class Emploi
{
    private const SELECT = "SELECT e.id_emploi AS id, e.id_formation, e.id_filiere, e.id_semestre, e.date_debut, e.date_fin, e.statut, e.date_publication, e.cree_par,
                    fi.libelle_filiere, fo.libelle_formation, d.nom_depart, sm.numero, sm.libelle_semestre,
                    sm.date_debut AS sem_debut, sm.date_fin AS sem_fin, a.libelle_annee, u.login AS createur
             FROM emploi_temps e
             JOIN filiere fi ON fi.id_filiere = e.id_filiere
             JOIN departement d ON d.id_depart = fi.id_depart
             JOIN formation fo ON fo.id_formation = e.id_formation
             JOIN semestre sm ON sm.id_semestre = e.id_semestre
             JOIN annee_acad a ON a.id_annee = sm.id_annee
             LEFT JOIN utilisateur u ON u.id_utilisateur = e.cree_par";

    public static function trouver(int $id, bool $verrou = false): ?array
    {
        return Database::row(self::SELECT . ' WHERE e.id_emploi = ?' . ($verrou ? ' FOR UPDATE' : ''), [$id]);
    }

    private static function filtres(array $f): array
    {
        $w = ['1 = 1'];
        $p = [];
        foreach (['statut' => 'e.statut', 'id_formation' => 'e.id_formation', 'id_filiere' => 'e.id_filiere', 'id_semestre' => 'e.id_semestre'] as $k => $col) {
            if (($f[$k] ?? '') !== '') {
                $w[] = "$col = ?";
                $p[] = $f[$k];
            }
        }
        return [implode(' AND ', $w), $p];
    }

    public static function compter(array $f): int
    {
        [$w, $p] = self::filtres($f);
        return (int) Database::val("SELECT COUNT(*) FROM emploi_temps e WHERE $w", $p);
    }

    public static function lister(array $f, int $limite, int $decalage): array
    {
        [$w, $p] = self::filtres($f);
        $limite = max(1, $limite);
        $decalage = max(0, $decalage);
        return Database::all(
            "SELECT e.id_emploi AS id, fi.libelle_filiere, fo.libelle_formation,
                    CONCAT(a.libelle_annee, ' · ', sm.libelle_semestre) AS semestre,
                    CONCAT(DATE_FORMAT(e.date_debut, '%d/%m/%Y'), ' au ', DATE_FORMAT(e.date_fin, '%d/%m/%Y')) AS periode,
                    e.statut, e.date_publication,
                    (SELECT COUNT(*) FROM seance s WHERE s.id_emploi = e.id_emploi) AS nb_seances
             FROM emploi_temps e
             JOIN filiere fi ON fi.id_filiere = e.id_filiere
             JOIN formation fo ON fo.id_formation = e.id_formation
             JOIN semestre sm ON sm.id_semestre = e.id_semestre
             JOIN annee_acad a ON a.id_annee = sm.id_annee
             WHERE $w ORDER BY FIELD(e.statut, 'BROUILLON', 'PUBLIE', 'ARCHIVE'), e.date_debut DESC, fi.libelle_filiere
             LIMIT $limite OFFSET $decalage",
            $p
        );
    }

    public static function optionsSemestres(): array
    {
        return Referentiel::options(
            "SELECT sm.id_semestre AS v, CONCAT(a.libelle_annee, ' · ', sm.libelle_semestre) AS l
             FROM semestre sm JOIN annee_acad a ON a.id_annee = sm.id_annee ORDER BY a.date_debut DESC, sm.numero"
        );
    }

    public static function semestre(int $id): ?array
    {
        return Database::row('SELECT id_semestre, numero, date_debut, date_fin FROM semestre WHERE id_semestre = ?', [$id]);
    }

    /**
     * Autre emploi du temps de la même formation, filière et semestre, dans l'un des statuts donnés.
     * Avec $debut/$fin : uniquement ceux dont la période chevauche celle-ci (des périodes successives sont permises).
     */
    public static function existePourCible(int $formation, int $filiere, int $semestre, array $statuts, ?int $sauf = null, ?string $debut = null, ?string $fin = null): ?array
    {
        $in = implode(',', array_fill(0, count($statuts), '?'));
        $sql = "SELECT id_emploi AS id, statut FROM emploi_temps WHERE id_formation = ? AND id_filiere = ? AND id_semestre = ? AND statut IN ($in) AND id_emploi <> ?";
        $p = [$formation, $filiere, $semestre, ...$statuts, $sauf ?? 0];
        if ($debut !== null && $fin !== null) {
            $sql .= ' AND date_debut <= ? AND date_fin >= ?';
            array_push($p, $fin, $debut);
        }
        return Database::row($sql . ' LIMIT 1', $p);
    }

    public static function creer(array $d, int $idUtilisateur): int
    {
        Database::exec(
            "INSERT INTO emploi_temps (date_debut, date_fin, id_formation, id_filiere, id_semestre, statut, cree_par) VALUES (?, ?, ?, ?, ?, 'BROUILLON', ?)",
            [$d['date_debut'], $d['date_fin'], $d['id_formation'], $d['id_filiere'], $d['id_semestre'], $idUtilisateur]
        );
        return (int) Database::pdo()->lastInsertId();
    }

    public static function supprimerBrouillon(int $id): void
    {
        Database::exec("DELETE FROM emploi_temps WHERE id_emploi = ? AND statut = 'BROUILLON'", [$id]);
    }

    public static function archiver(int $id): void
    {
        Database::exec("UPDATE emploi_temps SET statut = 'ARCHIVE' WHERE id_emploi = ? AND statut = 'PUBLIE'", [$id]);
    }

    /** Copie un emploi (séances et intervenants compris) en nouveau brouillon : processus contrôlé de modification d'un emploi publié. */
    public static function reviser(int $id, int $idUtilisateur): int
    {
        return Database::transaction(function (\PDO $pdo) use ($id, $idUtilisateur): int {
            $pdo->prepare(
                "INSERT INTO emploi_temps (date_debut, date_fin, id_formation, id_filiere, id_semestre, statut, cree_par)
                 SELECT date_debut, date_fin, id_formation, id_filiere, id_semestre, 'BROUILLON', ? FROM emploi_temps WHERE id_emploi = ?"
            )->execute([$idUtilisateur, $id]);
            $nouveau = (int) $pdo->lastInsertId();

            $sel = $pdo->prepare('SELECT * FROM seance WHERE id_emploi = ?');
            $sel->execute([$id]);
            $ins = $pdo->prepare(
                'INSERT INTO seance (libelle_seance, id_emploi, id_cours, id_salle, date_seance, heure_debut, heure_fin, type_seance) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $copieEns = $pdo->prepare('INSERT INTO seance_enseignant (id_seance, id_pers) SELECT ?, id_pers FROM seance_enseignant WHERE id_seance = ?');
            foreach ($sel->fetchAll() as $s) {
                $ins->execute([$s['libelle_seance'], $nouveau, $s['id_cours'], $s['id_salle'], $s['date_seance'], $s['heure_debut'], $s['heure_fin'], $s['type_seance']]);
                $copieEns->execute([(int) $pdo->lastInsertId(), $s['id_seance']]);
            }
            return $nouveau;
        });
    }

    /**
     * Publication. Atomique : revalidation complète, archivage de la version publiée qu'il remplace (même période ; les autres périodes publiées sont conservées),
     * passage à PUBLIE avec date de publication, puis une notification individuelle par étudiant concerné.
     * @return array{notifies: int, intervenants: int, remplace: bool}
     */
    public static function publier(int $id, callable $signature): array
    {
        return Database::avecVerrou('edt_planning', 10, fn () => Database::transaction(function (\PDO $pdo) use ($id, $signature): array {
            $e = self::trouver($id, true) ?? throw new RegleMetierException('Emploi du temps introuvable.');
            if ($e['statut'] !== 'BROUILLON') {
                throw new RegleMetierException('Seul un brouillon peut être publié.');
            }
            if (Planning::compter($id) === 0) {
                throw new RegleMetierException('Programmez au moins une séance avant de publier.');
            }
            Conflits::viderCache();
            $bloquants = Conflits::bloquants(Conflits::emploi($e));
            if ($bloquants) {
                throw new RegleMetierException('Publication impossible : ' . count($bloquants) . ' conflit(s) à résoudre.', array_column($bloquants, 'message'));
            }

            $signature($pdo);   // signature du directeur : obligatoire, même transaction

            $ancien = $pdo->prepare("SELECT id_emploi FROM emploi_temps WHERE id_formation = ? AND id_filiere = ? AND id_semestre = ? AND statut = 'PUBLIE' AND id_emploi <> ? AND date_debut <= ? AND date_fin >= ? FOR UPDATE");
            $ancien->execute([$e['id_formation'], $e['id_filiere'], $e['id_semestre'], $id, $e['date_fin'], $e['date_debut']]);
            $remplace = $ancien->fetchColumn() !== false;
            $pdo->prepare("UPDATE emploi_temps SET statut = 'ARCHIVE' WHERE id_formation = ? AND id_filiere = ? AND id_semestre = ? AND statut = 'PUBLIE' AND id_emploi <> ? AND date_debut <= ? AND date_fin >= ?")
                ->execute([$e['id_formation'], $e['id_filiere'], $e['id_semestre'], $id, $e['date_fin'], $e['date_debut']]);
            $pdo->prepare("UPDATE emploi_temps SET statut = 'PUBLIE', date_publication = NOW() WHERE id_emploi = ?")->execute([$id]);

            $titre = $remplace ? 'Emploi du temps modifié' : 'Emploi du temps publié';
            $texte = sprintf('%s – %s : emploi du temps du %s au %s %s.', $e['libelle_filiere'], $e['libelle_semestre'], date_courte($e['date_debut']), date_courte($e['date_fin']),
                $remplace ? 'mis à jour (il remplace la version précédente)' : 'disponible');
            $notif = $pdo->prepare(
                "INSERT INTO notification (id_utilisateur, id_emploi, type_notif, titre, message, lien)
                 SELECT u.id_utilisateur, ?, ?, ?, ?, 'etudiant/emploi'
                 FROM etudiant et JOIN utilisateur u ON u.id_pers = et.id_pers AND u.est_actif = 1
                 WHERE et.id_formation = ? AND et.id_filiere = ? AND et.niveau = CEIL(? / 2)"
            );
            $notif->execute([$id, $remplace ? 'MODIFICATION' : 'PUBLICATION', $titre, $texte, $e['id_formation'], $e['id_filiere'], $e['numero']]);

            $intervenants = Notification::notifierIntervenants($e, $remplace);
            Envoi::publication($e, $id, $remplace); // e-mail + WhatsApp des étudiants et des intervenants (file d'envoi)

            return ['notifies' => $notif->rowCount(), 'intervenants' => $intervenants, 'remplace' => $remplace];
        }));
    }
}
