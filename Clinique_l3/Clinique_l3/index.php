<?php
/**
 * Tableau de bord principal de la clinique.
 * Affiche les indicateurs clés, les graphiques Chart.js (CA sur 6 mois & consultations par médecin),
 * les dernières consultations et la répartition des statuts de paiement.
 */

require_once __DIR__ . '/includes/fonctions.php';
exiger_connexion();

$pdo = getPDO();

// 1. Indicateurs KPI
$totalPatients = (int) $pdo->query('SELECT COUNT(*) FROM patients')->fetchColumn();

$consultationsJour = (int) $pdo->query(
    'SELECT COUNT(*) FROM consultations WHERE DATE(date_consultation) = CURDATE()'
)->fetchColumn();

$caMois = (float) $pdo->query(
    'SELECT COALESCE(SUM(montant_paye), 0)
     FROM paiements
     WHERE YEAR(date_paiement) = YEAR(CURDATE())
       AND MONTH(date_paiement) = MONTH(CURDATE())'
)->fetchColumn();

// 2. Graphique 1 : Chiffre d'affaires sur les 6 derniers mois
$moisNoms = [
    1 => 'Jan', 2 => 'Fév', 3 => 'Mar', 4 => 'Avr',
    5 => 'Mai', 6 => 'Juin', 7 => 'Juil', 8 => 'Août',
    9 => 'Sept', 10 => 'Oct', 11 => 'Nov', 12 => 'Déc',
];
$caParMoisMap = [];
for ($i = 5; $i >= 0; $i--) {
    $dt = new DateTime("first day of -$i month");
    $cle = $dt->format('Y-m');
    $caParMoisMap[$cle] = [
        'label' => $moisNoms[(int) $dt->format('n')] . ' ' . $dt->format('Y'),
        'total' => 0.0,
    ];
}

$stmtCa6Mois = $pdo->query(
    "SELECT DATE_FORMAT(date_paiement, '%Y-%m') AS ym, COALESCE(SUM(montant_paye), 0) AS total
     FROM paiements
     WHERE date_paiement >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
     GROUP BY ym
     ORDER BY ym ASC"
);
foreach ($stmtCa6Mois->fetchAll() as $r) {
    if (isset($caParMoisMap[$r['ym']])) {
        $caParMoisMap[$r['ym']]['total'] = (float) $r['total'];
    }
}
$labelsCa6Mois  = array_values(array_map(fn($v) => $v['label'], $caParMoisMap));
$valeursCa6Mois = array_values(array_map(fn($v) => $v['total'], $caParMoisMap));
$aDesDonneesCa  = array_sum($valeursCa6Mois) > 0;

// 3. Graphique 2 : Consultations par médecin (barres horizontales)
$stmtMed = $pdo->query(
    'SELECT CONCAT(m.nom, " ", m.prenom) AS medecin, COUNT(c.id_consultation) AS nb
     FROM medecins m
     LEFT JOIN consultations c ON m.id_medecin = c.id_medecin
     GROUP BY m.id_medecin, m.nom, m.prenom
     ORDER BY nb DESC, m.nom ASC'
);
$medStats = $stmtMed->fetchAll();
$labelsMed  = array_map(fn($r) => $r['medecin'], $medStats);
$valeursMed = array_map(fn($r) => (int) $r['nb'], $medStats);
$aDesDonneesMed = array_sum($valeursMed) > 0;

// 4. Dernières consultations (5 plus récentes)
$stmtDernieres = $pdo->query(
    'SELECT
        c.id_consultation,
        c.date_consultation,
        c.montant,
        p.id_patient,
        CONCAT(p.nom, " ", p.prenom) AS nom_patient,
        CONCAT(m.nom, " ", m.prenom) AS nom_medecin,
        COALESCE(SUM(pa.montant_paye), 0) AS total_paye
     FROM consultations c
     INNER JOIN patients p ON c.id_patient = p.id_patient
     INNER JOIN medecins m ON c.id_medecin = m.id_medecin
     LEFT JOIN paiements pa ON c.id_consultation = pa.id_consultation
     GROUP BY c.id_consultation, c.date_consultation, c.montant, p.id_patient, p.nom, p.prenom, m.nom, m.prenom
     ORDER BY c.date_consultation DESC
     LIMIT 5'
);
$dernieresConsultations = $stmtDernieres->fetchAll();

