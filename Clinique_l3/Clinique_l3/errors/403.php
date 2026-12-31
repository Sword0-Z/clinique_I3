<?php
/**
 * Page d'erreur 403 — Accès refusé.
 */

require_once __DIR__ . '/../includes/fonctions.php';
http_response_code(403);

$titrePage   = 'Accès refusé (403)';
$masquerMenu = empty($_SESSION['utilisateur_id']);
$pageActive  = '';
require __DIR__ . '/../includes/header.php';
?>
<div class="<?= $masquerMenu ? 'login-page' : 'py-4' ?>">
    <div class="card-clinique text-center py-5 px-4 mx-auto" style="max-width: 560px;">
        <img src="<?= e(base_url('assets/img/logo-complet.svg')) ?>" alt="Clinique Espoir" class="mb-4 logo-theme-light" style="max-height: 56px;">
        <img src="<?= e(base_url('assets/img/logo-clair.svg')) ?>" alt="Clinique Espoir" class="mb-4 logo-theme-dark" style="max-height: 56px;">
        <div class="display-4 font-editorial fw-bold mb-2" style="color: var(--accent-orange);">403</div>
        <h1 class="h3 mb-2">Accès non autorisé</h1>
        <p class="text-muted mb-4">
            Vous n'avez pas l'autorisation d'accéder à cette ressource.
        </p>
        <a href="<?= e(base_url(!empty($_SESSION['utilisateur_id']) ? 'index.php' : 'auth/login.php')) ?>" class="btn btn-clinique">
            <i class="bi bi-arrow-left"></i> Retour à l'accueil
        </a>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
