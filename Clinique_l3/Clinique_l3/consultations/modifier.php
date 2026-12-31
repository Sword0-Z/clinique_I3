<?php
/**
 * Modification d'une consultation existante.
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Identifiant de consultation invalide.');
    rediriger('consultations/index.php');
}

$pdo = getPDO();
$stmt = $pdo->prepare('SELECT * FROM consultations WHERE id_consultation = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$consultation = $stmt->fetch();

if (!$consultation) {
    set_flash('danger', 'Consultation introuvable.');
    rediriger('consultations/index.php');
}

// Total déjà payé pour empêcher de baisser le montant en dessous des paiements reçus
$stmtPaye = $pdo->prepare('SELECT COALESCE(SUM(montant_paye), 0) FROM paiements WHERE id_consultation = :id');
$stmtPaye->execute([':id' => $id]);
$totalDejaPaye = (float) $stmtPaye->fetchColumn();

$listePatients = $pdo->query('SELECT id_patient, nom, prenom FROM patients ORDER BY nom, prenom')->fetchAll();
$listeMedecins = $pdo->query('SELECT id_medecin, nom, prenom, specialite FROM medecins ORDER BY nom, prenom')->fetchAll();

$erreurs = [];
$donnees = [
    'id_patient'        => (int) $consultation['id_patient'],
    'id_medecin'        => (int) $consultation['id_medecin'],
    'date_consultation' => (new DateTime($consultation['date_consultation']))->format('Y-m-d\TH:i'),
    'montant'           => $consultation['montant'],
    'diagnostic'        => $consultation['diagnostic'],
    'traitement'        => $consultation['traitement'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();

    $donnees['id_patient']        = (int) ($_POST['id_patient'] ?? 0);
    $donnees['id_medecin']        = (int) ($_POST['id_medecin'] ?? 0);
    $donnees['date_consultation'] = trim((string) ($_POST['date_consultation'] ?? ''));
    $donnees['montant']           = trim((string) ($_POST['montant'] ?? ''));
    $donnees['diagnostic']        = trim((string) ($_POST['diagnostic'] ?? ''));
    $donnees['traitement']        = trim((string) ($_POST['traitement'] ?? ''));

    if ($donnees['id_patient'] <= 0) {
        $erreurs[] = 'Veuillez sélectionner un patient.';
    }
    if ($donnees['id_medecin'] <= 0) {
        $erreurs[] = 'Veuillez sélectionner un médecin.';
    }

    $dt = DateTime::createFromFormat('Y-m-d\TH:i', $donnees['date_consultation']);
    if (!$dt) {
        $erreurs[] = 'La date et l\'heure de consultation sont invalides.';
    }

    if ($donnees['montant'] === '' || !is_numeric($donnees['montant']) || (float) $donnees['montant'] < 0) {
        $erreurs[] = 'Le montant doit être supérieur ou égal à 0.';
    } elseif ((float) $donnees['montant'] + 0.001 < $totalDejaPaye) {
        $erreurs[] = 'Le montant ne peut pas être inférieur aux paiements déjà encaissés (' . formater_fcfa($totalDejaPaye) . ').';
    }

    if (empty($erreurs)) {
        $upd = $pdo->prepare(
            'UPDATE consultations
             SET id_patient = :id_patient, id_medecin = :id_medecin, date_consultation = :date_consultation,
                 diagnostic = :diagnostic, traitement = :traitement, montant = :montant
             WHERE id_consultation = :id'
        );
        $upd->execute([
            ':id_patient'        => $donnees['id_patient'],
            ':id_medecin'        => $donnees['id_medecin'],
            ':date_consultation' => $dt->format('Y-m-d H:i:s'),
            ':diagnostic'        => $donnees['diagnostic'] !== '' ? $donnees['diagnostic'] : null,
            ':traitement'        => $donnees['traitement'] !== '' ? $donnees['traitement'] : null,
            ':montant'           => (float) $donnees['montant'],
            ':id'                => $id,
        ]);

        enregistrer_journal('MODIFICATION', 'consultation', $id, 'Modification de la consultation #' . $id . ' (' . formater_fcfa($donnees['montant']) . ')');
        set_flash('success', 'La consultation #' . $id . ' a été mise à jour.');
        rediriger('consultations/index.php');
    }
}

$titrePage  = 'Modifier une consultation';
$pageActive = 'consultations';
require __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb-clinique">
    <a href="<?= e(base_url('consultations/index.php')) ?>">Consultations</a>
    <span class="mx-1">&gt;</span>
    <span class="text-dark fw-medium">Modifier #<?= $id ?></span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Modifier une consultation</h1>
        <div class="page-subtitle">Consultation #<?= $id ?> — Déjà encaissé : <?= e(formater_fcfa($totalDejaPaye)) ?></div>
    </div>
    <a href="<?= e(base_url('consultations/index.php')) ?>" class="btn btn-clinique-outline">
        <i class="bi bi-arrow-left"></i> Retour à la liste
    </a>
</div>

<?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger border-0 shadow-sm mb-4">
        <ul class="mb-0 ps-3">
            <?php foreach ($erreurs as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card-clinique">
    <form method="POST" action="" class="needs-validation" novalidate>
        <?= champ_csrf() ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label for="id_patient" class="form-label">Patient <span class="text-danger">*</span></label>
                <select class="form-select" id="id_patient" name="id_patient" required>
                    <?php foreach ($listePatients as $p): ?>
                        <option value="<?= (int) $p['id_patient'] ?>" <?= $donnees['id_patient'] === (int) $p['id_patient'] ? 'selected' : '' ?>>
                            <?= e($p['nom'] . ' ' . $p['prenom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label for="id_medecin" class="form-label">Médecin <span class="text-danger">*</span></label>
                <select class="form-select" id="id_medecin" name="id_medecin" required>
                    <?php foreach ($listeMedecins as $m): ?>
                        <option value="<?= (int) $m['id_medecin'] ?>" <?= $donnees['id_medecin'] === (int) $m['id_medecin'] ? 'selected' : '' ?>>
                            <?= e($m['nom'] . ' ' . $m['prenom']) ?> — <?= e($m['specialite']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label for="date_consultation" class="form-label">Date et heure de consultation <span class="text-danger">*</span></label>
                <input type="datetime-local" class="form-control" id="date_consultation" name="date_consultation"
                       value="<?= e($donnees['date_consultation']) ?>" required>
            </div>

            <div class="col-md-6">
                <label for="montant" class="form-label">Montant (FCFA) <span class="text-danger">*</span></label>
                <input type="number" step="0.01" min="<?= e((string) $totalDejaPaye) ?>" class="form-control"
                       id="montant" name="montant" value="<?= e((string) $donnees['montant']) ?>" required>
                <div class="form-text">Minimum autorisé : <?= e(formater_fcfa($totalDejaPaye)) ?> (déjà encaissé).</div>
            </div>

            <div class="col-12">
                <label for="diagnostic" class="form-label">Diagnostic <span class="text-muted fw-normal small">(facultatif)</span></label>
                <textarea class="form-control" id="diagnostic" name="diagnostic" rows="3" placeholder="À renseigner..."><?= e((string) $donnees['diagnostic']) ?></textarea>
            </div>

            <div class="col-12">
                <label for="traitement" class="form-label">Traitement prescrit <span class="text-muted fw-normal small">(facultatif)</span></label>
                <textarea class="form-control" id="traitement" name="traitement" rows="3" placeholder="À renseigner..."><?= e((string) $donnees['traitement']) ?></textarea>
            </div>
        </div>

        <hr class="my-4" style="border-color: var(--border-subtle);">

        <div class="d-flex justify-content-end gap-2">
            <a href="<?= e(base_url('consultations/index.php')) ?>" class="btn btn-clinique-outline">Annuler</a>
            <button type="submit" class="btn btn-clinique">
                <i class="bi bi-check-lg"></i> Enregistrer les modifications
            </button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
