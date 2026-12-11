<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use App\Helpers\RegleMetierException;

/** Demandes de disponibilité lancées par le responsable. La réponse est détectée par le déclencheur SQL trg_dispo_ens_ai (voir migration). */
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
             LIMIT 3000",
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
                sprintf('%s Période : du %s. Réponse avant le %s.', $d['message'], $periode, $limite), null, 'enseignant/disponibilites');

            Envoi::diffuser('demande_dispo', $idsUtilisateurs, $d['titre'],
                sprintf("Bonjour {prenom},\n\n%s\n\nPériode concernée : du %s.\nDate limite de réponse : %s.\n\nDéclarez vos disponibilités ici : %s\n\n— EDT Universitaire",
                    $d['message'], $periode, $limite, Envoi::url('enseignant/disponibilites')));

            self::journal($idResponsable, 'DEMANDE_DISPO_LANCEE', $id, ['titre' => $d['titre'], 'destinataires' => count($avecCompte)]);

            return ['id' => $id, 'destinataires' => count($avecCompte), 'sans_compte' => count($valides) - count($avecCompte)];
        });
    }
}
