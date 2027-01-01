<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use App\Helpers\Duree;
use App\Helpers\Grille;

/**
 * Détection des conflits de programmation. Chaque vérification renvoie une liste de messages
 *   ['niveau' => 'erreur'|'avertissement', 'code' => …, 'message' => …, 'cle' => identifiant de dédoublonnage].
 *
 * Séance candidate : ['id_seance' => ?int, 'id_cours', 'id_salle', 'date', 'debut', 'fin', 'enseignants' => [id…]].
 *
 * Règles de périmètre :
 *  - les chevauchements se calculent avec les séances de l'emploi lui-même et celles des emplois d'AUTRES
 *    formations/filières/semestres, non archivés (brouillons inclus : ils réservent salles et enseignants) ;
 *  - les autres emplois de la MÊME cible (révision d'un emploi publié) sont ignorés : ce sont des versions successives ;
 *  - une séance commune (même cours, mêmes date, heures et salle dans deux filières) n'est pas un conflit : c'est
 *    un cours de tronc commun, compté une seule fois dans le volume horaire.
 */
final class Conflits
{
    public const ERREUR = 'erreur';
    public const AVERTISSEMENT = 'avertissement';
    private const JOURS = ['LUNDI', 'MARDI', 'MERCREDI', 'JEUDI', 'VENDREDI', 'SAMEDI', 'DIMANCHE'];

    private static array $cache = [];

    public static function analyser(array $emploi, array $c): array
    {
        $m = array_merge(
            self::verifierCadre($emploi, $c),
            self::verifierGroupe($emploi, $c),
            self::verifierSalle($emploi, $c),
            self::verifierCapacite($emploi, $c),
            self::verifierVolume($emploi, $c)
        );
        if (!$c['enseignants']) {
            $m[] = self::msg(self::ERREUR, 'SANS_ENSEIGNANT', 'Affectez au moins un enseignant à la séance.', 'SANS_ENS-' . ($c['id_seance'] ?? 0));
        }
        foreach ($c['enseignants'] as $idPers) {
            $m = array_merge($m, self::verifierEnseignant($emploi, $c, (int) $idPers));
        }
        return $m;
    }

    public static function bloquants(array $messages): array
    {
        return array_values(array_filter($messages, fn ($m) => $m['niveau'] === self::ERREUR));
    }

    /** Contrôle de tout l'emploi du temps (séances déjà enregistrées), dédoublonné. */
    public static function emploi(array $emploi): array
    {
        $out = [];
        foreach (Planning::seances((int) $emploi['id']) as $s) {
            foreach (self::analyser($emploi, Planning::candidat($s)) as $m) {
                $m['seance'] = (int) $s['id_seance'];
                $out[$m['cle']] ??= $m;
            }
        }
        return array_values($out);
    }

    // ----------------------------------------------------------------- vérifications unitaires

    /** Cours rattaché à la cible, dans son semestre, dans la période de l'emploi du temps. */
    public static function verifierCadre(array $emploi, array $c): array
    {
        $m = [];
        $cours = self::cours($c['id_cours']);
        $cle = 'CADRE-' . ($c['id_seance'] ?? 0);
        if (!$cours) {
            return [self::msg(self::ERREUR, 'COURS', 'Cours introuvable.', $cle)];
        }
        if ((int) $cours['id_formation'] !== (int) $emploi['id_formation'] || !self::coursDeLaFiliere($c['id_cours'], (int) $emploi['id_filiere'])) {
            $m[] = self::msg(self::ERREUR, 'COURS_NON_CONCERNE', "« {$cours['code_cours']} » n'est pas un cours de la filière {$emploi['libelle_filiere']} pour cette formation.", $cle . 'a');
        }
        if ((int) $cours['numero_semestre'] !== (int) $emploi['numero']) {
            $m[] = self::msg(self::ERREUR, 'HORS_SEMESTRE', "« {$cours['code_cours']} » appartient au semestre {$cours['numero_semestre']} ; cet emploi du temps est celui du semestre {$emploi['numero']}.", $cle . 'b');
        }
        if ($c['date'] < $emploi['sem_debut'] || $c['date'] > $emploi['sem_fin']) {
            $m[] = self::msg(self::ERREUR, 'HORS_SEMESTRE', 'Le ' . date_courte($c['date']) . ' est en dehors du semestre (du ' . date_courte($emploi['sem_debut']) . ' au ' . date_courte($emploi['sem_fin']) . ').', $cle . 'c');
        }
        if ($c['date'] < $emploi['date_debut'] || $c['date'] > $emploi['date_fin']) {
            $m[] = self::msg(self::ERREUR, 'HORS_PERIODE', 'Le ' . date_courte($c['date']) . ' est en dehors de la période de l\'emploi du temps (du ' . date_courte($emploi['date_debut']) . ' au ' . date_courte($emploi['date_fin']) . ').', $cle . 'd');
        }
        return $m;
    }

