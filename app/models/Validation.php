<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use App\Helpers\Coffre;
use App\Helpers\RegleMetierException;

/** Workflow directeur : soumission, signature, rejet, vérification. */
final class Validation
{
    public static function derniere(int $idEmploi): ?array
    {
        return Database::row('SELECT * FROM validation_edt WHERE id_emploi = ? ORDER BY id DESC LIMIT 1', [$idEmploi]) ?: null;
    }

    /** Données à passer aux vues : ['validation' => …, 'sceaux' => …]. */
    public static function pourVue(int $idEmploi): array
    {
        $v = self::derniere($idEmploi);
        $sceaux = [];
        if ($v && $v['statut'] === 'publie') {
            $img = fn (string $b) => 'data:image/png;base64,' . base64_encode(Coffre::dechiffrer($b));
            $sceaux = ['cachet' => $img($v['image_cachet']), 'signature' => $img($v['image_signature']),
                       'nom' => self::nomDirecteur((int) $v['directeur_id'])];
        }
        return ['validation' => $v, 'sceaux' => $sceaux];
    }

    /** Nom affiché sous le cachet : celui du compte qui a signé (grade inclus s'il est aussi enseignant). */
    private static function nomDirecteur(int $idUtilisateur): string
    {
        return (string) Database::val(
            "SELECT CONCAT_WS(' ', NULLIF(en.grade, ''), p.prenom, UPPER(p.nom))
               FROM utilisateur u JOIN personne p ON p.id_pers = u.id_pers
               LEFT JOIN enseignant en ON en.id_pers = p.id_pers
              WHERE u.id_utilisateur = ?",
            [$idUtilisateur]
        );
    }

