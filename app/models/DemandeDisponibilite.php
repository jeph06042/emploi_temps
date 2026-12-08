<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use App\Helpers\RegleMetierException;

/** Demandes de disponibilité : lancement par le responsable, déclaration et réponse par les enseignants. */
final class DemandeDisponibilite
{
    public const JOURS = ['LUNDI' => 'Lundi', 'MARDI' => 'Mardi', 'MERCREDI' => 'Mercredi', 'JEUDI' => 'Jeudi', 'VENDREDI' => 'Vendredi', 'SAMEDI' => 'Samedi', 'DIMANCHE' => 'Dimanche'];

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
             FROM dispo_ens d JOIN personne p ON p.id_pers = d.id_pers
             WHERE (? IS NULL OR d.id_pers = ?)
             ORDER BY p.nom, p.prenom, FIELD(d.jour, 'LUNDI','MARDI','MERCREDI','JEUDI','VENDREDI','SAMEDI','DIMANCHE'), d.heure_debut
             LIMIT 300",
            [$idPers, $idPers]
        );
    }

    /** Suivi des dernières demandes : réponses reçues et enseignants à relancer. */
    public static function suivi(): array
    {
        return Database::all(
            "SELECT d.id_demande, d.titre, d.periode_debut, d.periode_fin, d.date_limite, d.date_creation,
                    COUNT(x.id_pers) AS nb_destinataires, COUNT(x.date_reponse) AS nb_reponses,
                    GROUP_CONCAT(CASE WHEN x.date_reponse IS NULL THEN CONCAT(p.prenom, ' ', p.nom) END ORDER BY p.nom SEPARATOR ', ') AS en_attente
             FROM demande_dispo d
             LEFT JOIN demande_dispo_destinataire x ON x.id_demande = d.id_demande
             LEFT JOIN personne p ON p.id_pers = x.id_pers
             GROUP BY d.id_demande ORDER BY d.id_demande DESC LIMIT 10"
        );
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
                sprintf('%s Période : du %s. Réponse avant le %s.', $d['message'], $periode, $limite));

            Envoi::diffuser('demande_dispo', $idsUtilisateurs, $d['titre'],
                sprintf("Bonjour {prenom},\n\n%s\n\nPériode concernée : du %s.\nDate limite de réponse : %s.\n\nDéclarez vos disponibilités ici : %s\n\n— EDT Universitaire",
                    $d['message'], $periode, $limite, Envoi::url("enseignant/demandes/$id")));

            self::journal($idResponsable, 'DEMANDE_DISPO_LANCEE', $id, ['titre' => $d['titre'], 'destinataires' => count($avecCompte)]);

            return ['id' => $id, 'destinataires' => count($avecCompte), 'sans_compte' => count($valides) - count($avecCompte)];
        });
    }

    // ----- Côté enseignant -----

    public static function idPersonne(int $idUtilisateur): ?int
    {
        $v = Database::val('SELECT u.id_pers FROM utilisateur u JOIN enseignant e ON e.id_pers = u.id_pers WHERE u.id_utilisateur = ?', [$idUtilisateur]);
        return $v === null ? null : (int) $v;
    }

    public static function pourEnseignant(int $idPers): array
    {
        return Database::all(
            'SELECT d.id_demande, d.titre, d.periode_debut, d.periode_fin, d.date_limite, x.date_reponse
             FROM demande_dispo_destinataire x JOIN demande_dispo d ON d.id_demande = x.id_demande
             WHERE x.id_pers = ? ORDER BY d.id_demande DESC',
            [$idPers]
        );
    }

    /** Une demande, uniquement si l'enseignant en est destinataire (sinon null : même réponse qu'une demande inexistante). */
    public static function trouverPourEnseignant(int $idDemande, int $idPers): ?array
    {
        return Database::row(
            'SELECT d.id_demande, d.titre, d.message, d.periode_debut, d.periode_fin, d.date_limite, x.date_reponse
             FROM demande_dispo_destinataire x JOIN demande_dispo d ON d.id_demande = x.id_demande
             WHERE d.id_demande = ? AND x.id_pers = ?',
            [$idDemande, $idPers]
        );
    }

    public static function disposDe(int $idPers): array
    {
        return Database::all(
            "SELECT id_dispo, jour, heure_debut, heure_fin, type_dispo, commentaire FROM dispo_ens WHERE id_pers = ?
             ORDER BY FIELD(jour, 'LUNDI','MARDI','MERCREDI','JEUDI','VENDREDI','SAMEDI','DIMANCHE'), heure_debut",
            [$idPers]
        );
    }

    public static function ajouterDispo(int $idPers, array $d): void
    {
        Database::exec(
            'INSERT INTO dispo_ens (id_pers, jour, heure_debut, heure_fin, type_dispo, commentaire) VALUES (?, ?, ?, ?, ?, ?)',
            [$idPers, $d['jour'], $d['heure_debut'], $d['heure_fin'], $d['type_dispo'], $d['commentaire'] !== '' ? $d['commentaire'] : null]
        );
    }

    public static function supprimerDispo(int $idPers, int $idDispo): void
    {
        Database::exec('DELETE FROM dispo_ens WHERE id_dispo = ? AND id_pers = ?', [$idDispo, $idPers]);
    }

    /** Envoi de la réponse : le responsable est notifié (cloche + e-mail + WhatsApp) la première fois seulement. */
    public static function repondre(int $idDemande, int $idPers): void
    {
        Database::transaction(function () use ($idDemande, $idPers): void {
            $dem = self::trouverPourEnseignant($idDemande, $idPers) ?? throw new RegleMetierException('Demande introuvable.');
            if ($dem['date_reponse'] !== null) {
                throw new RegleMetierException('Vous avez déjà répondu à cette demande. Vos disponibilités restent consultables par le responsable.');
            }
            if ((int) Database::val('SELECT COUNT(*) FROM dispo_ens WHERE id_pers = ?', [$idPers]) === 0) {
                throw new RegleMetierException('Déclarez au moins une disponibilité ou indisponibilité avant d\'envoyer votre réponse.');
            }
            Database::exec('UPDATE demande_dispo_destinataire SET date_reponse = NOW() WHERE id_demande = ? AND id_pers = ? AND date_reponse IS NULL', [$idDemande, $idPers]);

            $ens = Database::row('SELECT prenom, nom FROM personne WHERE id_pers = ?', [$idPers]);
            $nom = trim($ens['prenom'] . ' ' . $ens['nom']);
            $resp = Database::val('SELECT cree_par FROM demande_dispo WHERE id_demande = ?', [$idDemande]);
            self::journal((int) Database::val('SELECT id_utilisateur FROM utilisateur WHERE id_pers = ?', [$idPers]) ?: null, 'DEMANDE_DISPO_REPONSE', $idDemande, ['enseignant' => $nom]);

            if ($resp !== null) {
                $titre = 'Réponse de ' . $nom;
                Notification::notifier([(int) $resp], 'REPONSE_DISPO', $titre,
                    sprintf('%s a répondu à la demande « %s ». Consultez ses disponibilités.', $nom, $dem['titre']));
                Envoi::diffuser('reponse_dispo', [(int) $resp], $titre,
                    sprintf("Bonjour {prenom},\n\n%s a répondu à votre demande « %s ».\n\nConsultez ses disponibilités : %s\n\n— EDT Universitaire",
                        $nom, $dem['titre'], Envoi::url("responsable/disponibilites?enseignant=$idPers")));
            }
        });
    }
}
