<?php
// ============================================================
//  EduLearn – Publication d'un avis d'étudiant
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();
requireRole('etudiant');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . SITE_URL . '/pages/courses.php');
    exit;
}

$pdo      = getDB();
$userId   = $_SESSION['user_id'];
$courseId = intval($_GET['cours'] ?? 0);

if (!$courseId) {
    header('Location: ' . SITE_URL . '/pages/courses.php');
    exit;
}

$note        = intval($_POST['note'] ?? 0);
$commentaire = trim($_POST['commentaire'] ?? '');

if ($note < 1 || $note > 5) {
    header('Location: ' . SITE_URL . '/pages/course_detail.php?id=' . $courseId . '&error=' . urlencode("La note doit être comprise entre 1 et 5 étoiles."));
    exit;
}

// Vérifier que l'étudiant est inscrit
$stmt = $pdo->prepare('SELECT idInscription FROM Inscription WHERE idEtudiant = ? AND idCours = ?');
$stmt->execute([$userId, $courseId]);
if (!$stmt->fetch()) {
    header('Location: ' . SITE_URL . '/pages/course_detail.php?id=' . $courseId . '&error=' . urlencode("Vous devez être inscrit à ce cours pour laisser un avis."));
    exit;
}

try {
    // Insérer l'avis
    $ins = $pdo->prepare('INSERT INTO Avis (note, commentaire, dateAvis, idEtudiant, idCours) VALUES (?, ?, CURDATE(), ?, ?)');
    $ins->execute([$note, $commentaire, $userId, $courseId]);

    header('Location: ' . SITE_URL . '/pages/course_detail.php?id=' . $courseId . '&success_review=1');
    exit;

} catch (Exception $e) {
    header('Location: ' . SITE_URL . '/pages/course_detail.php?id=' . $courseId . '&error=' . urlencode("Vous avez déjà publié un avis pour ce cours."));
    exit;
}
