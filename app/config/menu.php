<?php
declare(strict_types=1);

/**
 * Menus latéraux par espace. "module" = numéro du module de développement qui rend l'entrée active.
 * ready=false : l'entrée est affichée grisée avec la mention "Bientôt".
 */
return [
    'admin' => [
        ['Tableau de bord',        'fa-gauge-high',        'admin/dashboard', true, 2],
        'Comptes',
        ['Utilisateurs & rôles',   'fa-users-gear',        'admin/utilisateurs', true, 3],
        ['Notifications',          'fa-bell',              'admin/notifications', true, 7],
        ['Enseignants',            'fa-chalkboard-user',   'admin/enseignants', true, 3],
        ['Étudiants',              'fa-user-graduate',     'admin/etudiants', true, 3],
        'Structure académique',
        ['Départements',           'fa-sitemap',           'admin/departements', true, 3],
        ['Filières',               'fa-diagram-project',   'admin/filieres', true, 3],
        ['Niveaux',                'fa-layer-group',       'admin/niveaux', true, 3],
        ['Formations',             'fa-graduation-cap',    'admin/formations', true, 3],
        'Calendrier',
        ['Années académiques',     'fa-calendar-days',     'admin/annees', true, 3],
        ['Semestres',              'fa-calendar-week',     'admin/semestres', true, 3],
        ['Créneaux horaires',      'fa-clock',             'admin/creneaux', true, 3],
        'Enseignement',
        ['Cours',                  'fa-book-open',         'admin/cours', true, 3],
        ['Séances',                'fa-table-list',        'admin/seances', true, 3],
        ['Salles',                 'fa-door-open',         'admin/salles', true, 3],
        'Suivi',
        ['Journal d\'activité',    'fa-clipboard-list',    'admin/journal', true, 3],
    ],
    'responsable' => [
        ['Tableau de bord',        'fa-gauge-high',        'responsable/dashboard', true, 2],
        'Planification',
        ['Emplois du temps',       'fa-calendar-days',     'responsable/emplois', true, 4],
        'Consultation',
        ['Disponibilités',         'fa-user-clock',        'responsable/disponibilites', true, 4],
        ['Notifications',          'fa-bell',              'responsable/notifications', true, 7],
        ['Signalements',           'fa-triangle-exclamation', 'responsable/signalements', true, 7],
        ['Cours',                  'fa-book-open',         'responsable/cours', true, 4],
        ['Salles et capacités',    'fa-door-open',         'responsable/salles', true, 4],
        ['Formations & filières',  'fa-sitemap',           'responsable/structure', true, 4],
    ],
    'enseignant' => [
        ['Tableau de bord',        'fa-gauge-high',        'enseignant/dashboard', true, 2],
        ['Notifications',          'fa-bell',              'enseignant/notifications', true, 7],
        ['Mon emploi du temps',    'fa-calendar-week',     'enseignant/emploi', true, 5],
        ['Mes cours',              'fa-book-open-reader',  'enseignant/cours', true, 5],
        ['Mes disponibilités',     'fa-user-clock',        'enseignant/disponibilites', true, 5],
        ['Signaler un conflit',    'fa-triangle-exclamation','enseignant/signalements', true, 5],
    ],
    'etudiant' => [
        ['Tableau de bord',        'fa-gauge-high',        'etudiant/dashboard', true, 2],
        ['Mon emploi du temps',    'fa-calendar-week',     'etudiant/emploi', true, 6],
        ['Mes cours',              'fa-book-open-reader',  'etudiant/cours', true, 6],
        ['Notifications',          'fa-bell',              'etudiant/notifications', true, 7],
    ],
    'directeur' => [
        ['Tableau de bord',        'fa-gauge-high',        'directeur/dashboard', true, 2],
        ['Notifications',          'fa-bell',              'directeur/notifications', true, 7],
        'Validation',
        ['Emplois à signer',       'fa-signature',         'directeur/signatures', true, 8],
        ['Emplois du temps',       'fa-calendar-days',     'directeur/emplois', true, 8],
    ],
    'espaces' => [
        'admin'       => ['Administration',          'fa-user-shield'],
        'responsable' => ['Responsable pédagogique', 'fa-user-tie'],
        'enseignant'  => ['Enseignant',              'fa-chalkboard-user'],
        'etudiant'    => ['Étudiant',                'fa-user-graduate'],
        'directeur'   => ['Directeur',               'fa-stamp'],
    ],
];
