<?php
/**
 * Liste des consultations avec filtres par patient et par médecin et pagination.
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$pdo = getPDO();

$idPatientFiltre = (int) ($_GET['id_patient'] ?? 0);
$idMedecinFiltre = (int) ($_GET['id_medecin'] ?? 0);

// Listes pour les filtres
$listePatients = $pdo->query('SELECT id_patient, nom, prenom FROM patients ORDER BY nom, prenom')->fetchAll();
$listeMedecins = $pdo->query('SELECT id_medecin, nom, prenom, specialite FROM medecins ORDER BY nom, prenom')->fetchAll();

$where = [];
$params = [];
if ($idPatientFiltre > 0) {
    $where[] = 'c.id_patient = :id_patient';
    $params[':id_patient'] = $idPatientFiltre;
}
if ($idMedecinFiltre > 0) {
    $where[] = 'c.id_medecin = :id_medecin';
    $params[':id_medecin'] = $idMedecinFiltre;
}

$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$parPage = 10;
$page = max(1, (int) ($_GET['page'] ?? 1));

$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM consultations c $sqlWhere");
$stmtCount->execute($params);
$total = (int) $stmtCount->fetchColumn();

$totalPages = max(1, (int) ceil($total / $parPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $parPage;

$sql = "SELECT
            c.id_consultation,
            c.date_consultation,
            c.diagnostic,
            c.montant,
            p.id_patient,
            CONCAT(p.nom, ' ', p.prenom) AS nom_patient,
            m.id_medecin,
            CONCAT(m.nom, ' ', m.prenom) AS nom_medecin,
            m.specialite,
            COALESCE(SUM(pa.montant_paye), 0) AS total_paye
        FROM consultations c
        INNER JOIN patients p ON c.id_patient = p.id_patient
        INNER JOIN medecins m ON c.id_medecin = m.id_medecin
        LEFT JOIN paiements pa ON c.id_consultation = pa.id_consultation
        $sqlWhere
        GROUP BY c.id_consultation, c.date_consultation, c.diagnostic, c.montant,
                 p.id_patient, p.nom, p.prenom, m.id_medecin, m.nom, m.prenom, m.specialite
        ORDER BY c.date_consultation DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $cle => $val) {
    $stmt->bindValue($cle, $val, PDO::PARAM_INT);
}
$stmt->bindValue(':limit', $parPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$consultations = $stmt->fetchAll();

$titrePage  = 'Consultations';
$pageActive = 'consultations';
require __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb-clinique">
    <a href="<?= e(base_url('index.php')) ?>">Clinique Espoir</a>
    <span class="mx-1">&gt;</span>
    <span class="text-dark fw-medium">Consultations</span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Consultations médicales</h1>
        <div class="page-subtitle"><?= e((string) $total) ?> consultation<?= $total > 1 ? 's' : '' ?> enregistrée<?= $total > 1 ? 's' : '' ?></div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(base_url('exports/export_csv.php?type=consultations')) ?>" class="btn btn-clinique-outline">
            <i class="bi bi-filetype-csv"></i> Exporter en CSV
        </a>
        <a href="<?= e(base_url('consultations/ajouter.php')) ?>" class="btn btn-clinique">
            <i class="bi bi-plus-lg"></i> Nouvelle consultation
        </a>
    </div>
</div>

<!-- Filtres par patient et par médecin -->
<div class="card-clinique mb-4 py-3">
    <form method="GET" action="" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label for="id_patient" class="form-label">Filtrer par patient</label>
            <select class="form-select" id="id_patient" name="id_patient">
                <option value="0">Tous les patients</option>
                <?php foreach ($listePatients as $p): ?>
                    <option value="<?= (int) $p['id_patient'] ?>" <?= $idPatientFiltre === (int) $p['id_patient'] ? 'selected' : '' ?>>
                        <?= e($p['nom'] . ' ' . $p['prenom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <label for="id_medecin" class="form-label">Filtrer par médecin</label>
            <select class="form-select" id="id_medecin" name="id_medecin">
                <option value="0">Tous les médecins</option>
                <?php foreach ($listeMedecins as $m): ?>
                    <option value="<?= (int) $m['id_medecin'] ?>" <?= $idMedecinFiltre === (int) $m['id_medecin'] ? 'selected' : '' ?>>
                        <?= e($m['nom'] . ' ' . $m['prenom']) ?> (<?= e($m['specialite']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-clinique">
                <i class="bi bi-funnel"></i> Filtrer
            </button>
            <a href="<?= e(base_url('consultations/index.php')) ?>" class="btn btn-clinique-outline">
                Réinitialiser
            </a>
        </div>
    </form>
</div>

<!-- Tableau des consultations -->
<div class="card-clinique p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-clinique align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date &amp; Heure</th>
                    <th>Patient</th>
                    <th>Médecin</th>
                    <th>Diagnostic</th>
                    <th class="text-end">Facturation</th>
                    <th class="text-center">Statut</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($consultations)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Aucune consultation trouvée.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($consultations as $c): ?>
                        <?php
                        $montantTotal = (float) $c['montant'];
                        $dejaPaye     = (float) $c['total_paye'];
                        $reste        = max(0.0, $montantTotal - $dejaPaye);
                        $statut       = statut_paiement($montantTotal, $dejaPaye);
                        ?>
                        <tr>
                            <td class="text-muted small fw-semibold text-nowrap">#<?= (int) $c['id_consultation'] ?></td>
                            <td class="text-muted small text-nowrap"><?= e(formater_date($c['date_consultation'], true)) ?></td>
                            <td class="fw-semibold">
                                <a href="<?= e(base_url('patients/historique.php?id=' . (int) $c['id_patient'])) ?>" class="text-dark text-decoration-none">
                                    <?= e($c['nom_patient']) ?>
                                </a>
                            </td>
                            <td class="small">
                                <a href="<?= e(base_url('medecins/historique.php?id=' . (int) $c['id_medecin'])) ?>" class="text-muted text-decoration-none">
                                    <?= e($c['nom_medecin']) ?>
                                </a>
                            </td>
                            <td class="small" style="max-width: 210px;">
                                <?= !empty($c['diagnostic']) ? e($c['diagnostic']) : '<span class="text-muted fst-italic">À renseigner</span>' ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="fw-semibold"><?= e(formater_fcfa($montantTotal)) ?></div>
                                <div class="small <?= $reste > 0 ? 'text-danger' : 'text-success' ?>">
                                    <?= $reste > 0 ? 'Reste : ' . e(formater_fcfa($reste)) : 'Soldé' ?>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge-statut <?= e($statut['classe']) ?>"><?= e($statut['libelle']) ?></span>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if ($reste > 0): ?>
                                    <a href="<?= e(base_url('paiements/ajouter.php?id_consultation=' . (int) $c['id_consultation'])) ?>"
                                       class="btn btn-sm btn-clinique me-1">Encaisser</a>
                                <?php endif; ?>
                                <a href="<?= e(base_url('consultations/modifier.php?id=' . (int) $c['id_consultation'])) ?>"
                                   class="btn-icon-action me-1" title="Modifier">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button"
                                        class="btn-icon-action btn-danger-soft"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalConfirmationSuppression"
                                        data-delete-action="<?= e(base_url('consultations/supprimer.php')) ?>"
                                        data-delete-name="la consultation #<?= (int) $c['id_consultation'] ?> (<?= e($c['nom_patient']) ?>)"
                                        data-delete-field="id_consultation"
                                        data-delete-id="<?= (int) $c['id_consultation'] ?>"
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

    <?php if ($total > 0 && $totalPages > 1): ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center px-4 py-3 border-top" style="border-color: var(--border-subtle) !important;">
            <div class="text-muted small">
                Affichage de <?= $offset + 1 ?> à <?= min($offset + $parPage, $total) ?> sur <?= $total ?> consultations
            </div>
            <nav aria-label="Pagination des consultations">
                <ul class="pagination pagination-sm pagination-clinique mb-0">
                    <?php
                    $queryBase = [];
                    if ($idPatientFiltre > 0) $queryBase['id_patient'] = $idPatientFiltre;
                    if ($idMedecinFiltre > 0) $queryBase['id_medecin'] = $idMedecinFiltre;
                    ?>
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e(base_url('consultations/index.php?' . http_build_query($queryBase + ['page' => max(1, $page - 1)]))) ?>">Précédent</a>
                    </li>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e(base_url('consultations/index.php?' . http_build_query($queryBase + ['page' => $i]))) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e(base_url('consultations/index.php?' . http_build_query($queryBase + ['page' => min($totalPages, $page + 1)]))) ?>">Suivant</a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
