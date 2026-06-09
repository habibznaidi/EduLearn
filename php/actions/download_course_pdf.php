<?php
// ============================================================
//  EduLearn – Génération et téléchargement du cours (Format PDF)
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();

$pdo      = getDB();
$userId   = $_SESSION['user_id'];
$role     = $_SESSION['user_role'];
$courseId = intval($_GET['cours'] ?? 0);

if (!$courseId) {
    header('Location: ' . SITE_URL . '/pages/courses.php');
    exit;
}

// Récupérer le cours
$stmt = $pdo->prepare("
    SELECT c.*, cat.nomCategorie, CONCAT(u.prenom, ' ', u.nom) AS enseignantNom
    FROM Cours c
    LEFT JOIN Categorie cat ON cat.idCategorie = c.idCategorie
    JOIN Enseignant en ON en.idEnseignant = c.idEnseignant
    JOIN Utilisateur u ON u.idUser = en.idEnseignant
    WHERE c.idCours = ? AND c.estPublie = 1
");
$stmt->execute([$courseId]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: ' . SITE_URL . '/pages/courses.php');
    exit;
}

// Vérifier si l'étudiant est inscrit (ou si c'est l'enseignant auteur ou l'admin)
$canAccess = false;
if ($role === 'admin') {
    $canAccess = true;
} elseif ($role === 'enseignant' && $course['idEnseignant'] == $userId) {
    $canAccess = true;
} else {
    $stmtIns = $pdo->prepare('SELECT idInscription FROM Inscription WHERE idEtudiant = ? AND idCours = ?');
    $stmtIns->execute([$userId, $courseId]);
    if ($stmtIns->fetch()) {
        $canAccess = true;
    }
}

if (!$canAccess) {
    header('Location: ' . SITE_URL . '/pages/course_detail.php?id=' . $courseId . '&error=' . urlencode("Vous devez être inscrit pour télécharger ce cours."));
    exit;
}

// Récupérer tous les chapitres
$stmtChaps = $pdo->prepare('SELECT * FROM Chapitre WHERE idCours = ? ORDER BY ordreChapitre ASC');
$stmtChaps->execute([$courseId]);
$chapters = $stmtChaps->fetchAll();

// Récupérer les quiz
$stmtQuiz = $pdo->prepare('SELECT * FROM Quiz WHERE idCours = ?');
$stmtQuiz->execute([$courseId]);
$quizzes = $stmtQuiz->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <title>EduLearn - <?= htmlspecialchars($course['titre']) ?></title>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      color: #333;
      line-height: 1.6;
      margin: 0;
      padding: 0;
      background-color: #fff;
    }
    .print-container {
      max-width: 800px;
      margin: 40px auto;
      padding: 20px;
    }
    .btn-print-trigger {
      display: inline-block;
      padding: 10px 20px;
      background-color: #6c63ff;
      color: #fff;
      text-decoration: none;
      border-radius: 6px;
      font-weight: bold;
      margin-bottom: 30px;
      cursor: pointer;
      border: none;
    }
    .btn-print-trigger:hover {
      background-color: #574feb;
    }
    .course-header {
      border-bottom: 3px solid #6c63ff;
      padding-bottom: 20px;
      margin-bottom: 40px;
    }
    .course-title {
      font-size: 2.2rem;
      margin: 0 0 10px 0;
      color: #111;
    }
    .course-meta {
      font-size: 0.95rem;
      color: #666;
    }
    .chapter-section {
      margin-bottom: 40px;
      page-break-inside: avoid;
    }
    .chapter-title {
      font-size: 1.5rem;
      color: #222;
      border-bottom: 1px solid #ddd;
      padding-bottom: 8px;
      margin-bottom: 15px;
    }
    .chapter-content {
      white-space: pre-line;
      color: #444;
      font-size: 1.05rem;
    }
    .quiz-section {
      margin-top: 50px;
      border-top: 2px dashed #ccc;
      padding-top: 30px;
      page-break-inside: avoid;
    }
    .quiz-title {
      font-size: 1.4rem;
      color: #111;
      margin-bottom: 10px;
    }
    @media print {
      .btn-print-trigger, .no-print {
        display: none !important;
      }
      .print-container {
        margin: 0;
        padding: 0;
        max-width: 100%;
      }
      .chapter-section {
        page-break-after: always;
      }
    }
  </style>
