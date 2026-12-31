<?php
/**
 * Sauvegarde de la base de données en PHP / PDO pur (sans mysqldump).
 * Génère un fichier .sql exécutable tel quel sur une base vide dans backups/ (protégé par .htaccess).
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$dossierBackups = __DIR__ . '/../backups';
if (!is_dir($dossierBackups)) {
    mkdir($dossierBackups, 0750, true);
}

/**
 * Génère un export SQL complet (structure + données) via PDO.
 */
function generer_sauvegarde_sql(PDO $pdo, string $cheminFichier): void
{
    $tablesOrdre = ['patients', 'medecins', 'utilisateurs', 'consultations', 'paiements', 'journal_activite'];

    // Ajouter d'éventuelles autres tables non listées
    $toutesTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($toutesTables as $t) {
        if (!in_array($t, $tablesOrdre, true)) {
            $tablesOrdre[] = $t;
        }
    }

    $lignes = [];
    $lignes[] = '-- ============================================================================';
    $lignes[] = '-- Sauvegarde Clinique Espoir (générée via PHP/PDO)';
    $lignes[] = '-- Date : ' . date('Y-m-d H:i:s');
    $lignes[] = '-- ============================================================================';
    $lignes[] = '';
    $lignes[] = 'SET NAMES utf8mb4;';
    $lignes[] = 'SET FOREIGN_KEY_CHECKS = 0;';
    $lignes[] = '';
    $lignes[] = 'CREATE DATABASE IF NOT EXISTS `clinique_l3` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;';
    $lignes[] = 'USE `clinique_l3`;';
    $lignes[] = '';

    foreach ($tablesOrdre as $table) {
        if (!in_array($table, $toutesTables, true)) {
            continue;
        }

        $lignes[] = "-- ----------------------------------------------------------------------------";
        $lignes[] = "-- Structure de la table `$table`";
        $lignes[] = "-- ----------------------------------------------------------------------------";
        $lignes[] = "DROP TABLE IF EXISTS `$table`;";

        $rowCreate = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
        $createSql = $rowCreate['Create Table'] ?? '';
        $lignes[] = $createSql . ';';
        $lignes[] = '';

        $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rows)) {
            $lignes[] = "-- Données de la table `$table` (" . count($rows) . ' lignes)';
            $colonnes = array_keys($rows[0]);
            $colsSql = implode(', ', array_map(fn($c) => "`$c`", $colonnes));

            foreach ($rows as $row) {
                $valeurs = [];
                foreach ($colonnes as $col) {
                    $val = $row[$col];
                    if ($val === null) {
                        $valeurs[] = 'NULL';
                    } else {
                        $valeurs[] = $pdo->quote((string) $val);
                    }
                }
                $lignes[] = "INSERT INTO `$table` ($colsSql) VALUES (" . implode(', ', $valeurs) . ');';
            }
            $lignes[] = '';
        }
    }

    $lignes[] = 'SET FOREIGN_KEY_CHECKS = 1;';
    $lignes[] = '';

    file_put_contents($cheminFichier, implode("\n", $lignes), LOCK_EX);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();

    $nomFichier = 'sauvegarde_clinique_l3_' . date('Y-m-d_H-i-s') . '.sql';
    $cheminComplet = $dossierBackups . '/' . $nomFichier;

    try {
        $pdo = getPDO();
        generer_sauvegarde_sql($pdo, $cheminComplet);
        enregistrer_journal('SAUVEGARDE', 'base_donnees', null, 'Sauvegarde créée : ' . $nomFichier);
        set_flash('success', 'Sauvegarde créée avec succès : ' . $nomFichier);
    } catch (Throwable $e) {
        set_flash('danger', 'Erreur lors de la création de la sauvegarde.');
    }

    rediriger('admin/sauvegarde.php');
}

// Lister les sauvegardes existantes
$fichiers = [];
foreach (glob($dossierBackups . '/*.sql') ?: [] as $chemin) {
    $fichiers[] = [
        'nom'    => basename($chemin),
        'taille' => filesize($chemin),
        'date'   => filemtime($chemin),
    ];
}
usort($fichiers, fn($a, $b) => $b['date'] <=> $a['date']);

$titrePage  = 'Sauvegarde';
$pageActive = 'sauvegarde';
require __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb-clinique">
    <a href="<?= e(base_url('index.php')) ?>">Clinique Espoir</a>
    <span class="mx-1">&gt;</span>
    <span class="text-dark fw-medium">Sauvegarde de la base</span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Sauvegarde de la base de données</h1>
        <div class="page-subtitle">Génération d'archives SQL complètes (structure + données) via PDO</div>
    </div>
    <form method="POST" action="">
        <?= champ_csrf() ?>
        <button type="submit" class="btn btn-clinique">
            <i class="bi bi-database-down"></i> Créer une sauvegarde
        </button>
    </form>
</div>

<div class="card-clinique mb-4">
    <div class="d-flex align-items-start gap-3">
        <span class="kpi-icon flex-shrink-0"><i class="bi bi-shield-check"></i></span>
        <div class="small">
            <div class="fw-semibold mb-1">Dossier protégé &amp; fichiers restaurables</div>
            <div class="text-muted">
                Les archives sont stockées dans un dossier protégé par <code>.htaccess</code> (accès direct bloqué) et téléchargeables uniquement après authentification. Chaque fichier <code>.sql</code> est autonome et exécutable sur une base vide.
            </div>
        </div>
    </div>
</div>

<div class="card-clinique p-0 overflow-hidden">
    <div class="p-4 pb-3">
        <h2 class="h5 mb-0 fw-semibold" style="font-family: 'Work Sans', sans-serif;">
            Sauvegardes disponibles (<?= count($fichiers) ?>)
        </h2>
    </div>
    <div class="table-responsive">
        <table class="table table-clinique align-middle">
            <thead>
                <tr>
                    <th>Nom du fichier</th>
                    <th>Date de création</th>
                    <th class="text-end">Taille</th>
                    <th class="text-end">Téléchargement</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($fichiers)): ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">Aucune sauvegarde créée pour le moment.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($fichiers as $f): ?>
                        <tr>
                            <td class="fw-semibold small">
                                <i class="bi bi-file-earmark-code me-1 text-muted"></i>
                                <?= e($f['nom']) ?>
                            </td>
                            <td class="text-muted small"><?= e(date('d/m/Y H:i:s', $f['date'])) ?></td>
                            <td class="text-end text-muted small"><?= e(number_format($f['taille'] / 1024, 1, ',', ' ')) ?> Ko</td>
                            <td class="text-end">
                                <a href="<?= e(base_url('admin/telecharger_sauvegarde.php?fichier=' . urlencode($f['nom']))) ?>"
                                   class="btn btn-sm btn-clinique-outline">
                                    <i class="bi bi-download"></i> Télécharger
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
