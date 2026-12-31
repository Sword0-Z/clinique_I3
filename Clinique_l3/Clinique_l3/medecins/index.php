<?php
/**
 * Liste des médecins avec recherche par nom ou spécialité et nombre de consultations.
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$pdo = getPDO();
$recherche = trim((string) ($_GET['q'] ?? ''));

$where = '';
$params = [];
if ($recherche !== '') {
    $where = 'WHERE m.nom LIKE :q1 OR m.prenom LIKE :q2 OR m.specialite LIKE :q3';
    $like = '%' . $recherche . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}

$sql = "SELECT
            m.id_medecin,
            m.nom,
            m.prenom,
            m.specialite,
            m.telephone,
            COUNT(c.id_consultation) AS nb_consultations
        FROM medecins m
        LEFT JOIN consultations c ON m.id_medecin = c.id_medecin
        $where
        GROUP BY m.id_medecin, m.nom, m.prenom, m.specialite, m.telephone
        ORDER BY m.nom ASC, m.prenom ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$medecins = $stmt->fetchAll();

$titrePage  = 'Médecins';
$pageActive = 'medecins';
require __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb-clinique">
    <a href="<?= e(base_url('index.php')) ?>">Clinique Espoir</a>
    <span class="mx-1">&gt;</span>
    <span class="text-dark fw-medium">Médecins</span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Corps médical</h1>
        <div class="page-subtitle"><?= count($medecins) ?> médecin<?= count($medecins) > 1 ? 's' : '' ?> enregistré<?= count($medecins) > 1 ? 's' : '' ?></div>
    </div>
    <a href="<?= e(base_url('medecins/ajouter.php')) ?>" class="btn btn-clinique">
        <i class="bi bi-plus-lg"></i> Nouveau médecin
    </a>
</div>

<div class="card-clinique mb-4 py-3">
    <form method="GET" action="" class="row g-3 align-items-center">
        <div class="col-md-9">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0" style="border-color: var(--border-subtle);">
                    <i class="bi bi-search text-muted"></i>
                </span>
                <input type="text"
                       class="form-control border-start-0"
                       name="q"
                       value="<?= e($recherche) ?>"
                       placeholder="Rechercher un médecin par nom ou spécialité...">
            </div>
        </div>
        <div class="col-md-3 d-flex justify-content-md-end gap-2">
            <?php if ($recherche !== ''): ?>
                <a href="<?= e(base_url('medecins/index.php')) ?>" class="btn btn-clinique-outline">Réinitialiser</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-clinique-outline">
                <i class="bi bi-funnel"></i> Filtrer
            </button>
        </div>
    </form>
</div>

<div class="card-clinique p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-clinique align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Médecin</th>
                    <th>Spécialité</th>
                    <th>Téléphone</th>
                    <th class="text-center">Consultations</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($medecins)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Aucun médecin trouvé.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($medecins as $m): ?>
                        <tr>
                            <td class="text-muted small fw-semibold text-nowrap">MED-<?= str_pad((string) $m['id_medecin'], 3, '0', STR_PAD_LEFT) ?></td>
                            <td class="fw-semibold"><?= e($m['nom'] . ' ' . $m['prenom']) ?></td>
                            <td><span class="badge-mode"><?= e($m['specialite']) ?></span></td>
                            <td class="text-nowrap"><?= e($m['telephone']) ?></td>
                            <td class="text-center fw-semibold"><?= (int) $m['nb_consultations'] ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(base_url('medecins/historique.php?id=' . (int) $m['id_medecin'])) ?>"
                                   class="btn-icon-action me-1" title="Historique des consultations">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="<?= e(base_url('medecins/modifier.php?id=' . (int) $m['id_medecin'])) ?>"
                                   class="btn-icon-action me-1" title="Modifier">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button"
                                        class="btn-icon-action btn-danger-soft"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalConfirmationSuppression"
                                        data-delete-action="<?= e(base_url('medecins/supprimer.php')) ?>"
                                        data-delete-name="<?= e($m['nom'] . ' ' . $m['prenom']) ?>"
                                        data-delete-field="id_medecin"
                                        data-delete-id="<?= (int) $m['id_medecin'] ?>"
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
