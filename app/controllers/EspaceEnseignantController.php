<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Helpers\Auth;
use App\Helpers\Logger;
use App\Helpers\Session;
use App\Models\EspaceEnseignant;

final class EspaceEnseignantController extends BaseController
{
    private function pers(): int { return (int) Auth::persId(); }

    public function emploi(): void
    {
        $f = [
            'debut' => trim((string)($_GET['debut'] ?? '')),
            'fin' => trim((string)($_GET['fin'] ?? '')),
        ];
        if (($f['debut'] !== '' && !$this->dateValide($f['debut'])) || ($f['fin'] !== '' && !$this->dateValide($f['fin'])) || ($f['debut'] && $f['fin'] && $f['debut'] > $f['fin'])) {
            $f = ['debut'=>'','fin'=>''];
            Session::flash('error', 'La période sélectionnée est invalide.');
        }
        $this->view('enseignant/emploi', [
            'title'=>'Mon emploi du temps', 'seances'=>EspaceEnseignant::seances($this->pers(),$f), 'f'=>$f
        ], 'enseignant');
    }

    public function cours(): void
    {
        $this->view('enseignant/cours', ['title'=>'Mes cours','cours'=>EspaceEnseignant::cours($this->pers())], 'enseignant');
    }

    public function disponibilites(): void
    {
        $this->view('enseignant/disponibilites', [
            'title'=>'Mes disponibilités', 'dispos'=>EspaceEnseignant::disponibilites($this->pers()),
            'jours'=>['LUNDI','MARDI','MERCREDI','JEUDI','VENDREDI','SAMEDI','DIMANCHE']
        ], 'enseignant');
    }

    public function ajouterDisponibilite(): void
    {
        $jours=['LUNDI','MARDI','MERCREDI','JEUDI','VENDREDI','SAMEDI','DIMANCHE'];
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
            'SELECT COUNT(*) FROM dispo_ens WHERE id_pers=? AND jour=? AND heure_debut < ? AND heure_fin > ?',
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