</head>
<body>

<div class="print-container">
  
  <div class="no-print" style="text-align: center; background: #f0f0ff; padding: 15px; border-radius: 8px; margin-bottom: 30px; border: 1px solid #dcdcef;">
    <p style="margin: 0 0 10px 0; font-size: 0.9rem; color: #555;">
      Le module de téléchargement utilise l'impression native de votre navigateur. Veuillez choisir l'option <strong>"Enregistrer au format PDF"</strong> ou votre imprimante virtuelle PDF dans la boîte de dialogue d'impression.
    </p>
    <button onclick="window.print()" class="btn-print-trigger">🖨️ Ouvrir la boîte d'impression / Enregistrer en PDF</button>
    <br/>
    <a href="../pages/course_detail.php?id=<?= $courseId ?>" style="color: #6c63ff; font-size: 0.85rem;">← Retourner à la page du cours</a>
  </div>

  <div class="course-header">
    <h1 class="course-title"><?= htmlspecialchars($course['titre']) ?></h1>
    <div class="course-meta">
      Catégorie : <strong><?= htmlspecialchars($course['nomCategorie'] ?? 'Général') ?></strong> &nbsp;|&nbsp;
      Formateur : <strong><?= htmlspecialchars($course['enseignantNom']) ?></strong> &nbsp;|&nbsp;
      Niveau : <strong><?= ucfirst($course['niveau']) ?></strong>
    </div>
    <div style="margin-top: 10px; font-size: 0.92rem; color: #555;">
      <?= htmlspecialchars($course['description']) ?>
    </div>
  </div>

  <h2 style="margin-bottom: 25px; border-bottom: 2px solid #333; padding-bottom: 8px; color: #111;">📚 Syllabus du cours</h2>
  
  <?php foreach ($chapters as $index => $chapter): ?>
    <div class="chapter-section">
      <h3 class="chapter-title">Chapitre <?= $index + 1 ?> : <?= htmlspecialchars($chapter['titreChapitre']) ?></h3>
      <div style="font-size: 0.85rem; color: #888; margin-top: -10px; margin-bottom: 15px;">Durée d'apprentissage estimée : <?= $chapter['dureeMin'] ?> minutes</div>
      <div class="chapter-content">
        <?= htmlspecialchars($chapter['contenu']) ?>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if (!empty($quizzes)): ?>
    <div class="quiz-section">
      <h2 style="margin-bottom: 20px; color: #111;">📝 Quiz associés</h2>
      <?php foreach ($quizzes as $quiz):
        // Récupérer les questions pour chaque quiz
        $stmtQuestions = $pdo->prepare('SELECT * FROM Question WHERE idQuiz = ?');
        $stmtQuestions->execute([$quiz['idQuiz']]);
        $questions = $stmtQuestions->fetchAll();
      ?>
        <div style="margin-bottom: 30px; page-break-inside: avoid;">
          <h3 class="quiz-title"><?= htmlspecialchars($quiz['titreQuiz']) ?></h3>
          <p style="font-size: 0.85rem; color: #666; margin-top: -5px;">Barème maximal : <?= $quiz['scoreMax'] ?> points</p>
          
          <div style="margin-top: 15px;">
            <?php foreach ($questions as $qIndex => $q): ?>
              <div style="margin-bottom: 20px; page-break-inside: avoid;">
                <div style="font-weight: bold; font-size: 0.95rem; margin-bottom: 8px;"><?= ($qIndex + 1) ?>. <?= htmlspecialchars($q['contenuQuestion']) ?></div>
                <div style="margin-left: 20px; font-size: 0.9rem;">
                  <div>[ ] A. <?= htmlspecialchars($q['optionA']) ?></div>
                  <div>[ ] B. <?= htmlspecialchars($q['optionB']) ?></div>
                  <?php if (!empty($q['optionC'])): ?>
                    <div>[ ] C. <?= htmlspecialchars($q['optionC']) ?></div>
                  <?php endif; ?>
                  <?php if (!empty($q['optionD'])): ?>
                    <div>[ ] D. <?= htmlspecialchars($q['optionD']) ?></div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>

<script>
// Auto-lancement de la fenêtre d'impression
window.onload = function() {
  setTimeout(function() {
    window.print();
  }, 500);
};
</script>
</body>
</html>
