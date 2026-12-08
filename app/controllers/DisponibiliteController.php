<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Config;
use App\Config\Database;
use App\Helpers\Auth;
use App\Helpers\Logger;
use App\Helpers\Session;
use App\Models\Disponibilite;

final class DisponibiliteController extends BaseController
{
    private const JOURS = [
        'LUNDI', 'MARDI', 'MERCREDI', 'JEUDI',
        'VENDREDI', 'SAMEDI', 'DIMANCHE',
    ];

    public function responsableIndex(): void
    {
        $enseignants = Disponibilite::enseignants();
        $filtre = isset($_GET['enseignant']) ? (int) $_GET['enseignant'] : null;

        $this->view('responsable/disponibilites', [
            'title' => 'Disponibilités des enseignants',
            'enseignants' => $enseignants,
            'selected' => $filtre,
            'rows' => Disponibilite::declarations($filtre ?: null),
        ], 'responsable');
    }

    public function envoyerDemande(): void
    {
        $ids = array_values(array_unique(array_map('intval', $_POST['enseignants'] ?? [])));
        $titre = trim((string) ($_POST['titre'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));
        $dateLimite = trim((string) ($_POST['date_limite'] ?? ''));
        $canal = strtoupper(trim((string) ($_POST['canal'] ?? 'EMAIL')));

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateLimite);
        $erreurs = [];

        if ($titre === '' || mb_strlen($titre) > 150) {
            $erreurs[] = 'Le titre est obligatoire (150 caractères maximum).';
        }
        if ($message === '' || mb_strlen($message) > 500) {
            $erreurs[] = 'Le message est obligatoire (500 caractères maximum).';
        }
        if (!$date || $date->format('Y-m-d') !== $dateLimite || $dateLimite < date('Y-m-d')) {
            $erreurs[] = 'La date limite doit être une date valide, égale ou postérieure à aujourd’hui.';
        }
        if (!in_array($canal, ['EMAIL', 'SMS'], true)) {
            $erreurs[] = 'Le canal de notification est invalide.';
        }
        if (!$ids) {
            $erreurs[] = 'Sélectionnez au moins un enseignant.';
        }

        $destinataires = Disponibilite::enseignantsSelectionnes($ids);
        if (count($destinataires) !== count($ids)) {
            $erreurs[] = 'Un ou plusieurs enseignants sélectionnés sont introuvables.';
        }

        foreach ($destinataires as $destinataire) {
            $contact = $canal === 'EMAIL' ? $destinataire['email'] : $destinataire['phone'];
            if (!$contact) {
                $erreurs[] = 'Un enseignant sélectionné ne possède pas de ' .
                    ($canal === 'EMAIL' ? 'adresse e-mail' : 'numéro de téléphone') . '.';
                break;
            }
        }

        if ($erreurs) {
            Session::flash('error', implode(' ', $erreurs));
            redirect('responsable/disponibilites');
        }

        try {
            $id = Disponibilite::creerDemande(
                (int) Auth::persId(),
                [
                    'titre' => $titre,
                    'message' => $message,
                    'date_limite' => $dateLimite,
                    'canal' => $canal,
                ],
                $ids
            );

            $envoyes = 0;
            $echecs = [];
            foreach ($destinataires as $destinataire) {
                $ok = $canal === 'EMAIL'
                    ? $this->envoyerEmail($destinataire['email'], $titre, $message, $dateLimite)
                    : $this->envoyerSms($destinataire['phone'], $message . ' Date limite : ' . $dateLimite);

                if ($ok) {
                    $envoyes++;
                } else {
                    $echecs[] = trim($destinataire['prenom'] . ' ' . $destinataire['nom']);
                }
            }

            Logger::log('DEMANDE_DISPONIBILITE', 'demande_disponibilite', $id, [
                'canal' => $canal,
                'destinataires' => $ids,
                'envoyes' => $envoyes,
            ]);

            if ($envoyes === count($destinataires)) {
                Session::flash('success', 'Demande enregistrée et notification envoyée aux enseignants sélectionnés.');
            } else {
                Session::flash(
                    'error',
                    "Demande enregistrée. Notifications envoyées : $envoyes/" .
                    count($destinataires) . '. Échec pour : ' . implode(', ', $echecs) .
                    '. Vérifiez la configuration du service ' . $canal . '.'
                );
            }
        } catch (\Throwable $e) {
            error_log('Demande de disponibilité : ' . $e->getMessage());
            Session::flash('error', 'Impossible d’enregistrer la demande de disponibilité.');
        }

        redirect('responsable/disponibilites');
    }

