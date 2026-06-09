<?php
// ============================================================
//  EduLearn – Espace d'apprentissage & Visionnage de Chapitres
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();

$pdo       = getDB();
$userId    = $_SESSION['user_id'];
$role      = $_SESSION['user_role'];
$chapterId = intval($_GET['id'] ?? 0);

if (!$chapterId) {
    header('Location: ' . SITE_URL . '/pages/courses.php');
    exit;
}

// Récupérer les détails du chapitre et du cours associé
$stmt = $pdo->prepare('SELECT ch.*, c.titre AS courseTitre, c.idCours, c.idEnseignant FROM Chapitre ch JOIN Cours c ON c.idCours = ch.idCours WHERE ch.idChapitre = ?');
$stmt->execute([$chapterId]);
$chapter = $stmt->fetch();

if (!$chapter) {
    header('Location: ' . SITE_URL . '/pages/courses.php');
    exit;
}

$courseId = $chapter['idCours'];

// Vérifier les droits d'accès
$canAccess = false;
if ($role === 'admin') {
    $canAccess = true;
} elseif ($role === 'enseignant') {
    // Si c'est l'auteur du cours
    if ($chapter['idEnseignant'] == $userId) {
        $canAccess = true;
    }
} else {
    // Si c'est un étudiant, il doit être inscrit
    $stmtIns = $pdo->prepare('SELECT idInscription FROM Inscription WHERE idEtudiant = ? AND idCours = ?');
    $stmtIns->execute([$userId, $courseId]);
    if ($stmtIns->fetch()) {
        $canAccess = true;
    }
}

if (!$canAccess) {
    header('Location: ' . SITE_URL . '/pages/course_detail.php?id=' . $courseId . '&error=' . urlencode("Vous devez vous inscrire pour accéder au contenu de ce cours."));
    exit;
}

// Enregistrer la progression : marquer comme accédé (sans forcément mettre estTermine à 1 immédiatement)
if ($role === 'etudiant') {
    $chkProg = $pdo->prepare('SELECT idProgression FROM Progression WHERE idEtudiant = ? AND idChapitre = ?');
    $chkProg->execute([$userId, $chapterId]);
    if (!$chkProg->fetch()) {
        $insProg = $pdo->prepare('INSERT INTO Progression (estTermine, dateDernierAcces, idEtudiant, idChapitre) VALUES (0, CURDATE(), ?, ?)');
        $insProg->execute([$userId, $chapterId]);
    } else {
        $updProg = $pdo->prepare('UPDATE Progression SET dateDernierAcces = CURDATE() WHERE idEtudiant = ? AND idChapitre = ?');
        $updProg->execute([$userId, $chapterId]);
    }
}

// Récupérer tous les chapitres du cours pour le sommaire
$stmtChaps = $pdo->prepare('SELECT * FROM Chapitre WHERE idCours = ? ORDER BY ordreChapitre ASC');
$stmtChaps->execute([$courseId]);
$allChapters = $stmtChaps->fetchAll();

// Récupérer la progression des chapitres
$progressionMap = [];
if ($role === 'etudiant') {
    $stmtProg = $pdo->prepare('SELECT idChapitre, estTermine FROM Progression WHERE idEtudiant = ? AND idChapitre IN (SELECT idChapitre FROM Chapitre WHERE idCours = ?)');
    $stmtProg->execute([$userId, $courseId]);
    foreach ($stmtProg->fetchAll() as $p) {
        $progressionMap[$p['idChapitre']] = $p['estTermine'];
    }
}

// Récupérer les ressources de ce chapitre
$stmtRes = $pdo->prepare('SELECT * FROM Ressource WHERE idChapitre = ?');
$stmtRes->execute([$chapterId]);
$resources = $stmtRes->fetchAll();

// Trouver les chapitres Précédent / Suivant pour la navigation
$prevChapter = null;
$nextChapter = null;
foreach ($allChapters as $index => $c) {
    if ($c['idChapitre'] == $chapterId) {
        if (isset($allChapters[$index - 1])) {
            $prevChapter = $allChapters[$index - 1];
        }
        if (isset($allChapters[$index + 1])) {
            $nextChapter = $allChapters[$index + 1];
        }
        break;
    }
}

