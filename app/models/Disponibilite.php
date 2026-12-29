<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use PDO;

final class Disponibilite
{
    public static function enseignants(): array
    {
        return Database::all(
            "SELECT e.id_pers, p.nom, p.prenom, p.email, p.phone,
                    u.id_utilisateur
             FROM enseignant e
             JOIN personne p ON p.id_pers = e.id_pers
             LEFT JOIN utilisateur u ON u.id_pers = e.id_pers AND u.est_actif = 1 AND u.est_actif = 1
             ORDER BY p.nom, p.prenom"
        );
    }

    public static function declarations(?int $enseignant = null): array
    {
        $sql = "SELECT d.*, p.nom, p.prenom
                FROM dispo_active d
                JOIN personne p ON p.id_pers = d.id_pers";
        $params = [];

        if ($enseignant !== null) {
            $sql .= " WHERE d.id_pers = ?";
            $params[] = $enseignant;
        }

        $sql .= " ORDER BY p.nom, p.prenom,
                  FIELD(d.jour,'LUNDI','MARDI','MERCREDI','JEUDI','VENDREDI','SAMEDI','DIMANCHE'),
                  d.heure_debut";

        return Database::all($sql, $params);
    }

    public static function declarationsEnseignant(int $enseignant): array
    {
        return Database::all(
            "SELECT * FROM dispo_active
             WHERE id_pers = ?
             ORDER BY FIELD(jour,'LUNDI','MARDI','MERCREDI','JEUDI','VENDREDI','SAMEDI','DIMANCHE'),
                      heure_debut",
            [$enseignant]
        );
    }

    public static function demandesPourEnseignant(int $enseignant): array
    {
        return Database::all(
            "SELECT d.id_demande, d.titre, d.message, d.date_limite, d.canal,
                    r.statut, r.date_reponse, p.prenom AS responsable_prenom,
                    p.nom AS responsable_nom
             FROM demande_disponibilite_enseignant r
             JOIN demande_disponibilite d ON d.id_demande = r.id_demande
             JOIN personne p ON p.id_pers = d.id_responsable
             WHERE r.id_pers = ?
             ORDER BY d.date_creation DESC",
            [$enseignant]
        );
    }

    public static function creerDemande(int $responsable, array $data, array $enseignants): int
    {
        return Database::transaction(function (PDO $pdo) use ($responsable, $data, $enseignants): int {
            $stmt = $pdo->prepare(
                "INSERT INTO demande_disponibilite
                    (id_responsable, titre, message, date_limite, canal)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $responsable,
                $data['titre'],
                $data['message'],
                $data['date_limite'],
                $data['canal'],
            ]);

            $id = (int) $pdo->lastInsertId();
            $insert = $pdo->prepare(
                "INSERT INTO demande_disponibilite_enseignant (id_demande, id_pers)
                 VALUES (?, ?)"
            );

            foreach (array_unique(array_map('intval', $enseignants)) as $enseignant) {
                $insert->execute([$id, $enseignant]);
            }

            return $id;
        });
    }

    public static function marquerReponse(int $demande, int $enseignant): void
    {
        Database::exec(
            "UPDATE demande_disponibilite_enseignant
             SET statut = 'REPONDU', date_reponse = NOW()
             WHERE id_demande = ? AND id_pers = ?",
            [$demande, $enseignant]
        );
    }

    public static function enregistrer(int $enseignant, array $data): void
    {
        Database::exec(
            "INSERT INTO dispo_ens
                (id_pers, jour, heure_debut, heure_fin, type_dispo, commentaire)
             VALUES (?, ?, ?, ?, ?, ?)",
            [
                $enseignant,
                $data['jour'],
                $data['heure_debut'],
                $data['heure_fin'],
                $data['type_dispo'],
                $data['commentaire'] !== '' ? $data['commentaire'] : null,
            ]
        );
    }

    public static function supprimer(int $idDispo, int $enseignant): void
    {
        Database::exec(
            'DELETE FROM dispo_ens WHERE id_dispo = ? AND id_pers = ?',
            [$idDispo, $enseignant]
        );
    }

    public static function enseignantsSelectionnes(array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        return Database::all(
            "SELECT e.id_pers, p.prenom, p.nom, p.email, p.phone
             FROM enseignant e
             JOIN personne p ON p.id_pers = e.id_pers
             JOIN utilisateur u ON u.id_pers = e.id_pers AND u.est_actif = 1
             WHERE e.id_pers IN ($placeholders)",
            $ids
        );
    }
}
