================================================================================
CLINIQUE ESPOIR — APPLICATION WEB DE GESTION DE CLINIQUE PRIVÉE
TP DREAMWEAVER — IST Campus Gounghin — Licence 3 RIT (2026-2027)
Enseignant : OUEDRAOGO H
================================================================================

INSTALLATION EN 5 ÉTAPES (WAMP / XAMPP)
--------------------------------------------------------------------------------

1. Préparer le serveur local :
   Démarrer Apache et MySQL dans XAMPP ou WAMP (PHP 8.x et MySQL 8.x / MariaDB).

2. Copier le dossier de l'application :
   Copier le dossier « Clinique_l3 » dans le répertoire web du serveur :
   - XAMPP : C:\xampp\htdocs\Clinique_l3
   - WAMP  : C:\wamp64\www\Clinique_l3

3. Importer les scripts SQL (dossier SQL/) dans l'ordre exact :
   Ouvrir phpMyAdmin (http://localhost/phpmyadmin) et exécuter successivement :
   1) SQL/01_creation_base.sql  (création de la base clinique_l3 et des tables)
   2) SQL/02_donnees_test.sql   (insertion des données de test burkinabè)
   (Le fichier SQL/03_requetes_utiles.sql contient des requêtes de démonstration.)

4. Vérifier la configuration de la base de données :
   Ouvrir Clinique_l3/config/database.php et adapter si nécessaire :
   - DB_HOST : '127.0.0.1'
   - DB_NAME : 'clinique_l3'
   - DB_USER : 'root'
   - DB_PASS : '' (vide par défaut sous WAMP/XAMPP)

5. Accéder à l'application et se connecter :
   Ouvrir http://localhost/Clinique_l3/ dans le navigateur.
   Identifiants du compte unique administrateur :
   - Identifiant  : admin
   - Mot de passe : Admin@2026

