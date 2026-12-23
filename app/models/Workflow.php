<?php
class Workflow
{
    public function __construct(private PDO $db) {}

    private function q(string $sql, array $p = []): PDOStatement {
        $s = $this->db->prepare($sql); $s->execute($p); return $s;
    }
    private function journal(int $user, string $action, ?int $vid = null): void {
        $this->q('INSERT INTO journal_edt(user_id,action,validation_id,ip) VALUES(?,?,?,?)',
            [$user, $action, $vid, $_SERVER['REMOTE_ADDR'] ?? null]);
    }
    public function coffre(int $id): ?array {
        return $this->q('SELECT * FROM directeur_coffre WHERE user_id=?', [$id])->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public function enAttente(): array {
        return $this->q("SELECT * FROM validation_edt WHERE statut='soumis' ORDER BY soumis_le")->fetchAll(PDO::FETCH_ASSOC);
    }
    public function trouver(int $id): ?array {
        return $this->q('SELECT * FROM validation_edt WHERE id=?', [$id])->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public function soumettre(int $emploiId, int $respo): void {
        $lignes = contenuEmploi($this->db, $emploiId);
        if (!$lignes) throw new RuntimeException('Emploi du temps vide');
        if ($this->q("SELECT 1 FROM validation_edt WHERE emploi_id=? AND statut='soumis'", [$emploiId])->fetch())
            throw new RuntimeException('Déjà en attente chez le directeur');
        $v = 1 + (int)$this->q('SELECT MAX(version) FROM validation_edt WHERE emploi_id=?', [$emploiId])->fetchColumn();
        $this->q("INSERT INTO validation_edt(emploi_id,version,statut,contenu,soumis_par,soumis_le) VALUES(?,?,'soumis',?,?,NOW())",
            [$emploiId, $v, json_encode($lignes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $respo]);
        $this->journal($respo, 'soumission', (int)$this->db->lastInsertId());
    }
    /** Première configuration uniquement. Retourne le secret TOTP à saisir dans Aegis. */
    public function enroler(int $id, string $signature, string $cachet, string $phrase): string {
        if ($this->coffre($id)) throw new RuntimeException('Coffre déjà configuré');
        if (strlen($phrase) < 12) throw new RuntimeException('Phrase secrète : 12 caractères minimum');
        $k = openssl_pkey_new(['private_key_bits' => 3072, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($k, $privee, $phrase);
        $secret = Securite::nouveauSecret();
        $this->q('INSERT INTO directeur_coffre(user_id,signature_enc,cachet_enc,cle_privee,cle_publique,totp_enc) VALUES(?,?,?,?,?,?)',
            [$id, Securite::chiffrer($signature), Securite::chiffrer($cachet), $privee,
             openssl_pkey_get_details($k)['key'], Securite::chiffrer($secret)]);
        $this->journal($id, 'enrolement');
        return $secret;
    }
    private static function message(array $v, string $date): string {
        return implode('|', [$v['emploi_id'], $v['version'], $date, hash('sha256', $v['contenu'])]);
    }
    public function signer(int $vid, int $dir, string $phrase, string $code): void {
        $c = $this->coffre($dir) ?? throw new RuntimeException('Configurez d\'abord votre signature');
        if ($c['bloque_jusqua'] && strtotime($c['bloque_jusqua']) > time()) throw new RuntimeException('Trop d\'essais, réessayez plus tard');
        $v = $this->trouver($vid);
        if (!$v || $v['statut'] !== 'soumis') throw new RuntimeException('Version non disponible à la signature');
        $pas = Securite::verifierTotp(Securite::dechiffrer($c['totp_enc']), $code, (int)$c['totp_dernier']);
        $cle = openssl_pkey_get_private($c['cle_privee'], $phrase);
        if ($pas === null || !$cle) {
            $n = $c['echecs'] + 1;
            $this->q('UPDATE directeur_coffre SET echecs=?, bloque_jusqua=? WHERE user_id=?',
                [$n >= 5 ? 0 : $n, $n >= 5 ? date('Y-m-d H:i:s', time() + 900) : null, $dir]);
            $this->journal($dir, 'echec_signature', $vid);
            throw new RuntimeException('Phrase secrète ou code incorrect');
        }
        if (json_decode($v['contenu'], true) != contenuEmploi($this->db, (int)$v['emploi_id']))
            throw new RuntimeException('L\'emploi du temps a changé depuis sa soumission : rejetez-le');
        $date = date('c');
        openssl_sign(self::message($v, $date), $sig, $cle, OPENSSL_ALGO_SHA256);
        $this->db->beginTransaction();
        try {
            $this->q("UPDATE validation_edt SET statut='remplace' WHERE emploi_id=? AND statut='publie'", [$v['emploi_id']]);
            $ok = $this->q("UPDATE validation_edt SET statut='publie', directeur_id=?, cle_publique=?, signature_num=?, image_signature=?, image_cachet=?, signe_le=?, code_verif=? WHERE id=? AND statut='soumis'",
                [$dir, $c['cle_publique'], base64_encode($sig), $c['signature_enc'], $c['cachet_enc'], $date, bin2hex(random_bytes(16)), $vid])->rowCount();
            if (!$ok) throw new RuntimeException('Déjà traité');
            $this->q('UPDATE directeur_coffre SET totp_dernier=?, echecs=0, bloque_jusqua=NULL WHERE user_id=?', [$pas, $dir]);
            $this->journal($dir, 'signature_publication', $vid);
            $this->db->commit();
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
    }
    public function rejeter(int $vid, int $dir, string $motif): void {
        if (trim($motif) === '') throw new RuntimeException('Indiquez le motif du rejet');
        if ($this->q("UPDATE validation_edt SET statut='rejete', motif=?, directeur_id=? WHERE id=? AND statut='soumis'", [$motif, $dir, $vid])->rowCount())
            $this->journal($dir, 'rejet', $vid);
    }
    /** Version officielle : à utiliser dans les vues enseignant et étudiant. */
    public function publiee(int $emploiId): ?array {
        return $this->q("SELECT * FROM validation_edt WHERE emploi_id=? AND statut='publie'", [$emploiId])->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public function verifier(string $code): ?array {
        $v = $this->q('SELECT * FROM validation_edt WHERE code_verif=?', [$code])->fetch(PDO::FETCH_ASSOC);
        if (!$v) return null;
        $v['authentique'] = openssl_verify(self::message($v, $v['signe_le']), base64_decode($v['signature_num']), $v['cle_publique'], OPENSSL_ALGO_SHA256) === 1;
        return $v;
    }
}
