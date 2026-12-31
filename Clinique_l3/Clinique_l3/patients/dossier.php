<?php
/**
 * Dossier patient complet :
 * - Informations personnelles (avec âge calculé)
 * - Récapitulatif financier (total facturé, total payé, solde restant à payer)
 * - Liste des consultations et liste des paiements
 * - Actions rapides & impression (avec logo et feuille de style @media print)
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$id = (int) ($_GET['id'] ?? 0);
$pdo = getPDO();

$patient = null;
if ($id > 0) {
    $stmtPatient = $pdo->prepare('SELECT * FROM patients WHERE id_patient = :id LIMIT 1');
    $stmtPatient->execute([':id' => $id]);
    $patient = $stmtPatient->fetch();
}

// Gestion propre d'un ID inexistant ou invalide (sans erreur PHP brute)
if (!$patient) {
    http_response_code(404);
    $titrePage  = 'Dossier introuvable';
    $pageActive = 'patients';
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="card-clinique text-center py-5 my-4">
        <div class="mb-3">
            <img src="<?= e(base_url('assets/img/favicon.svg')) ?>" alt="Clinique Espoir" width="56" height="56">
        </div>
        <h1 class="page-title mb-2">Dossier patient introuvable</h1>
        <p class="text-muted mb-4">Le dossier demandé n'existe pas ou l'identifiant fourni est invalide.</p>
        <div class="d-flex justify-content-center gap-2">
            <a href="<?= e(base_url('patients/index.php')) ?>" class="btn btn-clinique">
                <i class="bi bi-people"></i> Retour à la liste des patients
            </a>
            <a href="<?= e(base_url('index.php')) ?>" class="btn btn-clinique-outline">
                Tableau de bord
            </a>
        </div>
    </div>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

// 1. Consultations du patient
$stmtConsults = $pdo->prepare(
    'SELECT
        c.id_consultation,
        c.date_consultation,
        c.diagnostic,
        c.traitement,
        c.montant,
        m.id_medecin,
        CONCAT(m.nom, " ", m.prenom) AS nom_medecin,
        m.specialite,
        COALESCE(SUM(pa.montant_paye), 0) AS total_paye
     FROM consultations c
     INNER JOIN medecins m ON c.id_medecin = m.id_medecin
     LEFT JOIN paiements pa ON c.id_consultation = pa.id_consultation
     WHERE c.id_patient = :id
     GROUP BY c.id_consultation, c.date_consultation, c.diagnostic, c.traitement, c.montant,
              m.id_medecin, m.nom, m.prenom, m.specialite
     ORDER BY c.date_consultation DESC'
);
$stmtConsults->execute([':id' => $id]);
$consultations = $stmtConsults->fetchAll();

// 2. Paiements du patient
$stmtPaiements = $pdo->prepare(
    'SELECT
        pa.id_paiement,
        pa.id_consultation,
        pa.montant_paye,
        pa.date_paiement,
        pa.mode_paiement,
        c.date_consultation
     FROM paiements pa
     INNER JOIN consultations c ON pa.id_consultation = c.id_consultation
     WHERE c.id_patient = :id
     ORDER BY pa.date_paiement DESC'
);
$stmtPaiements->execute([':id' => $id]);
$paiements = $stmtPaiements->fetchAll();

// 3. Totaux financiers & première consultation impayée pour le bouton rapide
$totalFacture = 0.0;
$totalPaye    = 0.0;
$premiereConsultationImpayee = 0;

foreach ($consultations as $c) {
    $m = (float) $c['montant'];
    $p = (float) $c['total_paye'];
    $totalFacture += $m;
    $totalPaye    += $p;
    if ($premiereConsultationImpayee === 0 && ($m - $p) > 0.001) {
        $premiereConsultationImpayee = (int) $c['id_consultation'];
    }
}
$soldeRestant = max(0.0, $totalFacture - $totalPaye);
$age = calculer_age($patient['date_naissance']);

$titrePage  = 'Dossier patient';
$pageActive = 'patients';
require __DIR__ . '/../includes/header.php';
?>

<!-- En-tête d'impression (visible uniquement à l'impression) -->
<div class="print-only-header mb-4 pb-3 border-bottom">
    <div class="d-flex justify-content-between align-items-center">
        <img src="<?= e(base_url('assets/img/logo-complet.svg')) ?>" alt="Clinique Espoir" height="52">
        <div class="text-end small">
            <div class="fw-bold">DOSSIER MÉDICAL PATIENT</div>
            <div class="text-muted">Édité le <?= e(date('d/m/Y à H:i')) ?></div>
        </div>
    </div>
</div>

<div class="breadcrumb-clinique no-print">
    <a href="<?= e(base_url('patients/index.php')) ?>">Patients</a>
    <span class="mx-1">&gt;</span>
    <span><?= e($patient['nom'] . ' ' . $patient['prenom']) ?></span>
    <span class="mx-1">&gt;</span>
    <span class="text-dark fw-medium">Dossier complet</span>
</div>

<div class="page-header no-print">
    <div>
        <h1 class="page-title">Dossier patient</h1>
        <div class="page-subtitle">
            PAT-<?= str_pad((string) $id, 3, '0', STR_PAD_LEFT) ?> — <?= e($patient['nom'] . ' ' . $patient['prenom']) ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(base_url('patients/index.php')) ?>" class="btn btn-clinique-outline">
            <i class="bi bi-arrow-left"></i> Retour
        </a>
        <a href="<?= e(base_url('patients/modifier.php?id=' . $id)) ?>" class="btn btn-clinique-outline">
            <i class="bi bi-pencil"></i> Modifier
        </a>
        <button type="button" onclick="window.print()" class="btn btn-clinique-outline">
            <i class="bi bi-printer"></i> Imprimer
        </button>
        <?php if ($premiereConsultationImpayee > 0): ?>
            <a href="<?= e(base_url('paiements/ajouter.php?id_consultation=' . $premiereConsultationImpayee)) ?>" class="btn btn-clinique-outline">
                <i class="bi bi-cash-coin"></i> Enregistrer un paiement
            </a>
        <?php endif; ?>
        <a href="<?= e(base_url('consultations/ajouter.php?id_patient=' . $id)) ?>" class="btn btn-clinique">
            <i class="bi bi-plus-lg"></i> Nouvelle consultation
        </a>
    </div>
</div>

<!-- Informations personnelles + Récapitulatif financier -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card-clinique h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <span class="text-muted small text-uppercase fw-semibold">Informations personnelles</span>
                    <h2 class="h4 mb-0 mt-1"><?= e($patient['nom'] . ' ' . $patient['prenom']) ?></h2>
                </div>
                <span class="<?= $patient['sexe'] === 'M' ? 'badge-sexe-m' : 'badge-sexe-f' ?>">
                    <?= $patient['sexe'] === 'M' ? 'Masculin (M)' : 'Féminin (F)' ?>
                </span>
            </div>
            <div class="row g-3 small">
                <div class="col-sm-4">
                    <div class="text-muted">Date de naissance</div>
                    <div class="fw-semibold"><?= e(formater_date($patient['date_naissance'])) ?></div>
                </div>
                <div class="col-sm-4">
                    <div class="text-muted">Âge</div>
                    <div class="fw-semibold"><?= $age !== null ? e($age . ' ans') : '—' ?></div>
                </div>
                <div class="col-sm-4">
                    <div class="text-muted">Téléphone</div>
                    <div class="fw-semibold"><?= e($patient['telephone']) ?></div>
                </div>
                <div class="col-12">
                    <div class="text-muted">Adresse</div>
                    <div class="fw-semibold"><?= e($patient['adresse']) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card-clinique h-100 d-flex flex-column justify-content-between">
            <span class="text-muted small text-uppercase fw-semibold mb-2">Récapitulatif financier</span>
            <div class="row g-3">
                <div class="col-6">
                    <div class="text-muted small">Total facturé</div>
                    <div class="font-editorial fs-4 fw-semibold"><?= e(formater_fcfa($totalFacture)) ?></div>
                </div>
                <div class="col-6">
                    <div class="text-muted small">Total payé</div>
                    <div class="font-editorial fs-4 fw-semibold text-success"><?= e(formater_fcfa($totalPaye)) ?></div>
                </div>
                <div class="col-12 pt-2 border-top" style="border-color: var(--border-subtle) !important;">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted small">Solde restant à payer</span>
                        <span class="fs-4 fw-bold" style="color: <?= $soldeRestant > 0 ? 'var(--accent-orange)' : 'var(--status-paid-text)' ?>;">
                            <?= e(formater_fcfa($soldeRestant)) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Liste des consultations -->
<div class="card-clinique p-0 overflow-hidden mb-4">
    <div class="d-flex justify-content-between align-items-center p-4 pb-3">
        <h2 class="h5 mb-0 fw-semibold" style="font-family: 'Work Sans', sans-serif;">
            Consultations médicales (<?= count($consultations) ?>)
        </h2>
    </div>
    <div class="table-responsive">
        <table class="table table-clinique align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Médecin &amp; Spécialité</th>
                    <th>Diagnostic</th>
                    <th>Traitement</th>
                    <th class="text-end">Montant</th>
                    <th class="text-center">Statut</th>
                    <th class="text-end no-print">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($consultations)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            <i class="bi bi-clipboard2-x fs-4 d-block mb-2"></i>
                            Aucune consultation enregistrée pour ce patient.
                        </td>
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
                            <td class="text-muted small text-nowrap"><?= e(formater_date($c['date_consultation'], true)) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($c['nom_medecin']) ?></div>
                                <div class="text-muted small"><?= e($c['specialite']) ?></div>
                            </td>
                            <td class="small"><?= !empty($c['diagnostic']) ? e($c['diagnostic']) : '<span class="text-muted fst-italic">À renseigner</span>' ?></td>
                            <td class="text-muted small"><?= !empty($c['traitement']) ? e($c['traitement']) : '<span class="fst-italic">À renseigner</span>' ?></td>
                            <td class="text-end fw-semibold text-nowrap"><?= e(formater_fcfa($montantTotal)) ?></td>
                            <td class="text-center">
                                <span class="badge-statut <?= e($statut['classe']) ?>"><?= e($statut['libelle']) ?></span>
                            </td>
                            <td class="text-end text-nowrap no-print">
                                <?php if ($reste > 0): ?>
                                    <a href="<?= e(base_url('paiements/ajouter.php?id_consultation=' . (int) $c['id_consultation'])) ?>"
                                       class="btn btn-sm btn-clinique">Encaisser</a>
                                <?php else: ?>
                                    <a href="<?= e(base_url('consultations/modifier.php?id=' . (int) $c['id_consultation'])) ?>"
                                       class="btn-icon-action" title="Modifier la consultation">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Liste des paiements -->
<div class="card-clinique p-0 overflow-hidden">
    <div class="d-flex justify-content-between align-items-center p-4 pb-3">
        <h2 class="h5 mb-0 fw-semibold" style="font-family: 'Work Sans', sans-serif;">
            Historique des paiements (<?= count($paiements) ?>)
        </h2>
    </div>
    <div class="table-responsive">
        <table class="table table-clinique align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date du paiement</th>
                    <th>Consultation</th>
                    <th class="text-center">Mode de paiement</th>
                    <th class="text-end">Montant payé</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($paiements)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Aucun paiement enregistré pour ce patient.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($paiements as $pa): ?>
                        <tr>
                            <td class="text-muted small fw-semibold">#<?= (int) $pa['id_paiement'] ?></td>
                            <td class="text-muted small text-nowrap"><?= e(formater_date($pa['date_paiement'], true)) ?></td>
                            <td class="small">
                                Consultation #<?= (int) $pa['id_consultation'] ?>
                                <span class="text-muted">(<?= e(formater_date($pa['date_consultation'])) ?>)</span>
                            </td>
                            <td class="text-center">
                                <span class="badge-mode">
                                    <i class="bi <?= $pa['mode_paiement'] === 'Orange Money' ? 'bi-phone' : 'bi-cash' ?> me-1"></i>
                                    <?= e($pa['mode_paiement']) ?>
                                </span>
                            </td>
                            <td class="text-end fw-semibold text-nowrap"><?= e(formater_fcfa($pa['montant_paye'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
