<?php
/**
 * Enregistrement d'une nouvelle consultation.
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$pdo = getPDO();
$listePatients = $pdo->query('SELECT id_patient, nom, prenom FROM patients ORDER BY nom, prenom')->fetchAll();
$listeMedecins = $pdo->query('SELECT id_medecin, nom, prenom, specialite FROM medecins ORDER BY nom, prenom')->fetchAll();

$erreurs = [];
$donnees = [
    'id_patient'        => (int) ($_GET['id_patient'] ?? 0),
    'id_medecin'        => 0,
    'date_consultation' => date('Y-m-d\TH:i'),
    'montant'           => '',
    'diagnostic'        => '',
    'traitement'        => '',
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
        $erreurs[] = 'Le montant de la consultation doit être un nombre supérieur ou égal à 0.';
    }

    if (empty($erreurs)) {
        $stmt = $pdo->prepare(
            'INSERT INTO consultations (id_patient, id_medecin, date_consultation, diagnostic, traitement, montant)
             VALUES (:id_patient, :id_medecin, :date_consultation, :diagnostic, :traitement, :montant)'
        );
        $stmt->execute([
            ':id_patient'        => $donnees['id_patient'],
            ':id_medecin'        => $donnees['id_medecin'],
            ':date_consultation' => $dt->format('Y-m-d H:i:s'),
            ':diagnostic'        => $donnees['diagnostic'] !== '' ? $donnees['diagnostic'] : null,
            ':traitement'        => $donnees['traitement'] !== '' ? $donnees['traitement'] : null,
            ':montant'           => (float) $donnees['montant'],
        ]);

        $newId = (int) $pdo->lastInsertId();
        enregistrer_journal('CREATION', 'consultation', $newId, 'Consultation #' . $newId . ' enregistrée (' . formater_fcfa($donnees['montant']) . ')');
        set_flash('success', 'La consultation a été enregistrée avec succès.');
        rediriger('consultations/index.php');
    }
}

$titrePage  = 'Nouvelle consultation';
$pageActive = 'consultations';
require __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb-clinique">
    <a href="<?= e(base_url('consultations/index.php')) ?>">Consultations</a>
    <span class="mx-1">&gt;</span>
    <span class="text-dark fw-medium">Nouvelle consultation</span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Nouvelle consultation</h1>
        <div class="page-subtitle">Enregistrer un acte médical et sa facturation</div>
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
                    <option value="">— Sélectionner un patient —</option>
                    <?php foreach ($listePatients as $p): ?>
                        <option value="<?= (int) $p['id_patient'] ?>" <?= $donnees['id_patient'] === (int) $p['id_patient'] ? 'selected' : '' ?>>
                            <?= e($p['nom'] . ' ' . $p['prenom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="invalid-feedback">Veuillez sélectionner un patient.</div>
            </div>

            <div class="col-md-6">
                <label for="id_medecin" class="form-label">Médecin <span class="text-danger">*</span></label>
                <select class="form-select" id="id_medecin" name="id_medecin" required>
                    <option value="">— Sélectionner un médecin —</option>
                    <?php foreach ($listeMedecins as $m): ?>
                        <option value="<?= (int) $m['id_medecin'] ?>" <?= $donnees['id_medecin'] === (int) $m['id_medecin'] ? 'selected' : '' ?>>
                            <?= e($m['nom'] . ' ' . $m['prenom']) ?> — <?= e($m['specialite']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="invalid-feedback">Veuillez sélectionner un médecin.</div>
            </div>

            <div class="col-md-6">
                <label for="date_consultation" class="form-label">Date et heure de consultation <span class="text-danger">*</span></label>
                <input type="datetime-local" class="form-control" id="date_consultation" name="date_consultation"
                       value="<?= e($donnees['date_consultation']) ?>" required>
                <div class="invalid-feedback">Veuillez renseigner la date et l'heure.</div>
            </div>

            <div class="col-md-6">
                <label for="montant" class="form-label">Montant (FCFA) <span class="text-danger">*</span></label>
                <input type="number" step="0.01" min="0" class="form-control" id="montant" name="montant"
                       value="<?= e((string) $donnees['montant']) ?>" placeholder="15000" required>
                <div class="invalid-feedback">Le montant doit être supérieur ou égal à 0.</div>
            </div>

            <div class="col-12">
                <label for="diagnostic" class="form-label">Diagnostic <span class="text-muted fw-normal small">(facultatif)</span></label>
                <textarea class="form-control" id="diagnostic" name="diagnostic" rows="3" placeholder="À renseigner lors de ou après la consultation..."><?= e($donnees['diagnostic']) ?></textarea>
            </div>

            <div class="col-12">
                <label for="traitement" class="form-label">Traitement prescrit <span class="text-muted fw-normal small">(facultatif)</span></label>
                <textarea class="form-control" id="traitement" name="traitement" rows="3" placeholder="À renseigner lors de ou après la consultation..."><?= e($donnees['traitement']) ?></textarea>
            </div>
        </div>

        <hr class="my-4" style="border-color: var(--border-subtle);">

        <div class="d-flex justify-content-end gap-2">
            <a href="<?= e(base_url('consultations/index.php')) ?>" class="btn btn-clinique-outline">Annuler</a>
            <button type="submit" class="btn btn-clinique">
                <i class="bi bi-check-lg"></i> Enregistrer la consultation
            </button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
