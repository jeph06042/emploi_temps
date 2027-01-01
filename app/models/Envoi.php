<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Config;
use App\Config\Database;
use App\Helpers\Messagerie;

/**
 * File d'envoi des messages externes (e-mail / WhatsApp). Les pages web ne font QUE des insertions rapides ;
 * l'envoi réel est fait par bin/envoyer_notifications.php (planifié chaque minute).
 */
final class Envoi
{
    public static function canalActif(string $canal): bool
    {
        $bloc = ['EMAIL' => 'mail', 'WHATSAPP' => 'whatsapp', 'SMS' => 'sms'][$canal] ?? '';
        return $bloc !== '' && (bool) Config::get("app.notifications.$bloc.actif", false);
    }

    public static function url(string $chemin): string
    {
        return rtrim((string) Config::get('app.notifications.url_application', ''), '/') . '/' . ltrim($chemin, '/');
    }

    private static function d(string $date): string
    {
        return date('d/m/Y', strtotime($date));
    }

    /**
     * Met en file un message pour chaque utilisateur actif, sur les canaux prévus pour l'événement (config app.notifications.canaux).
     * $modele peut contenir {prenom} et {nom}. Retourne le nombre de messages mis en file.
     * @param int[] $idsUtilisateurs
     */
    public static function diffuser(string $evenement, array $idsUtilisateurs, string $sujet, string $modele): int
    {
        $ids = array_values(array_unique(array_map('intval', $idsUtilisateurs)));
        $canaux = array_values(array_filter((array) Config::get("app.notifications.canaux.$evenement", []), [self::class, 'canalActif']));
        if (!$ids || !$canaux) {
            return 0;
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $personnes = Database::all(
            "SELECT p.prenom, p.nom, p.email, p.phone
             FROM utilisateur u JOIN personne p ON p.id_pers = u.id_pers
             WHERE u.est_actif = 1 AND u.id_utilisateur IN ($in)",
            $ids
        );
        $lignes = [];
        foreach ($personnes as $p) {
            $valeurs = ['{prenom}' => $p['prenom'], '{nom}' => $p['nom']];
            foreach ($canaux as $canal) {
                // Un SMS est payant : texte court (à défaut, le sujet seul).
                $corps = strtr($modele, $valeurs);
                $dest = $canal === 'EMAIL' ? trim((string) $p['email']) : Messagerie::normaliserNumero($p['phone']);
                if ($dest) {
                    $lignes[] = [$canal, mb_substr($dest, 0, 150), mb_substr($sujet, 0, 150), $corps];
                }
            }
        }
        foreach (array_chunk($lignes, 100) as $lot) {
            $vals = implode(',', array_fill(0, count($lot), '(?, ?, ?, ?)'));
            Database::exec("INSERT INTO envoi_notification (canal, destinataire, sujet, corps) VALUES $vals", array_merge(...$lot));
        }
        if ($lignes) {
            \App\Helpers\Expediteur::planifier();
        }
        return count($lignes);
    }

    /** À la publication : étudiants de la filière/semestre et enseignants intervenants (appelé dans la transaction de Emploi::publier). */
    public static function publication(array $e, int $idEmploi, bool $remplace): void
    {
        $periode = self::d($e['date_debut']) . ' au ' . self::d($e['date_fin']);
        $quoi    = $remplace ? 'a été mis à jour (il remplace la version précédente)' : 'vient d\'être publié';

        $etudiants = array_column(Database::all(
            'SELECT u.id_utilisateur FROM etudiant et JOIN utilisateur u ON u.id_pers = et.id_pers AND u.est_actif = 1
             WHERE et.id_formation = ? AND et.id_filiere = ? AND et.niveau = CEIL(? / 2)',
            [$e['id_formation'], $e['id_filiere'], $e['numero']]
        ), 'id_utilisateur');
        $intervenants = array_column(Database::all(
            'SELECT DISTINCT u.id_utilisateur FROM seance s
             JOIN seance_enseignant se ON se.id_seance = s.id_seance
             JOIN utilisateur u ON u.id_pers = se.id_pers AND u.est_actif = 1
             WHERE s.id_emploi = ?',
            [$idEmploi]
        ), 'id_utilisateur');

        $sujet = $remplace ? 'Emploi du temps modifié' : 'Nouvel emploi du temps publié';
        $base  = "Bonjour {prenom},\n\nL'emploi du temps %s – %s (du %s) $quoi.\n\nConsultez-le ici : %s\n\n - EDT Universitaire";
        self::diffuser('publication', $etudiants, $sujet,
            sprintf($base, $e['libelle_filiere'], $e['libelle_semestre'], $periode, self::url('etudiant/emploi')));
        self::diffuser('publication', $intervenants, $sujet,
            sprintf($base, $e['libelle_filiere'], $e['libelle_semestre'], $periode, self::url('enseignant/emploi')));
    }

    /**
     * Administrateurs : un résumé (et non un message par ligne, pour rester sous la limite d'envoi de Gmail)
     * des lignes du journal apparues depuis le dernier passage. Cloche + e-mail (canaux « journal »).
     * Appelé par le script planifié.
     */
    public static function resumeJournal(): int
    {
        $curseur = (int) Database::val('SELECT dernier_id_journal FROM suivi_journal_envoi WHERE id = 1');
        $exclure = array_values((array) Config::get('app.notifications.journal_exclure_actions', []));
        $filtre  = 'id_journal > ?';
        $params  = [$curseur];
        if ($exclure) {
            $filtre .= ' AND action NOT IN (' . implode(',', array_fill(0, count($exclure), '?')) . ')';
            array_push($params, ...$exclure);
        }
        $total = (int) Database::val("SELECT COUNT(*) FROM journal_action WHERE $filtre", $params);
        $maxId = (int) Database::val('SELECT COALESCE(MAX(id_journal), 0) FROM journal_action');
        if ($total === 0) {
            if ($maxId > $curseur) {
                Database::exec('UPDATE suivi_journal_envoi SET dernier_id_journal = ? WHERE id = 1', [$maxId]);
            }
            return 0;
        }

        $max = max(1, (int) Config::get('app.notifications.journal_max_lignes', 50));
        $lignes = array_reverse(Database::all(
            "SELECT j.date_action, COALESCE(u.login, ' -') AS login, j.action, CONCAT_WS(' #', j.entite, j.id_entite) AS cible
             FROM journal_action j LEFT JOIN utilisateur u ON u.id_utilisateur = j.id_utilisateur
             WHERE " . str_replace(['id_journal', 'action NOT IN'], ['j.id_journal', 'j.action NOT IN'], $filtre) . " ORDER BY j.id_journal DESC LIMIT $max",
            $params
        ));
        $texte = '';
        foreach ($lignes as $l) {
            $texte .= sprintf("%s  %-12s %s %s\n", date('d/m H:i', strtotime($l['date_action'])), $l['login'], $l['action'], $l['cible']);
        }
        if ($total > $max) {
            $texte .= '… et ' . ($total - $max) . " autre(s) ligne(s).\n";
        }

        $admins = array_column(Database::all(
            "SELECT u.id_utilisateur FROM utilisateur u
             JOIN utilisateur_role ur ON ur.id_utilisateur = u.id_utilisateur JOIN role r ON r.id_role = ur.id_role
             WHERE r.code = 'ADMIN' AND u.est_actif = 1"
        ), 'id_utilisateur');

        $parAction = Database::all("SELECT action, COUNT(*) AS n FROM journal_action WHERE $filtre GROUP BY action ORDER BY n DESC, action LIMIT 6", $params);
        $detail = implode(' · ', array_map(static fn (array $a): string => ucfirst(mb_strtolower(str_replace('_', ' ', $a['action']))) . ' : ' . $a['n'], $parAction));

        $sujet = "Journal d'activité : $total nouvelle(s) action(s)";
        Database::transaction(function () use ($admins, $sujet, $texte, $total, $maxId, $detail): void {
            Notification::notifier($admins, 'JOURNAL', $sujet, "$detail. Ouvrez le journal pour le détail.", null, 'admin/journal');
            self::diffuser('journal', $admins, $sujet,
                "Bonjour {prenom},\n\n$total nouvelle(s) action(s) dans le journal d'activité :\n\n$texte\nJournal complet : " . self::url('admin/journal') . "\n\n - EDT Universitaire");
            Database::exec('UPDATE suivi_journal_envoi SET dernier_id_journal = ? WHERE id = 1', [$maxId]);
        });
        return $total;
    }

    /**
     * Notifications créées directement en base (déclencheur « un enseignant a déclaré sa disponibilité », diffusee = 0) :
     * le script planifié leur ajoute l'e-mail et le WhatsApp du responsable. Appelé par bin/envoyer_notifications.php.
     */
    public static function diffuserReponses(): int
    {
        $rows = Database::all('SELECT id_notification, id_utilisateur, titre, message, lien FROM notification WHERE diffusee = 0 ORDER BY id_notification LIMIT 100');
        foreach ($rows as $r) {
            self::diffuser('reponse_dispo', [(int) $r['id_utilisateur']], $r['titre'],
                "Bonjour {prenom},\n\n{$r['message']}\n\nConsultez : " . self::url((string) $r['lien']) . "\n\n - EDT Universitaire");
            Database::exec('UPDATE notification SET diffusee = 1 WHERE id_notification = ?', [$r['id_notification']]);
        }
        return count($rows);
    }

    /** Messages à envoyer (id croissants, après $apresId), sur les canaux activés uniquement. */
     public static function prochains(int $apresId, int $limite, int $maxTentatives): array
    {
        $canaux = array_values(array_filter(['EMAIL', 'WHATSAPP', 'SMS'], [self::class, 'canalActif']));
        if (!$canaux) {
            return [];
        }
        $in = implode(',', array_fill(0, count($canaux), '?'));
        $limite = max(1, $limite);
        return Database::all(
            "SELECT id_envoi, canal, destinataire, sujet, corps FROM envoi_notification
             WHERE statut = 'EN_ATTENTE' AND tentatives < ? AND id_envoi > ? AND canal IN ($in)
             ORDER BY id_envoi LIMIT $limite",
            array_merge([$maxTentatives, $apresId], $canaux)
        );
    }

    public static function marquerEnvoye(int $id): void
    {
        Database::exec("UPDATE envoi_notification SET statut = 'ENVOYE', tentatives = tentatives + 1, erreur = NULL, date_envoi = NOW() WHERE id_envoi = ?", [$id]);
    }

    public static function marquerEchec(int $id, string $erreur, int $maxTentatives): void
    {
        Database::exec(
            "UPDATE envoi_notification SET tentatives = tentatives + 1, erreur = ?, statut = IF(tentatives >= ?, 'ECHEC', 'EN_ATTENTE') WHERE id_envoi = ?",
            [mb_substr($erreur, 0, 255), $maxTentatives, $id]
        );
    }
}
