<?php
/**
 * Ajout d'un nouveau médecin.
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$erreurs = [];
$donnees = [
    'nom'        => '',
    'prenom'     => '',
    'specialite' => '',
    'telephone'  => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();

    $donnees['nom']        = trim((string) ($_POST['nom'] ?? ''));
    $donnees['prenom']     = trim((string) ($_POST['prenom'] ?? ''));
    $donnees['specialite'] = trim((string) ($_POST['specialite'] ?? ''));
    $donnees['telephone']  = trim((string) ($_POST['telephone'] ?? ''));

    if ($donnees['nom'] === '') {
        $erreurs[] = 'Le nom est obligatoire.';
    }
    if ($donnees['prenom'] === '') {
        $erreurs[] = 'Le prénom est obligatoire.';
    }
    if ($donnees['specialite'] === '') {
        $erreurs[] = 'La spécialité est obligatoire.';
    }
    if ($donnees['telephone'] === '') {
        $erreurs[] = 'Le numéro de téléphone est obligatoire.';
    }

    if (empty($erreurs)) {
        $pdo = getPDO();
        $stmt = $pdo->prepare(
            'INSERT INTO medecins (nom, prenom, specialite, telephone)
             VALUES (:nom, :prenom, :specialite, :telephone)'
        );
        $stmt->execute([
            ':nom'        => $donnees['nom'],
            ':prenom'     => $donnees['prenom'],
            ':specialite' => $donnees['specialite'],
            ':telephone'  => $donnees['telephone'],
        ]);

        $newId = (int) $pdo->lastInsertId();
        enregistrer_journal('CREATION', 'medecin', $newId, 'Création du médecin ' . $donnees['nom'] . ' ' . $donnees['prenom']);
        set_flash('success', 'Le médecin ' . $donnees['nom'] . ' ' . $donnees['prenom'] . ' a été enregistré.');
        rediriger('medecins/index.php');
    }
}

$titrePage  = 'Nouveau médecin';
$pageActive = 'medecins';
require __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb-clinique">
    <a href="<?= e(base_url('medecins/index.php')) ?>">Médecins</a>
    <span class="mx-1">&gt;</span>
    <span class="text-dark fw-medium">Nouveau médecin</span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Nouveau médecin</h1>
        <div class="page-subtitle">Ajouter un praticien au répertoire de la clinique</div>
    </div>
    <a href="<?= e(base_url('medecins/index.php')) ?>" class="btn btn-clinique-outline">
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
                <div class="invalid-feedback">Veuillez saisir le nom du médecin.</div>
            </div>

            <div class="col-md-6">
                <label for="prenom" class="form-label">Prénom <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="prenom" name="prenom" value="<?= e($donnees['prenom']) ?>"
                       placeholder="Dr. Prénom" required>
                <div class="invalid-feedback">Veuillez saisir le prénom du médecin.</div>
            </div>

            <div class="col-md-6">
                <label for="specialite" class="form-label">Spécialité <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="specialite" name="specialite"
                       list="listeSpecialites" value="<?= e($donnees['specialite']) ?>"
                       placeholder="Ex. Médecine générale" required>
                <datalist id="listeSpecialites">
                    <option value="Médecine générale">
                    <option value="Pédiatrie">
                    <option value="Cardiologie">
                    <option value="Gynécologie-Obstétrique">
                    <option value="Dermatologie">
                    <option value="Ophtalmologie">
                </datalist>
                <div class="invalid-feedback">Veuillez renseigner la spécialité.</div>
            </div>

            <div class="col-md-6">
                <label for="telephone" class="form-label">Téléphone <span class="text-danger">*</span></label>
                <input type="tel" class="form-control" id="telephone" name="telephone"
                       value="<?= e($donnees['telephone']) ?>" placeholder="+226 70 00 00 00" required>
                <div class="invalid-feedback">Veuillez saisir un numéro de téléphone.</div>
            </div>
        </div>

        <hr class="my-4" style="border-color: var(--border-subtle);">

        <div class="d-flex justify-content-end gap-2">
            <a href="<?= e(base_url('medecins/index.php')) ?>" class="btn btn-clinique-outline">Annuler</a>
            <button type="submit" class="btn btn-clinique">
                <i class="bi bi-check-lg"></i> Enregistrer le médecin
            </button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