$initials = strtoupper(substr($_SESSION['user_nom'] ?? 'EL', 0, 2));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title><?= sanitize($chapter['titreChapitre']) ?> – <?= sanitize($chapter['courseTitre']) ?></title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <style>
    .chapter-layout {
      display: grid;
      grid-template-columns: 300px 1fr;
      gap: 2rem;
      align-items: start;
    }
    .toc-card {
      position: sticky;
      top: 90px;
      max-height: calc(100vh - 120px);
      overflow-y: auto;
    }
    .toc-item {
      display: flex;
      align-items: center;
      gap: 0.8rem;
      padding: 0.8rem;
      border-radius: 8px;
      margin-bottom: 0.5rem;
      transition: all var(--transition);
      background: var(--clr-surface2);
      font-size: 0.88rem;
    }
    .toc-item:hover {
      background: rgba(108, 99, 255, 0.1);
    }
    .toc-item.active {
      background: var(--grad-primary);
      color: #fff;
      font-weight: 600;
    }
    .toc-status {
      width: 20px;
      height: 20px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.75rem;
      flex-shrink: 0;
    }
    .resource-card {
      background: var(--clr-surface2);
      border: 1px solid var(--clr-border);
      border-radius: 8px;
      padding: 0.8rem 1.2rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      margin-bottom: 0.6rem;
      transition: all var(--transition);
    }
    .resource-card:hover {
      border-color: var(--clr-secondary);
      background: rgba(0, 212, 170, 0.05);
    }
    .reading-content {
      line-height: 1.8;
      font-size: 1.05rem;
      color: #e2e8f0;
      white-space: pre-line;
      margin-bottom: 2rem;
    }
    @media (max-width: 768px) {
      .chapter-layout {
        grid-template-columns: 1fr;
      }
      .toc-card {
        position: static;
        max-height: none;
      }
    }
  </style>
</head>
<body>
<div class="bg-animated"></div>

<!-- NAVBAR -->
<nav class="navbar">
  <a class="navbar-brand" href="../index.php">Edu<span>Learn</span></a>
  <div class="nav-links">
    <a href="../index.php">Accueil</a>
    <a href="courses.php">Cours</a>
    <a href="dashboard.php">Dashboard</a>
  </div>
  <div class="nav-user">
    <div class="avatar"><?= $initials ?></div>
    <a href="../actions/logout.php" class="btn btn-secondary btn-sm">Déconnexion</a>
  </div>
</nav>

