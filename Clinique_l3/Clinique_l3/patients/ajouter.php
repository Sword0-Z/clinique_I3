<?php
/**
 * Ajout d'un nouveau patient avec validation serveur et client.
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$erreurs = [];
$donnees = [
    'nom'            => '',
    'prenom'         => '',
    'date_naissance' => '',
    'sexe'           => 'M',
    'telephone'      => '',
    'adresse'        => '',
];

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
        $pdo = getPDO();
        $stmt = $pdo->prepare(
            'INSERT INTO patients (nom, prenom, date_naissance, sexe, telephone, adresse)
             VALUES (:nom, :prenom, :date_naissance, :sexe, :telephone, :adresse)'
        );
        $stmt->execute([
            ':nom'            => $donnees['nom'],
            ':prenom'         => $donnees['prenom'],
            ':date_naissance' => $donnees['date_naissance'],
            ':sexe'           => $donnees['sexe'],
            ':telephone'      => $donnees['telephone'],
            ':adresse'        => $donnees['adresse'],
        ]);

        $newId = (int) $pdo->lastInsertId();
        enregistrer_journal('CREATION', 'patient', $newId, 'Création du patient ' . $donnees['nom'] . ' ' . $donnees['prenom']);
        set_flash('success', 'Le patient ' . $donnees['nom'] . ' ' . $donnees['prenom'] . ' a été enregistré avec succès.');
        rediriger('patients/index.php');
    }
}

$titrePage  = 'Nouveau patient';
$pageActive = 'patients';
require __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb-clinique">
    <a href="<?= e(base_url('patients/index.php')) ?>">Patients</a>
    <span class="mx-1">&gt;</span>
    <span class="text-dark fw-medium">Nouveau patient</span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Nouveau patient</h1>
        <div class="page-subtitle">Enregistrer un nouveau dossier patient</div>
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
                       value="<?= e($donnees['telephone']) ?>" placeholder="+226 70 00 00 00" required>
                <div class="invalid-feedback">Veuillez saisir un numéro de téléphone.</div>
            </div>

            <div class="col-md-6">
                <label for="adresse" class="form-label">Adresse complète <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="adresse" name="adresse"
                       value="<?= e($donnees['adresse']) ?>" placeholder="Secteur, quartier, Ouagadougou" required>
                <div class="invalid-feedback">Veuillez saisir l'adresse du patient.</div>
            </div>
        </div>

        <hr class="my-4" style="border-color: var(--border-subtle);">

        <div class="d-flex justify-content-end gap-2">
            <a href="<?= e(base_url('patients/index.php')) ?>" class="btn btn-clinique-outline">Annuler</a>
            <button type="submit" class="btn btn-clinique">
                <i class="bi bi-check-lg"></i> Enregistrer le patient
            </button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
