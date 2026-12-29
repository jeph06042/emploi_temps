<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use PDO;
use RuntimeException;

/** Services métier du module 4 : disponibilités, emplois, séances et contrôles de conflits. */
final class Programmation
{
    public static function emplois(): array
    {
        return Database::all("SELECT e.id_emploi, e.date_debut, e.date_fin, e.statut, fo.libelle_formation,
            fi.libelle_filiere, sm.numero AS semestre
            FROM emploi_temps e JOIN formation fo ON fo.id_formation=e.id_formation
            JOIN filiere fi ON fi.id_filiere=e.id_filiere JOIN semestre sm ON sm.id_semestre=e.id_semestre
            ORDER BY e.date_debut DESC, e.id_emploi DESC");
    }

    public static function emploi(int $id): ?array
    {
        return Database::row('SELECT * FROM emploi_temps WHERE id_emploi=?', [$id]);
    }

    public static function options(string $sql): array
    {
        $out=[]; foreach (Database::all($sql) as $r) $out[(string)$r['v']]=$r['l']; return $out;
    }

    public static function optionsEnseignants(): array
    {
        return self::options("SELECT e.id_pers v, CONCAT(p.nom,' ',p.prenom) l FROM enseignant e JOIN personne p ON p.id_pers=e.id_pers ORDER BY p.nom,p.prenom");
    }

    public static function optionsSalles(): array
    {
        return self::options('SELECT id_salle v, CONCAT(libelle_salle," (",capacite," places)") l FROM salle ORDER BY libelle_salle');
    }

    public static function optionsCours(int $formation, int $filiere, int $semestre): array
    {
        return self::options("SELECT c.id_cours v, CONCAT(c.code_cours,' — ',c.libelle_cours) l FROM cours c
            JOIN cours_filiere cf ON cf.id_cours=c.id_cours WHERE c.id_formation=? AND c.numero_semestre=? AND cf.id_filiere=? ORDER BY c.code_cours");
    }

    public static function optionsSemestres(): array
    {
        return self::options('SELECT id_semestre v, CONCAT("S",numero," — ",date_debut," au ",date_fin) l FROM semestre ORDER BY date_debut DESC,numero');
    }

    public static function creerEmploi(array $d, int $utilisateur): int
    {
        return Database::transaction(function(PDO $pdo) use($d,$utilisateur): int {
            $q=$pdo->prepare("INSERT INTO emploi_temps(date_debut,date_fin,id_formation,id_filiere,id_semestre,statut,cree_par) VALUES(?,?,?,?,?,'BROUILLON',?)");
            $q->execute([$d['date_debut'],$d['date_fin'],$d['id_formation'],$d['id_filiere'],$d['id_semestre'],$utilisateur]);
            return (int)$pdo->lastInsertId();
        });
    }

    public static function listerSeances(int $emploi): array
    {
        return Database::all("SELECT s.*, c.code_cours,c.libelle_cours,sa.libelle_salle,
          (SELECT GROUP_CONCAT(CONCAT(p.prenom,' ',p.nom) ORDER BY p.nom SEPARATOR ', ') FROM seance_enseignant x JOIN personne p ON p.id_pers=x.id_pers WHERE x.id_seance=s.id_seance) enseignants
          FROM seance s JOIN cours c ON c.id_cours=s.id_cours JOIN salle sa ON sa.id_salle=s.id_salle
          WHERE s.id_emploi=? ORDER BY s.date_seance,s.heure_debut",[$emploi]);
    }

    public static function conflits(array $d, ?int $sauf=null): array
    {
        $debut=$d['heure_debut']; $fin=$d['heure_fin']; $date=$d['date_seance']; $emploi=(int)$d['id_emploi'];
        $base="s.date_seance=? AND s.heure_debut < ? AND s.heure_fin > ? AND s.id_seance <> ?";
        $params=[$date,$fin,$debut,$sauf??0]; $conflits=[];
        $salle=Database::row("SELECT s.id_seance,c.code_cours FROM seance s JOIN cours c ON c.id_cours=s.id_cours WHERE $base AND s.id_salle=? LIMIT 1",[...$params,(int)$d['id_salle']]);
        if($salle) $conflits[]='La salle est déjà occupée par '.$salle['code_cours'].'.';
        $classe=Database::row("SELECT s.id_seance,c.code_cours FROM seance s JOIN cours c ON c.id_cours=s.id_cours JOIN emploi_temps e ON e.id_emploi=s.id_emploi JOIN emploi_temps cible ON cible.id_emploi=? WHERE $base AND e.id_formation=cible.id_formation AND e.id_filiere=cible.id_filiere AND e.id_semestre=cible.id_semestre AND e.statut<>'ARCHIVE' LIMIT 1",[...$params,$emploi]);
        if($classe) $conflits[]='La promotion possède déjà le cours '.$classe['code_cours'].' sur ce créneau.';
        foreach(array_unique(array_map('intval',$d['enseignants']??[])) as $ens){
            $row=Database::row("SELECT s.id_seance,c.code_cours FROM seance s JOIN cours c ON c.id_cours=s.id_cours JOIN seance_enseignant x ON x.id_seance=s.id_seance WHERE $base AND x.id_pers=? LIMIT 1",[...$params,$ens]);
            if($row){$nom=Database::val('SELECT CONCAT(prenom," ",nom) FROM personne WHERE id_pers=?',[$ens]);$conflits[]='L’enseignant '.$nom.' est déjà affecté au cours '.$row['code_cours'].'.';}
        }
        $jour=strtoupper(['','LUNDI','MARDI','MERCREDI','JEUDI','VENDREDI','SAMEDI','DIMANCHE'][(int)(new \DateTimeImmutable($date))->format('N')]);
        foreach(array_unique(array_map('intval',$d['enseignants']??[])) as $ens){
            $dispos=Database::all('SELECT heure_debut,heure_fin,type_dispo FROM dispo_active WHERE id_pers=? AND jour=?',[$ens,$jour]);
            if (!$dispos) {
                $conflits[]='Un enseignant n’a pas encore déclaré ses disponibilités pour ce jour.';
                continue;
            }
            foreach($dispos as $dispo){
                if($dispo['type_dispo']==='INDISPONIBLE' && $dispo['heure_debut']<$fin && $dispo['heure_fin']>$debut){$conflits[]='Un enseignant est déclaré indisponible sur ce créneau.';break;}
            }
            $disponibles=array_values(array_filter($dispos,fn($x)=>$x['type_dispo']==='DISPONIBLE'));
            if(!$disponibles || !array_filter($disponibles,fn($x)=>$x['heure_debut']<=$debut && $x['heure_fin']>=$fin)) $conflits[]='Un enseignant n’a pas déclaré de disponibilité couvrant ce créneau.';
        }
        return $conflits;
    }

    public static function seance(int $id): ?array
    {
        $s=Database::row('SELECT * FROM seance WHERE id_seance=?',[$id]);
        if($s) $s['enseignants']=array_map('intval',array_column(Database::all('SELECT id_pers FROM seance_enseignant WHERE id_seance=?',[$id]),'id_pers'));
        return $s;
    }

    public static function enregistrerSeance(array $d, ?int $id=null): int
    {
        return Database::transaction(function(PDO $pdo) use($d,$id): int {
            if($id){
                $q=$pdo->prepare('UPDATE seance SET libelle_seance=?,id_cours=?,id_salle=?,date_seance=?,heure_debut=?,heure_fin=?,type_seance=? WHERE id_seance=?');
                $q->execute([$d['libelle_seance']?:null,$d['id_cours'],$d['id_salle'],$d['date_seance'],$d['heure_debut'],$d['heure_fin'],$d['type_seance'],$id]);
            } else {
                $q=$pdo->prepare('INSERT INTO seance(libelle_seance,id_emploi,id_cours,id_salle,date_seance,heure_debut,heure_fin,type_seance) VALUES(?,?,?,?,?,?,?,?)');
                $q->execute([$d['libelle_seance']?:null,$d['id_emploi'],$d['id_cours'],$d['id_salle'],$d['date_seance'],$d['heure_debut'],$d['heure_fin'],$d['type_seance']]); $id=(int)$pdo->lastInsertId();
            }
            $pdo->prepare('DELETE FROM seance_enseignant WHERE id_seance=?')->execute([$id]);
            $q=$pdo->prepare('INSERT INTO seance_enseignant(id_seance,id_pers) VALUES(?,?)');
            foreach(array_unique(array_map('intval',$d['enseignants']??[])) as $ens) $q->execute([$id,$ens]);
            return $id;
        });
    }

    public static function supprimerSeance(int $id): void
    { Database::exec('DELETE FROM seance WHERE id_seance=?',[$id]); }

    public static function publier(int $id): void
    {
        Database::transaction(function(PDO $pdo)use($id):void{
            $q=$pdo->prepare('SELECT * FROM emploi_temps WHERE id_emploi=? FOR UPDATE');$q->execute([$id]);$e=$q->fetch();
            if(!$e) throw new RuntimeException('Emploi du temps introuvable.');
            if($e['statut']!=='BROUILLON') throw new RuntimeException('Seul un brouillon peut être publié.');
            if($e['date_debut']>$e['date_fin']) throw new RuntimeException('La période de programmation est invalide.');
            $n=$pdo->prepare('SELECT COUNT(*) FROM seance WHERE id_emploi=?');$n->execute([$id]);
            if((int)$n->fetchColumn()===0) throw new RuntimeException('Ajoutez au moins une séance avant la publication.');
            $pdo->prepare("UPDATE emploi_temps SET statut='PUBLIE',date_publication=NOW() WHERE id_emploi=?")->execute([$id]);
        });
    }

    public static function archiver(int $id): void
    { if(Database::exec("UPDATE emploi_temps SET statut='ARCHIVE' WHERE id_emploi=? AND statut='PUBLIE'",[$id])!==1) throw new RuntimeException('Seul un emploi publié peut être archivé.'); }

    public static function disponibilites(int $enseignant): array
    { return Database::all('SELECT * FROM dispo_active WHERE id_pers=? ORDER BY FIELD(jour,"LUNDI","MARDI","MERCREDI","JEUDI","VENDREDI","SAMEDI","DIMANCHE"),heure_debut',[$enseignant]); }

    public static function enregistrerDisponibilite(int $ens,array $d,?int $id=null): void
    {
        if($id) Database::exec('UPDATE dispo_ens SET jour=?,heure_debut=?,heure_fin=?,type_dispo=?,commentaire=? WHERE id_dispo=? AND id_pers=?',[$d['jour'],$d['heure_debut'],$d['heure_fin'],$d['type_dispo'],$d['commentaire']?:null,$id,$ens]);
        else Database::exec('INSERT INTO dispo_ens(id_pers,jour,heure_debut,heure_fin,type_dispo,commentaire) VALUES(?,?,?,?,?,?)',[$ens,$d['jour'],$d['heure_debut'],$d['heure_fin'],$d['type_dispo'],$d['commentaire']?:null]);
    }

    /** Génération gloutonne : place les cours sans chevauchement sur les créneaux types disponibles. */
    public static function generer(int $emploi): array
    {
        $e=self::emploi($emploi); if(!$e||$e['statut']!=='BROUILLON') throw new RuntimeException('La génération exige un emploi du temps en brouillon.');
        $cours=Database::all("SELECT c.id_cours,c.code_cours,c.libelle_cours,c.volume_hre,
            (SELECT GROUP_CONCAT(d.id_pers) FROM dispenser d WHERE d.id_cours=c.id_cours) enseignants
            FROM cours c JOIN cours_filiere cf ON cf.id_cours=c.id_cours
            WHERE c.id_formation=? AND c.numero_semestre=? AND cf.id_filiere=? ORDER BY c.volume_hre DESC,c.code_cours",[$e['id_formation'],(int)Database::val('SELECT numero FROM semestre WHERE id_semestre=?',[$e['id_semestre']]),$e['id_filiere']]);
        $salles=Database::all('SELECT id_salle FROM salle ORDER BY capacite DESC');$slots=Database::all('SELECT heure_debut,heure_fin FROM creneau ORDER BY ordre,heure_debut');
        if(!$cours||!$salles||!$slots) throw new RuntimeException('Il faut des cours, des salles et des créneaux types pour lancer la génération.');
        $jours=[];$start=new \DateTimeImmutable($e['date_debut']);$end=new \DateTimeImmutable($e['date_fin']);
        for($d=$start;$d<=$end;$d=$d->modify('+1 day')) if((int)$d->format('N')<=6) $jours[]=$d->format('Y-m-d');
        $created=0;$nonPlaces=[];
        foreach($cours as $c){
            $enseignants=$c['enseignants']?array_map('intval',explode(',',$c['enseignants'])):[];
            if(!$enseignants){$nonPlaces[]=$c['code_cours'].' : aucun enseignant titulaire.';continue;}
            $reste=(int)$c['volume_hre'];$duree=0;
            foreach($slots as $slot){$a=new \DateTimeImmutable('2000-01-01 '.$slot['heure_debut']);$b=new \DateTimeImmutable('2000-01-01 '.$slot['heure_fin']);$duree+=(int)(($b->getTimestamp()-$a->getTimestamp())/3600);}
            foreach($jours as $jour){foreach($slots as $slot){if($reste<=0)break 2;
                $h=(int)((strtotime($slot['heure_fin'])-strtotime($slot['heure_debut']))/3600); if($h<=0)continue;
                $data=['id_emploi'=>$emploi,'id_cours'=>$c['id_cours'],'id_salle'=>0,'date_seance'=>$jour,'heure_debut'=>$slot['heure_debut'],'heure_fin'=>$slot['heure_fin'],'type_seance'=>'CM','enseignants'=>$enseignants,'libelle_seance'=>'Génération automatique'];
                $place=false;
                foreach($salles as $salle){$data['id_salle']=(int)$salle['id_salle'];if(!self::conflits($data)){self::enregistrerSeance($data);$created++;$reste-=$h;$place=true;break;}}
                if(!$place) continue;
            }}
            if($reste>0)$nonPlaces[]=$c['code_cours'].' : '.$reste.' heure(s) non planifiée(s).';
        }
        return ['created'=>$created,'warnings'=>$nonPlaces];
    }
}