<div class="container" style="max-width: 1200px; padding: 2rem 1rem;">
  
  <!-- BREADCRUMB -->
  <div style="margin-bottom: 1.5rem; font-size: .85rem; color: var(--clr-text-muted);">
    <a href="course_detail.php?id=<?= $courseId ?>" style="color: var(--clr-primary);">← Retour au cours</a>
  </div>

  <div class="chapter-layout">
    
    <!-- SOMMAIRE LATÉRAL -->
    <aside class="card toc-card">
      <h3 style="font-family:'Outfit',sans-serif; font-size:1.05rem; font-weight:700; margin-bottom:1.2rem; display:flex; align-items:center; gap:0.5rem;">
        <span>📖</span> Sommaire du cours
      </h3>
      <div style="display:flex; flex-direction:column;">
        <?php foreach ($allChapters as $c):
          $isActive = ($c['idChapitre'] == $chapterId);
          $isDone = $progressionMap[$c['idChapitre']] ?? false;
        ?>
          <a href="chapter_view.php?id=<?= $c['idChapitre'] ?>" class="toc-item <?= $isActive ? 'active' : '' ?>">
            <div class="toc-status" style="background: <?= $isActive ? 'rgba(255,255,255,0.2)' : ($isDone ? 'var(--clr-secondary)' : 'rgba(255,255,255,0.05)') ?>;">
              <?= $isDone ? '✓' : $c['ordreChapitre'] ?>
            </div>
            <div style="flex:1; min-width:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
              <?= sanitize($c['titreChapitre']) ?>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </aside>

    <!-- ZONE DE LECTURE DU CHAPITRE -->
    <main>
      <div class="card animate-in" style="padding: 2rem; margin-bottom: 1.5rem;">
        
        <!-- En-tête -->
        <div style="border-bottom: 1px solid var(--clr-border); padding-bottom: 1.2rem; margin-bottom: 1.5rem;">
          <span style="font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--clr-primary);">
            Chapitre <?= $chapter['ordreChapitre'] ?> · ⏱️ <?= $chapter['dureeMin'] ?> minutes
          </span>
          <h1 style="font-family:'Outfit',sans-serif; font-size: 2rem; font-weight: 800; line-height: 1.2; margin-top: 0.5rem; margin-bottom: 0.5rem;">
            <?= sanitize($chapter['titreChapitre']) ?>
          </h1>
          <p style="font-size: 0.88rem; color: var(--clr-text-muted);">Cours : <strong style="color:var(--clr-text);"><?= sanitize($chapter['courseTitre']) ?></strong></p>
        </div>

        <!-- Contenu textuel -->
        <div class="reading-content">
          <?= sanitize($chapter['contenu']) ?>
        </div>

        <!-- Ressources complémentaires -->
        <?php if (!empty($resources)): ?>
          <div style="margin-top: 2rem; border-top: 1px solid var(--clr-border); padding-top: 1.5rem;">
            <h3 style="font-family:'Outfit',sans-serif; font-size:1rem; font-weight:700; margin-bottom:1rem; display:flex; align-items:center; gap:0.5rem;">
              <span>📁</span> Ressources complémentaires
            </h3>
            <div style="display:grid; grid-template-columns: 1fr; gap:0.5rem;">
              <?php foreach ($resources as $res):
                $resIcon = ($res['type'] === 'pdf') ? '📄' : (($res['type'] === 'video') ? '🎥' : '🔗');
              ?>
                <div class="resource-card">
                  <div style="display:flex; align-items:center; gap:0.8rem;">
                    <span style="font-size:1.2rem;"><?= $resIcon ?></span>
                    <div>
                      <div style="font-weight:600; font-size:0.88rem;"><?= sanitize($res['nomFichier']) ?></div>
                      <div style="font-size:0.75rem; color:var(--clr-text-muted); text-transform:uppercase;"><?= $res['type'] ?></div>
                    </div>
                  </div>
                  <a href="<?= sanitize($res['url']) ?>" target="_blank" class="btn btn-secondary btn-sm" style="border-radius:6px; padding:0.4rem 0.8rem;">
                    Télécharger
                  </a>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <!-- Barre de navigation entre chapitres -->
        <div style="margin-top: 3rem; border-top: 1px solid var(--clr-border); padding-top: 1.5rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
          <div>
            <?php if ($prevChapter): ?>
              <a href="chapter_view.php?id=<?= $prevChapter['idChapitre'] ?>" class="btn btn-secondary">
                ← Chapitre précédent
              </a>
            <?php else: ?>
              <button class="btn btn-secondary" disabled style="opacity:0.5; cursor:not-allowed;">
                ← Début du cours
              </button>
            <?php endif; ?>
          </div>

          <div>
            <?php if ($role === 'etudiant'): ?>
              <?php
                $isCurrentDone = $progressionMap[$chapterId] ?? false;
              ?>
              <?php if (!$isCurrentDone): ?>
                <a href="../actions/mark_done.php?chapitre=<?= $chapterId ?>&cours=<?= $courseId ?>&redirect=chapter" class="btn btn-primary">
                  Marquer comme fait & Suivant ✓
                </a>
              <?php else: ?>
                <?php if ($nextChapter): ?>
                  <a href="chapter_view.php?id=<?= $nextChapter['idChapitre'] ?>" class="btn btn-secondary">
                    Passer au suivant →
                  </a>
                <?php else: ?>
                  <span class="badge badge-success" style="padding:0.6rem 1.2rem; font-size:0.88rem;">🏆 Cours achevé !</span>
                <?php endif; ?>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>

      </div>
    </main>

  </div>
</div>

<footer class="footer">
  <p>© 2024 EduLearn – Tous droits réservés</p>
</footer>
</body>
</html>