    /** Les étudiants de l'emploi du temps ne peuvent pas suivre deux séances à la fois. */
    public static function verifierGroupe(array $emploi, array $c): array
    {
        $m = [];
        foreach (self::chevauchements($emploi, $c, 's.id_emploi = ?', [$emploi['id']], false, false) as $o) {
            $m[] = self::msg(self::ERREUR, 'GROUPE', 'Chevauchement pour les étudiants : ' . self::decrire($o) . '.', 'GROUPE-' . self::paire($c, $o));
        }
        return $m;
    }

    public static function verifierSalle(array $emploi, array $c): array
    {
        $m = [];
        $salle = self::salle($c['id_salle']);
        foreach (self::chevauchements($emploi, $c, 's.id_salle = ?', [$c['id_salle']], false, true) as $o) {
            $m[] = self::msg(self::ERREUR, 'SALLE', 'Salle ' . ($salle['libelle_salle'] ?? '?') . ' déjà utilisée : ' . self::decrire($o) . '.', 'SALLE-' . self::paire($c, $o));
        }
        return $m;
    }

    public static function verifierCapacite(array $emploi, array $c): array
    {
        $salle = self::salle($c['id_salle']);
        if (!$salle) {
            return [self::msg(self::ERREUR, 'SALLE', 'Salle introuvable.', 'CAP-' . ($c['id_seance'] ?? 0))];
        }
        $effectif = self::effectif($emploi, $c['id_cours']);
        if ($effectif > (int) $salle['capacite']) {
            return [self::msg(self::ERREUR, 'CAPACITE', "La salle {$salle['libelle_salle']} ({$salle['capacite']} places) est trop petite pour l'effectif prévu ($effectif étudiants).", 'CAP-' . $c['id_salle'] . '-' . $c['id_cours'])];
        }
        return [];
    }

    public static function verifierEnseignant(array $emploi, array $c, int $idPers): array
    {
        $m = [];
        $nom = self::enseignant($idPers);
        foreach (self::chevauchements($emploi, $c, 'se.id_pers = ?', [$idPers], true, true) as $o) {
            $m[] = self::msg(self::ERREUR, 'ENSEIGNANT', "$nom est déjà affecté(e) : " . self::decrire($o) . '.', 'ENS-' . $idPers . '-' . self::paire($c, $o));
        }

        $jour = self::JOURS[(int) (new \DateTimeImmutable($c['date']))->format('N') - 1];
        $dispos = Database::all('SELECT type_dispo, heure_debut, heure_fin, commentaire FROM dispo_active WHERE id_pers = ? AND jour = ?', [$idPers, $jour]);
        $indispo = false;
        $couvert = false;
        // On compare en HH:MM : la saisie donne « 07:30 », la base « 07:30:00 »
        $debut = substr($c['debut'], 0, 5);
        $fin   = substr($c['fin'], 0, 5);
        foreach ($dispos as $d) {
            $dDebut = substr($d['heure_debut'], 0, 5);
            $dFin   = substr($d['heure_fin'], 0, 5);
            if ($d['type_dispo'] === 'INDISPONIBLE' && $dDebut < $fin && $dFin > $debut) {
                $indispo = true;
                $m[] = self::msg(self::ERREUR, 'INDISPONIBLE', "$nom est indisponible le " . strtolower($jour) . ' de ' . Duree::heure($d['heure_debut']) . ' à ' . Duree::heure($d['heure_fin'])
                    . ($d['commentaire'] ? ' (' . $d['commentaire'] . ')' : '') . '.', 'INDISPO-' . $idPers . '-' . $c['date'] . '-' . $c['debut']);
            }
            if ($d['type_dispo'] === 'DISPONIBLE') {
                $couvert = $couvert || ($dDebut <= $debut && $dFin >= $fin);
            }
        }
        // Règle : aucune programmation sans disponibilité déclarée sur le créneau
        if (!$couvert && !$indispo) {
            $m[] = self::msg(self::ERREUR, 'SANS_DISPO', "$nom n'a pas déclaré de disponibilité le " . strtolower($jour) . ' sur ce créneau. Lancez d\'abord une demande dans « Disponibilités ».', 'SDISPO-' . $idPers . '-' . $c['date'] . '-' . $c['debut']);
        }

        $titulaires = self::titulaires($c['id_cours']);
        if ($titulaires && !in_array($idPers, $titulaires, true)) {
            $m[] = self::msg(self::AVERTISSEMENT, 'NON_TITULAIRE', "$nom n'est pas titulaire de ce cours.", 'TITU-' . $idPers . '-' . $c['id_cours']);
        }
        return $m;
    }

