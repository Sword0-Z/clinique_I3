<?php
/**
 * Menu latéral fixe (Sidebar) partagé sur tous les écrans authentifiés.
 */

$pageActive = $pageActive ?? 'dashboard';

$liensMenu = [
    ['id' => 'dashboard',     'label' => 'Tableau de bord',   'icone' => 'bi-grid-1x2',       'url' => 'index.php'],
    ['id' => 'patients',      'label' => 'Patients',          'icone' => 'bi-people',         'url' => 'patients/index.php'],
    ['id' => 'medecins',      'label' => 'Médecins',          'icone' => 'bi-hospital',       'url' => 'medecins/index.php'],
    ['id' => 'consultations', 'label' => 'Consultations',     'icone' => 'bi-clipboard2-pulse','url' => 'consultations/index.php'],
    ['id' => 'paiements',     'label' => 'Paiements',         'icone' => 'bi-cash-stack',     'url' => 'paiements/index.php'],
    ['id' => 'ca',            'label' => 'Chiffre d\'affaires','icone' => 'bi-graph-up-arrow', 'url' => 'paiements/ca.php'],
    ['id' => 'journal',       'label' => 'Journal d\'activité','icone' => 'bi-journal-text',  'url' => 'admin/journal.php'],
    ['id' => 'sauvegarde',    'label' => 'Sauvegarde BDD',    'icone' => 'bi-database-down',  'url' => 'admin/sauvegarde.php'],
];
?>
<aside class="sidebar" id="sidebarNav" aria-label="Navigation principale">
    <div class="sidebar-header d-flex align-items-center justify-content-between gap-2">
        <a href="<?= e(base_url('index.php')) ?>" class="sidebar-brand m-0 border-0 p-0">
            <img src="<?= e(base_url('assets/img/logo-complet.svg')) ?>" alt="Clinique Espoir" class="logo-full logo-theme-light" height="46">
            <img src="<?= e(base_url('assets/img/logo-clair.svg')) ?>" alt="Clinique Espoir" class="logo-full logo-theme-dark" height="46">
            <img src="<?= e(base_url('assets/img/logo-icone.svg')) ?>" alt="Clinique Espoir" class="logo-compact" width="36" height="36">
        </a>
        <button type="button" id="sidebarCollapseBtn" class="btn-icon-action d-none d-lg-inline-flex" title="Réduire / Déplier le menu" aria-label="Réduire ou déplier le menu">
            <i class="bi bi-layout-sidebar-inset"></i>
        </button>
        <button type="button" id="sidebarCloseBtn" class="btn-icon-action d-lg-none" title="Fermer le menu" aria-label="Fermer le menu">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($liensMenu as $lien): ?>
            <?php $estActif = ($pageActive === $lien['id']); ?>
            <a href="<?= e(base_url($lien['url'])) ?>"
               class="sidebar-link <?= $estActif ? 'active' : '' ?>"
               <?= $estActif ? 'aria-current="page"' : '' ?>>
                <i class="bi <?= e($lien['icone']) ?>"></i>
                <span><?= e($lien['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <button type="button" class="sidebar-link w-100 border-0 bg-transparent text-start mb-1 js-theme-toggle" title="Mode sombre / clair">
            <i class="bi bi-moon-stars js-theme-icon"></i>
            <span class="js-theme-label">Mode sombre</span>
        </button>
        <div class="sidebar-user-info d-flex align-items-center gap-2 px-2 py-2 text-dark small fw-medium">
            <i class="bi bi-person-circle fs-5 text-muted"></i>
            <span><?= e($_SESSION['utilisateur_login'] ?? 'admin') ?> (Administrateur)</span>
        </div>
        <a href="<?= e(base_url('auth/logout.php')) ?>" class="sidebar-link text-danger mt-1" title="Déconnexion">
            <i class="bi bi-box-arrow-right text-danger"></i>
            <span>Déconnexion</span>
        </a>
    </div>
</aside>
