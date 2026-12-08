<?php
    return [
        // Surcharges locales (non versionnées) — exemple :
        // 'database' => ['user' => 'edt', 'password' => 'secret'],

        'app' => ['notifications' => [
            'url_application' => 'https://edt.mon-ecole.cm',
            'mail' => [
                'actif'      => true,
                'user'       => 'compte.edt@gmail.com',
                'password'   => 'xxxx xxxx xxxx xxxx',   // « mot de passe d'application » Google (validation en 2 étapes requise)
                'from_email' => 'compte.edt@gmail.com',
            ],
            'whatsapp' => [
                'actif'   => true,
                'url'     => 'http://localhost:3000',     // passerelle WAHA
                'cle_api' => 'une_cle_longue_et_secrete',
            ],
        ]],
    ];

