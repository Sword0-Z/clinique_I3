<?php
/**
 * Modification d'un médecin existant.
 */

require_once __DIR__ . '/../includes/fonctions.php';
exiger_connexion();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Identifiant de médecin invalide.');
    rediriger('medecins/index.php');
}

$pdo = getPDO();
$stmt = $pdo->prepare('SELECT * FROM medecins WHERE id_medecin = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$medecin = $stmt->fetch();

if (!$medecin) {
    set_flash('danger', 'Médecin introuvable.');
    rediriger('medecins/index.php');
}

$erreurs = [];
$donnees = $medecin;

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
        $upd = $pdo->prepare(
            'UPDATE medecins
             SET nom = :nom, prenom = :prenom, specialite = :specialite, telephone = :telephone
             WHERE id_medecin = :id'
        );
        $upd->execute([
            ':nom'        => $donnees['nom'],
            ':prenom'     => $donnees['prenom'],
            ':specialite' => $donnees['specialite'],
            ':telephone'  => $donnees['telephone'],
            ':id'         => $id,
        ]);

        enregistrer_journal('MODIFICATION', 'medecin', $id, 'Modification du médecin ' . $donnees['nom'] . ' ' . $donnees['prenom']);
        set_flash('success', 'Les informations du médecin ont été mises à jour.');
        rediriger('medecins/index.php');
    }
}

$titrePage  = 'Modifier un médecin';
$pageActive = 'medecins';
require __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb-clinique">
    <a href="<?= e(base_url('medecins/index.php')) ?>">Médecins</a>
    <span class="mx-1">&gt;</span>
    <span class="text-dark fw-medium">Modifier <?= e($medecin['nom'] . ' ' . $medecin['prenom']) ?></span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Modifier un médecin</h1>
        <div class="page-subtitle">Fiche MED-<?= str_pad((string) $id, 3, '0', STR_PAD_LEFT) ?></div>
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
                <input type="text" class="form-control" id="prenom" name="prenom" value="<?= e($donnees['prenom']) ?>" required>
                <div class="invalid-feedback">Veuillez saisir le prénom du médecin.</div>
            </div>

            <div class="col-md-6">
                <label for="specialite" class="form-label">Spécialité <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="specialite" name="specialite"
                       list="listeSpecialites" value="<?= e($donnees['specialite']) ?>" required>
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
                       value="<?= e($donnees['telephone']) ?>" required>
                <div class="invalid-feedback">Veuillez saisir un numéro de téléphone.</div>
            </div>
        </div>

        <hr class="my-4" style="border-color: var(--border-subtle);">

        <div class="d-flex justify-content-end gap-2">
            <a href="<?= e(base_url('medecins/index.php')) ?>" class="btn btn-clinique-outline">Annuler</a>
            <button type="submit" class="btn btn-clinique">
                <i class="bi bi-check-lg"></i> Enregistrer les modifications
            </button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