// 5. Répartition globale des statuts de paiement
$stmtRepartition = $pdo->query(
    'SELECT
        c.id_consultation,
        c.montant,
        COALESCE(SUM(pa.montant_paye), 0) AS total_paye
     FROM consultations c
     LEFT JOIN paiements pa ON c.id_consultation = pa.id_consultation
     GROUP BY c.id_consultation, c.montant'
);
$nbPayes = 0;
$nbPartiels = 0;
$nbNonPayes = 0;
foreach ($stmtRepartition->fetchAll() as $row) {
    $st = statut_paiement((float) $row['montant'], (float) $row['total_paye']);
    if ($st['libelle'] === 'Payé') {
        $nbPayes++;
    } elseif ($st['libelle'] === 'Partiel') {
        $nbPartiels++;
    } else {
        $nbNonPayes++;
    }
}
$totalConsultations = max(1, $nbPayes + $nbPartiels + $nbNonPayes);
$pctPayes    = (int) round(($nbPayes / $totalConsultations) * 100);
$pctPartiels = (int) round(($nbPartiels / $totalConsultations) * 100);
$pctNonPayes = (int) round(($nbNonPayes / $totalConsultations) * 100);

$titrePage  = 'Tableau de bord';
$pageActive = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Tableau de bord</h1>
        <div class="page-subtitle"><?= e(date_du_jour_fr()) ?></div>
    </div>
    <a href="<?= e(base_url('consultations/ajouter.php')) ?>" class="btn btn-clinique">
        <i class="bi bi-plus-lg"></i> Nouvelle consultation
    </a>
</div>

<!-- Cartes KPI -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start">
                <span class="kpi-label">Total patients</span>
                <span class="kpi-icon"><i class="bi bi-people"></i></span>
            </div>
            <div class="kpi-value" data-countup="<?= e((string) $totalPatients) ?>"><?= e((string) $totalPatients) ?></div>
            <div class="text-muted small">Patients enregistrés</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start">
                <span class="kpi-label">Consultations du jour</span>
                <span class="kpi-icon"><i class="bi bi-clipboard2-pulse"></i></span>
            </div>
            <div class="kpi-value" data-countup="<?= e((string) $consultationsJour) ?>"><?= e((string) $consultationsJour) ?></div>
            <div class="text-muted small">Aujourd'hui</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start">
                <span class="kpi-label">Chiffre d'affaires du mois</span>
                <span class="kpi-icon"><i class="bi bi-graph-up-arrow"></i></span>
            </div>
            <div class="kpi-value" data-countup="<?= e((string) round($caMois)) ?>" data-suffix=" FCFA"><?= e(formater_fcfa($caMois)) ?></div>
            <div class="text-muted small">Mois en cours</div>
        </div>
    </div>
</div>

