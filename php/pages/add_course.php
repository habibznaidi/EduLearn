<?php
// ============================================================
//  EduLearn – Création d'un cours (Enseignant)
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();
requireRole('enseignant');

$pdo      = getDB();
$userId   = $_SESSION['user_id'];
$user     = getCurrentUser();
$initials = strtoupper(substr($user['prenom'],0,1).substr($user['nom'],0,1));

$error = $success = '';

// Récupérer toutes les catégories pour le select
$categories = $pdo->query('SELECT idCategorie, nomCategorie FROM Categorie ORDER BY nomCategorie')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre       = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $prix        = floatval($_POST['prix'] ?? 0.00);
    $dureeHeures = intval($_POST['dureeHeures'] ?? 1);
    $niveau      = $_POST['niveau'] ?? 'debutant';
    $idCategorie = intval($_POST['categorie'] ?? 0);
    $estPublie   = isset($_POST['publier']) ? 1 : 0;

    if (!$titre || !$description || !$idCategorie) {
        $error = 'Veuillez remplir tous les champs obligatoires (Titre, Description, Catégorie).';
    } elseif ($prix < 0) {
        $error = 'Le prix ne peut pas être négatif.';
    } elseif ($dureeHeures < 1) {
        $error = 'La durée estimée doit être d\'au moins 1 heure.';
    } elseif (!in_array($niveau, ['debutant', 'intermediaire', 'avance'])) {
        $error = 'Niveau sélectionné invalide.';
    } else {
        try {
            $stmt = $pdo->prepare('
                INSERT INTO Cours (titre, description, prix, dateCreation, dureeHeures, niveau, estPublie, idEnseignant, idCategorie)
                VALUES (?, ?, ?, CURDATE(), ?, ?, ?, ?, ?)
            ');
            $stmt->execute([$titre, $description, $prix, $dureeHeures, $niveau, $estPublie, $userId, $idCategorie]);
            $courseId = $pdo->lastInsertId();

            // Créer une notification pour l'instructeur
            $notifMsg = 'Votre cours "' . $titre . '" a été créé avec succès' . ($estPublie ? ' et est maintenant en ligne !' : ' en tant que brouillon.');
            $insNotif = $pdo->prepare('INSERT INTO Notification (contenu, dateNotification, estLue, idUser) VALUES (?, CURRENT_TIMESTAMP, 0, ?)');
            $insNotif->execute([$notifMsg, $userId]);

            $success = 'Cours créé avec succès !';
            header('Location: mes_cours.php');
            exit;
        } catch (Exception $e) {
            $error = 'Erreur lors de la création du cours : ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Créer un cours – EduLearn</title>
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
      <a href="add_course.php" class="active"><span class="icon">➕</span> Créer un cours</a>
      <a href="mes_cours.php"><span class="icon">📖</span> Mes cours</a>
      <a href="students.php"><span class="icon">👥</span> Mes étudiants</a>
      <a href="../actions/logout.php" style="color:var(--clr-accent)!important;margin-top:1rem;"><span class="icon">🚪</span> Déconnexion</a>
    </nav>
  </aside>

  <!-- MAIN CONTENT -->
  <main class="main-content">
    <div style="margin-bottom:2rem;">
      <h1 style="font-family:'Outfit',sans-serif;font-size:1.6rem;font-weight:800;">
        ➕ Créer un nouveau cours
      </h1>
      <p style="color:var(--clr-text-muted);">Proposez un nouveau cours à notre communauté d'étudiants</p>
    </div>

    <!-- COMPOSANT FORMULAIRE -->
    <div class="card animate-in" style="max-width:800px; margin:0 auto;">
      <?php if($error): ?>
        <div class="alert alert-error"><?= sanitize($error) ?></div>
      <?php endif; ?>
      <?php if($success): ?>
        <div class="alert alert-success"><?= sanitize($success) ?></div>
      <?php endif; ?>

      <form method="POST" action="">
        <div class="form-group">
          <label class="form-label" for="titre">Titre du cours *</label>
          <input id="titre" type="text" name="titre" class="form-control" placeholder="Ex: Maîtriser l'algorithmique avec Python" required value="<?= sanitize($_POST['titre'] ?? '') ?>" />
        </div>

        <div class="form-group">
          <label class="form-label" for="description">Description complète *</label>
          <textarea id="description" name="description" class="form-control" rows="6" placeholder="Présentez les objectifs, le contenu et le public cible de votre cours..." required style="resize:vertical; min-height:120px;"><?= sanitize($_POST['description'] ?? '') ?></textarea>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem;">
          <div class="form-group">
            <label class="form-label" for="categorie">Catégorie *</label>
            <select id="categorie" name="categorie" class="form-control" required>
              <option value="">-- Sélectionner une catégorie --</option>
              <?php foreach($categories as $cat): ?>
                <option value="<?= $cat['idCategorie'] ?>" <?= (($_POST['categorie'] ?? '') == $cat['idCategorie']) ? 'selected' : '' ?>>
                  <?= sanitize($cat['nomCategorie']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="niveau">Niveau du cours</label>
            <select id="niveau" name="niveau" class="form-control">
              <option value="debutant" <?= (($_POST['niveau'] ?? '') === 'debutant') ? 'selected' : '' ?>>🟢 Débutant</option>
              <option value="intermediaire" <?= (($_POST['niveau'] ?? '') === 'intermediaire') ? 'selected' : '' ?>>🟡 Intermédiaire</option>
              <option value="avance" <?= (($_POST['niveau'] ?? '') === 'avance') ? 'selected' : '' ?>>🔴 Avancé</option>
            </select>
          </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem;">
          <div class="form-group">
            <label class="form-label" for="prix">Prix du cours (€) - Laissez à 0.00 pour la gratuité</label>
            <input id="prix" type="number" name="prix" class="form-control" step="0.01" min="0" placeholder="0.00" value="<?= sanitize($_POST['prix'] ?? '0.00') ?>" />
          </div>

          <div class="form-group">
            <label class="form-label" for="dureeHeures">Durée estimée (Heures) *</label>
            <input id="dureeHeures" type="number" name="dureeHeures" class="form-control" min="1" placeholder="10" required value="<?= sanitize($_POST['dureeHeures'] ?? '5') ?>" />
          </div>
        </div>

        <div class="form-group" style="display:flex; align-items:center; gap:.8rem; background:var(--clr-surface2); padding:1rem; border-radius:var(--radius-sm); margin-top:1.5rem; margin-bottom:1.5rem;">
          <input type="checkbox" id="publier" name="publier" value="1" <?= isset($_POST['publier']) ? 'checked' : '' ?> style="width:18px; height:18px; cursor:pointer;" />
          <label for="publier" style="font-weight:600; cursor:pointer; font-size:.9rem;">🚀 Publier immédiatement le cours pour le rendre visible</label>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:1rem; border-top:1px solid var(--clr-border); padding-top:1.5rem;">
          <a href="mes_cours.php" class="btn btn-secondary">Annuler</a>
          <button type="submit" class="btn btn-primary">✨ Créer le cours</button>
        </div>
      </form>
    </div>
  </main>
</div>

<footer class="footer">
  <p>© 2024 EduLearn – Tous droits réservés</p>
</footer>
</body>
</html>
