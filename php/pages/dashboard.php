<?php
require_once __DIR__ . '/../config/db.php';
requireLogin();

$pdo    = getDB();
$userId = $_SESSION['user_id'];
$role   = $_SESSION['user_role'];
$user   = getCurrentUser();
$initials = strtoupper(substr($user['prenom'],0,1).substr($user['nom'],0,1));

/* ── Données selon le rôle ─── */
if($role === 'etudiant') {
    // Inscriptions & progression
    $inscriptions = $pdo->prepare("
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
    $inscriptions->execute([$userId, $userId]);
    $inscriptions = $inscriptions->fetchAll();

    // Résultats quiz
    $quizResults = $pdo->prepare("
        SELECT rq.*, q.titreQuiz, q.scoreMax, c.titre AS coursTitre
        FROM ResultatQuiz rq
        JOIN Quiz q ON q.idQuiz = rq.idQuiz
        JOIN Cours c ON c.idCours = q.idCours
        WHERE rq.idEtudiant = ?
        ORDER BY rq.datePassage DESC LIMIT 5
    ");
    $quizResults->execute([$userId]);
    $quizResults = $quizResults->fetchAll();

    // Certificats
    $certs = $pdo->prepare("
        SELECT cert.*, c.titre
        FROM Certificat cert JOIN Cours c ON c.idCours = cert.idCours
        WHERE cert.idEtudiant = ?
    ");
    $certs->execute([$userId]);
    $certs = $certs->fetchAll();

    // Notifs
    $notifs = $pdo->prepare("SELECT * FROM Notification WHERE idUser=? ORDER BY dateNotification DESC LIMIT 5");
    $notifs->execute([$userId]);
    $notifs = $notifs->fetchAll();

} elseif($role === 'enseignant') {
    // Mes cours
    $mesCours = $pdo->prepare("
        SELECT c.*,
               COUNT(DISTINCT i.idInscription) AS nbInscrits,
               COUNT(DISTINCT ch.idChapitre)   AS nbChapitres,
               ROUND(AVG(a.note),1)            AS noteMoyenne,
               ROUND(SUM(p.montant),2)         AS revenus
        FROM Cours c
        LEFT JOIN Inscription i ON i.idCours = c.idCours
        LEFT JOIN Chapitre ch   ON ch.idCours = c.idCours
        LEFT JOIN Avis a        ON a.idCours  = c.idCours
        LEFT JOIN Paiement p    ON p.idInscription = i.idInscription AND p.statut = 'valide'
        WHERE c.idEnseignant = ?
        GROUP BY c.idCours ORDER BY c.dateCreation DESC
    ");
    $mesCours->execute([$userId]);
    $mesCours = $mesCours->fetchAll();

    // Stat globales enseignant
    $enStats = $pdo->prepare("
        SELECT
            COUNT(DISTINCT c.idCours)          AS nbCours,
            COUNT(DISTINCT i.idInscription)    AS nbInscrits,
            COUNT(DISTINCT cert.idCertificat)  AS nbCertificats,
            ROUND(SUM(p.montant),2)            AS revenus
        FROM Cours c
        LEFT JOIN Inscription i ON i.idCours = c.idCours
        LEFT JOIN Certificat cert ON cert.idCours = c.idCours
        LEFT JOIN Paiement p ON p.idInscription = i.idInscription AND p.statut='valide'
        WHERE c.idEnseignant = ?
    ");
    $enStats->execute([$userId]);
    $enStats = $enStats->fetch();

} elseif($role === 'admin') {
    // Stats globales admin
    $adminStats = $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM Utilisateur)                         AS nbUsers,
            (SELECT COUNT(*) FROM Etudiant)                            AS nbEtudiants,
            (SELECT COUNT(*) FROM Enseignant)                          AS nbEnseignants,
            (SELECT COUNT(*) FROM Cours WHERE estPublie=1)             AS nbCours,
            (SELECT COUNT(*) FROM Inscription WHERE statut='actif')    AS nbInscriptions,
            (SELECT ROUND(SUM(montant),2) FROM Paiement WHERE statut='valide') AS revenus,
            (SELECT COUNT(*) FROM Certificat)                          AS nbCertificats
    ")->fetch();

    $allUsers = $pdo->query("
        SELECT u.*, e.idEtudiant, en.idEnseignant
        FROM Utilisateur u
        LEFT JOIN Etudiant e ON e.idEtudiant = u.idUser
        LEFT JOIN Enseignant en ON en.idEnseignant = u.idUser
        ORDER BY u.dateCreation DESC LIMIT 10
    ")->fetchAll();

    // Top 5 des cours les plus populaires
    $topCourses = $pdo->query("
        SELECT c.idCours, c.titre, cat.nomCategorie, CONCAT(u.prenom, ' ', u.nom) AS enseignantNom, COUNT(i.idInscription) AS nbInscrits, IFNULL(SUM(p.montant), 0) AS totalRevenus
        FROM Cours c
        LEFT JOIN Categorie cat ON cat.idCategorie = c.idCategorie
        JOIN Enseignant en ON en.idEnseignant = c.idEnseignant
        JOIN Utilisateur u ON u.idUser = en.idEnseignant
        LEFT JOIN Inscription i ON i.idCours = c.idCours
        LEFT JOIN Paiement p ON p.idInscription = i.idInscription AND p.statut = 'valide'
        GROUP BY c.idCours
        ORDER BY nbInscrits DESC, totalRevenus DESC
        LIMIT 5
    ")->fetchAll();

    // Répartition par catégorie
    $categoriesStats = $pdo->query("
        SELECT cat.nomCategorie, COUNT(i.idInscription) AS nbInscrits
        FROM Categorie cat
        LEFT JOIN Cours c ON c.idCategorie = cat.idCategorie
        LEFT JOIN Inscription i ON i.idCours = c.idCours
        GROUP BY cat.idCategorie
        ORDER BY nbInscrits DESC
    ")->fetchAll();

    // Répartition des abonnements
    $subStats = $pdo->query("
        SELECT typeAbonnement, COUNT(*) AS total
        FROM Inscription
        GROUP BY typeAbonnement
    ")->fetchAll();
}

$levelLabel = ['debutant'=>'Débutant','intermediaire'=>'Intermédiaire','avance'=>'Avancé'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Dashboard – EduLearn</title>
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
      <a href="dashboard.php" class="active"><span class="icon">📊</span> Dashboard</a>
      <a href="profile.php"><span class="icon">👤</span> Mon Compte</a>
      <?php if($role==='etudiant'): ?>
        <a href="courses.php"><span class="icon">📚</span> Explorer les cours</a>
        <a href="mes_cours.php"><span class="icon">🎓</span> Mes cours</a>
        <a href="mes_quiz.php"><span class="icon">📝</span> Mes quiz</a>
        <a href="mes_certificats.php"><span class="icon">🏆</span> Certificats</a>
        <a href="favoris.php"><span class="icon">❤️</span> Favoris</a>
      <?php elseif($role==='enseignant'): ?>
        <a href="add_course.php"><span class="icon">➕</span> Créer un cours</a>
        <a href="mes_cours.php"><span class="icon">📖</span> Mes cours</a>
        <a href="students.php"><span class="icon">👥</span> Mes étudiants</a>
      <?php elseif($role==='admin'): ?>
        <a href="admin_users.php"><span class="icon">👥</span> Utilisateurs</a>
        <a href="courses.php"><span class="icon">📚</span> Tous les cours</a>
      <?php endif; ?>
      <a href="../actions/logout.php" style="color:var(--clr-accent)!important;margin-top:1rem;"><span class="icon">🚪</span> Déconnexion</a>
    </nav>
  </aside>

  <!-- MAIN -->
  <main class="main-content">
    <div style="margin-bottom:2rem;">
      <h1 style="font-family:'Outfit',sans-serif;font-size:1.6rem;font-weight:800;">
        Bonjour, <?= sanitize($user['prenom']) ?> 👋
      </h1>
      <p style="color:var(--clr-text-muted);">Voici un aperçu de votre activité sur EduLearn</p>
    </div>

    <!-- ===================== ÉTUDIANT ===================== -->
    <?php if($role==='etudiant'): ?>

    <!-- Stats étudiant -->
    <div class="grid-stats" style="margin-bottom:2rem;">
      <div class="stat-card">
        <div class="stat-icon">📚</div>
        <div><div class="stat-val"><?= count($inscriptions) ?></div><div class="stat-lbl">Cours suivis</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">📝</div>
        <div><div class="stat-val"><?= count($quizResults) ?></div><div class="stat-lbl">Quiz passés</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">🏆</div>
        <div><div class="stat-val"><?= count($certs) ?></div><div class="stat-lbl">Certificats</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">🔔</div>
        <div><div class="stat-val"><?= count(array_filter($notifs, fn($n)=>!$n['estLue'])) ?></div><div class="stat-lbl">Notifs non lues</div></div>
      </div>
    </div>

    <!-- Mes cours en cours -->
    <div class="card" style="margin-bottom:1.5rem;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.2rem;">
        <h2 style="font-size:1.1rem;font-weight:700;">📚 Mes cours en cours</h2>
        <a href="courses.php" class="btn btn-primary btn-sm">+ Trouver un cours</a>
      </div>
      <?php if(empty($inscriptions)): ?>
        <div style="text-align:center;padding:2rem;color:var(--clr-text-muted);">
          <div style="font-size:3rem;margin-bottom:1rem;">📭</div>
          <p>Vous n'êtes inscrit à aucun cours.<br><a href="courses.php" style="color:var(--clr-primary);">Explorer les cours →</a></p>
        </div>
      <?php else: ?>
        <div style="display:grid;gap:1rem;">
          <?php foreach($inscriptions as $ins):
            $pct = $ins['totalChap'] > 0 ? round($ins['chapTermines'] * 100 / $ins['totalChap']) : 0;
          ?>
          <div style="background:var(--clr-surface2);border-radius:var(--radius-sm);padding:1rem;display:flex;gap:1rem;align-items:center;">
            <div style="font-size:2rem;">📖</div>
            <div style="flex:1;min-width:0;">
              <div style="font-weight:700;margin-bottom:.2rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= sanitize($ins['titre']) ?></div>
              <div style="font-size:.8rem;color:var(--clr-text-muted);margin-bottom:.5rem;">Par <?= sanitize($ins['enseignantNom']) ?> · <?= $ins['dureeHeures'] ?>h</div>
              <div class="progress-bar-wrap">
                <div class="progress-bar-fill" style="width:<?= $pct ?>%;"></div>
              </div>
              <div style="font-size:.75rem;color:var(--clr-text-muted);margin-top:.3rem;"><?= $pct ?>% terminé · <?= $ins['chapTermines']??0 ?>/<?= $ins['totalChap'] ?> chapitres</div>
            </div>
            <div style="text-align:right;flex-shrink:0;">
              <span class="badge badge-<?= $ins['statut']==='actif'?'success':($ins['statut']==='termine'?'primary':'muted') ?>"><?= $ins['statut'] ?></span>
              <br><a href="course_detail.php?id=<?= $ins['idCours'] ?>" class="btn btn-secondary btn-sm" style="margin-top:.5rem;">Continuer →</a>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Résultats quiz -->
    <?php if(!empty($quizResults)): ?>
    <div class="card" style="margin-bottom:1.5rem;">
      <h2 style="font-size:1.1rem;font-weight:700;margin-bottom:1.2rem;">📝 Derniers résultats quiz</h2>
      <div class="table-wrapper">
        <table>
          <thead><tr><th>Quiz</th><th>Cours</th><th>Score</th><th>%</th><th>Date</th></tr></thead>
          <tbody>
          <?php foreach($quizResults as $qr):
            $pct = round($qr['score']*100/$qr['scoreMax']);
          ?>
          <tr>
            <td style="font-weight:600;"><?= sanitize($qr['titreQuiz']) ?></td>
            <td style="color:var(--clr-text-muted);"><?= sanitize($qr['coursTitre']) ?></td>
            <td><strong><?= $qr['score'] ?></strong>/<?= $qr['scoreMax'] ?></td>
            <td><span class="badge badge-<?= $pct>=70?'success':'danger' ?>"><?= $pct ?>%</span></td>
            <td style="color:var(--clr-text-muted);"><?= $qr['datePassage'] ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

    <!-- Certificats -->
    <?php if(!empty($certs)): ?>
    <div class="card" style="margin-bottom:1.5rem;">
      <h2 style="font-size:1.1rem;font-weight:700;margin-bottom:1.2rem;">🏆 Mes certificats</h2>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:1rem;">
        <?php foreach($certs as $c): ?>
        <div style="background:linear-gradient(135deg,rgba(108,99,255,.15),rgba(255,215,0,.1));border:1px solid rgba(255,215,0,.3);border-radius:var(--radius-sm);padding:1.2rem;text-align:center;">
          <div style="font-size:2.5rem;margin-bottom:.5rem;">🏆</div>
          <div style="font-weight:700;margin-bottom:.3rem;"><?= sanitize($c['titre']) ?></div>
          <div style="font-size:.75rem;color:var(--clr-gold);"><?= $c['dateObtention'] ?></div>
          <div style="font-size:.7rem;color:var(--clr-text-dim);margin-top:.4rem;"><?= $c['codeVerification'] ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Notifications -->
    <?php if(!empty($notifs)): ?>
    <div class="card">
      <h2 style="font-size:1.1rem;font-weight:700;margin-bottom:1.2rem;">🔔 Notifications</h2>
      <?php foreach($notifs as $n): ?>
      <div style="display:flex;gap:.8rem;padding:.8rem;border-radius:var(--radius-sm);background:<?= $n['estLue']?'transparent':'rgba(108,99,255,.08)' ?>;margin-bottom:.5rem;">
        <div style="font-size:1.2rem;flex-shrink:0;"><?= $n['estLue'] ? '📭' : '🔔' ?></div>
        <div>
          <div style="font-size:.88rem;"><?= sanitize($n['contenu']) ?></div>
          <div style="font-size:.75rem;color:var(--clr-text-muted);margin-top:.2rem;"><?= $n['dateNotification'] ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- ===================== ENSEIGNANT ===================== -->
    <?php elseif($role==='enseignant'): ?>

    <div class="grid-stats" style="margin-bottom:2rem;">
      <div class="stat-card"><div class="stat-icon">📚</div><div><div class="stat-val"><?= $enStats['nbCours'] ?></div><div class="stat-lbl">Cours créés</div></div></div>
      <div class="stat-card"><div class="stat-icon">👥</div><div><div class="stat-val"><?= $enStats['nbInscrits'] ?></div><div class="stat-lbl">Étudiants</div></div></div>
      <div class="stat-card"><div class="stat-icon">💰</div><div><div class="stat-val"><?= number_format($enStats['revenus']??0,2) ?>€</div><div class="stat-lbl">Revenus</div></div></div>
      <div class="stat-card"><div class="stat-icon">🏆</div><div><div class="stat-val"><?= $enStats['nbCertificats'] ?></div><div class="stat-lbl">Certificats</div></div></div>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.2rem;">
      <h2 style="font-size:1.1rem;font-weight:700;">📖 Mes cours</h2>
      <a href="add_course.php" class="btn btn-primary btn-sm">➕ Nouveau cours</a>
    </div>

    <?php if(empty($mesCours)): ?>
      <div class="card" style="text-align:center;padding:3rem;">
        <div style="font-size:3rem;margin-bottom:1rem;">📭</div>
        <p>Vous n'avez pas encore créé de cours.</p>
        <a href="add_course.php" class="btn btn-primary" style="margin-top:1rem;">Créer mon premier cours</a>
      </div>
    <?php else: ?>
      <div class="table-wrapper">
        <table>
          <thead><tr><th>Cours</th><th>Inscrits</th><th>Chapitres</th><th>Note</th><th>Revenus</th><th>Statut</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach($mesCours as $c): ?>
          <tr>
            <td style="font-weight:600;"><?= sanitize($c['titre']) ?></td>
            <td><?= $c['nbInscrits'] ?></td>
            <td><?= $c['nbChapitres'] ?></td>
            <td><?= $c['noteMoyenne'] ? '⭐ '.$c['noteMoyenne'] : '–' ?></td>
            <td><?= number_format($c['revenus']??0,2) ?>€</td>
            <td><span class="badge badge-<?= $c['estPublie']?'success':'muted' ?>"><?= $c['estPublie']?'Publié':'Brouillon' ?></span></td>
            <td style="display:flex;gap:.5rem;">
              <a href="course_detail.php?id=<?= $c['idCours'] ?>" class="btn btn-secondary btn-sm">Voir</a>
              <a href="add_chapter.php?cours=<?= $c['idCours'] ?>" class="btn btn-outline btn-sm">+ Chapitre</a>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <!-- ===================== ADMIN ===================== -->
    <?php elseif($role==='admin'): ?>

    <div class="grid-stats" style="margin-bottom:2rem;">
      <div class="stat-card"><div class="stat-icon">👥</div><div><div class="stat-val"><?= $adminStats['nbUsers'] ?></div><div class="stat-lbl">Utilisateurs</div></div></div>
      <div class="stat-card"><div class="stat-icon">👩‍🎓</div><div><div class="stat-val"><?= $adminStats['nbEtudiants'] ?></div><div class="stat-lbl">Étudiants</div></div></div>
      <div class="stat-card"><div class="stat-icon">👨‍🏫</div><div><div class="stat-val"><?= $adminStats['nbEnseignants'] ?></div><div class="stat-lbl">Enseignants</div></div></div>
      <div class="stat-card"><div class="stat-icon">📚</div><div><div class="stat-val"><?= $adminStats['nbCours'] ?></div><div class="stat-lbl">Cours</div></div></div>
      <div class="stat-card"><div class="stat-icon">📋</div><div><div class="stat-val"><?= $adminStats['nbInscriptions'] ?></div><div class="stat-lbl">Inscriptions</div></div></div>
      <div class="stat-card"><div class="stat-icon">💰</div><div><div class="stat-val"><?= number_format($adminStats['revenus']??0,2) ?>€</div><div class="stat-lbl">Revenus</div></div></div>
    </div>

    <div style="display:grid; grid-template-columns: 1.5fr 1fr; gap:1.5rem; margin-bottom:1.5rem; align-items:start; flex-wrap:wrap;">
      
      <!-- Top 5 cours -->
      <div class="card">
        <h2 style="font-size:1.15rem; font-weight:700; margin-bottom:1.2rem; display:flex; align-items:center; gap:0.5rem;">
          <span>📈</span> Cours les plus populaires & performants
        </h2>
        <div class="table-wrapper">
          <table style="font-size:0.88rem;">
            <thead>
              <tr>
                <th>Cours</th>
                <th>Catégorie</th>
                <th>Auteur</th>
                <th style="text-align:center;">Inscrits</th>
                <th style="text-align:right;">Revenus</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($topCourses as $tc): ?>
              <tr>
                <td style="font-weight:600;"><?= sanitize($tc['titre']) ?></td>
                <td><span class="badge badge-primary" style="font-size:0.75rem;"><?= sanitize($tc['nomCategorie'] ?? 'Général') ?></span></td>
                <td><?= sanitize($tc['enseignantNom']) ?></td>
                <td style="text-align:center; font-weight:700;"><?= $tc['nbInscrits'] ?></td>
                <td style="text-align:right; font-weight:700; color:var(--clr-secondary);"><?= number_format($tc['totalRevenus'], 2) ?> €</td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Répartition Catégories & Abonnements -->
      <div style="display:flex; flex-direction:column; gap:1.5rem;">
        
        <!-- Catégories -->
        <div class="card">
          <h2 style="font-size:1.1rem; font-weight:700; margin-bottom:1rem; display:flex; align-items:center; gap:0.5rem;">
            <span>🍰</span> Part par Catégorie
          </h2>
          <?php
            $totalCatInscrits = array_sum(array_column($categoriesStats, 'nbInscrits')) ?: 1;
            foreach ($categoriesStats as $cStat):
              $pct = round($cStat['nbInscrits'] * 100 / $totalCatInscrits);
          ?>
            <div style="margin-bottom:0.8rem;">
              <div style="display:flex; justify-content:space-between; font-size:0.82rem; margin-bottom:0.25rem;">
                <strong><?= sanitize($cStat['nomCategorie']) ?></strong>
                <span style="color:var(--clr-text-muted);"><?= $cStat['nbInscrits'] ?> inscrit(s) (<?= $pct ?>%)</span>
              </div>
              <div class="progress-bar-wrap" style="height:6px;">
                <div class="progress-bar-fill" style="width: <?= $pct ?>%;"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Abonnements -->
        <div class="card">
          <h2 style="font-size:1.1rem; font-weight:700; margin-bottom:1rem; display:flex; align-items:center; gap:0.5rem;">
            <span>💳</span> Formules d'Inscriptions
          </h2>
          <div style="display:flex; justify-content:space-around; align-items:center; text-align:center; padding:0.5rem 0;">
            <?php
              $plansTrans = ['unique' => 'Achat Unique 🏷️', 'mensuel' => 'Mensuel 📅', 'annuel' => 'Annuel 🌟'];
              foreach ($subStats as $sStat):
            ?>
              <div>
                <div style="font-size:1.5rem; font-weight:800; color:var(--clr-primary);"><?= $sStat['total'] ?></div>
                <div style="font-size:0.75rem; color:var(--clr-text-muted); margin-top:0.2rem;"><?= $plansTrans[$sStat['typeAbonnement']] ?? $sStat['typeAbonnement'] ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

      </div>

    </div>

    <div class="card">
      <h2 style="font-size:1.1rem;font-weight:700;margin-bottom:1.2rem; display:flex; align-items:center; gap:0.5rem;">
        <span>👥</span> Derniers utilisateurs inscrits
      </h2>
      <div class="table-wrapper">
        <table>
          <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Date</th></tr></thead>
          <tbody>
          <?php foreach($allUsers as $u): ?>
          <tr>
            <td style="font-weight:600;"><?= sanitize($u['prenom'].' '.$u['nom']) ?></td>
            <td style="color:var(--clr-text-muted);"><?= sanitize($u['email']) ?></td>
            <td><span class="badge badge-<?= $u['role']==='admin'?'danger':($u['role']==='enseignant'?'warning':'success') ?>"><?= $u['role'] ?></span></td>
            <td><span class="badge badge-<?= $u['statut']==='actif'?'success':'danger' ?>"><?= $u['statut'] ?></span></td>
            <td style="color:var(--clr-text-muted);"><?= $u['dateCreation'] ?></td>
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
