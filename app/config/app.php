<?php
declare(strict_types=1);

return [
    'name'     => 'EDT Universitaire',
    'env'      => getenv('APP_ENV') ?: 'development',
    'debug'    => (getenv('APP_ENV') ?: 'development') !== 'production',
    'timezone' => 'Africa/Douala',
    'base_url' => getenv('APP_BASE_URL') ?: null,   // ex. "/emploi_temps/public" ; null = détection automatique

    'session' => [
        'name'         => 'EDT_SESSID',
        'idle_timeout' => 1800,   // 30 min d'inactivité
    ],

    'security' => [
        'max_login_attempts'  => 5,
        'lockout_minutes'     => 15,
        'password_min_length' => 10,
    ],

    // En-tête institutionnel, repris sur les emplois du temps imprimés (modules suivants)
    'institution' => [
        'pays'        => 'République du Cameroun',
        'devise'      => 'Paix – Travail – Patrie',
        'universite'  => 'Université de Douala',
        'ecole'       => 'École Nationale Supérieure Polytechnique de Douala',
        'sigle'       => 'ENSPD',
    ],
];