    private static function contenu(int $idEmploi): string
    {
        $lignes = Database::all(
            "SELECT e.date_debut, e.date_fin, e.id_formation, e.id_filiere, e.id_semestre,
                    s.id_seance, c.code_cours, c.libelle_cours, sa.libelle_salle, s.date_seance, s.heure_debut, s.heure_fin, s.type_seance,
                    (SELECT GROUP_CONCAT(CONCAT_WS(' ', en.grade, p.prenom, p.nom) ORDER BY p.id_pers SEPARATOR ' / ')
                       FROM seance_enseignant se JOIN personne p ON p.id_pers = se.id_pers JOIN enseignant en ON en.id_pers = p.id_pers
                      WHERE se.id_seance = s.id_seance) AS enseignants
             FROM emploi_temps e JOIN seance s ON s.id_emploi = e.id_emploi
             JOIN cours c ON c.id_cours = s.id_cours JOIN salle sa ON sa.id_salle = s.id_salle
             WHERE e.id_emploi = ? ORDER BY s.id_seance",
            [$idEmploi]
        );
        return (string) json_encode($lignes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public static function soumettre(int $idEmploi, int $idUtilisateur): void
    {
        $e = Emploi::trouver($idEmploi) ?? throw new RegleMetierException('Emploi du temps introuvable.');
        if ($e['statut'] !== 'BROUILLON') {
            throw new RegleMetierException('Seul un brouillon peut être envoyé.');
        }
        if ((self::derniere($idEmploi)['statut'] ?? '') === 'soumis') {
            throw new RegleMetierException('Déjà en attente chez le directeur.');
        }
        if (Planning::compter($idEmploi) === 0) {
            throw new RegleMetierException('Programmez au moins une séance.');
        }
        Conflits::viderCache();
        if ($b = Conflits::bloquants(Conflits::emploi($e))) {
            throw new RegleMetierException(count($b) . ' conflit(s) à résoudre avant l’envoi.');
        }
        Database::exec('INSERT INTO validation_edt (id_emploi, contenu, soumis_par, soumis_le) VALUES (?, ?, ?, NOW())',
            [$idEmploi, self::contenu($idEmploi), $idUtilisateur]);
        $directeurs = array_column(Database::all(
            "SELECT u.id_utilisateur FROM utilisateur u JOIN utilisateur_role ur ON ur.id_utilisateur = u.id_utilisateur
             JOIN role r ON r.id_role = ur.id_role WHERE r.code = 'DIRECTEUR' AND u.est_actif = 1"
        ), 'id_utilisateur');
        Notification::notifier($directeurs, 'INFO', 'Emploi du temps à signer',
            sprintf('%s – %s (du %s au %s) attend votre signature.', $e['libelle_filiere'], $e['libelle_semestre'], date_courte($e['date_debut']), date_courte($e['date_fin'])),
            $idEmploi, 'directeur/signatures');

        // E-mail et SMS au directeur (canaux « validation » de app/config/app.php).
        Envoi::diffuser('validation', $directeurs, 'Emploi du temps à signer',
            sprintf("Bonjour M. le Directeur,\n\nVous avez un emploi du temps %s – %s en attente de la signature : %s",
                $e['libelle_filiere'], $e['libelle_semestre'], Envoi::url('directeur/signatures')));
    }

    public static function enAttente(): array
    {
        return Database::all("SELECT v.id, v.id_emploi, v.soumis_le FROM validation_edt v
            JOIN emploi_temps e ON e.id_emploi = v.id_emploi AND e.statut = 'BROUILLON'
            WHERE v.statut = 'soumis' ORDER BY v.soumis_le");
    }

    public static function configure(int $idDirecteur): bool
    {
        return (bool) Database::val('SELECT 1 FROM directeur_coffre WHERE id_utilisateur = ?', [$idDirecteur]);
    }

    /** Première configuration. Retourne la clé TOTP à saisir dans Aegis. */
    public static function enroler(int $id, string $signature, string $cachet, string $phrase): string
    {
        if (self::configure($id)) {
            throw new RegleMetierException('Signature déjà configurée.');
        }
        if (strlen($phrase) < 12) {
            throw new RegleMetierException('Phrase secrète : 12 caractères minimum.');
        }
        $options = ['private_key_bits' => 3072, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $conf = dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf'; // XAMPP sous Windows
        if (is_file($conf)) {
            $options['config'] = $conf;
        }
        $k = openssl_pkey_new($options);
        if (!$k || !openssl_pkey_export($k, $privee, $phrase, $options)) {
            throw new RegleMetierException('Impossible de créer la clé de signature (configuration OpenSSL).');
        }
        $secret = Coffre::nouveauSecret();
        Database::exec('INSERT INTO directeur_coffre (id_utilisateur, signature_enc, cachet_enc, cle_privee, cle_publique, totp_enc) VALUES (?, ?, ?, ?, ?, ?)',
            [$id, Coffre::chiffrer($signature), Coffre::chiffrer($cachet), $privee, openssl_pkey_get_details($k)['key'], Coffre::chiffrer($secret)]);
        return $secret;
    }

    private static function message(array $v, string $date): string
    {
        return $v['id_emploi'] . '|' . $v['id'] . '|' . $date . '|' . hash('sha256', $v['contenu']);
    }

    /** Signe puis publie dans la même transaction (via Emploi::publier). */
    public static function signer(int $id, int $dir, string $phrase, string $code): array
    {
        $c = Database::row('SELECT * FROM directeur_coffre WHERE id_utilisateur = ?', [$dir])
            ?: throw new RegleMetierException('Configurez d’abord votre signature.');
        if ((int) $c['bloque_jusqua'] > time()) {
            throw new RegleMetierException('Trop d’essais : réessayez dans 15 minutes.');
        }
        $v = Database::row("SELECT * FROM validation_edt WHERE id = ? AND statut = 'soumis'", [$id])
            ?: throw new RegleMetierException('Cette demande n’est plus en attente.');

        $secret = Coffre::dechiffrer($c['totp_enc']);
        $pas = null;
        foreach ([-1, 0, 1] as $d) {
            $p = intdiv(time(), 30) + $d;
            if ($p > (int) $c['totp_dernier'] && hash_equals(Coffre::totp($secret, $p), $code)) {
                $pas = $p;
                break;
            }
        }
        $cle = openssl_pkey_get_private($c['cle_privee'], $phrase);
        if ($pas === null || !$cle) {
            $n = (int) $c['echecs'] + 1;
            Database::exec('UPDATE directeur_coffre SET echecs = ?, bloque_jusqua = ? WHERE id_utilisateur = ?',
                [$n >= 5 ? 0 : $n, $n >= 5 ? time() + 900 : 0, $dir]);
            throw new RegleMetierException('Phrase secrète ou code incorrect.');
        }

        $resultat = Emploi::publier((int) $v['id_emploi'], function (\PDO $pdo) use ($v, $c, $cle, $pas, $dir): void {
            if (self::contenu((int) $v['id_emploi']) !== $v['contenu']) {
                throw new RegleMetierException('L’emploi du temps a changé depuis son envoi : rejetez-le.');
            }
            $date = date('c');
            openssl_sign(self::message($v, $date), $sig, $cle, OPENSSL_ALGO_SHA256);
            $maj = $pdo->prepare("UPDATE validation_edt SET statut = 'publie', directeur_id = ?, cle_publique = ?, signature_num = ?,
                image_signature = ?, image_cachet = ?, signe_le = ?, code_verif = ? WHERE id = ? AND statut = 'soumis'");
            $maj->execute([$dir, $c['cle_publique'], base64_encode($sig), $c['signature_enc'], $c['cachet_enc'], $date, bin2hex(random_bytes(16)), $v['id']]);
            if ($maj->rowCount() !== 1) {
                throw new RegleMetierException('Demande déjà traitée.');
            }
            $pdo->prepare('UPDATE directeur_coffre SET totp_dernier = ?, echecs = 0 WHERE id_utilisateur = ?')->execute([$pas, $dir]);
        });
        Notification::notifier([(int) $v['soumis_par']], 'PUBLICATION', 'Emploi du temps signé et publié',
            'Le directeur a signé l’emploi du temps que vous avez envoyé. Il est maintenant publié.',
            (int) $v['id_emploi'], 'responsable/emplois/' . (int) $v['id_emploi']);
        return $resultat;
    }

    public static function rejeter(int $id, int $dir, string $motif): void
    {
        $motif = trim($motif);
        if ($motif === '') {
            throw new RegleMetierException('Indiquez le motif du rejet.');
        }
        $modifie = Database::exec("UPDATE validation_edt SET statut = 'rejete', motif = ?, directeur_id = ? WHERE id = ? AND statut = 'soumis'",
            [mb_substr($motif, 0, 500), $dir, $id]);
        if ($modifie && ($v = Database::row('SELECT id_emploi, soumis_par FROM validation_edt WHERE id = ?', [$id]))) {
            Notification::notifier([(int) $v['soumis_par']], 'MODIFICATION', 'Emploi du temps rejeté', 'Motif : ' . $motif,
                (int) $v['id_emploi'], 'responsable/emplois/' . (int) $v['id_emploi']);
            try {
                // SMS payant : message court, motif abrégé (le même texte part par e-mail).
                Envoi::diffuser('rejet', [(int) $v['soumis_par']], 'Emploi du temps rejeté',
                    'EDT : votre emploi du temps a été rejeté par le directeur. Motif : ' . mb_strimwidth($motif, 0, 80, '...')
                        . "\nModifier : " . Envoi::url('responsable/emplois/' . (int) $v['id_emploi']));
            } catch (\Throwable $e) {
                // Le rejet est déjà enregistré : une panne d'envoi ne doit pas l'interrompre.
                error_log('Envoi du rejet : ' . $e->getMessage());
            }
        }
    }

    public static function verifier(string $code): ?array
    {
        $v = Database::row('SELECT v.*, e.statut AS statut_emploi FROM validation_edt v
            LEFT JOIN emploi_temps e ON e.id_emploi = v.id_emploi WHERE v.code_verif = ?', [$code]);
        if (!$v) {
            return null;
        }
        $v['authentique'] = openssl_verify(self::message($v, $v['signe_le']), base64_decode($v['signature_num']), $v['cle_publique'], OPENSSL_ALGO_SHA256) === 1;
        return $v;
    }
}