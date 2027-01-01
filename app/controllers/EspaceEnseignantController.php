<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Helpers\Auth;
use App\Helpers\Grille;
use App\Helpers\Logger;
use App\Helpers\Session;
use App\Models\Emploi;
use App\Models\EspaceEnseignant;
use App\Models\Planning;

final class EspaceEnseignantController extends BaseController
{
    private function pers(): int { return (int) Auth::persId(); }

    /**
     * Mon emploi du temps : un document officiel par emploi du temps publié où j'interviens
     * (donc par filière / semestre), limité à mes séances. Lecture seule + téléchargement PDF.
     */
    public function emploi(): void
    {
        $pers = $this->pers();
        $ids = array_column(Database::all(
            "SELECT DISTINCT s.id_emploi AS id
             FROM seance s
             JOIN seance_enseignant se ON se.id_seance = s.id_seance
             JOIN emploi_temps et ON et.id_emploi = s.id_emploi
             WHERE se.id_pers = ? AND et.statut = 'PUBLIE'",
            [$pers]
        ), 'id');

        $creneaux = Planning::creneaux();
        $documents = [];
        foreach ($ids as $id) {
            $e = Emploi::trouver((int) $id);
            if (!$e) {
                continue;
            }
            // Le cumul d'heures est calculé sur tout l'emploi (Planning::seances) avant de ne garder que mes séances.
            $mes = array_values(array_filter(
                Planning::seances((int) $id),
                static fn (array $s): bool => in_array($pers, array_column($s['enseignants'], 'id'), true)
            ));
            if (!$mes) {
                continue;
            }
            $documents[] = [
                'e'      => $e,
                'grille' => Grille::construire($mes, $creneaux, Grille::lundi($e['date_debut'])),
                'bilan'  => null,   // le bilan « EC prévus / programmés » concerne tout l'emploi, pas un enseignant
            ];
        }
        usort($documents, static fn (array $a, array $b): int =>
            [$a['e']['libelle_filiere'], $a['e']['numero'] ?? 0] <=> [$b['e']['libelle_filiere'], $b['e']['numero'] ?? 0]);

        $this->view('enseignant/emploi', ['title' => 'Mon emploi du temps', 'documents' => $documents], 'enseignant');
    }

    public function cours(): void
    {
        $this->view('enseignant/cours', ['title'=>'Mes cours','cours'=>EspaceEnseignant::cours($this->pers())], 'enseignant');
    }

    public function disponibilites(): void
    {
        $this->view('enseignant/disponibilites', [
            'title'=>'Mes disponibilités', 'dispos'=>EspaceEnseignant::disponibilites($this->pers()),
            'jours'=>['LUNDI','MARDI','MERCREDI','JEUDI','VENDREDI','SAMEDI']
        ], 'enseignant');
    }