    /**
     * Le volume horaire ne doit pas être dépassé. Les séances étant hebdomadaires, on compte les heures réelles de la période
     * (durée × nombre de semaines) PLUS les heures déjà épuisées par les périodes publiées du même cours.
     */
    public static function verifierVolume(array $emploi, array $c): array
    {
        $cours = self::cours($c['id_cours']);
        if (!$cours) {
            return [];
        }
        $jour = (int) (new \DateTimeImmutable($c['date']))->format('N') - 1;
        $total = self::secondesProgrammees($emploi, $c['id_cours'], $c['id_seance'] ?? null, $jour . '|' . $c['debut'] . '|' . $c['fin']);
        $max = (int) $cours['volume_hre'] * 3600;
        if ($total > $max) {
            $reste = max(0, $max - ($total - self::secondesCandidate($emploi, $jour, $c)));
            return [self::msg(self::ERREUR, 'VOLUME', "Le volume horaire de « {$cours['code_cours']} » serait dépassé : " . Duree::format($total) . ' programmées (périodes déjà publiées comprises) pour '
                . Duree::format($max) . ' prévues. Il reste ' . Duree::format($reste) . ' à programmer sur cette période.', 'VOLUME-' . $c['id_cours'])];
        }
        return [];
    }

    private static function secondesCandidate(array $emploi, int $jour, array $c): int
    {
        return VolumeCours::secondesPeriode($jour, $c['debut'], $c['fin'], $emploi['date_debut'], $emploi['date_fin']);
    }

    /** Secondes déjà programmées pour le cours (cet emploi, autres filières, périodes déjà publiées), plus la séance candidate. */
    public static function secondesProgrammees(array $emploi, int $idCours, ?int $sauf, ?string $creneauCandidat = null): int
    {
        $total = array_sum(array_column(VolumeCours::sequences($emploi, $idCours, $sauf), 'sec'));
        if ($creneauCandidat !== null) {
            [$j, $d, $f] = array_pad(explode('|', $creneauCandidat), 3, '');
            $cle = $j . '|' . $d . '|' . $f . '|' . $emploi['date_debut'] . '|' . $emploi['date_fin'];
            // une séance identique déjà comptée (tronc commun) ne l'est pas deux fois
            $deja = VolumeCours::sequences($emploi, $idCours, $sauf)[$cle]['sec'] ?? 0;
            $total += VolumeCours::secondesPeriode((int) $j, $d, $f, $emploi['date_debut'], $emploi['date_fin']) - $deja;
        }
        return $total;
    }

    // ----------------------------------------------------------------- outils

