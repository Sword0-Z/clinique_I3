<?php
/**
 * Modification d'un patient existant.
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Identifiant de patient invalide.');
    rediriger('patients/index.php');
}

$pdo = getPDO();
$stmt = $pdo->prepare('SELECT * FROM patients WHERE id_patient = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$patient = $stmt->fetch();

if (!$patient) {
    set_flash('danger', 'Patient introuvable.');
    rediriger('patients/index.php');
}

$erreurs = [];
$donnees = $patient;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();

    $donnees['nom']            = trim((string) ($_POST['nom'] ?? ''));
    $donnees['prenom']         = trim((string) ($_POST['prenom'] ?? ''));
    $donnees['date_naissance'] = trim((string) ($_POST['date_naissance'] ?? ''));
    $donnees['sexe']           = trim((string) ($_POST['sexe'] ?? ''));
    $donnees['telephone']      = trim((string) ($_POST['telephone'] ?? ''));
    $donnees['adresse']        = trim((string) ($_POST['adresse'] ?? ''));

    if ($donnees['nom'] === '') {
        $erreurs[] = 'Le nom est obligatoire.';
    }
    if ($donnees['prenom'] === '') {
        $erreurs[] = 'Le prénom est obligatoire.';
    }
    if (!valider_date_passee_ou_aujourdhui($donnees['date_naissance'])) {
        $erreurs[] = 'La date de naissance est invalide ou située dans le futur.';
    }
    if (!in_array($donnees['sexe'], ['M', 'F'], true)) {
        $erreurs[] = 'Le sexe doit être Masculin (M) ou Féminin (F).';
    }
    if ($donnees['telephone'] === '') {
        $erreurs[] = 'Le numéro de téléphone est obligatoire.';
    }
    if ($donnees['adresse'] === '') {
        $erreurs[] = 'L\'adresse est obligatoire.';
    }

    if (empty($erreurs)) {
        $upd = $pdo->prepare(
            'UPDATE patients
             SET nom = :nom, prenom = :prenom, date_naissance = :date_naissance,
                 sexe = :sexe, telephone = :telephone, adresse = :adresse
             WHERE id_patient = :id'
        );
        $upd->execute([
            ':nom'            => $donnees['nom'],
            ':prenom'         => $donnees['prenom'],
            ':date_naissance' => $donnees['date_naissance'],
            ':sexe'           => $donnees['sexe'],
            ':telephone'      => $donnees['telephone'],
            ':adresse'        => $donnees['adresse'],
            ':id'             => $id,
        ]);

        enregistrer_journal('MODIFICATION', 'patient', $id, 'Modification du patient ' . $donnees['nom'] . ' ' . $donnees['prenom']);
        set_flash('success', 'Les informations du patient ont été mises à jour.');
        rediriger('patients/index.php');
    }
}

$titrePage  = 'Modifier un patient';
$pageActive = 'patients';
require __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb-clinique">
    <a href="<?= e(base_url('patients/index.php')) ?>">Patients</a>
    <span class="mx-1">&gt;</span>
    <span class="text-dark fw-medium">Modifier <?= e($patient['nom'] . ' ' . $patient['prenom']) ?></span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Modifier un patient</h1>
        <div class="page-subtitle">Dossier PAT-<?= str_pad((string) $id, 3, '0', STR_PAD_LEFT) ?></div>
    </div>
    <a href="<?= e(base_url('patients/index.php')) ?>" class="btn btn-clinique-outline">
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
                <label for="nom" class="form-label">Nom <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="nom" name="nom" value="<?= e($donnees['nom']) ?>" required>
                <div class="invalid-feedback">Veuillez saisir le nom du patient.</div>
            </div>

            <div class="col-md-6">
                <label for="prenom" class="form-label">Prénom <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="prenom" name="prenom" value="<?= e($donnees['prenom']) ?>" required>
                <div class="invalid-feedback">Veuillez saisir le prénom du patient.</div>
            </div>

            <div class="col-md-6">
                <label for="date_naissance" class="form-label">Date de naissance <span class="text-danger">*</span></label>
                <input type="date" class="form-control" id="date_naissance" name="date_naissance"
                       value="<?= e($donnees['date_naissance']) ?>" data-no-future="true" required>
                <div class="form-text">Ne peut pas être dans le futur.</div>
                <div class="invalid-feedback">Veuillez saisir une date de naissance valide (pas dans le futur).</div>
            </div>

            <div class="col-md-6">
                <label class="form-label d-block">Sexe <span class="text-danger">*</span></label>
                <div class="d-flex gap-4 pt-2">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="sexe" id="sexeM" value="M"
                               <?= $donnees['sexe'] === 'M' ? 'checked' : '' ?> required>
                        <label class="form-check-label" for="sexeM">Masculin (M)</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="sexe" id="sexeF" value="F"
                               <?= $donnees['sexe'] === 'F' ? 'checked' : '' ?> required>
                        <label class="form-check-label" for="sexeF">Féminin (F)</label>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <label for="telephone" class="form-label">Téléphone <span class="text-danger">*</span></label>
                <input type="tel" class="form-control" id="telephone" name="telephone"
                       value="<?= e($donnees['telephone']) ?>" required>
                <div class="invalid-feedback">Veuillez saisir un numéro de téléphone.</div>
            </div>

            <div class="col-md-6">
                <label for="adresse" class="form-label">Adresse complète <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="adresse" name="adresse"
                       value="<?= e($donnees['adresse']) ?>" required>
                <div class="invalid-feedback">Veuillez saisir l'adresse du patient.</div>
            </div>
        </div>

        <hr class="my-4" style="border-color: var(--border-subtle);">

        <div class="d-flex justify-content-end gap-2">
            <a href="<?= e(base_url('patients/index.php')) ?>" class="btn btn-clinique-outline">Annuler</a>
            <button type="submit" class="btn btn-clinique">
                <i class="bi bi-check-lg"></i> Enregistrer les modifications
            </button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
