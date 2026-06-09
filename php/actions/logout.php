<?php
// ============================================================
//  EduLearn – Déconnexion utilisateur
// ============================================================
require_once __DIR__ . '/../config/db.php';

// Détruire toutes les variables de session
$_SESSION = [];

// Si on veut détruire complètement la session, effacer également le cookie de session
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Détruire la session
session_destroy();

// Rediriger vers la page d'accueil
header('Location: ' . SITE_URL . '/index.php');
exit;
