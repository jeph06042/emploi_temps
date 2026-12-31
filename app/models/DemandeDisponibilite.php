<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use App\Helpers\RegleMetierException;

/** Demandes de disponibilité lancées par le responsable. La réponse est détectée par le déclencheur SQL trg_dispo_ens_ai (voir migration). */
final class DemandeDisponibilite
{
    public const JOURS = ['LUNDI' => 'Lundi', 'MARDI' => 'Mardi', 'MERCREDI' => 'Mercredi', 'JEUDI' => 'Jeudi', 'VENDREDI' => 'Vendredi', 'SAMEDI' => 'Samedi'];

    private static function d(string $date): string
    {
        return date('d/m/Y', strtotime($date));
    }

    private static function journal(?int $idUtilisateur, string $action, int $idEntite, array $details): void
    {
        Database::exec(
            'INSERT INTO journal_action (id_utilisateur, action, entite, id_entite, details, adresse_ip, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$idUtilisateur, $action, 'demande_dispo', $idEntite, json_encode($details, JSON_UNESCAPED_UNICODE),
             mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null, mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255) ?: null]
        );
    }

    /** Enseignants proposables comme destinataires (id_utilisateur nul = aucun compte actif). */
    public static function enseignants(): array
    {
        return Database::all(
            'SELECT e.id_pers, p.prenom, p.nom, p.email, u.id_utilisateur
             FROM enseignant e JOIN personne p ON p.id_pers = e.id_pers
             LEFT JOIN utilisateur u ON u.id_pers = e.id_pers AND u.est_actif = 1
             ORDER BY p.nom, p.prenom'
        );
    }

    /** Disponibilités déclarées, vue du responsable. */
    public static function dispos(?int $idPers): array
    {
        return Database::all(
            "SELECT d.id_dispo, p.prenom, p.nom, d.jour, d.heure_debut, d.heure_fin, d.type_dispo, d.commentaire
             FROM dispo_active d JOIN personne p ON p.id_pers = d.id_pers
             WHERE (? IS NULL OR d.id_pers = ?)
             ORDER BY p.nom, p.prenom, FIELD(d.jour, 'LUNDI','MARDI','MERCREDI','JEUDI','VENDREDI','SAMEDI'), d.heure_debut
             LIMIT 3000",
            [$idPers, $idPers]
        );
    }

    /** Archive les creneaux d'une demande (rien n'est supprime). */
    public static function cloturer(int $id): void
    {
        Database::transaction(function () use ($id): void {
            Database::exec('UPDATE dispo_ens SET archive_le = NOW() WHERE id_demande = ? AND archive_le IS NULL', [$id]);
            Database::exec('UPDATE demande_dispo SET cloturee_le = NOW() WHERE id_demande = ? AND cloturee_le IS NULL', [$id]);
        });
    }

    public static function archiverExpirees(): void
    {
        foreach (Database::all('SELECT id_demande FROM demande_dispo WHERE cloturee_le IS NULL AND periode_fin < CURDATE()') as $d) {
            self::cloturer((int) $d['id_demande']);
        }
    }

    /** Creneaux rattaches a une demande, archives compris (PDF). */
    public static function disposDemande(int $id, int $idPers): array
    {
        return Database::all("SELECT * FROM dispo_ens WHERE id_demande = ? AND id_pers = ?
            ORDER BY FIELD(jour,'LUNDI','MARDI','MERCREDI','JEUDI','VENDREDI','SAMEDI'), heure_debut", [$id, $idPers]);
    }

    /** Suivi des dernières demandes : réponses reçues et enseignants à relancer. */
    public static function suivi(): array
    {
        return Database::all(
            "SELECT d.id_demande, d.titre, d.periode_debut, d.periode_fin, d.date_limite, d.date_creation, d.cloturee_le,
                    COUNT(x.id_pers) AS nb_destinataires, COUNT(x.date_reponse) AS nb_reponses,
                    GROUP_CONCAT(CASE WHEN x.date_reponse IS NULL THEN CONCAT(p.prenom, ' ', p.nom) END ORDER BY p.nom SEPARATOR ', ') AS en_attente,
                    GROUP_CONCAT(CASE WHEN x.date_reponse IS NOT NULL THEN CONCAT(p.prenom, ' ', p.nom, ' – ', DATE_FORMAT(x.date_reponse, '%d/%m %H:%i')) END ORDER BY x.date_reponse SEPARATOR '|') AS repondu
             FROM demande_dispo d
             LEFT JOIN demande_dispo_destinataire x ON x.id_demande = d.id_demande
             LEFT JOIN personne p ON p.id_pers = x.id_pers
             GROUP BY d.id_demande ORDER BY d.id_demande DESC LIMIT 10"
        );
    }

    /** Nombre de jours avant la date limite à partir duquel le responsable est rappelé. */
    public const JOURS_ALERTE = 2;

    public static function trouver(int $id): ?array
    {
        return Database::row('SELECT * FROM demande_dispo WHERE id_demande = ?', [$id]);
    }

    /** Destinataires d'une demande, avec leur réponse éventuelle. */
    public static function destinataires(int $id): array
    {
        return Database::all(
            'SELECT p.id_pers, p.prenom, p.nom, p.email, p.phone, x.date_reponse, u.id_utilisateur
             FROM demande_dispo_destinataire x
             JOIN personne p ON p.id_pers = x.id_pers
             LEFT JOIN utilisateur u ON u.id_pers = p.id_pers AND u.est_actif = 1
             WHERE x.id_demande = ? ORDER BY p.nom, p.prenom',
            [$id]
        );
    }

    /**
     * Prévient le responsable (cloche + e-mail) quand des réponses manquent et que la date limite approche ou vient
     * de passer. Un seul rappel par demande et par date limite : le lien de la notification sert de marqueur.
     */
    public static function rappelerResponsables(): int
    {
        if ((int) Database::val("SELECT GET_LOCK('edt_rappel_dispo', 0)") !== 1) {
            return 0;
        }
        try {
            $demandes = Database::all(
                'SELECT d.id_demande, d.titre, d.date_limite, d.cree_par, COUNT(*) AS manquants
                 FROM demande_dispo d
                 JOIN demande_dispo_destinataire x ON x.id_demande = d.id_demande AND x.date_reponse IS NULL
                 WHERE d.cloturee_le IS NULL AND d.cree_par IS NOT NULL AND d.date_limite BETWEEN ? AND ?
                 GROUP BY d.id_demande, d.titre, d.date_limite, d.cree_par',
                [date('Y-m-d', strtotime('-14 days')), date('Y-m-d', strtotime('+' . self::JOURS_ALERTE . ' days'))]
            );
            $n = 0;
            foreach ($demandes as $d) {
                $lien = 'responsable/disponibilites?demande=' . $d['id_demande'] . '&rappel=' . $d['date_limite'];
                if (Database::val('SELECT 1 FROM notification WHERE id_utilisateur = ? AND lien = ? LIMIT 1', [$d['cree_par'], $lien])) {
                    continue;
                }
                $titre = 'Relance à faire : ' . $d['titre'];
                $texte = sprintf('%d enseignant(s) n\'ont pas encore répondu. Date limite %s le %s. Ouvrez le suivi pour relancer la demande.',
                    $d['manquants'], $d['date_limite'] < date('Y-m-d') ? 'dépassée depuis' : 'fixée', self::d($d['date_limite']));
                if (Notification::notifier([(int) $d['cree_par']], 'INFO', $titre, $texte, null, $lien) > 0) {
                    Envoi::diffuser('demande_dispo', [(int) $d['cree_par']], mb_substr($titre, 0, 150),
                        "Bonjour {prenom},\n\n$texte\n\n" . Envoi::url('responsable/disponibilites') . "\n\n— EDT Universitaire");
                    $n++;
                }
            }
            return $n;
        } finally {
            Database::val("SELECT RELEASE_LOCK('edt_rappel_dispo')");
        }
    }

    /** Renvoie la demande aux seuls enseignants sans réponse, avec une nouvelle date limite. */
    public static function relancer(int $id, string $dateLimite, int $idResponsable): int
    {
        return Database::transaction(function () use ($id, $dateLimite, $idResponsable): int {
            $d = self::trouver($id) ?? throw new RegleMetierException('Demande introuvable.');
            $dt = \DateTime::createFromFormat('Y-m-d', $dateLimite);
            if (!$dt || $dt->format('Y-m-d') !== $dateLimite || $dateLimite < date('Y-m-d')) {
                throw new RegleMetierException('Choisissez une date limite à partir d\'aujourd\'hui.');
            }
            $ids = [];
            foreach (self::destinataires($id) as $x) {
                if ($x['date_reponse'] === null && $x['id_utilisateur'] !== null) {
                    $ids[] = (int) $x['id_utilisateur'];
                }
            }
            if (!$ids) {
                throw new RegleMetierException('Personne à relancer : tous les enseignants actifs ont répondu.');
            }
            Database::exec('UPDATE demande_dispo SET date_limite = ? WHERE id_demande = ?', [$dateLimite, $id]);

            $titre   = mb_substr('Rappel : ' . $d['titre'], 0, 150);
            $periode = self::d($d['periode_debut']) . ' au ' . self::d($d['periode_fin']);
            $limite  = self::d($dateLimite);
            Notification::notifier($ids, 'DEMANDE_DISPO', $titre,
                sprintf('%s Période : du %s. Réponse avant le %s.', $d['message'], $periode, $limite), null, 'enseignant/disponibilites');
            Envoi::diffuser('demande_dispo', $ids, $titre,
                sprintf("Bonjour {prenom},\n\nNous attendons toujours vos disponibilités.\n\n%s\n\nPériode concernée : du %s.\nDate limite de réponse : %s.\n\nDéclarez-les ici : %s\n\n— EDT Universitaire",
                    $d['message'], $periode, $limite, Envoi::url('enseignant/disponibilites')));
            self::journal($idResponsable, 'DEMANDE_DISPO_RELANCEE', $id, ['titre' => $d['titre'], 'relances' => count($ids), 'date_limite' => $dateLimite]);
            return count($ids);
        });
    }

    /** Délai minimal entre deux relances du même enseignant pour la même demande. */
    public const HEURES_ENTRE_RELANCES = 24;

    private static function lienRelance(int $id): string
    {
        return 'enseignant/disponibilites?demande=' . $id;
    }

    /** Enseignants sans réponse, avec la date de leur dernière relance individuelle (ou null). */
    public static function enAttente(int $id): array
    {
        return Database::all(
            'SELECT p.id_pers, p.prenom, p.nom, u.id_utilisateur,
                    (SELECT MAX(n.date_creation) FROM notification n
                     WHERE n.id_utilisateur = u.id_utilisateur AND n.lien = ?) AS derniere_relance
             FROM demande_dispo_destinataire x
             JOIN personne p ON p.id_pers = x.id_pers
             LEFT JOIN utilisateur u ON u.id_pers = p.id_pers AND u.est_actif = 1
             WHERE x.id_demande = ? AND x.date_reponse IS NULL
             ORDER BY p.nom, p.prenom',
            [self::lienRelance($id), $id]
        );
    }

    /**
     * Relance un seul enseignant sans réponse (cloche + canaux externes). La date limite de la demande,
     * commune à tous les destinataires, n'est pas modifiée. Retourne le nom de l'enseignant.
     */
    public static function relancerEnseignant(int $id, int $idPers, int $idResponsable): string
    {
        return Database::transaction(function () use ($id, $idPers, $idResponsable): string {
            $d = self::trouver($id) ?? throw new RegleMetierException('Demande introuvable.');
            if ($d['cloturee_le'] !== null || $d['periode_fin'] < date('Y-m-d')) {
                throw new RegleMetierException('Cette demande est clôturée.');
            }
            // Verrou sur le destinataire : un double clic ne doit pas envoyer deux messages.
            $x = Database::row('SELECT date_reponse FROM demande_dispo_destinataire WHERE id_demande = ? AND id_pers = ? FOR UPDATE', [$id, $idPers])
                ?? throw new RegleMetierException('Cet enseignant n\'est pas destinataire de la demande.');
            if ($x['date_reponse'] !== null) {
                throw new RegleMetierException('Cet enseignant a déjà répondu.');
            }
            $p = Database::row(
                'SELECT p.prenom, p.nom, u.id_utilisateur FROM personne p
                 JOIN utilisateur u ON u.id_pers = p.id_pers AND u.est_actif = 1 WHERE p.id_pers = ?',
                [$idPers]
            ) ?? throw new RegleMetierException('Cet enseignant n\'a pas de compte actif.');
            $uid  = (int) $p['id_utilisateur'];
            $lien = self::lienRelance($id);
            if (Database::val(
                'SELECT 1 FROM notification WHERE id_utilisateur = ? AND lien = ?
                 AND date_creation > NOW() - INTERVAL ' . self::HEURES_ENTRE_RELANCES . ' HOUR LIMIT 1 FOR UPDATE',
                [$uid, $lien]
            )) {
                throw new RegleMetierException('Cet enseignant a déjà été relancé il y a moins de ' . self::HEURES_ENTRE_RELANCES . ' heures.');
            }

            $titre   = mb_substr('Rappel : ' . $d['titre'], 0, 150);
            $periode = self::d($d['periode_debut']) . ' au ' . self::d($d['periode_fin']);
            $delai   = $d['date_limite'] < date('Y-m-d')
                ? 'La date limite du ' . self::d($d['date_limite']) . ' est dépassée : merci de répondre au plus vite.'
                : 'Merci de répondre avant le ' . self::d($d['date_limite']) . '.';
            Notification::notifier([$uid], 'DEMANDE_DISPO', $titre,
                "Nous attendons vos disponibilités (période du $periode). $delai", null, $lien);
            Envoi::diffuser('demande_dispo', [$uid], $titre,
                "Bonjour {prenom},\n\nNous attendons toujours vos disponibilités pour la période du $periode.\n$delai\n\nDéclarez-les ici : "
                . Envoi::url('enseignant/disponibilites') . "\n\n— EDT Universitaire");
            self::journal($idResponsable, 'DEMANDE_DISPO_RELANCE_ENS', $id, ['titre' => $d['titre'], 'id_pers' => $idPers]);

            return $p['prenom'] . ' ' . $p['nom'];
        });
    }

    /**
     * Lance une demande : enregistrement, notification dans l'application, mise en file des e-mails et messages WhatsApp.
     * @param int[] $idsPers enseignants choisis
     * @return array{id: int, destinataires: int, sans_compte: int}
     */
    public static function lancer(array $d, int $idResponsable, array $idsPers): array
    {
        $idsPers = array_values(array_unique(array_map('intval', $idsPers)));
        return Database::transaction(function (\PDO $pdo) use ($d, $idResponsable, $idsPers): array {
            $in = implode(',', array_fill(0, count($idsPers), '?'));
            $valides = Database::all(
                "SELECT e.id_pers, u.id_utilisateur FROM enseignant e
                 LEFT JOIN utilisateur u ON u.id_pers = e.id_pers AND u.est_actif = 1
                 WHERE e.id_pers IN ($in)",
                $idsPers
            );
            $avecCompte = array_values(array_filter($valides, static fn (array $r): bool => $r['id_utilisateur'] !== null));
            if (!$avecCompte) {
                throw new RegleMetierException('Aucun des enseignants choisis ne possède de compte actif : la demande n\'a pas été envoyée.');
            }

            $pdo->prepare('INSERT INTO demande_dispo (titre, message, periode_debut, periode_fin, date_limite, cree_par) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$d['titre'], $d['message'], $d['periode_debut'], $d['periode_fin'], $d['date_limite'], $idResponsable]);
            $id = (int) $pdo->lastInsertId();

            $ins = $pdo->prepare('INSERT INTO demande_dispo_destinataire (id_demande, id_pers) VALUES (?, ?)');
            foreach ($avecCompte as $r) {
                $ins->execute([$id, $r['id_pers']]);
            }
            $idsUtilisateurs = array_map('intval', array_column($avecCompte, 'id_utilisateur'));

            $periode = self::d($d['periode_debut']) . ' au ' . self::d($d['periode_fin']);
            $limite  = self::d($d['date_limite']);

            Notification::notifier($idsUtilisateurs, 'DEMANDE_DISPO', $d['titre'],
                sprintf('%s Période : du %s. Réponse avant le %s.', $d['message'], $periode, $limite), null, 'enseignant/disponibilites');

            Envoi::diffuser('demande_dispo',
                $idsUtilisateurs,
                $d['titre'],
                sprintf(
                    "Bonjour {prenom},\n\n%s\n\nPériode concernée : du %s.\nDate limite de réponse : %s.\n\nDéclarez vos disponibilités ici : %s\n\n - EDT Universitaire",
                    $d['message'], $periode, $limite, Envoi::url('enseignant/disponibilites')
                ),
                sprintf(
                    "Bonjour {prenom},\n\n%s\n\nPériode concernée : du %s.\nDate limite de réponse : %s.\n\nDéclarez vos disponibilités ici : %s\n\n - EDT Universitaire",
                    $d['message'], $periode, $limite, Envoi::url('enseignant/disponibilites')
                ),
            );

            self::journal($idResponsable, 'DEMANDE_DISPO_LANCEE', $id, ['titre' => $d['titre'], 'destinataires' => count($avecCompte)]);

            return ['id' => $id, 'destinataires' => count($avecCompte), 'sans_compte' => count($valides) - count($avecCompte)];
        });
    }
}
