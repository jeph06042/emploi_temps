<?php /** Lisibilité de l'emploi du temps : police agrandie, en-tête resserré au centre, date en gras, nom du directeur. */ ?>
<style>
/* --- Écran --- */
.edt-document .edt-bloc-entete { width: 82% !important; max-width: 82% !important; margin: 4px auto 6px !important; }
.edt-document .edt-entete { font-size: 11.5px; gap: 12px; line-height: 1.25; }
.edt-document .edt-colonne { flex: 1 1 0; }
.edt-document .edt-colonne p { margin: 1px 0; }
.edt-document .edt-colonne .edt-trait { margin: 3px auto; }
.edt-document .edt-colonne .edt-adresse { margin-top: 5px; }
.edt-document .edt-ref { font-size: 11.5px; }
.edt-document .edt-titre { line-height: 1.35; }
.edt-document .edt-titre h2 { font-size: 20px; }
.edt-document .edt-titre p { font-size: 14px; margin: 1px 0; }
.edt-document .edt-date-publication { font-family: Arial, Helvetica, sans-serif; font-size: 17px; font-weight: 900; top: 62%; }
.edt-document .edt-table { font-size: 13px; }
.edt-document .edt-table th { font-size: 14px; }
.edt-document .edt-table .edt-heure { font-size: 13px; }
.edt-document .edt-table .edt-pause { font-size: 12px; }
.edt-document .edt-bilan { font-size: 13.5px; }
.edt-document .edt-signature { font-size: 16px; padding-right: 20px; display: flex; justify-content: flex-end; }

/* --- Bloc « Le Directeur » : titre, cachet + signature, nom --- */
.edt-document .edt-visa { width: 270px; text-align: center; }
.edt-document .edt-visa .edt-sceau { position: relative; height: 92px; }
.edt-document .edt-visa .edt-cachet { position: absolute; left: 30px; right: auto; top: 0; height: 90px; opacity: .9; }
.edt-document .edt-visa .edt-sign { position: absolute; left: 100px; right: auto; top: 14px; height: 60px; }
.edt-document .edt-nom-directeur { font-size: 16px; font-weight: 700; }
.edt-document .edt-visa small { display: block; font-size: 10px; font-weight: 400; }

/* --- Export PDF --- */
/* html2canvas décale le texte vers le bas quand les images sont en display:block (réglage Tailwind). */
.edt-exporting img { display: inline-block !important; }
.edt-exporting .edt-document .edt-bloc-entete { width: 82% !important; max-width: 82% !important; margin: 0 auto 6px !important; }
.edt-exporting .edt-document .edt-entete { font-size: 14px !important; }
.edt-exporting .edt-document .edt-ref { font-size: 14px !important; }
.edt-exporting .edt-document .edt-titre h2 { font-size: 24px !important; }
.edt-exporting .edt-document .edt-titre p { font-size: 17px !important; }
.edt-exporting .edt-document .edt-date-publication { font-size: 20px !important; }
.edt-exporting .edt-document .edt-table { font-size: 16.5px !important; }
.edt-exporting .edt-document .edt-table th { font-size: 17px !important; padding: 5px 4px !important; }
.edt-exporting .edt-document .edt-table td { padding: 4px 3px !important; }
.edt-exporting .edt-document .edt-table .edt-heure { font-size: 16px !important; }
.edt-exporting .edt-document .edt-table .edt-pause { font-size: 14px !important; padding: 1px 4px !important; }
.edt-exporting .edt-document .edt-bilan { font-size: 16px !important; }
.edt-exporting .edt-document .edt-signature { font-size: 19px !important; }
.edt-exporting .edt-document .edt-nom-directeur { font-size: 19px !important; }

/* --- Impression directe --- */
@media print {
  .edt-document .edt-table { font-size: 12.5px !important; }
  .edt-document .edt-date-publication { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>
