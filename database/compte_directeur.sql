-- 1) php -r "echo password_hash('Demo@2026@', PASSWORD_DEFAULT), PHP_EOL;"
-- 2) Remplacez les valeurs ci-dessous puis exécutez.
INSERT INTO personne (nom, prenom, email) VALUES ('MOUANGUE', 'Ruben', 'ruben.mouangue@enspd-udo.cm');
INSERT INTO utilisateur (id_pers, login, mot_de_passe_hash) VALUES (LAST_INSERT_ID(), 'ruben.mouangue', '$2y$12$IyzIbnf9N1nlPXvuLXNzfOYLZIbhWJ4bzLIEqa0mRVJpq3iYSj4xO');
INSERT INTO utilisateur_role (id_utilisateur, id_role) SELECT LAST_INSERT_ID(), id_role FROM role WHERE code = 'DIRECTEUR';
