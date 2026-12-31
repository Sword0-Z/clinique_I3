<?php
/**
 * Page de connexion premium à l'application interne.
 * Authentification par session PHP, password_verify() et régénération d'ID de session.
 */

require_once __DIR__ . '/../includes/fonctions.php';

if (!empty($_SESSION['utilisateur_id'])) {
    rediriger('index.php');
}

$erreur = '';
$loginSaisi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();

    $loginSaisi = trim((string) ($_POST['login'] ?? ''));
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');

    if ($loginSaisi === '' || $motDePasse === '') {
        $erreur = 'Veuillez renseigner votre identifiant et votre mot de passe.';
    } else {
        $pdo = getPDO();
        $stmt = $pdo->prepare('SELECT id_utilisateur, login, mot_de_passe, role FROM utilisateurs WHERE login = :login LIMIT 1');
        $stmt->execute([':login' => $loginSaisi]);
        $utilisateur = $stmt->fetch();

        if ($utilisateur && password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
            session_regenerate_id(true);
            $_SESSION['utilisateur_id']    = (int) $utilisateur['id_utilisateur'];
            $_SESSION['utilisateur_login'] = $utilisateur['login'];
            $_SESSION['utilisateur_role']  = $utilisateur['role'];

            enregistrer_journal('CONNEXION_REUSSIE', 'utilisateur', (int) $utilisateur['id_utilisateur'], 'Connexion réussie de ' . $utilisateur['login'], (int) $utilisateur['id_utilisateur']);
            set_flash('success', 'Bienvenue, ' . $utilisateur['login'] . '.');
            rediriger('index.php');
        } else {
            enregistrer_journal('CONNEXION_ECHOUEE', 'utilisateur', null, 'Tentative échouée pour : ' . $loginSaisi, null);
            $erreur = 'Identifiant ou mot de passe incorrect.';
        }
    }
}

$titrePage   = 'Connexion';
$masquerMenu = true;
require __DIR__ . '/../includes/header.php';
?>

<div class="login-page">
    <div class="login-split-card anim-page-enter">
        <!-- Panneau gauche : identité éditoriale & logo -->
        <div class="login-brand-panel">
            <div>
                <img src="<?= e(base_url('assets/img/logo-complet.svg')) ?>" alt="Clinique Espoir" class="img-fluid mb-4 logo-theme-light" style="max-height: 68px;">
                <img src="<?= e(base_url('assets/img/logo-clair.svg')) ?>" alt="Clinique Espoir" class="img-fluid mb-4 logo-theme-dark" style="max-height: 68px;">
                <h1 class="h3 mb-3">Gestion clinique interne, claire et rigoureuse.</h1>
                <p class="text-muted small mb-0">
                    Centralisez les dossiers patients, le suivi des consultations médicales, les encaissements et l'analyse du chiffre d'affaires.
                </p>
            </div>

            <div class="pt-4 mt-4 border-top" style="border-color: var(--border-subtle) !important;">
                <div class="d-flex align-items-center gap-2 small text-muted mb-1">
                    <i class="bi bi-shield-lock text-dark"></i>
                    <span>Accès réservé au personnel autorisé</span>
                </div>
                <div class="small text-muted">IST Campus Gounghin • Licence 3 RIT</div>
            </div>
        </div>

        <!-- Panneau droit : formulaire de connexion -->
        <div class="login-form-panel">
            <h2 class="h4 mb-1">Connexion</h2>
            <p class="text-muted small mb-4">Identifiez-vous pour accéder à votre espace</p>

            <?php foreach (get_flashes() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> py-2 small" role="alert">
                    <?= e($flash['message']) ?>
                </div>
            <?php endforeach; ?>

            <?php if ($erreur !== ''): ?>
                <div class="alert alert-danger py-2 small" role="alert">
                    <i class="bi bi-exclamation-circle me-1"></i><?= e($erreur) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="needs-validation" novalidate>
                <?= champ_csrf() ?>

                <div class="mb-3">
                    <label for="login" class="form-label">Identifiant</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white" style="border-color: var(--border-subtle);">
                            <i class="bi bi-person text-muted"></i>
                        </span>
                        <input type="text"
                               class="form-control"
                               id="login"
                               name="login"
                               value="<?= e($loginSaisi) ?>"
                               placeholder="admin"
                               required
                               autofocus>
                        <div class="invalid-feedback">Veuillez saisir votre identifiant.</div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="mot_de_passe" class="form-label">Mot de passe</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white" style="border-color: var(--border-subtle);">
                            <i class="bi bi-lock text-muted"></i>
                        </span>
                        <input type="password"
                               class="form-control"
                               id="mot_de_passe"
                               name="mot_de_passe"
                               placeholder="••••••••"
                               required>
                        <button class="btn btn-clinique-outline" type="button" id="togglePasswordBtn" aria-label="Afficher ou masquer le mot de passe">
                            <i class="bi bi-eye"></i>
                        </button>
                        <div class="invalid-feedback">Veuillez saisir votre mot de passe.</div>
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" id="souvenir" name="souvenir">
                    <label class="form-check-label small" for="souvenir">Se souvenir de moi</label>
                </div>

                <button type="submit" class="btn btn-clinique w-100 justify-content-center py-2">
                    <i class="bi bi-box-arrow-in-right"></i> Se connecter
                </button>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