    public function ajouterDisponibilite(): void
    {
        $jours=['LUNDI','MARDI','MERCREDI','JEUDI','VENDREDI','SAMEDI'];
        // Trois plages seulement : les heures sont fixées côté serveur (aucune dépendance au navigateur)
        $plages=['MATIN'=>['07:30','11:30'],'APRES_MIDI'=>['12:00','16:00'],'JOURNEE'=>['07:30','16:00']];
        $plage=$this->input('plage');
        [$debut,$fin]=$plages[$plage] ?? ['',''];
        $type=$this->input('type_dispo'); $jour=$this->input('jour');
        $erreurs=[];
        if (!in_array($jour,$jours,true)) $erreurs['jour']='Sélectionnez un jour valide.';
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$debut) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$fin) || $fin <= $debut) $erreurs['heure']='Choisissez une plage horaire : matin, après-midi ou toute la journée.';
        if (!in_array($type,['DISPONIBLE','INDISPONIBLE'],true)) $erreurs['type_dispo']='Sélectionnez un type valide.';
        $commentaire=$this->input('commentaire');
        if (mb_strlen($commentaire)>255) $erreurs['commentaire']='255 caractères maximum.';
        if ($erreurs) $this->retour('enseignant/disponibilites',$erreurs);
        // Les plages qui se chevauchent le même jour sont refusées pour éviter des déclarations contradictoires.
        $overlap=(int)Database::val(
            'SELECT COUNT(*) FROM dispo_active WHERE id_pers=? AND jour=? AND heure_debut < ? AND heure_fin > ?',
            [$this->pers(),$jour,$fin,$debut]
        );
        if ($overlap) {
            Session::withOld($_POST);
            Session::flash('error','Cette plage chevauche déjà une disponibilité ou une indisponibilité déclarée pour ce jour.');
            redirect('enseignant/disponibilites');
        }
        $id=EspaceEnseignant::ajouterDisponibilite($this->pers(),[
            'jour'=>$jour,'heure_debut'=>$debut.':00','heure_fin'=>$fin.':00','type_dispo'=>$type,'commentaire'=>$commentaire
        ]);
        \App\Helpers\Expediteur::planifier(); // prévient le responsable tout de suite
        Logger::log('DISPONIBILITE_ENSEIGNANT_AJOUT', 'dispo_ens', $id, ['jour'=>$jour,'type'=>$type]);
        Session::flash('success','Votre plage a été enregistrée.');
        redirect('enseignant/disponibilites');
    }

    public function supprimerDisponibilite(array $p): void
    {
        $id=(int)$p['id'];
        if (!EspaceEnseignant::supprimerDisponibilite($this->pers(),$id)) abort(404);
        Logger::log('DISPONIBILITE_ENSEIGNANT_SUPPRESSION','dispo_ens',$id);
        Session::flash('success','La plage a été supprimée.');
        redirect('enseignant/disponibilites');
    }

    public function signalements(): void
    {
        $this->view('enseignant/signalements',[
            'title'=>'Signaler un conflit',
            'signalements'=>EspaceEnseignant::signalements($this->pers()),
            'seances'=>EspaceEnseignant::seances($this->pers())
        ],'enseignant');
    }

    public function signaler(): void
    {
        $objet=$this->input('objet'); $description=$this->input('description');
        $idSeance=$this->input('id_seance');
        $erreurs=[];
        if (mb_strlen($objet)<4 || mb_strlen($objet)>120) $erreurs['objet']='L’objet doit contenir entre 4 et 120 caractères.';
        if (mb_strlen($description)<10 || mb_strlen($description)>3000) $erreurs['description']='La description doit contenir entre 10 et 3 000 caractères.';
        $seance=null;
        if ($idSeance!=='') {
            if (!ctype_digit($idSeance) || !EspaceEnseignant::seanceValidePourEnseignant($this->pers(),(int)$idSeance)) $erreurs['id_seance']='Séance invalide ou non rattachée à votre compte.';
            else $seance=(int)$idSeance;
        }
        if ($erreurs) $this->retour('enseignant/signalements',$erreurs);
        $id=EspaceEnseignant::signaler($this->pers(),$seance,$objet,$description);
        // Prévient chaque responsable pédagogique actif : cloche + e-mail + SMS
        $responsables = array_column(Database::all(
            "SELECT DISTINCT u.id_utilisateur
             FROM utilisateur u
             JOIN utilisateur_role ur ON ur.id_utilisateur = u.id_utilisateur
             JOIN role r ON r.id_role = ur.id_role AND r.code = 'RESPONSABLE'
             WHERE u.est_actif = 1"
        ), 'id_utilisateur');
        $p = Database::row('SELECT prenom, nom FROM personne WHERE id_pers = ?', [$this->pers()]);
        $titre = 'Signalement de ' . trim(($p['prenom'] ?? '') . ' ' . ($p['nom'] ?? ''));
        // Détail de la séance concernée (elle se répète chaque semaine : on donne le jour, pas la date)
        $detail = 'Aucune séance précisée';
        if ($seance !== null) {
            $s = Database::row(
                'SELECT s.date_seance, s.heure_debut, s.heure_fin, c.libelle_cours
                 FROM seance s JOIN cours c ON c.id_cours = s.id_cours WHERE s.id_seance = ?',
                [$seance]
            );
            if ($s) {
                $jour = ['lundi','mardi','mercredi','jeudi','vendredi','samedi','dimanche'][(int) date('N', strtotime($s['date_seance'])) - 1];
                $detail = $s['libelle_cours'] . ', le ' . $jour . ' de ' . substr($s['heure_debut'], 0, 5) . ' à ' . substr($s['heure_fin'], 0, 5);
            }
        }
        $lien = 'responsable/signalements/' . $id;
        \App\Models\Notification::notifier($responsables, 'INFO', $titre, "Objet : $objet. Séance : $detail.", null, $lien);
        // E-mail complet
        \App\Models\Envoi::diffuser('signalement', $responsables, $titre,
            "Bonjour {prenom},\n\n$titre.\n\nObjet : $objet\nSéance : $detail\n\nMessage :\n$description\n\nVoir le détail : " . \App\Models\Envoi::url($lien) . "\n\n - EDT Universitaire");
        // SMS court (payant)
        \App\Models\Envoi::diffuser('signalement_sms', $responsables, $titre,
            "EDT : $titre. Objet : $objet. Détail : " . \App\Models\Envoi::url($lien));
        Logger::log('SIGNALEMENT_ENSEIGNANT','signalement_enseignant',$id);
        Session::flash('success','Votre signalement a été enregistré.');
        redirect('enseignant/signalements');
    }

    private function dateValide(string $d): bool
    {
        $x=\DateTimeImmutable::createFromFormat('!Y-m-d',$d);
        return $x && $x->format('Y-m-d')===$d;
    }
}
