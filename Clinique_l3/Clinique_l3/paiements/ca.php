<?php
/**
 * Page Chiffre d'affaires par période avec filtre validé, graphiques Chart.js
 * (évolution par jour/mois + répartition Espèces / Orange Money) et export CSV.
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$pdo = getPDO();

$defautDebut = date('Y-m-01');
$defautFin   = date('Y-m-d');

$dateDebut = trim((string) ($_GET['date_debut'] ?? $defautDebut));
$dateFin   = trim((string) ($_GET['date_fin'] ?? $defautFin));
$erreurFiltre = '';

$dtDebut = DateTime::createFromFormat('Y-m-d', $dateDebut);
$dtFin   = DateTime::createFromFormat('Y-m-d', $dateFin);

if (!$dtDebut || $dtDebut->format('Y-m-d') !== $dateDebut || !$dtFin || $dtFin->format('Y-m-d') !== $dateFin) {
    $erreurFiltre = 'Les dates saisies sont invalides. Affichage de la période par défaut.';
    $dateDebut = $defautDebut;
    $dateFin   = $defautFin;
    $dtDebut   = new DateTime($dateDebut);
    $dtFin     = new DateTime($dateFin);
} elseif ($dtDebut > $dtFin) {
    $erreurFiltre = 'La date de début ne peut pas être postérieure à la date de fin.';
    $dateDebut = $defautDebut;
    $dateFin   = $defautFin;
    $dtDebut   = new DateTime($dateDebut);
    $dtFin     = new DateTime($dateFin);
}

// 1. Totaux par mode de paiement sur la période
$stmtModes = $pdo->prepare(
    'SELECT
        mode_paiement,
        COUNT(*) AS nb_paiements,
        COALESCE(SUM(montant_paye), 0) AS total_mode
     FROM paiements
     WHERE DATE(date_paiement) BETWEEN :debut AND :fin
     GROUP BY mode_paiement'
);
$stmtModes->execute([':debut' => $dateDebut, ':fin' => $dateFin]);

$totalEspeces     = 0.0;
$nbEspeces        = 0;
$totalOrangeMoney = 0.0;
$nbOrangeMoney    = 0;

foreach ($stmtModes->fetchAll() as $row) {
    if ($row['mode_paiement'] === 'Espèces') {
        $totalEspeces = (float) $row['total_mode'];
        $nbEspeces    = (int) $row['nb_paiements'];
    } elseif ($row['mode_paiement'] === 'Orange Money') {
        $totalOrangeMoney = (float) $row['total_mode'];
        $nbOrangeMoney    = (int) $row['nb_paiements'];
    }
}

$caTotal        = $totalEspeces + $totalOrangeMoney;
$nbTotal        = $nbEspeces + $nbOrangeMoney;
$pctEspeces     = $caTotal > 0 ? (int) round(($totalEspeces / $caTotal) * 100) : 0;
$pctOrangeMoney = $caTotal > 0 ? (int) round(($totalOrangeMoney / $caTotal) * 100) : 0;

// 2. Série temporelle pour le graphique (par jour si <= 45 jours, sinon par mois)
$nbJours = (int) $dtDebut->diff($dtFin)->days;
$parJour = ($nbJours <= 45);

if ($parJour) {
    $stmtSerie = $pdo->prepare(
        "SELECT DATE(date_paiement) AS periode, COALESCE(SUM(montant_paye), 0) AS total
         FROM paiements
         WHERE DATE(date_paiement) BETWEEN :debut AND :fin
         GROUP BY periode
         ORDER BY periode ASC"
    );
} else {
    $stmtSerie = $pdo->prepare(
        "SELECT DATE_FORMAT(date_paiement, '%Y-%m') AS periode, COALESCE(SUM(montant_paye), 0) AS total
         FROM paiements
         WHERE DATE(date_paiement) BETWEEN :debut AND :fin
         GROUP BY periode
         ORDER BY periode ASC"
    );
}
$stmtSerie->execute([':debut' => $dateDebut, ':fin' => $dateFin]);
$serieRows = $stmtSerie->fetchAll();

$labelsEvolution  = [];
$valeursEvolution = [];
foreach ($serieRows as $sr) {
    if ($parJour) {
        $labelsEvolution[] = (new DateTime($sr['periode']))->format('d/m');
    } else {
        $labelsEvolution[] = (new DateTime($sr['periode'] . '-01'))->format('m/Y');
    }
    $valeursEvolution[] = (float) $sr['total'];
}

// 3. Liste détaillée des paiements sur la période
$stmtDetails = $pdo->prepare(
    'SELECT
        pa.id_paiement,
        pa.date_paiement,
        pa.montant_paye,
        pa.mode_paiement,
        c.id_consultation,
        CONCAT(p.nom, " ", p.prenom) AS nom_patient,
        CONCAT(m.nom, " ", m.prenom) AS nom_medecin
     FROM paiements pa
     INNER JOIN consultations c ON pa.id_consultation = c.id_consultation
     INNER JOIN patients p ON c.id_patient = p.id_patient
     INNER JOIN medecins m ON c.id_medecin = m.id_medecin
     WHERE DATE(pa.date_paiement) BETWEEN :debut AND :fin
     ORDER BY pa.date_paiement DESC'
);
$stmtDetails->execute([':debut' => $dateDebut, ':fin' => $dateFin]);
$details = $stmtDetails->fetchAll();

// Raccourcis de période
$hierDebutMoisDernier = date('Y-m-01', strtotime('first day of last month'));
$hierFinMoisDernier   = date('Y-m-t', strtotime('last day of last month'));

$titrePage  = 'Chiffre d\'affaires';
$pageActive = 'ca';
require __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb-clinique">
    <a href="<?= e(base_url('index.php')) ?>">Clinique Espoir</a>
    <span class="mx-1">&gt;</span>
    <span class="text-dark fw-medium">Chiffre d'affaires</span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Chiffre d'affaires</h1>
        <div class="page-subtitle">
            Période active : <strong><?= e(formater_date($dateDebut)) ?></strong> au <strong><?= e(formater_date($dateFin)) ?></strong>
        </div>
    </div>
    <a href="<?= e(base_url('exports/export_csv.php?type=ca&date_debut=' . urlencode($dateDebut) . '&date_fin=' . urlencode($dateFin))) ?>"
       class="btn btn-clinique-outline">
        <i class="bi bi-filetype-csv"></i> Exporter en CSV
    </a>
</div>

<?php if ($erreurFiltre !== ''): ?>
    <div class="alert alert-warning border-0 shadow-sm mb-4">
        <i class="bi bi-exclamation-triangle me-1"></i> <?= e($erreurFiltre) ?>
    </div>
<?php endif; ?>

<!-- Filtre par période amélioré -->
<div class="card-clinique mb-4">
    <form method="GET" action="" class="row g-3 align-items-end" data-date-range-form="true">
        <div class="col-sm-6 col-md-3">
            <label for="date_debut" class="form-label">Date de début</label>
            <input type="date" class="form-control" id="date_debut" name="date_debut" value="<?= e($dateDebut) ?>" required>
        </div>

        <div class="col-sm-6 col-md-3">
            <label for="date_fin" class="form-label">Date de fin</label>
            <input type="date" class="form-control" id="date_fin" name="date_fin" value="<?= e($dateFin) ?>" required>
        </div>

        <div class="col-md-6 d-flex flex-wrap gap-2 justify-content-md-end">
            <a href="<?= e(base_url('paiements/ca.php?date_debut=' . date('Y-m-d') . '&date_fin=' . date('Y-m-d'))) ?>"
               class="btn btn-clinique-outline btn-sm">Aujourd'hui</a>
            <a href="<?= e(base_url('paiements/ca.php?date_debut=' . date('Y-m-d', strtotime('-6 days')) . '&date_fin=' . date('Y-m-d'))) ?>"
               class="btn btn-clinique-outline btn-sm">7 jours</a>
            <a href="<?= e(base_url('paiements/ca.php?date_debut=' . date('Y-m-01') . '&date_fin=' . date('Y-m-d'))) ?>"
               class="btn btn-clinique-outline btn-sm">Ce mois</a>
            <a href="<?= e(base_url('paiements/ca.php?date_debut=' . $hierDebutMoisDernier . '&date_fin=' . $hierFinMoisDernier)) ?>"
               class="btn btn-clinique-outline btn-sm">Mois dernier</a>
            <a href="<?= e(base_url('paiements/ca.php?date_debut=' . date('Y-01-01') . '&date_fin=' . date('Y-m-d'))) ?>"
               class="btn btn-clinique-outline btn-sm">Cette année</a>
        </div>

        <div class="col-12 d-flex justify-content-end gap-2 pt-2 border-top" style="border-color: var(--border-subtle) !important;">
            <a href="<?= e(base_url('paiements/ca.php')) ?>" class="btn btn-clinique-outline btn-sm">
                <i class="bi bi-arrow-counterclockwise"></i> Réinitialiser
            </a>
            <button type="submit" class="btn btn-clinique btn-sm">
                <i class="bi bi-funnel"></i> Appliquer
            </button>
        </div>
    </form>
</div>

<!-- 3 Cartes KPI -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start">
                <span class="kpi-label">Chiffre d'affaires total</span>
                <span class="kpi-icon"><i class="bi bi-graph-up-arrow"></i></span>
            </div>
            <div class="kpi-value"><?= e(formater_fcfa($caTotal)) ?></div>
            <div class="text-muted small"><?= $nbTotal ?> paiement<?= $nbTotal > 1 ? 's' : '' ?> sur la période</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start">
                <span class="kpi-label">Paiements en Espèces</span>
                <span class="kpi-icon"><i class="bi bi-cash"></i></span>
            </div>
            <div class="kpi-value"><?= e(formater_fcfa($totalEspeces)) ?></div>
            <div class="text-muted small"><?= $pctEspeces ?>% — <?= $nbEspeces ?> paiement<?= $nbEspeces > 1 ? 's' : '' ?></div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start">
                <span class="kpi-label">Paiements par Orange Money</span>
                <span class="kpi-icon"><i class="bi bi-phone"></i></span>
            </div>
            <div class="kpi-value"><?= e(formater_fcfa($totalOrangeMoney)) ?></div>
            <div class="text-muted small"><?= $pctOrangeMoney ?>% — <?= $nbOrangeMoney ?> paiement<?= $nbOrangeMoney > 1 ? 's' : '' ?></div>
        </div>
    </div>
</div>

<!-- Graphiques Chart.js -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card-clinique h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0 fw-semibold" style="font-family: 'Work Sans', sans-serif;">
                    Évolution du CA <?= $parJour ? '(par jour)' : '(par mois)' ?>
                </h2>
                <span class="text-muted small">En FCFA</span>
            </div>
            <?php if (!empty($valeursEvolution)): ?>
                <div style="position: relative; height: 260px;">
                    <canvas id="chartCaEvolution"></canvas>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-bar-chart fs-2 d-block mb-2"></i>
                    Aucune donnée d'encaissement sur cette période.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-clinique h-100">
            <h2 class="h5 mb-3 fw-semibold" style="font-family: 'Work Sans', sans-serif;">Répartition par mode</h2>
            <?php if ($caTotal > 0): ?>
                <div style="position: relative; height: 240px;">
                    <canvas id="chartCaModes"></canvas>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-pie-chart fs-2 d-block mb-2"></i>
                    Aucun paiement sur cette période.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Tableau récapitulatif des encaissements -->
<div class="card-clinique p-0 overflow-hidden">
    <div class="d-flex justify-content-between align-items-center p-4 pb-3">
        <h2 class="h5 mb-0 fw-semibold" style="font-family: 'Work Sans', sans-serif;">
            Détail des encaissements (<?= e(formater_date($dateDebut)) ?> au <?= e(formater_date($dateFin)) ?>)
        </h2>
    </div>
    <div class="table-responsive">
        <table class="table table-clinique align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date &amp; Heure</th>
                    <th>Patient</th>
                    <th>Médecin</th>
                    <th class="text-center">Mode</th>
                    <th class="text-end">Montant encaissé</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($details)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Aucun encaissement enregistré sur cette période.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($details as $d): ?>
                        <tr>
                            <td class="text-muted small fw-semibold">#<?= (int) $d['id_paiement'] ?></td>
                            <td class="text-muted small text-nowrap"><?= e(formater_date($d['date_paiement'], true)) ?></td>
                            <td class="fw-semibold"><?= e($d['nom_patient']) ?></td>
                            <td class="text-muted"><?= e($d['nom_medecin']) ?></td>
                            <td class="text-center">
                                <span class="badge-mode">
                                    <i class="bi <?= $d['mode_paiement'] === 'Orange Money' ? 'bi-phone' : 'bi-cash' ?> me-1"></i>
                                    <?= e($d['mode_paiement']) ?>
                                </span>
                            </td>
                            <td class="text-end fw-semibold text-nowrap"><?= e(formater_fcfa($d['montant_paye'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    const textColor = isDark ? '#F3EEE3' : '#111111';
    const gridColor = 'rgba(120, 113, 108, 0.16)';

    const ctxEvo = document.getElementById('chartCaEvolution');
    if (ctxEvo) {
        new Chart(ctxEvo, {
            type: 'bar',
            data: {
                labels: <?= json_encode($labelsEvolution, JSON_UNESCAPED_UNICODE) ?>,
                datasets: [{
                    label: 'Encaissements (FCFA)',
                    data: <?= json_encode($valeursEvolution) ?>,
                    backgroundColor: '#D9541E',
                    borderRadius: 8,
                    maxBarThickness: 42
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

    const ctxModes = document.getElementById('chartCaModes');
    if (ctxModes) {
        new Chart(ctxModes, {
            type: 'doughnut',
            data: {
                labels: ['Espèces', 'Orange Money'],
                datasets: [{
                    data: [<?= json_encode($totalEspeces) ?>, <?= json_encode($totalOrangeMoney) ?>],
                    backgroundColor: [isDark ? '#E5DFD3' : '#111111', '#D9541E'],
                    borderWidth: 2,
                    borderColor: isDark ? '#1B1B1B' : '#FFFFFF'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: textColor, padding: 16 }
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ctx.label + ' : ' + new Intl.NumberFormat('fr-FR').format(ctx.parsed) + ' FCFA'
                        }
                    }
                }
            }
        });
    }
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
