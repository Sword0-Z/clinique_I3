<?php
/**
 * En-tête HTML5 commun à toutes les pages de l'application.
 * Variables attendues (optionnelles) :
 * - $titrePage (string) : titre de l'onglet
 * - $pageActive (string) : identifiant du menu actif
 * - $masquerMenu (bool) : true pour la page de connexion
 */

if (!isset($titrePage)) {
    $titrePage = 'Clinique Espoir';
}
$masquerMenu = $masquerMenu ?? false;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titrePage) ?> — Clinique Espoir</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(base_url('assets/img/favicon.svg')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(base_url('assets/img/apple-touch-icon.png')) ?>">

    <!-- Polices éditoriales Stitch : Newsreader & Work Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,500;6..72,600&family=Work+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Feuille de styles personnalisée -->
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
    <script>
        (function () {
            try {
                if (localStorage.getItem('clinique_theme') === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
                if (localStorage.getItem('clinique_sidebar_collapsed') === '1') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>
</head>
<body>
<?php if ($masquerMenu): ?>
    <button type="button" class="btn btn-clinique-outline btn-sm position-fixed top-0 end-0 m-3 no-print js-theme-toggle" style="z-index: 1050;" aria-label="Changer le thème">
        <i class="bi bi-moon-stars js-theme-icon"></i>
        <span class="d-none d-sm-inline js-theme-label">Mode sombre</span>
    </button>
<?php endif; ?>
<?php if (!$masquerMenu): ?>
    <!-- Barre supérieure mobile (< 992px) : hamburger, logo, bouton mode sombre -->
    <div class="mobile-topbar">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-clinique-outline btn-sm" id="sidebarToggleBtn" type="button" aria-label="Ouvrir le menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <a href="<?= e(base_url('index.php')) ?>" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
                <img src="<?= e(base_url('assets/img/logo-icone.svg')) ?>" alt="Clinique Espoir" width="32" height="32">
                <span class="font-editorial fw-semibold fs-5">Clinique Espoir</span>
            </a>
        </div>
        <button type="button" class="btn btn-clinique-outline btn-sm js-theme-toggle" aria-label="Changer le thème">
            <i class="bi bi-moon-stars js-theme-icon"></i>
        </button>
    </div>

    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="app-wrapper">
        <?php require __DIR__ . '/menu.php'; ?>
        <main class="main-content">
            <?php foreach (get_flashes() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                </div>
            <?php endforeach; ?>
<?php endif; ?>
