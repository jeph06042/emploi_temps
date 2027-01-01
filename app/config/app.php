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
        'max_login_attempts'  => 3,
        'lockout_minutes'     => 15,
        'password_min_length' => 10,
    ],

    // Envoi des notifications hors application (module 7, suite). Les secrets vont dans les variables d'environnement
    // (production) ou dans app/config/local.php (local, non versionné).
    'notifications' => [
        'url_application' => getenv('APP_URL') ?: 'http://localhost:8000/emploi_temps/public',   // utilisée dans les liens des messages
        'indicatif'       => '237',
        // Canaux par événement (EMAIL, WHATSAPP, SMS). Un canal n'est utilisé que si son bloc ci-dessous est « actif ».
        'canaux' => [
            'demande_dispo' => ['EMAIL', 'WHATSAPP', 'SMS'],   // responsable -> enseignants
            'reponse_dispo' => ['EMAIL', 'WHATSAPP', 'SMS'],   // enseignant -> responsable
            'signalement'     => ['EMAIL'],            // enseignant -> responsables, message complet
            'signalement_sms' => ['SMS'],              // même événement, message court
            'publication'   => ['EMAIL', 'WHATSAPP', 'SMS'],   // étudiants et enseignants intervenants
            'journal'       => ['EMAIL'],               // administrateur (résumé des nouvelles lignes du journal)
            'rejet'         => ['EMAIL', 'SMS'],              // directeur -> responsable (rejet d\'un emploi du temps)
            'validation' => ['EMAIL', 'SMS'],   // responsable -> directeur (validation des emplois du temps)
        ],
        'journal_max_lignes'      => 50,
        'journal_exclure_actions' => [],                // ex. ['LOGIN'] pour ne pas être prévenu des connexions
        'max_tentatives'          => 3,
        'duree_max_s'             => 50,
        'pause_whatsapp_s'        => 4,
        'mail' => [
            'actif'      => (bool) getenv('MAIL_USER'),   // actif seulement si MAIL_USER est défini
            'host'       => 'smtp.gmail.com',
            'port'       => 587,
            'secure'     => 'tls',
            'user'       => getenv('MAIL_USER') ?: '',
            'password'   => getenv('MAIL_PASSWORD') ?: '',
            'from_email' => getenv('MAIL_USER') ?: '',
            'from_nom'   => 'EDT Universitaire',
        ],
        // Passerelle SMS (SMS Gateway for Android). url = adresse COMPLÈTE d'envoi des messages.
        // phrase_secrete : obligatoire en mode Cloud (chiffrement), vide en mode Local.
        'sms' => [
            'actif'          => (bool) getenv('SMS_GATEWAY_URL'),
            'url'            => getenv('SMS_GATEWAY_URL') ?: '',
            'user'           => getenv('SMS_GATEWAY_USER') ?: '',
            'password'       => getenv('SMS_GATEWAY_PASSWORD') ?: '',
            'phrase_secrete' => getenv('SMS_GATEWAY_PASSPHRASE') ?: '',
        ],
        'whatsapp' => [
            'actif' => false, 'url' => 'http://localhost:3000', 'cle_api' => '', 'session' => 'default',
        ],
    ],

    // En-tête institutionnel, repris sur les emplois du temps imprimés (modules suivants)
    'institution' => [
        'pays'        => 'République du Cameroun',
        'devise'      => 'Paix - Travail - Patrie',
        'universite'  => 'Université de Douala',
        'ecole'       => 'École Nationale Supérieure Polytechnique de Douala',
        'sigle'       => 'ENSPD',
    ],
];