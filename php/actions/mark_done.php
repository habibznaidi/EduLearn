<?php
// ============================================================
//  EduLearn – Marquer un chapitre comme terminé
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();
requireRole('etudiant');

$pdo       = getDB();
$userId    = $_SESSION['user_id'];
$chapterId = intval($_GET['chapitre'] ?? 0);
$courseId  = intval($_GET['cours'] ?? 0);

if (!$chapterId || !$courseId) {
    header('Location: ' . SITE_URL . '/pages/dashboard.php');
    exit;
}

// Vérifier que le chapitre appartient bien au cours
$stmtChap = $pdo->prepare('SELECT * FROM Chapitre WHERE idChapitre = ? AND idCours = ?');
$stmtChap->execute([$chapterId, $courseId]);
$chapter = $stmtChap->fetch();

if (!$chapter) {
    header('Location: ' . SITE_URL . '/pages/dashboard.php');
    exit;
}

// Vérifier que l'étudiant est bien inscrit
$stmtIns = $pdo->prepare('SELECT idInscription, statut FROM Inscription WHERE idEtudiant = ? AND idCours = ?');
$stmtIns->execute([$userId, $courseId]);
$inscription = $stmtIns->fetch();

if (!$inscription) {
    header('Location: ' . SITE_URL . '/pages/course_detail.php?id=' . $courseId);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Enregistrer ou mettre à jour la progression
    $chkProg = $pdo->prepare('SELECT idProgression FROM Progression WHERE idEtudiant = ? AND idChapitre = ?');
    $chkProg->execute([$userId, $chapterId]);
    if ($chkProg->fetch()) {
        $upd = $pdo->prepare('UPDATE Progression SET estTermine = 1, dateDernierAcces = CURDATE() WHERE idEtudiant = ? AND idChapitre = ?');
        $upd->execute([$userId, $chapterId]);
    } else {
        $ins = $pdo->prepare('INSERT INTO Progression (estTermine, dateDernierAcces, idEtudiant, idChapitre) VALUES (1, CURDATE(), ?, ?)');
        $ins->execute([$userId, $chapterId]);
    }

    // 2. Vérifier si tous les chapitres du cours sont terminés
    $stmtTotal = $pdo->prepare('SELECT COUNT(*) AS total FROM Chapitre WHERE idCours = ?');
    $stmtTotal->execute([$courseId]);
    $totalChapitres = intval($stmtTotal->fetch()['total']);

    $stmtDone = $pdo->prepare('
        SELECT COUNT(*) AS done
        FROM Chapitre ch
        JOIN Progression p ON p.idChapitre = ch.idChapitre
        WHERE ch.idCours = ? AND p.idEtudiant = ? AND p.estTermine = 1
    ');
    $stmtDone->execute([$courseId, $userId]);
    $completedChapitres = intval($stmtDone->fetch()['done']);

    if ($completedChapitres >= $totalChapitres && $totalChapitres > 0) {
        // Mettre à jour le statut de l'inscription à 'termine'
        $updIns = $pdo->prepare('UPDATE Inscription SET statut = "termine" WHERE idEtudiant = ? AND idCours = ?');
        $updIns->execute([$userId, $courseId]);

        // Vérifier si un certificat a déjà été émis
        $chkCert = $pdo->prepare('SELECT idCertificat FROM Certificat WHERE idEtudiant = ? AND idCours = ?');
        $chkCert->execute([$userId, $courseId]);
        if (!$chkCert->fetch()) {
            // Récupérer le titre du cours pour la notif
            $stmtC = $pdo->prepare('SELECT titre FROM Cours WHERE idCours = ?');
            $stmtC->execute([$courseId]);
            $cTitle = $stmtC->fetch()['titre'] ?? 'Cours';

            // Générer un code unique de vérification (CERT-EDU-AAAA-HEX)
            $code = 'CERT-EDU-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));

            // Insérer le certificat
            $insCert = $pdo->prepare('INSERT INTO Certificat (dateObtention, codeVerification, idEtudiant, idCours) VALUES (CURDATE(), ?, ?, ?)');
            $insCert->execute([$code, $userId, $courseId]);

            // Notification de réussite
            $notifMsg = '🏆 Félicitations ! Vous avez terminé avec succès le cours "' . $cTitle . '" et obtenu votre certificat officiel. Vous pouvez le consulter dans l\'onglet Certificats.';
            $insNotif = $pdo->prepare('INSERT INTO Notification (contenu, dateNotification, estLue, idUser) VALUES (?, CURRENT_TIMESTAMP, 0, ?)');
            $insNotif->execute([$notifMsg, $userId]);
        }
    }

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    die('Erreur lors de la validation du chapitre : ' . htmlspecialchars($e->getMessage()));
}

if (isset($_GET['redirect']) && $_GET['redirect'] === 'chapter') {
    // Trouver le chapitre suivant
    $stmtNext = $pdo->prepare('SELECT idChapitre FROM Chapitre WHERE idCours = ? AND ordreChapitre > ? ORDER BY ordreChapitre ASC LIMIT 1');
    $stmtNext->execute([$courseId, $chapter['ordreChapitre']]);
    $nextChapter = $stmtNext->fetch();

    if ($nextChapter) {
        header('Location: ' . SITE_URL . '/pages/chapter_view.php?id=' . $nextChapter['idChapitre']);
        exit;
    }
}

header('Location: ' . SITE_URL . '/pages/course_detail.php?id=' . $courseId);
exit;

