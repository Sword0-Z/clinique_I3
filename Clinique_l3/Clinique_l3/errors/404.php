<?php
/**
 * Page d'erreur 404 — Ressource introuvable.
 */

require_once __DIR__ . '/../includes/fonctions.php';
http_response_code(404);

$titrePage   = 'Page introuvable (404)';
$masquerMenu = empty($_SESSION['utilisateur_id']);
$pageActive  = '';
require __DIR__ . '/../includes/header.php';
?>
<div class="<?= $masquerMenu ? 'login-page' : 'py-4' ?>">
    <div class="card-clinique text-center py-5 px-4 mx-auto" style="max-width: 560px;">
        <img src="<?= e(base_url('assets/img/logo-complet.svg')) ?>" alt="Clinique Espoir" class="mb-4 logo-theme-light" style="max-height: 56px;">
        <img src="<?= e(base_url('assets/img/logo-clair.svg')) ?>" alt="Clinique Espoir" class="mb-4 logo-theme-dark" style="max-height: 56px;">
        <div class="display-4 font-editorial fw-bold mb-2" style="color: var(--accent-orange);">404</div>
        <h1 class="h3 mb-2">Page introuvable</h1>
        <p class="text-muted mb-4">
            La page ou la ressource demandée n'existe pas ou a été déplacée.
        </p>
        <div class="d-flex justify-content-center gap-2">
            <?php if (!empty($_SESSION['utilisateur_id'])): ?>
                <a href="<?= e(base_url('index.php')) ?>" class="btn btn-clinique">
                    <i class="bi bi-grid-1x2"></i> Retour au tableau de bord
                </a>
            <?php else: ?>
                <a href="<?= e(base_url('auth/login.php')) ?>" class="btn btn-clinique">
                    <i class="bi bi-box-arrow-in-right"></i> Aller à la connexion
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
