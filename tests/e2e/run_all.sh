#!/usr/bin/env bash
# Rejoue toutes les suites de bout en bout sur une base fraîche.
#   Prérequis : application lancée (par défaut http://127.0.0.1:8080), client mysql en root sans mot de passe.
#   Variables : EDT_URL, EDT_MYSQL (ex. "mysql -uroot -psecret"), EDT_DB (défaut emploi_temps),
#               EDT_LOCAL_PHP (chemin de app/config/local.php : active le test d'expiration de session).
#   ATTENTION : schema.sql et seed.sql sont réimportés avant chaque suite (la base est ÉCRASÉE).
set -u
cd "$(dirname "$0")"
export PYTHONIOENCODING=utf-8
MYSQL="${EDT_MYSQL:-mysql -uroot}"
RACINE="$(cd ../.. && pwd)"
total=0; echec=0

reset() { $MYSQL < "$RACINE/database/schema.sql" && $MYSQL < "$RACINE/database/seed.sql"; }

lancer() {  # nom, script, préparation (optionnelle)
  echo "=== $1"
  reset || { echo "échec de la réinitialisation de la base"; exit 2; }
  [ -n "${3:-}" ] && python3 "$3" >/dev/null 2>&1
  sortie="$(python3 "$2" 2>&1)"
  echo "$sortie" | grep -E "FAIL|Traceback|Error" || true
  ligne="$(echo "$sortie" | grep RESULTAT || echo 'RESULTAT 0 OK / 1 KO (aucun résultat : le script a planté)')"
  echo "$ligne"
  ok=$(echo "$ligne" | sed -E 's/RESULTAT ([0-9]+) OK.*/\1/'); ko=$(echo "$ligne" | sed -E 's/.*\/ ([0-9]+) KO.*/\1/')
  total=$((total + ok)); echec=$((echec + ko))
}

lancer "Référentiels (module 3)"            test_referentiels.py
lancer "Comptes, cours, droits (module 3)"  test_comptes_cours_droits.py prepare_admin.py
lancer "Planification (module 4)"           test_planification.py
lancer "Notifications (module 7)"           test_notifications.py

echo; echo "TOTAL : $total vérifications réussies, $echec échec(s)"
[ "$echec" -eq 0 ]
