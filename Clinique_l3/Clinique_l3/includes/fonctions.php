<?php
/**
 * Fonctions utilitaires globales, sécurité, session, CSRF, formatage et règles métier.
 * TP DREAMWEAVER - IST Campus Gounghin (Licence 3 RIT, 2026-2027)
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/**
 * Détermine dynamiquement l'URL de base de l'application (ex. /Projet-html/Clinique_l3).
 */
function base_url(string $chemin = ''): string
{
    static $base = null;

    if ($base === null) {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $pos = strpos($scriptName, '/Clinique_l3');
        if ($pos !== false) {
            $base = substr($scriptName, 0, $pos + strlen('/Clinique_l3'));
        } else {
            // Cas d'un VirtualHost pointant directement sur Clinique_l3/
            $base = '';
        }
    }

    $chemin = ltrim($chemin, '/');
    return $chemin === '' ? $base : $base . '/' . $chemin;
}

/**
 * Échappe une chaîne pour un affichage HTML sécurisé (protection XSS).
 */
function e(?string $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirige vers une URL interne et termine le script.
 */
function rediriger(string $chemin): void
{
    header('Location: ' . base_url($chemin));
    exit;
}

/**
 * Vérifie que l'utilisateur est authentifié ; sinon redirige vers la page de connexion.
 */
function exiger_connexion(): void
{
    if (empty($_SESSION['utilisateur_id'])) {
        set_flash('warning', 'Veuillez vous connecter pour accéder à l\'application.');
        rediriger('auth/login.php');
    }
}

/**
 * Génère ou retourne le jeton CSRF de la session courante.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Retourne le champ HTML caché contenant le jeton CSRF.
 */
function champ_csrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Vérifie la validité du jeton CSRF soumis en POST.
 */
function verifier_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die('Jeton de sécurité CSRF invalide ou expiré. Veuillez recharger la page et réessayer.');
    }
}

/**
 * Enregistre un message flash en session.
 * Types autorisés : success, danger, warning, info.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Récupère et vide les messages flash de la session.
 */
function get_flashes(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/**
 * Formate un montant en FCFA avec séparateur de milliers.
 */
function formater_fcfa(float|int|string $montant): string
{
    return number_format((float) $montant, 0, ',', ' ') . ' FCFA';
}

/**
 * Formate une date SQL (YYYY-MM-DD ou YYYY-MM-DD HH:MM:SS) au format français.
 */
function formater_date(?string $date, bool $avecHeure = false): string
{
    if (empty($date)) {
        return '—';
    }
    try {
        $dt = new DateTime($date);
        return $avecHeure ? $dt->format('d/m/Y H:i') : $dt->format('d/m/Y');
    } catch (Exception $e) {
        return e($date);
    }
}

/**
 * Calcule le statut de paiement d'une consultation et retourne le libellé + classe CSS.
 */
function statut_paiement(float $montantTotal, float $montantPaye): array
{
    if ($montantPaye <= 0.001) {
        return ['libelle' => 'Non payé', 'classe' => 'badge-statut-non-paye'];
    }
    if ($montantPaye + 0.001 < $montantTotal) {
        return ['libelle' => 'Partiel', 'classe' => 'badge-statut-partiel'];
    }
    return ['libelle' => 'Payé', 'classe' => 'badge-statut-paye'];
}

/**
 * Valide qu'une date (YYYY-MM-DD) est valide et n'est pas dans le futur.
 */
function valider_date_passee_ou_aujourdhui(string $dateStr): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $dateStr);
    if (!$dt || $dt->format('Y-m-d') !== $dateStr) {
        return false;
    }
    $aujourdhui = new DateTime('today');
    return $dt <= $aujourdhui;
}

/**
 * Calcule l'âge en années révolues à partir d'une date de naissance SQL (YYYY-MM-DD).
 */
function calculer_age(?string $dateNaissance): ?int
{
    if (empty($dateNaissance)) {
        return null;
    }
    try {
        $dob = new DateTime($dateNaissance);
        $now = new DateTime('today');
        return $dob->diff($now)->y;
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Retourne la date du jour en français (ex. "Dimanche 6 décembre 2026").
 */
function date_du_jour_fr(): string
{
    $jours = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
    $mois = [
        1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril',
        5 => 'mai', 6 => 'juin', 7 => 'juillet', 8 => 'août',
        9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre',
    ];
    $now = new DateTime();
    $j = $jours[(int) $now->format('w')];
    $m = $mois[(int) $now->format('n')];
    return $j . ' ' . $now->format('j') . ' ' . $m . ' ' . $now->format('Y');
}

/**
 * Enregistre une entrée dans le journal d'activité (sans données médicales sensibles).
 */
function enregistrer_journal(
    string $action,
    string $entite,
    ?int $idEntite,
    string $details,
    ?int $idUtilisateur = null
): void {
    try {
        $pdo = getPDO();
        $userId = $idUtilisateur ?? (!empty($_SESSION['utilisateur_id']) ? (int) $_SESSION['utilisateur_id'] : null);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $stmt = $pdo->prepare(
            'INSERT INTO journal_activite (id_utilisateur, action, entite, id_entite, details, adresse_ip, date_action)
             VALUES (:id_utilisateur, :action, :entite, :id_entite, :details, :adresse_ip, NOW())'
        );
        $stmt->execute([
            ':id_utilisateur' => $userId,
            ':action'         => mb_substr($action, 0, 40),
            ':entite'         => mb_substr($entite, 0, 40),
            ':id_entite'      => $idEntite,
            ':details'        => mb_substr($details, 0, 255),
            ':adresse_ip'     => mb_substr((string) $ip, 0, 45),
        ]);
    } catch (Throwable $e) {
        // Ne jamais bloquer l'action métier si le journal rencontre un incident
    }
}