    /** Séances qui chevauchent la candidate selon une dimension (groupe, salle, enseignant). */
    private static function chevauchements(array $emploi, array $c, string $dimension, array $valeurs, bool $joinEns, bool $portee): array
    {
        $sql = "SELECT s.id_seance, c.code_cours, s.date_seance, s.heure_debut, s.heure_fin, fi.libelle_filiere, sm.numero, e.statut
                FROM seance s
                JOIN cours c ON c.id_cours = s.id_cours
                JOIN emploi_temps e ON e.id_emploi = s.id_emploi
                JOIN filiere fi ON fi.id_filiere = e.id_filiere
                JOIN semestre sm ON sm.id_semestre = e.id_semestre"
             . ($joinEns ? ' JOIN seance_enseignant se ON se.id_seance = s.id_seance' : '')
             . " WHERE WEEKDAY(s.date_seance) = WEEKDAY(?) AND e.date_debut <= ? AND e.date_fin >= ?
                 AND s.heure_debut < ? AND s.heure_fin > ? AND s.id_seance <> ? AND e.statut <> 'ARCHIVE' AND $dimension";
        // Emploi du temps par semestre : on compare le jour de la semaine, pour les périodes qui se recouvrent
        $p = [$c['date'], $emploi['date_fin'], $emploi['date_debut'], $c['fin'], $c['debut'], $c['id_seance'] ?? 0, ...$valeurs];

        if ($portee) {   // autres cibles uniquement, hors séances communes
            $sql .= ' AND (e.id_emploi = ? OR NOT (e.id_formation = ? AND e.id_filiere = ? AND e.id_semestre = ?))'
                  . ' AND NOT (s.id_cours = ? AND s.heure_debut = ? AND s.heure_fin = ? AND s.id_salle = ?)';
            array_push($p, $emploi['id'], $emploi['id_formation'], $emploi['id_filiere'], $emploi['id_semestre'], $c['id_cours'], $c['debut'], $c['fin'], $c['id_salle']);
        }
        return Database::all($sql, $p);
    }

    private static function decrire(array $o): string
    {
        $statut = ['BROUILLON' => 'brouillon', 'PUBLIE' => 'publié'][$o['statut']] ?? strtolower($o['statut']);
        return '« ' . $o['code_cours'] . ' » le ' . strtolower(self::JOURS[(int) (new \DateTimeImmutable($o['date_seance']))->format('N') - 1]) . ' de ' . Duree::heure($o['heure_debut']) . ' à ' . Duree::heure($o['heure_fin'])
             . ' (' . $o['libelle_filiere'] . ' S' . $o['numero'] . ', ' . $statut . ')';
    }

    private static function paire(array $c, array $o): string
    {
        $ids = [(int) ($c['id_seance'] ?? 0), (int) $o['id_seance']];
        sort($ids);
        return implode('-', $ids) . ($ids[0] === 0 ? '-' . $c['date'] . $c['debut'] : '');
    }

    private static function msg(string $niveau, string $code, string $message, string $cle): array
    {
        return ['niveau' => $niveau, 'code' => $code, 'message' => $message, 'cle' => $cle];
    }

    private static function cours(int $id): ?array
    {
        return self::$cache['cours'][$id] ??= Database::row('SELECT id_cours, code_cours, libelle_cours, volume_hre, id_formation, numero_semestre FROM cours WHERE id_cours = ?', [$id]);
    }

    private static function salle(int $id): ?array
    {
        return self::$cache['salle'][$id] ??= Database::row('SELECT id_salle, libelle_salle, capacite FROM salle WHERE id_salle = ?', [$id]);
    }

    private static function enseignant(int $id): string
    {
        return self::$cache['ens'][$id] ??= (string) (Database::val(
            "SELECT CONCAT_WS(' ', NULLIF(e.grade, ''), p.prenom, p.nom) FROM enseignant e JOIN personne p ON p.id_pers = e.id_pers WHERE e.id_pers = ?",
            [$id]
        ) ?? 'Enseignant inconnu');
    }

    private static function titulaires(int $idCours): array
    {
        return self::$cache['titu'][$idCours] ??= array_map('intval', array_column(Database::all('SELECT id_pers FROM dispenser WHERE id_cours = ?', [$idCours]), 'id_pers'));
    }

    private static function coursDeLaFiliere(int $idCours, int $idFiliere): bool
    {
        return (bool) Database::val('SELECT 1 FROM cours_filiere WHERE id_cours = ? AND id_filiere = ?', [$idCours, $idFiliere]);
    }

    /** Effectif prévu : étudiants des filières concernées par le cours, dans la formation et le semestre. */
    public static function effectif(array $emploi, int $idCours): int
    {
        $cle = $emploi['id_formation'] . '-' . $emploi['numero'] . '-' . $idCours;
        return self::$cache['eff'][$cle] ??= (int) Database::val(
            'SELECT COUNT(*) FROM etudiant WHERE id_formation = ? AND niveau = CEIL(? / 2) AND id_filiere IN (SELECT id_filiere FROM cours_filiere WHERE id_cours = ?)',
            [$emploi['id_formation'], $emploi['numero'], $idCours]
        );
    }

    public static function viderCache(): void
    {
        self::$cache = [];
    }
}