<!-- Graphiques Chart.js -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card-clinique h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0 fw-semibold" style="font-family: 'Work Sans', sans-serif;">Chiffre d'affaires (6 derniers mois)</h2>
                <span class="text-muted small">En FCFA</span>
            </div>
            <?php if ($aDesDonneesCa): ?>
                <div style="position: relative; height: 260px;">
                    <canvas id="chartCa6Mois"></canvas>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-bar-chart fs-2 d-block mb-2"></i>
                    Aucun encaissement enregistré sur les 6 derniers mois.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card-clinique h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0 fw-semibold" style="font-family: 'Work Sans', sans-serif;">Consultations par médecin</h2>
                <span class="text-muted small">Total cumulé</span>
            </div>
            <?php if ($aDesDonneesMed): ?>
                <div style="position: relative; height: 260px;">
                    <canvas id="chartMedecins"></canvas>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-hospital fs-2 d-block mb-2"></i>
                    Aucune consultation enregistrée.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Grille principale : Dernières consultations + Accès rapides / Répartition -->
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card-clinique p-0 overflow-hidden">
            <div class="d-flex justify-content-between align-items-center p-4 pb-3">
                <h2 class="h5 mb-0 fw-semibold" style="font-family: 'Work Sans', sans-serif;">Dernières consultations</h2>
                <a href="<?= e(base_url('consultations/index.php')) ?>" class="small fw-semibold">Voir tout</a>
            </div>
            <div class="table-responsive">
                <table class="table table-clinique align-middle">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Médecin</th>
                            <th>Date</th>
                            <th class="text-end">Montant</th>
                            <th class="text-center">Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dernieresConsultations)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Aucune consultation enregistrée.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($dernieresConsultations as $c): ?>
                                <?php $statut = statut_paiement((float) $c['montant'], (float) $c['total_paye']); ?>
                                <tr>
                                    <td class="fw-semibold">
                                        <a href="<?= e(base_url('patients/dossier.php?id=' . (int) $c['id_patient'])) ?>" class="text-dark text-decoration-none">
                                            <?= e($c['nom_patient']) ?>
                                        </a>
                                    </td>
                                    <td class="text-muted"><?= e($c['nom_medecin']) ?></td>
                                    <td class="text-muted"><?= e(formater_date($c['date_consultation'])) ?></td>
                                    <td class="text-end fw-semibold"><?= e(formater_fcfa($c['montant'])) ?></td>
                                    <td class="text-center">
                                        <span class="badge-statut <?= e($statut['classe']) ?>">
                                            <?= e($statut['libelle']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4 d-flex flex-column gap-4">
        <div class="card-clinique">
            <h2 class="h5 mb-3 fw-semibold" style="font-family: 'Work Sans', sans-serif;">Accès rapides</h2>
            <div class="d-flex flex-column gap-2">
                <a href="<?= e(base_url('patients/ajouter.php')) ?>" class="quick-action-item">
                    <span><i class="bi bi-person-plus me-2 text-muted"></i>Nouveau patient</span>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
                <a href="<?= e(base_url('paiements/ajouter.php')) ?>" class="quick-action-item">
                    <span><i class="bi bi-cash-coin me-2 text-muted"></i>Enregistrer un paiement</span>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
                <a href="<?= e(base_url('paiements/ca.php')) ?>" class="quick-action-item">
                    <span><i class="bi bi-bar-chart-line me-2 text-muted"></i>Chiffre d'affaires</span>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
            </div>
        </div>

        <div class="card-clinique">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0 fw-semibold" style="font-family: 'Work Sans', sans-serif;">Répartition des paiements</h2>
                <span class="text-muted small text-uppercase fw-semibold">Global</span>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between small mb-1">
                    <span class="fw-semibold" style="color: var(--status-paid-text);"><i class="bi bi-circle-fill me-1" style="font-size: 0.55rem;"></i> Payé</span>
                    <span class="text-muted"><?= e((string) $nbPayes) ?> dossiers (<?= e((string) $pctPayes) ?>%)</span>
                </div>
                <div class="progress" style="height: 7px; background-color: var(--bg-cream);">
                    <div class="progress-bar" style="width: <?= e((string) $pctPayes) ?>%; background-color: var(--status-paid-text);"></div>
                </div>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between small mb-1">
                    <span class="fw-semibold" style="color: var(--status-partial-text);"><i class="bi bi-circle-fill me-1" style="font-size: 0.55rem;"></i> Partiel</span>
                    <span class="text-muted"><?= e((string) $nbPartiels) ?> dossiers (<?= e((string) $pctPartiels) ?>%)</span>
                </div>
                <div class="progress" style="height: 7px; background-color: var(--bg-cream);">
                    <div class="progress-bar" style="width: <?= e((string) $pctPartiels) ?>%; background-color: var(--status-partial-text);"></div>
                </div>
            </div>

            <div>
                <div class="d-flex justify-content-between small mb-1">
                    <span class="fw-semibold" style="color: var(--status-unpaid-text);"><i class="bi bi-circle-fill me-1" style="font-size: 0.55rem;"></i> Non payé</span>
                    <span class="text-muted"><?= e((string) $nbNonPayes) ?> dossiers (<?= e((string) $pctNonPayes) ?>%)</span>
                </div>
                <div class="progress" style="height: 7px; background-color: var(--bg-cream);">
                    <div class="progress-bar" style="width: <?= e((string) $pctNonPayes) ?>%; background-color: var(--status-unpaid-text);"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    const textColor = isDark ? '#F3EEE3' : '#111111';
    const gridColor = 'rgba(120, 113, 108, 0.16)';

    const ctxCa = document.getElementById('chartCa6Mois');
    if (ctxCa) {
        new Chart(ctxCa, {
            type: 'bar',
            data: {
                labels: <?= json_encode($labelsCa6Mois, JSON_UNESCAPED_UNICODE) ?>,
                datasets: [{
                    label: 'Chiffre d\'affaires (FCFA)',
                    data: <?= json_encode($valeursCa6Mois) ?>,
                    backgroundColor: '#D9541E',
                    borderRadius: 8,
                    maxBarThickness: 44
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => new Intl.NumberFormat('fr-FR').format(ctx.parsed.y) + ' FCFA'
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: textColor } },
                    y: {
                        beginAtZero: true,
                        grid: { color: gridColor },
                        ticks: {
                            color: textColor,
                            callback: (v) => new Intl.NumberFormat('fr-FR').format(v)
                        }
                    }
                }
            }
        });
    }

    const ctxMed = document.getElementById('chartMedecins');
    if (ctxMed) {
        new Chart(ctxMed, {
            type: 'bar',
            data: {
                labels: <?= json_encode($labelsMed, JSON_UNESCAPED_UNICODE) ?>,
                datasets: [{
                    label: 'Consultations',
                    data: <?= json_encode($valeursMed) ?>,
                    backgroundColor: '#111111',
                    borderRadius: 6,
                    maxBarThickness: 24
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, ticks: { stepSize: 1, color: textColor }, grid: { color: gridColor } },
                    y: { grid: { display: false }, ticks: { color: textColor, font: { size: 11 } } }
                }
            }
        });
    }
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
