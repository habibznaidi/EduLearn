<?php
// ============================================================
//  EduLearn – Mes Cours Favoris
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();
requireRole('etudiant');

$pdo      = getDB();
$userId   = $_SESSION['user_id'];
$user     = getCurrentUser();
$initials = strtoupper(substr($user['prenom'],0,1).substr($user['nom'],0,1));

$levelLabel = ['debutant'=>'Débutant','intermediaire'=>'Intermédiaire','avance'=>'Avancé'];

// Récupérer les cours favoris
$stmt = $pdo->prepare("
    SELECT c.*, cat.nomCategorie, 
           CONCAT(u.prenom,' ',u.nom) AS enseignantNom,
           COUNT(DISTINCT ch.idChapitre) AS nbChapitres,
           ROUND(AVG(a.note),1) AS noteMoyenne
    FROM Favori f
    JOIN Cours c ON c.idCours = f.idCours
    LEFT JOIN Categorie cat ON cat.idCategorie = c.idCategorie
    JOIN Enseignant en ON en.idEnseignant = c.idEnseignant
    JOIN Utilisateur u ON u.idUser = en.idEnseignant
    LEFT JOIN Chapitre ch ON ch.idCours = c.idCours
    LEFT JOIN Avis a ON a.idCours = c.idCours
    WHERE f.idEtudiant = ? AND c.estPublie = 1
    GROUP BY c.idCours
    ORDER BY f.dateAjout DESC
");
$stmt->execute([$userId]);
$favoris = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Mes Favoris – EduLearn</title>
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
      <a href="mes_quiz.php"><span class="icon">📝</span> Mes quiz</a>
      <a href="mes_certificats.php"><span class="icon">🏆</span> Certificats</a>
      <a href="favoris.php" class="active"><span class="icon">❤️</span> Favoris</a>
      <a href="../actions/logout.php" style="color:var(--clr-accent)!important;margin-top:1rem;"><span class="icon">🚪</span> Déconnexion</a>
    </nav>
  </aside>

  <!-- MAIN CONTENT -->
  <main class="main-content">
    <div style="margin-bottom:2rem;">
      <h1 style="font-family:'Outfit',sans-serif;font-size:1.6rem;font-weight:800;">
        ❤️ Mes Favoris
      </h1>
      <p style="color:var(--clr-text-muted);">Retrouvez les cours que vous avez mis de côté</p>
    </div>

    <!-- LISTE DES FAVORIS -->
    <?php if(empty($favoris)): ?>
      <div class="card animate-in" style="text-align:center;padding:4rem;">
        <div style="font-size:4rem;margin-bottom:1.5rem;">❤️</div>
        <h3>Aucun favori enregistré</h3>
        <p style="color:var(--clr-text-muted);margin-top:.5rem;">
          Cliquez sur le bouton favori d'un cours pour l'ajouter ici.
        </p>
        <a href="courses.php" class="btn btn-primary" style="margin-top:1.5rem;">Parcourir les cours</a>
      </div>
    <?php else: ?>
      <div class="grid-courses animate-in">
        <?php foreach($favoris as $c): 
          $note = $c['noteMoyenne'] ?? 0;
          $stars = str_repeat('★', round($note)) . str_repeat('☆', 5 - round($note));
        ?>
          <div class="course-card">
            <div class="course-thumb" style="background:linear-gradient(135deg,hsl(<?= ($c['idCours']*79)%360 ?>,65%,30%),hsl(<?= ($c['idCours']*79+120)%360 ?>,65%,20%));">
              <span>❤️</span>
            </div>
            <div class="course-body">
              <span class="course-badge"><?= sanitize($c['nomCategorie'] ?? 'Général') ?></span>
              <div class="course-title"><?= sanitize($c['titre']) ?></div>
              <div style="font-size:.8rem;color:var(--clr-text-muted);margin-bottom:.5rem;">Par <?= sanitize($c['enseignantNom']) ?></div>
              <div class="stars" style="margin-bottom:.8rem;"><?= $stars ?> <span style="color:var(--clr-text-muted);font-size:.78rem;">(<?= $note ?: '–' ?>)</span></div>
              
              <div style="display:flex; gap:1rem; font-size:.8rem; color:var(--clr-text-muted); margin-bottom:1rem; border-top:1px solid var(--clr-border); padding-top:.8rem;">
                <span>⏱ <?= $c['dureeHeures'] ?>h</span>
                <span>📖 <?= $c['nbChapitres'] ?> chap.</span>
                <span class="badge badge-<?= $c['niveau']==='avance'?'danger':($c['niveau']==='intermediaire'?'warning':'success') ?>"><?= $levelLabel[$c['niveau']] ?></span>
              </div>

              <div style="display:flex; align-items:center; justify-content:space-between; margin-top:auto; padding-top:.5rem;">
                <span class="course-price"><?= $c['prix']>0 ? number_format($c['prix'],2).' €' : 'Gratuit' ?></span>
                <div style="display:flex; gap:.3rem;">
                  <a href="../actions/toggle_favorite.php?cours=<?= $c['idCours'] ?>&redirect=favoris" class="btn btn-secondary btn-sm" style="padding:.45rem;" title="Retirer des favoris">❌</a>
                  <a href="course_detail.php?id=<?= $c['idCours'] ?>" class="btn btn-primary btn-sm">Voir</a>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
</div>

<footer class="footer">
  <p>© 2024 EduLearn – Tous droits réservés</p>
</footer>
</body>
</html>
