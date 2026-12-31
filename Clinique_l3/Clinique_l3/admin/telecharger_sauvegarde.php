<?php
/**
 * Script authentifié de téléchargement d'un fichier de sauvegarde .sql.
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$fichier = basename((string) ($_GET['fichier'] ?? ''));

if (!preg_match('/^[a-zA-Z0-9_.-]+\.sql$/', $fichier)) {
    http_response_code(400);
    set_flash('danger', 'Nom de fichier de sauvegarde invalide.');
    rediriger('admin/sauvegarde.php');
}

$chemin = realpath(__DIR__ . '/../backups/' . $fichier);
$dossierBackups = realpath(__DIR__ . '/../backups');

if (!$chemin || !$dossierBackups || strpos($chemin, $dossierBackups) !== 0 || !is_file($chemin)) {
    http_response_code(404);
    set_flash('danger', 'Fichier de sauvegarde introuvable.');
    rediriger('admin/sauvegarde.php');
}

header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $fichier . '"');
header('Content-Length: ' . filesize($chemin));
header('Cache-Control: no-store, no-cache, must-revalidate');

readfile($chemin);
exit;
