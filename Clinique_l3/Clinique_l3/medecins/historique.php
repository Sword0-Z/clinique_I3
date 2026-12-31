<?php
/**
 * Historique des consultations d'un médecin donné.
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Identifiant de médecin invalide.');
    rediriger('medecins/index.php');
}

$pdo = getPDO();
$stmtMed = $pdo->prepare('SELECT * FROM medecins WHERE id_medecin = :id LIMIT 1');
$stmtMed->execute([':id' => $id]);
$medecin = $stmtMed->fetch();

if (!$medecin) {
    set_flash('danger', 'Médecin introuvable.');
    rediriger('medecins/index.php');
}

$stmtConsults = $pdo->prepare(
    'SELECT
        c.id_consultation,
        c.date_consultation,
        c.diagnostic,
        c.traitement,
        c.montant,
        p.id_patient,
        CONCAT(p.nom, " ", p.prenom) AS nom_patient,
        p.telephone AS telephone_patient,
        COALESCE(SUM(pa.montant_paye), 0) AS total_paye
     FROM consultations c
     INNER JOIN patients p ON c.id_patient = p.id_patient
     LEFT JOIN paiements pa ON c.id_consultation = pa.id_consultation
     WHERE c.id_medecin = :id
     GROUP BY c.id_consultation, c.date_consultation, c.diagnostic, c.traitement, c.montant,
              p.id_patient, p.nom, p.prenom, p.telephone
     ORDER BY c.date_consultation DESC'
);
$stmtConsults->execute([':id' => $id]);
$consultations = $stmtConsults->fetchAll();

$totalFacture = 0.0;
foreach ($consultations as $c) {
    $totalFacture += (float) $c['montant'];
}

$titrePage  = 'Historique médecin';
$pageActive = 'medecins';
require __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb-clinique">
    <a href="<?= e(base_url('medecins/index.php')) ?>">Médecins</a>
    <span class="mx-1">&gt;</span>
    <span><?= e($medecin['nom'] . ' ' . $medecin['prenom']) ?></span>
    <span class="mx-1">&gt;</span>
    <span class="text-dark fw-medium">Historique</span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Historique du médecin</h1>
        <div class="page-subtitle"><?= e($medecin['nom'] . ' ' . $medecin['prenom']) ?></div>
    </div>
    <a href="<?= e(base_url('medecins/index.php')) ?>" class="btn btn-clinique-outline">
        <i class="bi bi-arrow-left"></i> Retour à la liste
    </a>
</div>

<!-- Fiche médecin + Statistiques rapides -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card-clinique h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold">Praticien</span>
                    <h2 class="h4 mb-0 mt-1"><?= e($medecin['nom'] . ' ' . $medecin['prenom']) ?></h2>
                </div>
                <span class="badge-mode"><?= e($medecin['specialite']) ?></span>
            </div>
            <div class="small">
                <span class="text-muted">Téléphone :</span>
                <span class="fw-semibold ms-1"><?= e($medecin['telephone']) ?></span>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card-clinique h-100 d-flex flex-column justify-content-between">
            <span class="text-muted small text-uppercase fw-semibold mb-2">Activité enregistrée</span>
            <div class="row g-3">
                <div class="col-6">
                    <div class="text-muted small">Consultations réalisées</div>
                    <div class="font-editorial fs-3 fw-semibold"><?= count($consultations) ?></div>
                </div>
                <div class="col-6">
                    <div class="text-muted small">Montant total facturé</div>
                    <div class="font-editorial fs-4 fw-semibold"><?= e(formater_fcfa($totalFacture)) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tableau des consultations du médecin -->
<div class="card-clinique p-0 overflow-hidden">
    <div class="p-4 pb-3">
        <h2 class="h5 mb-0 fw-semibold" style="font-family: 'Work Sans', sans-serif;">Consultations effectuées</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-clinique align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Patient</th>
                    <th>Téléphone</th>
                    <th>Diagnostic</th>
                    <th>Traitement</th>
                    <th class="text-end">Montant</th>
                    <th class="text-center">Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($consultations)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Aucune consultation enregistrée pour ce médecin.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($consultations as $c): ?>
                        <?php $statut = statut_paiement((float) $c['montant'], (float) $c['total_paye']); ?>
                        <tr>
                            <td class="text-muted small text-nowrap"><?= e(formater_date($c['date_consultation'], true)) ?></td>
                            <td class="fw-semibold">
                                <a href="<?= e(base_url('patients/historique.php?id=' . (int) $c['id_patient'])) ?>" class="text-dark text-decoration-none">
                                    <?= e($c['nom_patient']) ?>
                                </a>
                            </td>
                            <td class="text-muted small text-nowrap"><?= e($c['telephone_patient']) ?></td>
                            <td><?= !empty($c['diagnostic']) ? e($c['diagnostic']) : '<span class="text-muted fst-italic">À renseigner</span>' ?></td>
                            <td class="text-muted small"><?= !empty($c['traitement']) ? e($c['traitement']) : '<span class="fst-italic">À renseigner</span>' ?></td>
                            <td class="text-end fw-semibold text-nowrap"><?= e(formater_fcfa($c['montant'])) ?></td>
                            <td class="text-center">
                                <span class="badge-statut <?= e($statut['classe']) ?>"><?= e($statut['libelle']) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
