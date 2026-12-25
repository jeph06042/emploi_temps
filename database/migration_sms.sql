-- Ajoute le canal SMS à la file d'envoi (à exécuter une fois, sans perte de données)
ALTER TABLE envoi_notification MODIFY canal ENUM('EMAIL','WHATSAPP','SMS') NOT NULL;
