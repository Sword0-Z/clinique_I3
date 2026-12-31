# Clinique Espoir — Application de gestion de clinique privée

Projet réalisé dans le cadre du **TP DREAMWEAVER — IST Campus Gounghin (Licence 3 RIT, 2026-2027)**.

## 1. Technologies utilisées
- **Front-end :** HTML5, CSS3 (Bootstrap 5.3 + feuille personnalisée `assets/css/style.css`), JavaScript (validation côté client, animations, mode sombre), Bootstrap Icons, **Chart.js** en local (`assets/js/chart.umd.min.js`).
- **Back-end :** PHP 8 natif sans framework avec **PDO** (requêtes préparées, exceptions activées, encodage `utf8mb4`).
- **Base de données :** MySQL (3FN, moteur `InnoDB`, contraintes `CHECK`, clés étrangères `ON DELETE RESTRICT`).

## 2. Installation (WAMP / XAMPP)
1. Copier le dossier `Clinique_l3` dans le répertoire web de votre serveur local :
   - **WAMP :** `C:\wamp64\www\Projet-html\Clinique_l3`
   - **XAMPP :** `C:\xampp\htdocs\Clinique_l3`
2. Démarrer Apache (avec `mod_rewrite` / `.htaccess` activé) et MySQL.
3. Importer les scripts SQL dans l'ordre (via phpMyAdmin ou en ligne de commande) :
   - `sql/01_creation_base.sql` (création de la base `clinique_l3` et des tables)
   - `sql/02_donnees_test.sql` (données de test burkinabè, modes `Espèces` et `Orange Money`, journal d'activité)
4. Vérifier les paramètres de connexion dans `config/database.php` (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`).
5. Accéder à l'application depuis le navigateur :
   - `http://localhost/Projet-html/Clinique_l3/`

## 3. Identifiants de test (compte unique)
| Compte | Identifiant | Mot de passe |
| :--- | :--- | :--- |
| Administrateur | `admin` | `Admin@2026` |

## 4. Fonctionnalités principales (Phase 1 & Phase 2)
- **Tableau de bord :** indicateurs clés animés, graphique Chart.js du CA sur 6 mois, consultations par médecin, dernières consultations, répartition des statuts de paiement.
- **Dossier patient complet (`patients/dossier.php?id=...`) :** fiche personnelle avec âge calculé, consultations, paiements, récapitulatif financier, impression avec logo (`@media print`).
- **Médecins, Consultations & Paiements :** modes de paiement `Espèces` et `Orange Money`, modale de confirmation avant suppression (POST + CSRF), blocage `ON DELETE RESTRICT`.
- **Chiffre d'affaires (`paiements/ca.php`) :** filtre par période avec raccourcis rapides et validation `date_debut <= date_fin`, graphiques évolution + anneau `Espèces` / `Orange Money`.
- **Journal d'activité (`admin/journal.php`) :** traçabilité en lecture seule (connexions, CRUD, sauvegardes, exports) sans données sensibles.
- **Export CSV (`exports/export_csv.php`) :** UTF-8 avec BOM, séparateur `;`, protection contre l'injection de formules Excel.
- **Interface :** logo SVG & favicon, pages d'erreur personnalisées (`403`, `404`, `500`), responsive (`360px`, `768px`, `1280px`) et mode sombre mémorisé (`localStorage`).

## 5. Sauvegarde et restauration de la base de données
- **Créer une sauvegarde :** rendez-vous dans **Sauvegarde BDD** (`admin/sauvegarde.php`) puis cliquez sur **Créer une sauvegarde**. Un fichier `.sql` daté (structure + données) est généré en PHP/PDO dans `backups/` (dossier protégé par `.htaccess`) et téléchargeable de manière authentifiée.
- **Restaurer une sauvegarde :**
  1. Ouvrir **phpMyAdmin** (ou le client MySQL en ligne de commande).
  2. Importer ou exécuter le fichier `.sql` téléchargé (`SOURCE chemin/vers/sauvegarde_clinique_l3_....sql;`).
  3. Le script recrée la base `clinique_l3`, les tables et l'ensemble des données.

## 6. Rapports & Livrables
- Scripts SQL : `sql/01_creation_base.sql`, `sql/02_donnees_test.sql`, `sql/03_requetes_utiles.sql`
- Schéma MCD / Relationnel : `docs/schema_bdd.md`
- Maquettes & captures comparatives : `maquettes/html/`, `maquettes/screenshots/`, `maquettes/rendu_final/`
