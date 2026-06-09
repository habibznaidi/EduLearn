<?php
// ============================================================
//  EduLearn – Mes cours
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();

$pdo      = getDB();
$userId   = $_SESSION['user_id'];
$role     = $_SESSION['user_role'];
$user     = getCurrentUser();
$initials = strtoupper(substr($user['prenom'],0,1).substr($user['nom'],0,1));

$levelLabel = ['debutant'=>'Débutant','intermediaire'=>'Intermédiaire','avance'=>'Avancé'];

// Récupérer les cours selon le rôle
if ($role === 'etudiant') {
    $stmt = $pdo->prepare("
        SELECT i.*, c.titre, c.prix, c.dureeHeures, c.niveau,
               cat.nomCategorie,
               CONCAT(u.prenom,' ',u.nom) AS enseignantNom,
               COUNT(DISTINCT ch.idChapitre) AS totalChap,
               COUNT(DISTINCT p.idChapitre) AS chapFaits,
               SUM(p.estTermine) AS chapTermines
        FROM Inscription i
        JOIN Cours c ON c.idCours = i.idCours
        LEFT JOIN Categorie cat ON cat.idCategorie = c.idCategorie
        JOIN Enseignant en ON en.idEnseignant = c.idEnseignant
        JOIN Utilisateur u ON u.idUser = en.idEnseignant
        LEFT JOIN Chapitre ch ON ch.idCours = c.idCours
        LEFT JOIN Progression p ON p.idChapitre = ch.idChapitre AND p.idEtudiant = ?
        WHERE i.idEtudiant = ?
        GROUP BY i.idInscription
        ORDER BY i.dateInscription DESC
    ");
    $stmt->execute([$userId, $userId]);
    $courses = $stmt->fetchAll();
} elseif ($role === 'enseignant') {
    $stmt = $pdo->prepare("
        SELECT c.*, cat.nomCategorie,
               COUNT(DISTINCT i.idInscription) AS nbInscrits,
               COUNT(DISTINCT ch.idChapitre)   AS nbChapitres,
               ROUND(AVG(a.note),1)            AS noteMoyenne
        FROM Cours c
        LEFT JOIN Categorie cat ON cat.idCategorie = c.idCategorie
        LEFT JOIN Inscription i ON i.idCours = c.idCours
        LEFT JOIN Chapitre ch   ON ch.idCours = c.idCours
        LEFT JOIN Avis a        ON a.idCours  = c.idCours
        WHERE c.idEnseignant = ?
        GROUP BY c.idCours
        ORDER BY c.dateCreation DESC
    ");
    $stmt->execute([$userId]);
    $courses = $stmt->fetchAll();
} else {
    // Admin
    $courses = $pdo->query("
        SELECT c.*, cat.nomCategorie,
               CONCAT(u.prenom,' ',u.nom) AS enseignantNom,
               COUNT(DISTINCT i.idInscription) AS nbInscrits
        FROM Cours c
        LEFT JOIN Categorie cat ON cat.idCategorie = c.idCategorie
        JOIN Enseignant en ON en.idEnseignant = c.idEnseignant
        JOIN Utilisateur u ON u.idUser = en.idEnseignant
        GROUP BY c.idCours
        ORDER BY c.dateCreation DESC
    ")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Mes cours – EduLearn</title>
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
      <div class="sidebar-role">
        <?= $role==='etudiant' ? '👩‍🎓 Étudiant' : ($role==='enseignant' ? '👨‍🏫 Enseignant' : '🔧 Administrateur') ?>
      </div>
    </div>
    <nav class="sidebar-nav">
      <a href="dashboard.php"><span class="icon">📊</span> Dashboard</a>
      <a href="profile.php"><span class="icon">👤</span> Mon Compte</a>
      <?php if($role==='etudiant'): ?>
        <a href="courses.php"><span class="icon">📚</span> Explorer les cours</a>
        <a href="mes_cours.php" class="active"><span class="icon">🎓</span> Mes cours</a>
        <a href="mes_quiz.php"><span class="icon">📝</span> Mes quiz</a>
        <a href="mes_certificats.php"><span class="icon">🏆</span> Certificats</a>
        <a href="favoris.php"><span class="icon">❤️</span> Favoris</a>
      <?php elseif($role==='enseignant'): ?>
        <a href="add_course.php"><span class="icon">➕</span> Créer un cours</a>
        <a href="mes_cours.php" class="active"><span class="icon">📖</span> Mes cours</a>
        <a href="students.php"><span class="icon">👥</span> Mes étudiants</a>
      <?php elseif($role==='admin'): ?>
        <a href="admin_users.php"><span class="icon">👥</span> Utilisateurs</a>
        <a href="courses.php" class="active"><span class="icon">📚</span> Tous les cours</a>
      <?php endif; ?>
      <a href="../actions/logout.php" style="color:var(--clr-accent)!important;margin-top:1rem;"><span class="icon">🚪</span> Déconnexion</a>
    </nav>
  </aside>

  <!-- MAIN CONTENT -->
  <main class="main-content">
    <div style="margin-bottom:2rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
      <div>
        <h1 style="font-family:'Outfit',sans-serif;font-size:1.6rem;font-weight:800;">
          🎓 <?= $role==='enseignant' ? 'Mes cours créés' : 'Mes cours suivis' ?>
        </h1>
        <p style="color:var(--clr-text-muted);">Gérez votre contenu et suivez votre progression</p>
      </div>
      <?php if($role === 'enseignant'): ?>
        <a href="add_course.php" class="btn btn-primary">➕ Créer un cours</a>
      <?php elseif($role === 'etudiant'): ?>
        <a href="courses.php" class="btn btn-primary">🚀 Explorer d'autres cours</a>
      <?php endif; ?>
    </div>

    <!-- LISTE DES COURS -->
    <?php if(empty($courses)): ?>
      <div class="card animate-in" style="text-align:center;padding:4rem;">
        <div style="font-size:4rem;margin-bottom:1.5rem;">📭</div>
        <h3>Aucun cours trouvé</h3>
        <p style="color:var(--clr-text-muted);margin-top:.5rem;">
          <?= $role==='enseignant' ? 'Vous n\'avez pas encore créé de cours.' : 'Vous n\'êtes inscrit à aucun cours pour le moment.' ?>
        </p>
        <?php if($role==='enseignant'): ?>
          <a href="add_course.php" class="btn btn-primary" style="margin-top:1.5rem;">Créer mon premier cours</a>
        <?php else: ?>
          <a href="courses.php" class="btn btn-primary" style="margin-top:1.5rem;">Découvrir les cours</a>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="grid-courses animate-in">
        <?php foreach($courses as $c): ?>
          <?php if($role === 'etudiant'): 
            $pct = $c['totalChap'] > 0 ? round($c['chapTermines'] * 100 / $c['totalChap']) : 0;
          ?>
            <div class="course-card">
              <div class="course-thumb" style="background:linear-gradient(135deg,hsl(<?= ($c['idCours']*73)%360 ?>,60%,30%),hsl(<?= ($c['idCours']*73+120)%360 ?>,60%,20%));">
                <span>🎓</span>
              </div>
              <div class="course-body">
                <span class="course-badge"><?= sanitize($c['nomCategorie'] ?? 'Général') ?></span>
                <div class="course-title"><?= sanitize($c['titre']) ?></div>
                <div style="font-size:.8rem;color:var(--clr-text-muted);margin-bottom:1rem;">Par <?= sanitize($c['enseignantNom']) ?></div>
                
                <div style="margin-top:auto; margin-bottom:.8rem;">
                  <div class="progress-bar-wrap" style="height:8px; margin-bottom:.4rem;">
                    <div class="progress-bar-fill" style="width:<?= $pct ?>%;"></div>
                  </div>
                  <div style="display:flex; justify-content:space-between; font-size:.75rem; color:var(--clr-text-muted);">
                    <span><?= $pct ?>% complété</span>
                    <span><?= $c['chapTermines']??0 ?>/<?= $c['totalChap'] ?> chap.</span>
                  </div>
                </div>

                <div style="display:flex; align-items:center; justify-content:space-between; margin-top:.5rem; border-top:1px solid var(--clr-border); padding-top:1rem;">
                  <span class="badge badge-<?= $c['statut']==='actif'?'success':($c['statut']==='termine'?'primary':'muted') ?>"><?= ucfirst($c['statut']) ?></span>
                  <a href="course_detail.php?id=<?= $c['idCours'] ?>" class="btn btn-secondary btn-sm">Continuer →</a>
                </div>
              </div>
            </div>

          <?php elseif($role === 'enseignant'): ?>
            <div class="course-card">
              <div class="course-thumb" style="background:linear-gradient(135deg,hsl(<?= ($c['idCours']*61)%360 ?>,60%,35%),hsl(<?= ($c['idCours']*61+120)%360 ?>,60%,20%));">
                <span>📖</span>
              </div>
              <div class="course-body">
                <span class="course-badge"><?= sanitize($c['nomCategorie'] ?? 'Général') ?></span>
                <div class="course-title"><?= sanitize($c['titre']) ?></div>
                <div style="font-size:.8rem;color:var(--clr-text-muted);margin-bottom:.5rem;">Créé le <?= $c['dateCreation'] ?></div>
                
                <div style="display:flex; gap:1rem; font-size:.8rem; color:var(--clr-text-muted); margin-bottom:1rem;">
                  <span>👥 <strong><?= $c['nbInscrits'] ?></strong> inscrits</span>
                  <span>📚 <strong><?= $c['nbChapitres'] ?></strong> chap.</span>
                  <span>⭐ <strong><?= $c['noteMoyenne'] ?? '–' ?></strong></span>
                </div>

                <div style="display:flex; align-items:center; justify-content:space-between; margin-top:auto; border-top:1px solid var(--clr-border); padding-top:1rem; flex-wrap:wrap; gap:.5rem;">
                  <span class="badge badge-<?= $c['estPublie']?'success':'muted' ?>"><?= $c['estPublie']?'Publié':'Brouillon' ?></span>
                  <div style="display:flex; gap:.3rem;">
                    <a href="course_detail.php?id=<?= $c['idCours'] ?>" class="btn btn-secondary btn-sm">Voir</a>
                    <a href="add_chapter.php?cours=<?= $c['idCours'] ?>" class="btn btn-outline btn-sm">+ Chap.</a>
                  </div>
                </div>
              </div>
            </div>

          <?php else: // Admin ?>
            <div class="course-card">
              <div class="course-thumb" style="background:linear-gradient(135deg,hsl(<?= ($c['idCours']*41)%360 ?>,50%,30%),hsl(<?= ($c['idCours']*41+120)%360 ?>,50%,20%));">
                <span>🛠️</span>
              </div>
              <div class="course-body">
                <span class="course-badge"><?= sanitize($c['nomCategorie'] ?? 'Général') ?></span>
                <div class="course-title"><?= sanitize($c['titre']) ?></div>
                <div style="font-size:.8rem;color:var(--clr-text-muted);margin-bottom:.5rem;">Par <?= sanitize($c['enseignantNom']) ?></div>
                <div style="font-size:.8rem;color:var(--clr-text-muted);margin-bottom:1rem;">Inscrits : <strong><?= $c['nbInscrits'] ?></strong></div>

                <div style="display:flex; align-items:center; justify-content:space-between; margin-top:auto; border-top:1px solid var(--clr-border); padding-top:1rem;">
                  <span class="badge badge-<?= $c['estPublie']?'success':'muted' ?>"><?= $c['estPublie']?'Publié':'Brouillon' ?></span>
                  <a href="course_detail.php?id=<?= $c['idCours'] ?>" class="btn btn-secondary btn-sm">Gérer</a>
                </div>
              </div>
            </div>
          <?php endif; ?>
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
