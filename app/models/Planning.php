<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use App\Helpers\Duree;

/** Séances d'un emploi du temps et données nécessaires à leur saisie. */
final class Planning
{
    public const TYPES = ['CM' => 'Cours magistral', 'TD' => 'Travaux dirigés', 'TP' => 'Travaux pratiques', 'ATELIER' => 'Atelier'];

    /** Séances de l'emploi avec cours, salle, intervenants et heures cumulées du cours (« 08H/45H » de l'exemple). */
    public static function seances(int $idEmploi): array
    {
        $rows = Database::all(
            "SELECT s.id_seance, s.libelle_seance, s.id_cours, s.id_salle, s.date_seance, s.heure_debut, s.heure_fin, s.type_seance,
                    c.code_cours, c.libelle_cours, c.volume_hre, sa.libelle_salle, sa.capacite
             FROM seance s JOIN cours c ON c.id_cours = s.id_cours JOIN salle sa ON sa.id_salle = s.id_salle
             WHERE s.id_emploi = ? ORDER BY WEEKDAY(s.date_seance), s.heure_debut, s.id_seance",
            [$idEmploi]
        );
        $ens = [];
        foreach (Database::all(
            "SELECT se.id_seance, p.id_pers, CONCAT_WS(' ', NULLIF(e.grade, ''), UPPER(p.nom), p.prenom) AS label
             FROM seance_enseignant se
             JOIN seance s ON s.id_seance = se.id_seance
             JOIN personne p ON p.id_pers = se.id_pers
             JOIN enseignant e ON e.id_pers = p.id_pers
             WHERE s.id_emploi = ? ORDER BY p.nom, p.prenom",
            [$idEmploi]
        ) as $e) {
            $ens[$e['id_seance']][] = ['id' => (int) $e['id_pers'], 'label' => $e['label']];
        }

        $cumul = [];
        $vus   = [];
        foreach ($rows as &$r) {
            $r['enseignants'] = $ens[$r['id_seance']] ?? [];
            $cle = $r['id_cours'] . '|' . $r['date_seance'] . '|' . $r['heure_debut'] . '|' . $r['heure_fin'];
            if (!isset($vus[$cle])) {
                $vus[$cle] = true;
                $cumul[$r['id_cours']] = ($cumul[$r['id_cours']] ?? 0) + Duree::secondes($r['heure_debut'], $r['heure_fin']);
            }
            $r['cumul'] = $cumul[$r['id_cours']];
        }
        return $rows;
    }

    public static function trouver(int $id): ?array
    {
        $s = Database::row(
            'SELECT id_seance, id_emploi, libelle_seance, id_cours, id_salle, date_seance, heure_debut, heure_fin, type_seance FROM seance WHERE id_seance = ?',
            [$id]
        );
        if ($s) {
            $s['enseignants'] = array_map('intval', array_column(Database::all('SELECT id_pers FROM seance_enseignant WHERE id_seance = ?', [$id]), 'id_pers'));
        }
        return $s;
    }

    /** Représentation « candidate » utilisée par le contrôle des conflits. */
    public static function candidat(array $s): array
    {
        return [
            'id_seance'   => isset($s['id_seance']) ? (int) $s['id_seance'] : null,
            'id_cours'    => (int) $s['id_cours'],
            'id_salle'    => (int) $s['id_salle'],
            'date'        => $s['date_seance'],
            'debut'       => $s['heure_debut'],
            'fin'         => $s['heure_fin'],
            'enseignants' => array_map(fn ($e) => is_array($e) ? (int) $e['id'] : (int) $e, $s['enseignants'] ?? []),
        ];
    }

