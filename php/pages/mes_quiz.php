<?php
// ============================================================
//  EduLearn – Mes quiz (historique et résultats)
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();
requireRole('etudiant');

$pdo      = getDB();
$userId   = $_SESSION['user_id'];
$user     = getCurrentUser();
$initials = strtoupper(substr($user['prenom'],0,1).substr($user['nom'],0,1));

// Récupérer les résultats de quiz de l'étudiant
$stmt = $pdo->prepare("
    SELECT rq.*, q.titreQuiz, q.scoreMax, c.titre AS coursTitre, c.idCours
    FROM ResultatQuiz rq
    JOIN Quiz q ON q.idQuiz = rq.idQuiz
    JOIN Cours c ON c.idCours = q.idCours
    WHERE rq.idEtudiant = ?
    ORDER BY rq.datePassage DESC, rq.idResultat DESC
");
$stmt->execute([$userId]);
$results = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Mes Quiz – EduLearn</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<div class="bg-animated"></div>

<!-- NAVBAR -->
<nav class="navbar">
  <a class="navbar-brand" href="../index.php">Edu<span>Learn</span></a>
  <div class="nav-links">
    <a href="../index.php">Accueil</a>
    <a href="courses.php">Cours</a>
    <a href="dashboard.php" class="active">Dashboard</a>
  </div>
  <div class="nav-user">
    <div class="avatar"><?= $initials ?></div>
    <span style="font-size:.85rem;color:var(--clr-text-muted);"><?= sanitize($user['prenom']) ?></span>
    <a href="../actions/logout.php" class="btn btn-secondary btn-sm">Déconnexion</a>
  </div>
</nav>

<div class="dashboard-layout container" style="max-width:1280px;">
  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="sidebar-user">
      <div class="sidebar-avatar"><?= $initials ?></div>
      <div class="sidebar-name"><?= sanitize($user['prenom'].' '.$user['nom']) ?></div>
      <div class="sidebar-role">👩‍🎓 Étudiant</div>
    </div>
    <nav class="sidebar-nav">
      <a href="dashboard.php"><span class="icon">📊</span> Dashboard</a>
      <a href="profile.php"><span class="icon">👤</span> Mon Compte</a>
      <a href="courses.php"><span class="icon">📚</span> Explorer les cours</a>
      <a href="mes_cours.php"><span class="icon">🎓</span> Mes cours</a>
      <a href="mes_quiz.php" class="active"><span class="icon">📝</span> Mes quiz</a>
      <a href="mes_certificats.php"><span class="icon">🏆</span> Certificats</a>
      <a href="favoris.php"><span class="icon">❤️</span> Favoris</a>
      <a href="../actions/logout.php" style="color:var(--clr-accent)!important;margin-top:1rem;"><span class="icon">🚪</span> Déconnexion</a>
    </nav>
  </aside>

  <!-- MAIN CONTENT -->
  <main class="main-content">
    <div style="margin-bottom:2rem;">
      <h1 style="font-family:'Outfit',sans-serif;font-size:1.6rem;font-weight:800;">
        📝 Mes quiz
      </h1>
      <p style="color:var(--clr-text-muted);">Suivez vos performances académiques et vos tentatives</p>
    </div>

    <!-- RÉSULTATS DES QUIZ -->
    <?php if(empty($results)): ?>
      <div class="card animate-in" style="text-align:center;padding:4rem;">
        <div style="font-size:4rem;margin-bottom:1.5rem;">✍️</div>
        <h3>Aucun quiz passé</h3>
        <p style="color:var(--clr-text-muted);margin-top:.5rem;">
          Vous n'avez pas encore passé de quiz. Suivez un cours et testez vos connaissances !
        </p>
        <a href="courses.php" class="btn btn-primary" style="margin-top:1.5rem;">Découvrir les cours</a>
      </div>
    <?php else: ?>
      <div class="card animate-in" style="padding:1.5rem;">
        <h2 style="font-size:1.1rem;font-weight:700;margin-bottom:1.2rem;">📋 Historique des tentatives</h2>
        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>Quiz</th>
                <th>Cours</th>
                <th>Score obtenu</th>
                <th>Pourcentage</th>
                <th>Tentative</th>
                <th>Statut</th>
                <th>Date</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($results as $res): 
                $pct = $res['scoreMax'] > 0 ? round($res['score'] * 100 / $res['scoreMax']) : 0;
                $passed = $pct >= 70;
              ?>
                <tr>
                  <td style="font-weight:600;"><?= sanitize($res['titreQuiz']) ?></td>
                  <td style="color:var(--clr-text-muted);"><?= sanitize($res['coursTitre']) ?></td>
                  <td><strong><?= $res['score'] ?></strong> / <?= $res['scoreMax'] ?></td>
                  <td>
                    <span class="badge badge-<?= $passed ? 'success' : 'danger' ?>"><?= $pct ?>%</span>
                  </td>
                  <td>Tentative n°<?= $res['tentative'] ?></td>
                  <td>
                    <span class="badge badge-<?= $passed ? 'success' : 'danger' ?>">
                      <?= $passed ? 'Réussi ✓' : 'À refaire ⏳' ?>
                    </span>
                  </td>
                  <td style="color:var(--clr-text-muted);"><?= $res['datePassage'] ?></td>
                  <td>
                    <a href="quiz.php?id=<?= $res['idQuiz'] ?>" class="btn btn-secondary btn-sm" style="padding:.25rem .6rem; font-size:.75rem;">Recommencer</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>
  </main>
</div>

<footer class="footer">
  <p>© 2024 EduLearn – Tous droits réservés</p>
</footer>
</body>
</html>
