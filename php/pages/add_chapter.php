<?php
// ============================================================
//  EduLearn – Ajout de chapitres (Enseignant)
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();
requireRole('enseignant');

$pdo      = getDB();
$userId   = $_SESSION['user_id'];
$user     = getCurrentUser();
$initials = strtoupper(substr($user['prenom'],0,1).substr($user['nom'],0,1));

$courseId = intval($_GET['cours'] ?? 0);
if (!$courseId) {
    header('Location: mes_cours.php');
    exit;
}

// Vérifier que le cours appartient bien à cet enseignant
$stmtCourse = $pdo->prepare('SELECT * FROM Cours WHERE idCours = ? AND idEnseignant = ?');
$stmtCourse->execute([$courseId, $userId]);
$course = $stmtCourse->fetch();

if (!$course) {
    header('Location: mes_cours.php');
    exit;
}

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre    = trim($_POST['titreChapitre'] ?? '');
    $contenu  = trim($_POST['contenu'] ?? '');
    $dureeMin = intval($_POST['dureeMin'] ?? 10);

    if (!$titre || !$contenu) {
        $error = 'Veuillez remplir tous les champs obligatoires (Titre et Contenu).';
    } elseif ($dureeMin < 1) {
        $error = 'La durée estimée doit être d\'au moins 1 minute.';
    } else {
        try {
            // Obtenir le prochain numéro d'ordre
            $stmtOrder = $pdo->prepare('SELECT IFNULL(MAX(ordreChapitre), 0) + 1 AS nextOrdre FROM Chapitre WHERE idCours = ?');
            $stmtOrder->execute([$courseId]);
            $ordre = intval($stmtOrder->fetch()['nextOrdre']);

            $ins = $pdo->prepare('
                INSERT INTO Chapitre (titreChapitre, contenu, ordreChapitre, dureeMin, idCours)
                VALUES (?, ?, ?, ?, ?)
            ');
            $ins->execute([$titre, $contenu, $ordre, $dureeMin, $courseId]);

            // Mettre à jour la durée totale du cours (somme des minutes convertie en heures)
            $stmtSum = $pdo->prepare('SELECT SUM(dureeMin) AS totalMin FROM Chapitre WHERE idCours = ?');
            $stmtSum->execute([$courseId]);
            $totalMin = intval($stmtSum->fetch()['totalMin']);
            $totalHours = max(1, round($totalMin / 60));

            $updCourse = $pdo->prepare('UPDATE Cours SET dureeHeures = ? WHERE idCours = ?');
            $updCourse->execute([$totalHours, $courseId]);

            $success = 'Le chapitre a été ajouté avec succès !';
            $_POST = []; // Réinitialiser le formulaire
        } catch (Exception $e) {
            $error = 'Erreur lors de l\'ajout du chapitre : ' . $e->getMessage();
        }
    }
}

// Récupérer la liste des chapitres déjà existants pour ce cours
$stmtChaps = $pdo->prepare('SELECT * FROM Chapitre WHERE idCours = ? ORDER BY ordreChapitre');
$stmtChaps->execute([$courseId]);
$chapters = $stmtChaps->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Ajouter un chapitre – EduLearn</title>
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
      <a href="add_course.php"><span class="icon">➕</span> Créer un cours</a>
      <a href="mes_cours.php" class="active"><span class="icon">📖</span> Mes cours</a>
      <a href="students.php"><span class="icon">👥</span> Mes étudiants</a>
      <a href="../actions/logout.php" style="color:var(--clr-accent)!important;margin-top:1rem;"><span class="icon">🚪</span> Déconnexion</a>
    </nav>
  </aside>

  <!-- MAIN CONTENT -->
  <main class="main-content">
    <div style="margin-bottom:2rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
      <div>
        <h1 style="font-family:'Outfit',sans-serif;font-size:1.6rem;font-weight:800;">
          📚 Gérer les chapitres de : <span style="color:var(--clr-primary);"><?= sanitize($course['titre']) ?></span>
        </h1>
        <p style="color:var(--clr-text-muted);">Ajoutez et organisez le contenu pédagogique de votre cours</p>
      </div>
      <a href="mes_cours.php" class="btn btn-secondary btn-sm">← Retour à mes cours</a>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:2rem;" class="animate-in">
      <!-- FORMULAIRE D'AJOUT -->
      <div>
        <div class="card">
          <h2 style="font-size:1.1rem; font-weight:700; margin-bottom:1.2rem;">➕ Nouveau chapitre</h2>
          
          <?php if($error): ?>
            <div class="alert alert-error"><?= sanitize($error) ?></div>
          <?php endif; ?>
          <?php if($success): ?>
            <div class="alert alert-success"><?= sanitize($success) ?></div>
          <?php endif; ?>

          <form method="POST" action="">
            <div class="form-group">
              <label class="form-label" for="titreChapitre">Titre du chapitre *</label>
              <input id="titreChapitre" type="text" name="titreChapitre" class="form-control" placeholder="Ex: Chapitre 1 : Introduction théorique" required value="<?= sanitize($_POST['titreChapitre'] ?? '') ?>" />
            </div>

            <div class="form-group">
              <label class="form-label" for="dureeMin">Durée de lecture / visionnage (Minutes) *</label>
              <input id="dureeMin" type="number" name="dureeMin" class="form-control" min="1" required placeholder="15" value="<?= sanitize($_POST['dureeMin'] ?? '15') ?>" />
            </div>

            <div class="form-group">
              <label class="form-label" for="contenu">Contenu pédagogique (Texte, code, markdown...) *</label>
              <textarea id="contenu" name="contenu" class="form-control" rows="8" placeholder="Écrivez le contenu du chapitre ici..." required style="resize:vertical; min-height:150px;"><?= sanitize($_POST['contenu'] ?? '') ?></textarea>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:.8rem; border-top:1px solid var(--clr-border); padding-top:1.2rem; margin-top:1rem;">
              <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">✨ Ajouter le chapitre</button>
            </div>
          </form>
        </div>
      </div>

      <!-- LISTE DES CHAPITRES EXISTANTS -->
      <div>
        <div class="card">
          <h2 style="font-size:1.1rem; font-weight:700; margin-bottom:1.2rem;">📖 Structure actuelle du cours</h2>
          
          <?php if(empty($chapters)): ?>
            <div style="text-align:center; padding:3rem; color:var(--clr-text-muted);">
              <div style="font-size:3rem; margin-bottom:1rem;">📭</div>
              <p>Aucun chapitre n'a encore été ajouté à ce cours.</p>
            </div>
          <?php else: ?>
            <div style="display:flex; flex-direction:column; gap:.8rem;">
              <?php foreach($chapters as $idx => $ch): ?>
                <div style="background:var(--clr-surface2); border-radius:var(--radius-sm); padding:1rem; display:flex; gap:1rem; align-items:center;">
                  <div style="width:32px; height:32px; border-radius:50%; background:var(--grad-primary); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:.85rem; flex-shrink:0;">
                    <?= $ch['ordreChapitre'] ?>
                  </div>
                  <div style="flex:1; min-width:0;">
                    <div style="font-weight:600; font-size:.9rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                      <?= sanitize($ch['titreChapitre']) ?>
                    </div>
                    <div style="font-size:.78rem; color:var(--clr-text-muted);">
                      ⏱ <?= $ch['dureeMin'] ?> min
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>
</div>

<footer class="footer">
  <p>© 2024 EduLearn – Tous droits réservés</p>
</footer>
</body>
</html>