    public function enseignantIndex(): void
    {
        $id = (int) Auth::persId();

        $this->view('enseignant/disponibilites', [
            'title' => 'Mes disponibilités',
            'demandes' => Disponibilite::demandesPourEnseignant($id),
            'rows' => Disponibilite::declarationsEnseignant($id),
        ], 'enseignant');
    }

    public function enregistrerPourEnseignant(): void
    {
        $id = (int) Auth::persId();
        $data = [
            'jour' => strtoupper(trim((string) ($_POST['jour'] ?? ''))),
            'heure_debut' => trim((string) ($_POST['heure_debut'] ?? '')),
            'heure_fin' => trim((string) ($_POST['heure_fin'] ?? '')),
            'type_dispo' => strtoupper(trim((string) ($_POST['type_dispo'] ?? 'DISPONIBLE'))),
            'commentaire' => trim((string) ($_POST['commentaire'] ?? '')),
        ];

        $heureValide = static fn (string $heure): bool =>
            (bool) preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $heure);

        if (
            !in_array($data['jour'], self::JOURS, true) ||
            !in_array($data['type_dispo'], ['DISPONIBLE', 'INDISPONIBLE'], true) ||
            !$heureValide($data['heure_debut']) ||
            !$heureValide($data['heure_fin']) ||
            $data['heure_fin'] <= $data['heure_debut'] ||
            mb_strlen($data['commentaire']) > 255
        ) {
            Session::flash('error', 'Vérifiez le jour, le statut et l’intervalle horaire.');
            redirect('enseignant/disponibilites');
        }

        try {
            Disponibilite::enregistrer($id, $data);
            Logger::log('DISPONIBILITE_SAISIE', 'dispo_ens', $id, $data);
            Session::flash('success', 'Votre disponibilité a été enregistrée.');
        } catch (\Throwable $e) {
            error_log('Disponibilité enseignant : ' . $e->getMessage());
            Session::flash('error', 'Impossible d’enregistrer votre disponibilité.');
        }

        redirect('enseignant/disponibilites');
    }

    public function supprimerPourEnseignant(array $params): void
    {
        $id = (int) Auth::persId();
        Disponibilite::supprimer((int) $params['id'], $id);
        Logger::log('DISPONIBILITE_SUPPRESSION', 'dispo_ens', (int) $params['id']);
        Session::flash('success', 'Déclaration supprimée.');
        redirect('enseignant/disponibilites');
    }

    public function terminerDemande(array $params): void
    {
        $id = (int) Auth::persId();
        $demande = (int) $params['id'];

        $existe = Database::val(
            'SELECT 1 FROM demande_disponibilite_enseignant WHERE id_demande = ? AND id_pers = ?',
            [$demande, $id]
        );

        if (!$existe) {
            abort(404);
        }

        Disponibilite::marquerReponse($demande, $id);
        Session::flash('success', 'Votre réponse à la demande a été marquée comme terminée.');
        redirect('enseignant/disponibilites');
    }

    private function envoyerEmail(string $destinataire, string $titre, string $message, string $dateLimite): bool
    {
        $from = (string) Config::get('mail.from', '');
        $headers = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n";
        if ($from !== '') {
            $headers .= 'From: ' . $from . "\r\n";
        }

        $corps = $message . "\n\nDate limite de réponse : " . $dateLimite .
            "\nConnectez-vous à votre espace enseignant pour déclarer vos disponibilités.";

        return @mail($destinataire, '=?UTF-8?B?' . base64_encode($titre) . '?=', $corps, $headers);
    }

    private function envoyerSms(string $numero, string $message): bool
    {
        $endpoint = (string) Config::get('sms.endpoint', '');
        $token = (string) Config::get('sms.token', '');

        if ($endpoint === '' || !function_exists('curl_init')) {
            return false;
        }

        $curl = curl_init($endpoint);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => array_filter([
                'Content-Type: application/json',
                $token !== '' ? 'Authorization: Bearer ' . $token : null,
            ]),
            CURLOPT_POSTFIELDS => json_encode(
                ['to' => $numero, 'message' => $message],
                JSON_UNESCAPED_UNICODE
            ),
            CURLOPT_TIMEOUT => 15,
        ]);

        curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $erreur = curl_errno($curl);
        curl_close($curl);

        return $erreur === 0 && $status >= 200 && $status < 300;
    }
}
