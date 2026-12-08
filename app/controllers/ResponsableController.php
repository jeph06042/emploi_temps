<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Helpers\Auth;
use App\Helpers\Csrf;
use App\Helpers\Logger;
use App\Helpers\Session;
use App\Models\Programmation;
use RuntimeException;

/** Espace de planification réservé au rôle RESPONSABLE. */
final class ResponsableController extends BaseController
{
    private function exigerBrouillon(int $id): array
    { $e=Programmation::emploi($id)??abort(404); if($e['statut']!=='BROUILLON') { Session::flash('error','Cet emploi n’est plus modifiable.'); redirect('responsable/programmation'); } return $e; }

    public function index(): void
    {
        $this->view('responsable/programmation',['title'=>'Programmation des emplois du temps','emplois'=>Programmation::emplois(),'formations'=>Programmation::options('SELECT id_formation v,libelle_formation l FROM formation ORDER BY libelle_formation'),'filieres'=>Programmation::options('SELECT id_filiere v,libelle_filiere l FROM filiere ORDER BY libelle_filiere'),'semestres'=>Programmation::optionsSemestres()],'responsable');
    }

    public function creerEmploi(): void
    {
        $d=['date_debut'=>trim($_POST['date_debut']??''),'date_fin'=>trim($_POST['date_fin']??''),'id_formation'=>(int)($_POST['id_formation']??0),'id_filiere'=>(int)($_POST['id_filiere']??0),'id_semestre'=>(int)($_POST['id_semestre']??0)];
        $errors=[];
        foreach(['date_debut','date_fin'] as $k){$dt=\DateTimeImmutable::createFromFormat('!Y-m-d',$d[$k]);if(!$dt||$dt->format('Y-m-d')!==$d[$k])$errors[]='Dates invalides.';}
        if(!$errors&&$d['date_fin']<$d['date_debut'])$errors[]='La date de fin doit être postérieure ou égale à la date de début.';
        if(!$d['id_formation']||!$d['id_filiere']||!$d['id_semestre'])$errors[]='Formation, filière et semestre sont obligatoires.';
        if(!$errors&&!Database::val('SELECT 1 FROM appartenir WHERE id_formation=? AND id_filiere=?',[$d['id_formation'],$d['id_filiere']]))$errors[]='Cette filière ne dépend pas de la formation choisie.';
        if($errors){Session::flash('error',implode(' ',$errors));redirect('responsable/programmation');}
        try{$id=Programmation::creerEmploi($d,(int)Auth::id());Logger::log('EMPLOI_CREATION','emploi_temps',$id,$d);Session::flash('success','Brouillon créé. Vous pouvez maintenant programmer les séances.');redirect("responsable/programmation/$id");}
        catch(\Throwable $e){Session::flash('error','Création impossible : vérifiez le semestre et les dates.');redirect('responsable/programmation');}
    }

    public function detail(array $p): void
    {
        $id=(int)$p['id'];$e=Programmation::emploi($id)??abort(404);
        $cours=Programmation::optionsCours((int)$e['id_formation'],(int)$e['id_filiere'],(int)Database::val('SELECT numero FROM semestre WHERE id_semestre=?',[$e['id_semestre']]));
        $this->view('responsable/emploi',['title'=>'Détail de la programmation','emploi'=>$e,'seances'=>Programmation::listerSeances($id),'cours'=>$cours,'enseignants'=>Programmation::optionsEnseignants(),'salles'=>Programmation::optionsSalles(),'edit'=>null],'responsable');
    }

    public function enregistrerSeance(array $p): void
    {
        $id=(int)$p['id'];$e=$this->exigerBrouillon($id);
        $d=['id_emploi'=>$id,'id_cours'=>(int)($_POST['id_cours']??0),'id_salle'=>(int)($_POST['id_salle']??0),'date_seance'=>trim($_POST['date_seance']??''),'heure_debut'=>trim($_POST['heure_debut']??''),'heure_fin'=>trim($_POST['heure_fin']??''),'type_seance'=>$_POST['type_seance']??'CM','libelle_seance'=>trim($_POST['libelle_seance']??''),'enseignants'=>array_values(array_filter(array_map('intval',$_POST['enseignants']??[])))];
        $err=[];$date=\DateTimeImmutable::createFromFormat('!Y-m-d',$d['date_seance']);
        if(!$date||$date->format('Y-m-d')!==$d['date_seance']||$d['date_seance']<$e['date_debut']||$d['date_seance']>$e['date_fin'])$err[]='La date doit appartenir à la période de cet emploi du temps.';
        if(!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$d['heure_debut'])||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$d['heure_fin'])||$d['heure_fin']<=$d['heure_debut'])$err[]='L’intervalle horaire est invalide.';
        if(!in_array($d['type_seance'],['CM','TD','TP','ATELIER'],true))$err[]='Type de séance invalide.';
        if(!$d['id_cours']||!$d['id_salle']||!$d['enseignants'])$err[]='Cours, salle et au moins un enseignant sont obligatoires.';
        if(!$err){$conflits=Programmation::conflits($d);$err=array_merge($err,$conflits);}
        if($err){Session::flash('error',implode(' ',$err));redirect("responsable/programmation/$id");}
        try{$sid=Programmation::enregistrerSeance($d);Logger::log('SEANCE_CREATION','seance',$sid,['emploi'=>$id]);Session::flash('success','Séance ajoutée.');}
        catch(\Throwable $x){Session::flash('error','Impossible d’enregistrer la séance : vérifiez les données.');}
        redirect("responsable/programmation/$id");
    }

    public function supprimerSeance(array $p): void
    {
        $sid=(int)$p['seance'];$id=(int)$p['id'];$this->exigerBrouillon($id);$s=Programmation::seance($sid);
        if(!$s||(int)$s['id_emploi']!==$id)abort(404);
        Programmation::supprimerSeance($sid);Logger::log('SEANCE_SUPPRESSION','seance',$sid);Session::flash('success','Séance supprimée.');redirect("responsable/programmation/$id");
    }

    public function publier(array $p): void
    {
        $id=(int)$p['id'];try{Programmation::publier($id);Logger::log('EMPLOI_PUBLICATION','emploi_temps',$id);Session::flash('success','Emploi du temps publié.');}
        catch(\Throwable $e){Session::flash('error',$e->getMessage());}redirect('responsable/programmation');
    }

    public function archiver(array $p): void
    { $id=(int)$p['id'];try{Programmation::archiver($id);Logger::log('EMPLOI_ARCHIVAGE','emploi_temps',$id);Session::flash('success','Emploi archivé.');}catch(\Throwable $e){Session::flash('error',$e->getMessage());}redirect('responsable/programmation'); }

    public function generer(array $p): void
    { $id=(int)$p['id'];$this->exigerBrouillon($id);try{$r=Programmation::generer($id);Logger::log('GENERATION_AUTOMATIQUE','emploi_temps',$id,$r);$msg=$r['created'].' séance(s) créée(s).';if($r['warnings'])$msg.=' À traiter : '.implode(' ',$r['warnings']);Session::flash('success',$msg);}catch(\Throwable $e){Session::flash('error',$e->getMessage());}redirect("responsable/programmation/$id"); }

}
