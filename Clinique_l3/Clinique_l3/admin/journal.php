<?php
/**
 * Journal d'activité en lecture seule :
 * - Tableau paginé
 * - Filtres par date (début/fin), action et entité
 * - Aucune modification ni suppression possible
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$pdo = getPDO();

$dateDebut = trim((string) ($_GET['date_debut'] ?? ''));
$dateFin   = trim((string) ($_GET['date_fin'] ?? ''));
$action    = trim((string) ($_GET['action'] ?? ''));
$entite    = trim((string) ($_GET['entite'] ?? ''));

$where = [];
$params = [];

if ($dateDebut !== '' && DateTime::createFromFormat('Y-m-d', $dateDebut)) {
    $where[] = 'DATE(j.date_action) >= :date_debut';
    $params[':date_debut'] = $dateDebut;
} else {
    $dateDebut = '';
}

if ($dateFin !== '' && DateTime::createFromFormat('Y-m-d', $dateFin)) {
    $where[] = 'DATE(j.date_action) <= :date_fin';
    $params[':date_fin'] = $dateFin;
} else {
    $dateFin = '';
}

if ($action !== '') {
    $where[] = 'j.action = :action';
    $params[':action'] = $action;
}
if ($entite !== '') {
    $where[] = 'j.entite = :entite';
    $params[':entite'] = $entite;
}

$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$actionsDisponibles = $pdo->query('SELECT DISTINCT action FROM journal_activite ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
$entitesDisponibles = $pdo->query('SELECT DISTINCT entite FROM journal_activite ORDER BY entite')->fetchAll(PDO::FETCH_COLUMN);

$parPage = 15;
$page = max(1, (int) ($_GET['page'] ?? 1));

$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM journal_activite j $sqlWhere");
$stmtCount->execute($params);
$total = (int) $stmtCount->fetchColumn();

$totalPages = max(1, (int) ceil($total / $parPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $parPage;

$sql = "SELECT
            j.id_journal,
            j.action,
            j.entite,
            j.id_entite,
            j.details,
            j.adresse_ip,
            j.date_action,
            u.login AS utilisateur_login
        FROM journal_activite j
        LEFT JOIN utilisateurs u ON j.id_utilisateur = u.id_utilisateur
        $sqlWhere
        ORDER BY j.date_action DESC, j.id_journal DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $cle => $val) {
    $stmt->bindValue($cle, $val);
}
$stmt->bindValue(':limit', $parPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$journaux = $stmt->fetchAll();

/**
 * Retourne la classe badge selon le type d'action.
 */
function badge_action_journal(string $action): string
{
    return match ($action) {
        'CREATION', 'CONNEXION_REUSSIE', 'SAUVEGARDE' => 'badge-statut-paye',
        'MODIFICATION', 'EXPORT_CSV', 'DECONNEXION'   => 'badge-statut-partiel',
        'SUPPRESSION', 'CONNEXION_ECHOUEE'            => 'badge-statut-non-paye',
        default                                       => 'badge-mode',
    };
}

$titrePage  = 'Journal d\'activité';
$pageActive = 'journal';
require __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb-clinique">
    <a href="<?= e(base_url('index.php')) ?>">Clinique Espoir</a>
    <span class="mx-1">&gt;</span>
    <span class="text-dark fw-medium">Journal d'activité</span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Journal d'activité</h1>
        <div class="page-subtitle"><?= e((string) $total) ?> événement<?= $total > 1 ? 's' : '' ?> enregistré<?= $total > 1 ? 's' : '' ?> (lecture seule)</div>
    </div>
</div>

<!-- Filtres -->
<div class="card-clinique mb-4 py-3">
    <form method="GET" action="" class="row g-3 align-items-end" data-date-range-form="true">
        <div class="col-sm-6 col-md-2">
            <label for="date_debut" class="form-label">Date début</label>
            <input type="date" class="form-control" id="date_debut" name="date_debut" value="<?= e($dateDebut) ?>">
        </div>

        <div class="col-sm-6 col-md-2">
            <label for="date_fin" class="form-label">Date fin</label>
            <input type="date" class="form-control" id="date_fin" name="date_fin" value="<?= e($dateFin) ?>">
        </div>

        <div class="col-sm-6 col-md-3">
            <label for="action" class="form-label">Action</label>
            <select class="form-select" id="action" name="action">
                <option value="">Toutes</option>
                <?php foreach ($actionsDisponibles as $act): ?>
                    <option value="<?= e($act) ?>" <?= $action === $act ? 'selected' : '' ?>><?= e($act) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-sm-6 col-md-2">
            <label for="entite" class="form-label">Entité</label>
            <select class="form-select" id="entite" name="entite">
                <option value="">Toutes</option>
                <?php foreach ($entitesDisponibles as $ent): ?>
                    <option value="<?= e($ent) ?>" <?= $entite === $ent ? 'selected' : '' ?>><?= e($ent) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-clinique btn-sm">
                <i class="bi bi-funnel"></i> Appliquer
            </button>
            <a href="<?= e(base_url('admin/journal.php')) ?>" class="btn btn-clinique-outline btn-sm">Réinitialiser</a>
        </div>
    </form>
</div>

<!-- Tableau en lecture seule -->
<div class="card-clinique p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-clinique align-middle">
            <thead>
                <tr>
                    <th>Date &amp; Heure</th>
                    <th>Utilisateur</th>
                    <th>Action</th>
                    <th>Entité</th>
                    <th>Détails</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($journaux)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Aucune entrée dans le journal pour ces critères.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($journaux as $j): ?>
                        <tr>
                            <td class="text-muted small text-nowrap"><?= e(formater_date($j['date_action'], true)) ?></td>
                            <td class="fw-semibold small"><?= e($j['utilisateur_login'] ?? 'Système / Anonyme') ?></td>
                            <td>
                                <span class="badge-statut <?= e(badge_action_journal($j['action'])) ?>">
                                    <?= e($j['action']) ?>
                                </span>
                            </td>
                            <td class="small">
                                <span class="badge-mode"><?= e($j['entite']) ?><?= $j['id_entite'] ? ' #' . (int) $j['id_entite'] : '' ?></span>
                            </td>
                            <td class="small"><?= e($j['details']) ?></td>
                            <td class="text-muted small text-nowrap"><?= e($j['adresse_ip']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total > 0 && $totalPages > 1): ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center px-4 py-3 border-top" style="border-color: var(--border-subtle) !important;">
            <div class="text-muted small">
                Affichage de <?= $offset + 1 ?> à <?= min($offset + $parPage, $total) ?> sur <?= $total ?> entrées
            </div>
            <nav aria-label="Pagination du journal">
                <ul class="pagination pagination-sm pagination-clinique mb-0">
                    <?php
                    $queryBase = array_filter([
                        'date_debut' => $dateDebut,
                        'date_fin'   => $dateFin,
                        'action'     => $action,
                        'entite'     => $entite,
                    ]);
                    ?>
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e(base_url('admin/journal.php?' . http_build_query($queryBase + ['page' => max(1, $page - 1)]))) ?>">Précédent</a>
                    </li>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e(base_url('admin/journal.php?' . http_build_query($queryBase + ['page' => $i]))) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e(base_url('admin/journal.php?' . http_build_query($queryBase + ['page' => min($totalPages, $page + 1)]))) ?>">Suivant</a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
