<?php
// ============================================================
//  EduLearn – Gestion des utilisateurs (Administrateur)
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();
requireRole('admin');

$pdo      = getDB();
$userId   = $_SESSION['user_id'];
$user     = getCurrentUser();
$initials = strtoupper(substr($user['prenom'],0,1).substr($user['nom'],0,1));

$error = $success = '';

// Gérer la mise à jour du statut
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type']) && $_POST['action_type'] === 'update_status') {
    $targetId  = intval($_POST['user_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';

    if ($targetId === $userId) {
        $error = 'Vous ne pouvez pas modifier votre propre statut.';
    } elseif (!in_array($newStatus, ['actif', 'inactif', 'banni'])) {
        $error = 'Statut sélectionné invalide.';
    } else {
        try {
            $stmt = $pdo->prepare('UPDATE Utilisateur SET statut = ? WHERE idUser = ?');
            $stmt->execute([$newStatus, $targetId]);
            $success = 'Statut de l\'utilisateur mis à jour avec succès !';
        } catch (Exception $e) {
            $error = 'Erreur lors de la mise à jour : ' . $e->getMessage();
        }
    }
}

// Récupérer tous les utilisateurs
$allUsers = $pdo->query("
    SELECT u.*, 
           (SELECT COUNT(*) FROM Inscription WHERE idEtudiant = u.idUser) AS nbInscriptions,
           (SELECT COUNT(*) FROM Cours WHERE idEnseignant = u.idUser) AS nbCoursCrees
    FROM Utilisateur u
    ORDER BY u.dateCreation DESC, u.idUser DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Utilisateurs – EduLearn</title>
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
      <div class="sidebar-role">🔧 Administrateur</div>
    </div>
    <nav class="sidebar-nav">
      <a href="dashboard.php"><span class="icon">📊</span> Dashboard</a>
      <a href="profile.php"><span class="icon">👤</span> Mon Compte</a>
      <a href="admin_users.php" class="active"><span class="icon">👥</span> Utilisateurs</a>
      <a href="courses.php"><span class="icon">📚</span> Tous les cours</a>
      <a href="../actions/logout.php" style="color:var(--clr-accent)!important;margin-top:1rem;"><span class="icon">🚪</span> Déconnexion</a>
    </nav>
  </aside>

  <!-- MAIN CONTENT -->
  <main class="main-content">
    <div style="margin-bottom:2rem;">
      <h1 style="font-family:'Outfit',sans-serif;font-size:1.6rem;font-weight:800;">
        👥 Gestion des Utilisateurs
      </h1>
      <p style="color:var(--clr-text-muted);">Contrôlez et supervisez les comptes de la plateforme</p>
    </div>

    <!-- NOTIFICATIONS -->
    <?php if($error): ?>
      <div class="alert alert-error animate-in"><?= sanitize($error) ?></div>
    <?php endif; ?>
    <?php if($success): ?>
      <div class="alert alert-success animate-in"><?= sanitize($success) ?></div>
    <?php endif; ?>

    <!-- LISTE DES UTILISATEURS -->
    <div class="card animate-in" style="padding:1.5rem;">
      <h2 style="font-size:1.1rem;font-weight:700;margin-bottom:1.2rem;">📋 Liste des comptes inscrits (<?= count($allUsers) ?>)</h2>
      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>Utilisateur</th>
              <th>Adresse Email</th>
              <th>Rôle</th>
              <th>Activité</th>
              <th>Date de création</th>
              <th>Statut</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($allUsers as $u): ?>
              <tr>
                <td style="font-weight:600;"><?= sanitize($u['prenom'] . ' ' . $u['nom']) ?></td>
                <td style="color:var(--clr-text-muted);"><?= sanitize($u['email']) ?></td>
                <td>
                  <span class="badge badge-<?= $u['role']==='admin'?'danger':($u['role']==='enseignant'?'warning':'success') ?>">
                    <?= ucfirst($u['role']) ?>
                  </span>
                </td>
                <td style="font-size:.85rem; color:var(--clr-text-muted);">
                  <?php if($u['role'] === 'etudiant'): ?>
                    🎓 <?= $u['nbInscriptions'] ?> inscriptions
                  <?php elseif($u['role'] === 'enseignant'): ?>
                    📖 <?= $u['nbCoursCrees'] ?> cours créés
                  <?php else: ?>
                    –
                  <?php endif; ?>
                </td>
                <td style="color:var(--clr-text-muted);"><?= $u['dateCreation'] ?></td>
                <td>
                  <span class="badge badge-<?= $u['statut']==='actif'?'success':($u['statut']==='inactif'?'muted':'danger') ?>">
                    <?= ucfirst($u['statut']) ?>
                  </span>
                </td>
                <td>
                  <?php if($u['idUser'] !== $userId): ?>
                    <form method="POST" action="" style="display:inline-flex; gap:.3rem; align-items:center;">
                      <input type="hidden" name="action_type" value="update_status" />
                      <input type="hidden" name="user_id" value="<?= $u['idUser'] ?>" />
                      <select name="status" class="form-control" onchange="this.form.submit()" style="padding:.25rem .5rem; font-size:.78rem; border-radius:4px; height:auto; width:auto; display:inline-block; vertical-align:middle; background:var(--clr-surface2);">
                        <option value="actif" <?= $u['statut']==='actif'?'selected':'' ?>>Actif</option>
                        <option value="inactf" <?= $u['statut']==='inactif'?'selected':'' ?>>Inactif</option>
                        <option value="banni" <?= $u['statut']==='banni'?'selected':'' ?>>Banni</option>
                      </select>
                    </form>
                  <?php else: ?>
                    <span style="font-size:.8rem; color:var(--clr-text-dim); font-style:italic;">Vous-même</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<footer class="footer">
  <p>© 2024 EduLearn – Tous droits réservés</p>
</footer>
</body>
</html>