    public static function creer(int $idEmploi, array $d): int
    {
        return Database::transaction(function (\PDO $pdo) use ($idEmploi, $d): int {
            $pdo->prepare(
                'INSERT INTO seance (libelle_seance, id_emploi, id_cours, id_salle, date_seance, heure_debut, heure_fin, type_seance) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$d['libelle_seance'] ?? null, $idEmploi, $d['id_cours'], $d['id_salle'], $d['date_seance'], $d['heure_debut'], $d['heure_fin'], $d['type_seance']]);
            $id = (int) $pdo->lastInsertId();
            self::intervenants($pdo, $id, $d['enseignants']);
            return $id;
        });
    }

    public static function modifier(int $id, array $d): void
    {
        Database::transaction(function (\PDO $pdo) use ($id, $d): void {
            $pdo->prepare(
                'UPDATE seance SET libelle_seance = ?, id_cours = ?, id_salle = ?, date_seance = ?, heure_debut = ?, heure_fin = ?, type_seance = ? WHERE id_seance = ?'
            )->execute([$d['libelle_seance'] ?? null, $d['id_cours'], $d['id_salle'], $d['date_seance'], $d['heure_debut'], $d['heure_fin'], $d['type_seance'], $id]);
            Referentiel::synchroniser($pdo, ['table' => 'seance_enseignant', 'local' => 'id_seance', 'foreign' => 'id_pers'], $id, $d['enseignants']);
        });
    }

    private static function intervenants(\PDO $pdo, int $id, array $enseignants): void
    {
        $ins = $pdo->prepare('INSERT INTO seance_enseignant (id_seance, id_pers) VALUES (?, ?)');
        foreach (array_unique($enseignants) as $e) {
            $ins->execute([$id, $e]);
        }
    }

    public static function supprimer(int $id): void
    {
        Database::exec('DELETE FROM seance WHERE id_seance = ?', [$id]);
    }

    public static function compter(int $idEmploi): int
    {
        return (int) Database::val('SELECT COUNT(*) FROM seance WHERE id_emploi = ?', [$idEmploi]);
    }

    /** Date réelle enregistrée pour un jour de la semaine : première occurrence de ce jour dans la période. */
    public static function dateDuJour(array $emploi, int $jour): string
    {
        $d = new \DateTimeImmutable($emploi['date_debut']);
        $decalage = ($jour - (int) $d->format('N') + 7) % 7;
        return $d->modify("+$decalage days")->format('Y-m-d');
    }

    /** Créneaux types déjà occupés, par numéro de jour (1 = lundi) : [1 => ['07:30|11:30'], …]. */
    public static function occupation(int $idEmploi, ?int $sauf = null): array
    {
        $creneaux = self::creneaux();
        $occ = [];
        foreach (Database::all('SELECT date_seance, heure_debut, heure_fin FROM seance WHERE id_emploi = ? AND id_seance <> ?', [$idEmploi, $sauf ?? 0]) as $s) {
            $n = (int) (new \DateTimeImmutable($s['date_seance']))->format('N');
            foreach ($creneaux as $c) {
                if ($s['heure_debut'] < $c['heure_fin'] && $s['heure_fin'] > $c['heure_debut']) {
                    $occ[$n][substr($c['heure_debut'], 0, 5) . '|' . substr($c['heure_fin'], 0, 5)] = true;
                }
            }
        }
        return array_map('array_keys', $occ);
    }

    // ---- listes de choix ----

    /** Cours de la formation, du semestre et de la filière de l'emploi du temps. */
    public static function coursDeCible(array $emploi): array
    {
        return Database::all(
            'SELECT c.id_cours, c.code_cours, c.libelle_cours, c.volume_hre
             FROM cours c JOIN cours_filiere cf ON cf.id_cours = c.id_cours AND cf.id_filiere = ?
             WHERE c.id_formation = ? AND c.numero_semestre = ? ORDER BY c.code_cours',
            [$emploi['id_filiere'], $emploi['id_formation'], $emploi['numero']]
        );
    }

    public static function optionsCours(array $emploi): array
    {
        $o = [];
        foreach (self::coursDeCible($emploi) as $c) {
            $o[$c['id_cours']] = $c['code_cours'] . ' · ' . $c['libelle_cours'] . ' (' . $c['volume_hre'] . ' h)';
        }
        return $o;
    }

    public static function optionsSalles(): array
    {
        return Referentiel::options("SELECT id_salle AS v, CONCAT(libelle_salle, ' (', capacite, ' places)') AS l FROM salle ORDER BY libelle_salle");
    }

    public static function optionsEnseignants(): array
    {
        return Referentiel::options("SELECT e.id_pers AS v, CONCAT_WS(' ', NULLIF(e.grade, ''), p.nom, p.prenom) AS l FROM enseignant e JOIN personne p ON p.id_pers = e.id_pers ORDER BY p.nom, p.prenom");
    }

    /** Créneaux types : la clé « 07:30|11:30 » permet de pré-remplir les heures côté navigateur. */
    public static function optionsCreneaux(): array
    {
        $o = [];
        foreach (self::creneaux() as $c) {
            $o[substr($c['heure_debut'], 0, 5) . '|' . substr($c['heure_fin'], 0, 5)] = $c['libelle'] . ' (' . Duree::heure($c['heure_debut']) . '-' . Duree::heure($c['heure_fin']) . ')';
        }
        return $o;
    }

    public static function creneaux(): array
    {
        return Database::all('SELECT id_creneau, libelle, heure_debut, heure_fin FROM creneau ORDER BY ordre, heure_debut');
    }

    /** « Nombre d'EC prévus / programmés / restants » du pied d'emploi du temps. */
    public static function bilanCours(array $emploi): array
    {
        $prevus = count(self::coursDeCible($emploi));
        $prog   = (int) Database::val('SELECT COUNT(DISTINCT id_cours) FROM seance WHERE id_emploi = ?', [$emploi['id']]);
        return ['prevus' => $prevus, 'programmes' => $prog, 'restants' => max(0, $prevus - $prog)];
    }
}
