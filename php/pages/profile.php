<?php
// ============================================================
//  EduLearn – Espace Mon Compte
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();

$pdo      = getDB();
$userId   = $_SESSION['user_id'];
$role     = $_SESSION['user_role'];
$user     = getCurrentUser();
$initials = strtoupper(substr($user['prenom'],0,1).substr($user['nom'],0,1));

$error = $success = '';

// Récupérer le solde si étudiant
$solde = 0.00;
if ($role === 'etudiant') {
    $stmt = $pdo->prepare('SELECT solde FROM Etudiant WHERE idEtudiant = ?');
    $stmt->execute([$userId]);
    $solde = floatval($stmt->fetchColumn() ?: 0.00);
}

// Récupérer les stats spécifiques
$stats = [];
if ($role === 'etudiant') {
    $stats['cours'] = $pdo->prepare("SELECT COUNT(*) FROM Inscription WHERE idEtudiant = ?")->execute([$userId]) ? $pdo->prepare("SELECT COUNT(*) FROM Inscription WHERE idEtudiant = ?")->execute([$userId]) : 0;
    
    // Compter inscriptions
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Inscription WHERE idEtudiant = ?");
    $stmt->execute([$userId]);
    $stats['inscriptions'] = $stmt->fetchColumn();

    // Compter certificats
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Certificat WHERE idEtudiant = ?");
    $stmt->execute([$userId]);
    $stats['certificats'] = $stmt->fetchColumn();

    // Compter quiz passés
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM ResultatQuiz WHERE idEtudiant = ?");
    $stmt->execute([$userId]);
    $stats['quiz'] = $stmt->fetchColumn();
} elseif ($role === 'enseignant') {
    // Récupérer spécialité, expérience, biographie
    $stmt = $pdo->prepare("SELECT * FROM Enseignant WHERE idEnseignant = ?");
    $stmt->execute([$userId]);
    $enseignant = $stmt->fetch();

    // Cours créés
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Cours WHERE idEnseignant = ?");
    $stmt->execute([$userId]);
    $stats['cours_crees'] = $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Mon Compte – EduLearn</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <style>
    /* Styling additionnel pour la carte de crédit interactive */
    .credit-card-wrap {
      perspective: 1000px;
      margin: 1.5rem auto;
      width: 100%;
      max-width: 350px;
      height: 200px;
    }
    .credit-card {
      width: 100%;
      height: 100%;
      position: relative;
      transform-style: preserve-3d;
      transition: transform 0.6s;
      border-radius: 16px;
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.15) 0%, rgba(255, 255, 255, 0.03) 100%);
      border: 1px solid rgba(255, 255, 255, 0.15);
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
      backdrop-filter: blur(10px);
      padding: 1.5rem;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      color: #fff;
    }
    .card-logo {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-weight: 800;
      font-family: 'Outfit', sans-serif;
      font-size: 1.2rem;
    }
    .card-chip {
      width: 40px;
      height: 30px;
      background: linear-gradient(135deg, #f1c40f, #f39c12);
      border-radius: 6px;
    }
    .card-number {
      font-size: 1.35rem;
      letter-spacing: 2px;
      font-family: monospace;
      margin: 1rem 0;
      text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
    }
    .card-footer {
      display: flex;
      justify-content: space-between;
      font-size: 0.8rem;
      text-transform: uppercase;
    }
    .card-holder-label {
      font-size: 0.65rem;
      color: rgba(255, 255, 255, 0.6);
      margin-bottom: 0.2rem;
    }
    .card-holder-name {
      font-weight: 600;
      letter-spacing: 1px;
    }
    .card-expiry-val {
      font-weight: 600;
      font-family: monospace;
      font-size: 0.9rem;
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
      <?php if($role === 'etudiant'): ?>
        <div style="margin-top:0.8rem; font-size:0.88rem; font-weight:700; color:var(--clr-secondary); background:rgba(0,212,170,.08); padding:0.4rem; border-radius:8px; border:1px solid rgba(0,212,170,.2);">
          💳 Solde : <?= number_format($solde, 2) ?> €
        </div>
      <?php endif; ?>
    </div>
    <nav class="sidebar-nav">
      <a href="dashboard.php"><span class="icon">📊</span> Dashboard</a>
      <a href="profile.php" class="active"><span class="icon">👤</span> Mon Compte</a>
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

  <!-- MAIN CONTENT -->
  <main class="main-content">
    <div style="margin-bottom:2rem;">
      <h1 style="font-family:'Outfit',sans-serif;font-size:1.6rem;font-weight:800;">
        👤 Mon Profil & Compte
      </h1>
      <p style="color:var(--clr-text-muted);">Gérez vos informations personnelles et votre portefeuille d'apprentissage</p>
    </div>

    <!-- AFFICHAGE MESSAGES D'ACTION -->
    <?php if(isset($_GET['success'])): ?>
      <div class="alert alert-success animate-in">✨ Compte rechargé avec succès ! Votre nouveau solde est à jour.</div>
    <?php endif; ?>
    <?php if(isset($_GET['error'])): ?>
      <div class="alert alert-error animate-in">⚠️ <?= sanitize($_GET['error']) ?></div>
    <?php endif; ?>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; align-items:start; flex-wrap:wrap;">
      
      <!-- CARTE D'INFORMATIONS DU COMPTE -->
      <div class="card animate-in">
        <h3 style="font-family:'Outfit',sans-serif; font-size:1.15rem; font-weight:700; margin-bottom:1.2rem; display:flex; align-items:center; gap:0.5rem;">
          <span>📝</span> Détails du compte
        </h3>
        <div style="display:flex; flex-direction:column; gap:1rem; font-size:0.92rem;">
          <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--clr-border); padding-bottom:0.6rem;">
            <span style="color:var(--clr-text-muted);">Prénom</span>
            <strong><?= sanitize($user['prenom']) ?></strong>
          </div>
          <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--clr-border); padding-bottom:0.6rem;">
            <span style="color:var(--clr-text-muted);">Nom de famille</span>
            <strong><?= sanitize($user['nom']) ?></strong>
          </div>
          <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--clr-border); padding-bottom:0.6rem;">
            <span style="color:var(--clr-text-muted);">Adresse e-mail</span>
            <strong><?= sanitize($user['email']) ?></strong>
          </div>
          <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--clr-border); padding-bottom:0.6rem;">
            <span style="color:var(--clr-text-muted);">Type de compte</span>
            <span class="badge badge-<?= $role==='admin'?'danger':($role==='enseignant'?'warning':'success') ?>">
              <?= ucfirst($role) ?>
            </span>
          </div>
          <div style="display:flex; justify-content:space-between; padding-bottom:0.6rem;">
            <span style="color:var(--clr-text-muted);">Date d'inscription</span>
            <strong><?= $user['dateCreation'] ?></strong>
          </div>
        </div>

        <?php if($role === 'enseignant' && $enseignant): ?>
          <hr style="border-color:var(--clr-border); margin:1.5rem 0;" />
          <h3 style="font-family:'Outfit',sans-serif; font-size:1rem; font-weight:700; margin-bottom:0.8rem;">Spécificités enseignant</h3>
          <p style="font-size:0.88rem; margin-bottom:0.5rem;">🎓 <strong>Spécialité :</strong> <?= sanitize($enseignant['specialite']) ?></p>
          <p style="font-size:0.88rem; margin-bottom:0.5rem;">⏱️ <strong>Expérience :</strong> <?= $enseignant['experience'] ?> ans</p>
          <p style="font-size:0.85rem; color:var(--clr-text-muted); line-height:1.5; background:var(--clr-surface2); padding:0.8rem; border-radius:8px; margin-top:0.6rem;">
            <?= sanitize($enseignant['biographie'] ?: 'Aucune biographie fournie.') ?>
          </p>
        <?php endif; ?>
      </div>

      <!-- ESPACE PORTEFEUILLE (STUDENT ONLY) -->
      <?php if($role === 'etudiant'): ?>
        <div class="card animate-in" style="background: linear-gradient(145deg, rgba(108,99,255,.05), rgba(0,212,170,.03)); border-color: rgba(108,99,255,.25);">
          <h3 style="font-family:'Outfit',sans-serif; font-size:1.15rem; font-weight:700; margin-bottom:0.2rem; display:flex; align-items:center; gap:0.5rem;">
            <span>💳</span> Portefeuille virtuel
          </h3>
          <p style="font-size:0.82rem; color:var(--clr-text-muted); margin-bottom:1rem;">Chargez votre solde pour acheter des cours ou vous abonner en un clic</p>
          
          <div style="background:rgba(255,255,255,0.03); border:1px solid var(--clr-border); border-radius:12px; padding:1.2rem; text-align:center; margin-bottom:1.5rem;">
            <div style="font-size:0.8rem; text-transform:uppercase; color:var(--clr-text-muted); letter-spacing:1px; margin-bottom:0.3rem;">Solde disponible</div>
            <div style="font-family:'Outfit',sans-serif; font-size:2.4rem; font-weight:800; color:var(--clr-secondary);">
              <?= number_format($solde, 2) ?> €
            </div>
          </div>

          <!-- CARTE BANCAIRE INTERACTIVE -->
          <div class="credit-card-wrap">
            <div class="credit-card" id="creditCard">
              <div class="card-logo">
                <span>EduPay</span>
                <div class="card-chip"></div>
              </div>
              <div class="card-number" id="cardNoPreview">•••• •••• •••• ••••</div>
              <div class="card-footer">
                <div>
                  <div class="card-holder-label">Titulaire</div>
                  <div class="card-holder-name" id="cardHolderPreview">VOTRE NOM</div>
                </div>
                <div style="text-align:right;">
                  <div class="card-holder-label">Expire</div>
                  <div class="card-expiry-val" id="cardExpiryPreview">MM/AA</div>
                </div>
              </div>
            </div>
          </div>

          <!-- FORMULAIRE DE RECHARGE -->
          <form method="POST" action="../actions/topup.php" id="topupForm">
            <div style="display:grid; grid-template-columns: 2fr 1fr; gap:0.8rem; margin-bottom:0.8rem;">
              <div class="form-group" style="margin-bottom:0;">
                <label class="form-label" for="cardNo">Numéro de carte *</label>
                <input id="cardNo" type="text" name="card_no" class="form-control" placeholder="4111 2222 3333 4444" maxlength="19" required oninput="updateCardNumber(this.value)" />
              </div>
              <div class="form-group" style="margin-bottom:0;">
                <label class="form-label" for="cardExpiry">Expiration *</label>
                <input id="cardExpiry" type="text" name="card_expiry" class="form-control" placeholder="MM/AA" maxlength="5" required oninput="updateCardExpiry(this.value)" />
              </div>
            </div>

            <div style="display:grid; grid-template-columns: 1.5fr 1fr; gap:0.8rem; margin-bottom:1.2rem;">
              <div class="form-group" style="margin-bottom:0;">
                <label class="form-label" for="cardHolder">Titulaire de la carte *</label>
                <input id="cardHolder" type="text" name="card_holder" class="form-control" placeholder="JEAN DUPONT" required oninput="updateCardHolder(this.value)" />
              </div>
              <div class="form-group" style="margin-bottom:0;">
                <label class="form-label" for="topupAmount">Montant (€) *</label>
                <input id="topupAmount" type="number" name="amount" class="form-control" min="5" max="500" value="50" step="5" required />
              </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">
              ⚡ Recharger mon portefeuille
            </button>
          </form>
        </div>
      <?php endif; ?>

    </div>
  </main>
</div>

<footer class="footer">
  <p>© 2024 EduLearn – Tous droits réservés</p>
</footer>

<script>
function updateCardNumber(val) {
  // Formater avec des espaces
  let formatted = val.replace(/\s?/g, '').replace(/(\d{4})/g, '$1 ').trim();
  document.getElementById('cardNo').value = formatted;
  document.getElementById('cardNoPreview').innerText = formatted || '•••• •••• •••• ••••';
}

function updateCardHolder(val) {
  document.getElementById('cardHolderPreview').innerText = val.toUpperCase() || 'VOTRE NOM';
}

function updateCardExpiry(val) {
  let formatted = val.replace(/\D/g, '');
  if (formatted.length >= 2) {
    formatted = formatted.substring(0, 2) + '/' + formatted.substring(2, 4);
  }
  document.getElementById('cardExpiry').value = formatted;
  document.getElementById('cardExpiryPreview').innerText = formatted || 'MM/AA';
}
</script>
</body>
</html>
