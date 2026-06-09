<?php
// ============================================================
//  EduLearn – Liste des étudiants (Enseignant)
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();
requireRole('enseignant');

$pdo      = getDB();
$userId   = $_SESSION['user_id'];
$user     = getCurrentUser();
$initials = strtoupper(substr($user['prenom'],0,1).substr($user['nom'],0,1));

// Récupérer les étudiants inscrits aux cours de cet enseignant
$stmt = $pdo->prepare("
    SELECT u.prenom, u.nom, u.email, c.titre AS coursTitre, i.dateInscription, i.statut AS statutInscription,
           i.idEtudiant, c.idCours,
           (SELECT COUNT(*) FROM Chapitre WHERE idCours = c.idCours) AS totalChap,
           (SELECT COUNT(*) FROM Progression p JOIN Chapitre ch ON ch.idChapitre = p.idChapitre WHERE ch.idCours = c.idCours AND p.idEtudiant = i.idEtudiant AND p.estTermine = 1) AS chapFaits
    FROM Inscription i
    JOIN Etudiant e ON e.idEtudiant = i.idEtudiant
    JOIN Utilisateur u ON u.idUser = e.idEtudiant
    JOIN Cours c ON c.idCours = i.idCours
    WHERE c.idEnseignant = ?
    ORDER BY i.dateInscription DESC
");
$stmt->execute([$userId]);
$students = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Mes étudiants – EduLearn</title>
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
      <div class="sidebar-role">👨‍🏫 Enseignant</div>
    </div>
    <nav class="sidebar-nav">
      <a href="dashboard.php"><span class="icon">📊</span> Dashboard</a>
      <a href="profile.php"><span class="icon">👤</span> Mon Compte</a>
      <a href="add_course.php"><span class="icon">➕</span> Créer un cours</a>
      <a href="mes_cours.php"><span class="icon">📖</span> Mes cours</a>
      <a href="students.php" class="active"><span class="icon">👥</span> Mes étudiants</a>
      <a href="../actions/logout.php" style="color:var(--clr-accent)!important;margin-top:1rem;"><span class="icon">🚪</span> Déconnexion</a>
    </nav>
  </aside>

  <!-- MAIN CONTENT -->
  <main class="main-content">
    <div style="margin-bottom:2rem;">
      <h1 style="font-family:'Outfit',sans-serif;font-size:1.6rem;font-weight:800;">
        👥 Mes étudiants inscrits
      </h1>
      <p style="color:var(--clr-text-muted);">Suivez la complétion et les métriques d'apprentissage de vos apprenants</p>
    </div>

    <!-- LISTE DES ETUDIANTS -->
    <?php if(empty($students)): ?>
      <div class="card animate-in" style="text-align:center;padding:4rem;">
        <div style="font-size:4rem;margin-bottom:1.5rem;">👥</div>
        <h3>Aucun étudiant inscrit</h3>
        <p style="color:var(--clr-text-muted);margin-top:.5rem;">
          Aucun étudiant ne s'est encore inscrit à vos cours. Continuez à promouvoir vos cours !
        </p>
        <a href="mes_cours.php" class="btn btn-primary" style="margin-top:1.5rem;">Gérer mes cours</a>
      </div>
    <?php else: ?>
      <div class="card animate-in" style="padding:1.5rem;">
        <h2 style="font-size:1.1rem;font-weight:700;margin-bottom:1.2rem;">📋 Liste des apprenants (<?= count($students) ?>)</h2>
        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>Étudiant</th>
                <th>Adresse Email</th>
                <th>Cours suivi</th>
                <th>Progression</th>
                <th>Date d'inscription</th>
                <th>Statut</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($students as $st): 
                $pct = $st['totalChap'] > 0 ? round($st['chapFaits'] * 100 / $st['totalChap']) : 0;
              ?>
                <tr>
                  <td style="font-weight:600;"><?= sanitize($st['prenom'] . ' ' . $st['nom']) ?></td>
                  <td style="color:var(--clr-text-muted);"><?= sanitize($st['email']) ?></td>
                  <td style="font-weight:500; color:var(--clr-primary);"><?= sanitize($st['coursTitre']) ?></td>
                  <td>
                    <div style="display:flex; align-items:center; gap:.5rem; max-width:180px;">
                      <div class="progress-bar-wrap" style="height:6px; flex:1;">
                        <div class="progress-bar-fill" style="width:<?= $pct ?>%;"></div>
                      </div>
                      <span style="font-size:.78rem; font-weight:700; min-width:32px; text-align:right;"><?= $pct ?>%</span>
                    </div>
                  </td>
                  <td style="color:var(--clr-text-muted);"><?= $st['dateInscription'] ?></td>
                  <td>
                    <span class="badge badge-<?= $st['statutInscription']==='actif'?'success':($st['statutInscription']==='termine'?'primary':'muted') ?>">
                      <?= ucfirst($st['statutInscription']) ?>
                    </span>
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
