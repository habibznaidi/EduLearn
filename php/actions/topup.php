<?php
// ============================================================
//  EduLearn – Traitement de la recharge portefeuille
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . SITE_URL . '/pages/profile.php');
    exit;
}

$userId = $_SESSION['user_id'];
$role   = $_SESSION['user_role'];

if ($role !== 'etudiant') {
    header('Location: ' . SITE_URL . '/pages/profile.php?error=' . urlencode("Seuls les étudiants possèdent un portefeuille."));
    exit;
}

$amount = floatval($_POST['amount'] ?? 0);
$cardNo = trim($_POST['card_no'] ?? '');

if ($amount < 5 || $amount > 500) {
    header('Location: ' . SITE_URL . '/pages/profile.php?error=' . urlencode("Le montant de recharge doit être compris entre 5 € et 500 €."));
    exit;
}

if (empty($cardNo)) {
    header('Location: ' . SITE_URL . '/pages/profile.php?error=' . urlencode("Les coordonnées bancaires sont obligatoires."));
    exit;
}

$pdo = getDB();

try {
    $pdo->beginTransaction();

    // 1. Créditer le solde
    $stmt = $pdo->prepare('UPDATE Etudiant SET solde = solde + ? WHERE idEtudiant = ?');
    $stmt->execute([$amount, $userId]);

    // 2. Créer une notification pour l'étudiant
    $msg = "Félicitations ! Vous avez rechargé votre portefeuille virtuel avec succès de " . number_format($amount, 2) . " €. Bon apprentissage ! 💳";
    $notif = $pdo->prepare('INSERT INTO Notification (contenu, dateNotification, estLue, idUser) VALUES (?, CURRENT_TIMESTAMP, 0, ?)');
    $notif->execute([$msg, $userId]);

    $pdo->commit();
    header('Location: ' . SITE_URL . '/pages/profile.php?success=1');
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    header('Location: ' . SITE_URL . '/pages/profile.php?error=' . urlencode("Erreur système lors du rechargement : " . $e->getMessage()));
    exit;
}
