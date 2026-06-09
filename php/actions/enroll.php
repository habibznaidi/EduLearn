<?php
// ============================================================
//  EduLearn – Traitement de l'inscription et du paiement
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();
requireRole('etudiant');

$pdo      = getDB();
$userId   = $_SESSION['user_id'];
$courseId = intval($_GET['cours'] ?? 0);

if (!$courseId) {
    header('Location: ' . SITE_URL . '/pages/courses.php');
    exit;
}

// Vérifier si le cours existe et est publié
$stmt = $pdo->prepare('SELECT * FROM Cours WHERE idCours = ? AND estPublie = 1');
$stmt->execute([$courseId]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: ' . SITE_URL . '/pages/courses.php');
    exit;
}

// Vérifier si déjà inscrit
$chk = $pdo->prepare('SELECT idInscription FROM Inscription WHERE idEtudiant = ? AND idCours = ?');
$chk->execute([$userId, $courseId]);
$existing = $chk->fetch();

if ($existing) {
    header('Location: ' . SITE_URL . '/pages/course_detail.php?id=' . $courseId);
    exit;
}

// Récupérer les paramètres du formulaire POST
$plan          = $_POST['plan'] ?? 'unique';
$paymentMethod = $_POST['payment_method'] ?? 'solde';

// Déterminer le montant final
$montant = 0.00;
if ($course['prix'] > 0) {
    if ($plan === 'mensuel') {
        $montant = 9.99;
    } elseif ($plan === 'annuel') {
        $montant = 79.99;
    } else {
        $montant = floatval($course['prix']);
    }
} else {
    $plan          = 'unique';
    $paymentMethod = 'gratuit';
}

try {
    $pdo->beginTransaction();

    // Si paiement par solde portefeuille, débiter l'étudiant
    if ($paymentMethod === 'solde' && $montant > 0) {
        $stmtBalance = $pdo->prepare('SELECT solde FROM Etudiant WHERE idEtudiant = ?');
        $stmtBalance->execute([$userId]);
        $soldeActuel = floatval($stmtBalance->fetchColumn() ?: 0.00);

        if ($soldeActuel < $montant) {
            throw new Exception("Votre solde portefeuille est insuffisant (" . number_format($soldeActuel, 2) . " €) pour régler la somme de " . number_format($montant, 2) . " €.");
        }

        // Débiter
        $stmtDeduct = $pdo->prepare('UPDATE Etudiant SET solde = solde - ? WHERE idEtudiant = ?');
        $stmtDeduct->execute([$montant, $userId]);
    }

    // 1. Créer l'inscription active
    $ins = $pdo->prepare('INSERT INTO Inscription (dateInscription, statut, typeAbonnement, idEtudiant, idCours) VALUES (CURDATE(), "actif", ?, ?, ?)');
    $ins->execute([$plan, $userId, $courseId]);
    $inscriptionId = $pdo->lastInsertId();

    // 2. Créer le paiement
    $pay = $pdo->prepare('INSERT INTO Paiement (montant, datePaiement, methode, statut, idInscription) VALUES (?, CURDATE(), ?, "valide", ?)');
    $pay->execute([$montant, $paymentMethod, $inscriptionId]);

    // 3. Créer une notification pour l'étudiant
    $planLabel = ($plan === 'mensuel') ? 'Abonnement Mensuel' : (($plan === 'annuel') ? 'Abonnement Annuel' : 'Achat unique');
    $notifMsg = 'Votre inscription au cours "' . $course['titre'] . '" (' . $planLabel . ') est confirmée. Bon apprentissage ! 🚀';
    $notif = $pdo->prepare('INSERT INTO Notification (contenu, dateNotification, estLue, idUser) VALUES (?, CURRENT_TIMESTAMP, 0, ?)');
    $notif->execute([$notifMsg, $userId]);

    $pdo->commit();
    header('Location: ' . SITE_URL . '/pages/course_detail.php?id=' . $courseId);
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    // Rediriger vers checkout avec un message d'erreur
    header('Location: ' . SITE_URL . '/pages/checkout.php?cours=' . $courseId . '&error=' . urlencode($e->getMessage()));
    exit;
}
