<?php
/**
 * Liste des paiements avec filtres par période et par mode de paiement.
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$pdo = getPDO();

$dateDebut = trim((string) ($_GET['date_debut'] ?? ''));
$dateFin   = trim((string) ($_GET['date_fin'] ?? ''));
$mode      = trim((string) ($_GET['mode'] ?? ''));
if (!in_array($mode, ['', 'Espèces', 'Orange Money'], true)) {
    $mode = '';
}

$where = [];
$params = [];

if ($dateDebut !== '') {
    $where[] = 'DATE(pa.date_paiement) >= :date_debut';
    $params[':date_debut'] = $dateDebut;
}
if ($dateFin !== '') {
    $where[] = 'DATE(pa.date_paiement) <= :date_fin';
    $params[':date_fin'] = $dateFin;
}
if ($mode !== '') {
    $where[] = 'pa.mode_paiement = :mode';
    $params[':mode'] = $mode;
}

$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT
            pa.id_paiement,
            pa.id_consultation,
            pa.montant_paye,
            pa.date_paiement,
            pa.mode_paiement,
            c.montant AS montant_consultation,
            CONCAT(p.nom, ' ', p.prenom) AS nom_patient,
            CONCAT(m.nom, ' ', m.prenom) AS nom_medecin,
            (SELECT COALESCE(SUM(pa2.montant_paye), 0)
             FROM paiements pa2
             WHERE pa2.id_consultation = c.id_consultation) AS total_paye_consultation
        FROM paiements pa
        INNER JOIN consultations c ON pa.id_consultation = c.id_consultation
        INNER JOIN patients p ON c.id_patient = p.id_patient
        INNER JOIN medecins m ON c.id_medecin = m.id_medecin
        $sqlWhere
        ORDER BY pa.date_paiement DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$paiements = $stmt->fetchAll();

$totalEncaisse = 0.0;
foreach ($paiements as $row) {
    $totalEncaisse += (float) $row['montant_paye'];
}

$titrePage  = 'Paiements';
$pageActive = 'paiements';
require __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb-clinique">
    <a href="<?= e(base_url('index.php')) ?>">Clinique Espoir</a>
    <span class="mx-1">&gt;</span>
    <span class="text-dark fw-medium">Paiements</span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Suivi des paiements</h1>
        <div class="page-subtitle">
            <?= count($paiements) ?> encaissement<?= count($paiements) > 1 ? 's' : '' ?> —
            Total affiché : <strong class="text-dark"><?= e(formater_fcfa($totalEncaisse)) ?></strong>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(base_url('exports/export_csv.php?' . http_build_query(array_filter(['type' => 'paiements', 'date_debut' => $dateDebut, 'date_fin' => $dateFin, 'mode' => $mode])))) ?>"
           class="btn btn-clinique-outline">
            <i class="bi bi-filetype-csv"></i> Exporter en CSV
        </a>
        <a href="<?= e(base_url('paiements/ajouter.php')) ?>" class="btn btn-clinique">
            <i class="bi bi-plus-lg"></i> Enregistrer un paiement
        </a>
    </div>
</div>

<!-- Filtres par période et mode -->
<div class="card-clinique mb-4 py-3">
    <form method="GET" action="" class="row g-3 align-items-end" data-date-range-form="true">
        <div class="col-md-3">
            <label for="date_debut" class="form-label">Date de début</label>
            <input type="date" class="form-control" id="date_debut" name="date_debut" value="<?= e($dateDebut) ?>">
        </div>

        <div class="col-md-3">
            <label for="date_fin" class="form-label">Date de fin</label>
            <input type="date" class="form-control" id="date_fin" name="date_fin" value="<?= e($dateFin) ?>">
        </div>

        <div class="col-md-3">
            <label for="mode" class="form-label">Mode de paiement</label>
            <select class="form-select" id="mode" name="mode">
                <option value="">Tous</option>
                <option value="Espèces" <?= $mode === 'Espèces' ? 'selected' : '' ?>>Espèces</option>
                <option value="Orange Money" <?= $mode === 'Orange Money' ? 'selected' : '' ?>>Orange Money</option>
            </select>
        </div>

        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-clinique">
                <i class="bi bi-funnel"></i> Appliquer
            </button>
            <a href="<?= e(base_url('paiements/index.php')) ?>" class="btn btn-clinique-outline">
                Réinitialiser
            </a>
        </div>
    </form>
</div>

<!-- Tableau des paiements -->
<div class="card-clinique p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-clinique align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date &amp; Heure</th>
                    <th>Consultation (Patient &amp; Médecin)</th>
                    <th class="text-end">Montant payé</th>
                    <th class="text-center">Mode</th>
                    <th class="text-center">Statut consultation</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($paiements)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Aucun paiement enregistré pour ces critères.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($paiements as $pa): ?>
                        <?php $statut = statut_paiement((float) $pa['montant_consultation'], (float) $pa['total_paye_consultation']); ?>
                        <tr>
                            <td class="text-muted small fw-semibold">#<?= (int) $pa['id_paiement'] ?></td>
                            <td class="text-muted small text-nowrap"><?= e(formater_date($pa['date_paiement'], true)) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($pa['nom_patient']) ?></div>
                                <div class="text-muted small">Consultation #<?= (int) $pa['id_consultation'] ?> — <?= e($pa['nom_medecin']) ?></div>
                            </td>
                            <td class="text-end fw-semibold text-nowrap"><?= e(formater_fcfa($pa['montant_paye'])) ?></td>
                            <td class="text-center">
                                <span class="badge-mode">
                                    <i class="bi <?= $pa['mode_paiement'] === 'Orange Money' ? 'bi-phone' : 'bi-cash' ?> me-1"></i>
                                    <?= e($pa['mode_paiement']) ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge-statut <?= e($statut['classe']) ?>"><?= e($statut['libelle']) ?></span>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button"
                                        class="btn-icon-action btn-danger-soft"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalConfirmationSuppression"
                                        data-delete-action="<?= e(base_url('paiements/supprimer.php')) ?>"
                                        data-delete-name="le paiement #<?= (int) $pa['id_paiement'] ?> (<?= e(formater_fcfa($pa['montant_paye'])) ?>)"
                                        data-delete-field="id_paiement"
                                        data-delete-id="<?= (int) $pa['id_paiement'] ?>"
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
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
