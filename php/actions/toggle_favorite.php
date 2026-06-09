<?php
// ============================================================
//  EduLearn – Basculer un cours dans les favoris
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();
requireRole('etudiant');

$pdo      = getDB();
$userId   = $_SESSION['user_id'];
$courseId = intval($_GET['cours'] ?? 0);
$redirect = $_GET['redirect'] ?? 'detail';

if (!$courseId) {
    header('Location: ' . SITE_URL . '/pages/courses.php');
    exit;
}

// Vérifier si le cours est déjà dans les favoris
$stmt = $pdo->prepare('SELECT 1 FROM Favori WHERE idEtudiant = ? AND idCours = ?');
$stmt->execute([$userId, $courseId]);
$exists = $stmt->fetch();

if ($exists) {
    // Retirer des favoris
    $del = $pdo->prepare('DELETE FROM Favori WHERE idEtudiant = ? AND idCours = ?');
    $del->execute([$userId, $courseId]);
} else {
    // Ajouter aux favoris
    $ins = $pdo->prepare('INSERT INTO Favori (idEtudiant, idCours, dateAjout) VALUES (?, ?, CURDATE())');
    $ins->execute([$userId, $courseId]);
}

if ($redirect === 'favoris') {
    header('Location: ' . SITE_URL . '/pages/favoris.php');
} else {
    header('Location: ' . SITE_URL . '/pages/course_detail.php?id=' . $courseId);
}
exit;
