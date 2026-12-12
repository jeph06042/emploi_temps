<?php
declare(strict_types=1);

/** Point d'entrée HTTP protégé, appelé par GitHub Actions. */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit("Méthode non autorisée.\\n");
}

require dirname(__DIR__) . '/bin/envoyer_notifications.php';
