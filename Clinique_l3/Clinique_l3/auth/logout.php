<?php
/**
 * Déconnexion sécurisée : destruction de la session et redirection vers login.php.
 */

require_once __DIR__ . '/../includes/fonctions.php';

if (!empty($_SESSION['utilisateur_id'])) {
    enregistrer_journal('DECONNEXION', 'utilisateur', (int) $_SESSION['utilisateur_id'], 'Déconnexion de ' . ($_SESSION['utilisateur_login'] ?? 'admin'));
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();
session_start();
set_flash('info', 'Vous avez été déconnecté.');
rediriger('auth/login.php');
