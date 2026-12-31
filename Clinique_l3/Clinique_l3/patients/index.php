<?php
/**
 * Liste des patients avec recherche, filtre par sexe et pagination.
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$pdo = getPDO();

$recherche = trim((string) ($_GET['q'] ?? ''));
$sexeFiltre = (string) ($_GET['sexe'] ?? '');
if (!in_array($sexeFiltre, ['', 'M', 'F'], true)) {
    $sexeFiltre = '';
}

$parPage = 8;
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = [];
$params = [];

if ($recherche !== '') {
    $where[] = '(nom LIKE :q1 OR prenom LIKE :q2 OR telephone LIKE :q3 OR adresse LIKE :q4)';
    $like = '%' . $recherche . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}

if ($sexeFiltre !== '') {
    $where[] = 'sexe = :sexe';
    $params[':sexe'] = $sexeFiltre;
}

$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM patients $sqlWhere");
$stmtCount->execute($params);
$total = (int) $stmtCount->fetchColumn();

$totalPages = max(1, (int) ceil($total / $parPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $parPage;

$sql = "SELECT id_patient, nom, prenom, date_naissance, sexe, telephone, adresse
        FROM patients
        $sqlWhere
        ORDER BY nom ASC, prenom ASC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $cle => $val) {
    $stmt->bindValue($cle, $val);
}
$stmt->bindValue(':limit', $parPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$patients = $stmt->fetchAll();

$titrePage  = 'Patients';
$pageActive = 'patients';
require __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb-clinique">
    <a href="<?= e(base_url('index.php')) ?>">Clinique Espoir</a>
    <span class="mx-1">&gt;</span>
    <span class="text-dark fw-medium">Patients</span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Gestion des patients</h1>
        <div class="page-subtitle"><?= e((string) $total) ?> patient<?= $total > 1 ? 's' : '' ?> enregistré<?= $total > 1 ? 's' : '' ?></div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(base_url('exports/export_csv.php?type=patients')) ?>" class="btn btn-clinique-outline">
            <i class="bi bi-filetype-csv"></i> Exporter en CSV
        </a>
        <a href="<?= e(base_url('patients/ajouter.php')) ?>" class="btn btn-clinique">
            <i class="bi bi-person-plus"></i> Nouveau patient
        </a>
    </div>
</div>

<!-- Barre de recherche et filtre par sexe -->
<div class="card-clinique mb-4 py-3">
    <form method="GET" action="" class="row g-3 align-items-center">
        <div class="col-md-7">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0" style="border-color: var(--border-subtle);">
                    <i class="bi bi-search text-muted"></i>
                </span>
                <input type="text"
                       class="form-control border-start-0"
                       name="q"
                       value="<?= e($recherche) ?>"
                       placeholder="Rechercher un patient par nom, prénom, téléphone ou quartier...">
                <?php if ($recherche !== ''): ?>
                    <a href="<?= e(base_url('patients/index.php' . ($sexeFiltre !== '' ? '?sexe=' . urlencode($sexeFiltre) : ''))) ?>"
                       class="btn btn-clinique-outline" title="Effacer la recherche">
                        <i class="bi bi-x-lg"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-5 d-flex flex-wrap justify-content-md-end gap-2">
            <div class="btn-group" role="group" aria-label="Filtrer par sexe">
                <a href="<?= e(base_url('patients/index.php' . ($recherche !== '' ? '?q=' . urlencode($recherche) : ''))) ?>"
                   class="btn btn-sm <?= $sexeFiltre === '' ? 'btn-clinique' : 'btn-clinique-outline' ?>">Tous</a>
                <a href="<?= e(base_url('patients/index.php?sexe=M' . ($recherche !== '' ? '&q=' . urlencode($recherche) : ''))) ?>"
                   class="btn btn-sm <?= $sexeFiltre === 'M' ? 'btn-clinique' : 'btn-clinique-outline' ?>">Homme</a>
                <a href="<?= e(base_url('patients/index.php?sexe=F' . ($recherche !== '' ? '&q=' . urlencode($recherche) : ''))) ?>"
                   class="btn btn-sm <?= $sexeFiltre === 'F' ? 'btn-clinique' : 'btn-clinique-outline' ?>">Femme</a>
            </div>
            <button type="submit" class="btn btn-clinique-outline btn-sm">
                <i class="bi bi-funnel"></i> Filtrer
            </button>
        </div>
    </form>
</div>

<!-- Tableau des patients -->
<div class="card-clinique p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-clinique align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom complet</th>
                    <th>Date de naissance</th>
                    <th class="text-center">Sexe</th>
                    <th>Téléphone</th>
                    <th>Adresse</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($patients)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Aucun patient trouvé.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($patients as $p): ?>
                        <tr>
                            <td class="text-muted small fw-semibold text-nowrap">PAT-<?= str_pad((string) $p['id_patient'], 3, '0', STR_PAD_LEFT) ?></td>
                            <td class="fw-semibold"><?= e($p['nom'] . ' ' . $p['prenom']) ?></td>
                            <td class="text-muted text-nowrap"><?= e(formater_date($p['date_naissance'])) ?></td>
                            <td class="text-center">
                                <span class="<?= $p['sexe'] === 'M' ? 'badge-sexe-m' : 'badge-sexe-f' ?>">
                                    <?= e($p['sexe']) ?>
                                </span>
                            </td>
                            <td class="text-nowrap"><?= e($p['telephone']) ?></td>
                            <td class="text-muted small"><?= e($p['adresse']) ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(base_url('patients/dossier.php?id=' . (int) $p['id_patient'])) ?>"
                                   class="btn btn-sm btn-clinique-outline me-1" title="Ouvrir le dossier complet">
                                    <i class="bi bi-folder2-open"></i> Dossier
                                </a>
                                <a href="<?= e(base_url('patients/modifier.php?id=' . (int) $p['id_patient'])) ?>"
                                   class="btn-icon-action me-1" title="Modifier">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button"
                                        class="btn-icon-action btn-danger-soft"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalConfirmationSuppression"
                                        data-delete-action="<?= e(base_url('patients/supprimer.php')) ?>"
                                        data-delete-name="<?= e($p['nom'] . ' ' . $p['prenom']) ?>"
                                        data-delete-field="id_patient"
                                        data-delete-id="<?= (int) $p['id_patient'] ?>"
                                        title="Supprimer">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total > 0): ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center px-4 py-3 border-top" style="border-color: var(--border-subtle) !important;">
            <div class="text-muted small">
                Affichage de <?= $offset + 1 ?> à <?= min($offset + $parPage, $total) ?> sur <?= $total ?> patient<?= $total > 1 ? 's' : '' ?>
            </div>
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Pagination des patients">
                    <ul class="pagination pagination-sm pagination-clinique mb-0">
                        <?php
                        $queryBase = [];
                        if ($recherche !== '') $queryBase['q'] = $recherche;
                        if ($sexeFiltre !== '') $queryBase['sexe'] = $sexeFiltre;
                        ?>
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(base_url('patients/index.php?' . http_build_query($queryBase + ['page' => max(1, $page - 1)]))) ?>">Précédent</a>
                        </li>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e(base_url('patients/index.php?' . http_build_query($queryBase + ['page' => $i]))) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(base_url('patients/index.php?' . http_build_query($queryBase + ['page' => min($totalPages, $page + 1)]))) ?>">Suivant</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
