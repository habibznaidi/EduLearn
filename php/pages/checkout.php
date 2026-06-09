<?php
// ============================================================
//  EduLearn – Tunnel de Paiement et Inscription
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();
requireRole('etudiant');

$pdo      = getDB();
$userId   = $_SESSION['user_id'];
$courseId = intval($_GET['cours'] ?? 0);

if (!$courseId) {
    header('Location: ' . SITE_URL . '/pages/courses.php');
    exit;
}

// Récupérer les détails du cours
$stmt = $pdo->prepare('SELECT c.*, CONCAT(u.prenom, " ", u.nom) AS enseignantNom FROM Cours c JOIN Enseignant en ON en.idEnseignant = c.idEnseignant JOIN Utilisateur u ON u.idUser = en.idEnseignant WHERE c.idCours = ? AND c.estPublie = 1');
$stmt->execute([$courseId]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: ' . SITE_URL . '/pages/courses.php');
    exit;
}

// Vérifier si déjà inscrit
$chk = $pdo->prepare('SELECT idInscription FROM Inscription WHERE idEtudiant = ? AND idCours = ?');
$chk->execute([$userId, $courseId]);
$existing = $chk->fetch();

if ($existing) {
    header('Location: ' . SITE_URL . '/pages/course_detail.php?id=' . $courseId);
    exit;
}

// Récupérer le solde actuel de l'étudiant
$stmt = $pdo->prepare('SELECT solde FROM Etudiant WHERE idEtudiant = ?');
$stmt->execute([$userId]);
$solde = floatval($stmt->fetchColumn() ?: 0.00);

$initials = strtoupper(substr($_SESSION['user_nom'] ?? 'EL', 0, 2));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Finaliser l'inscription – EduLearn</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <style>
    .payment-option-card {
      border: 2px solid var(--clr-border);
      border-radius: 12px;
      padding: 1.2rem;
      cursor: pointer;
      transition: all var(--transition);
      background: var(--clr-surface);
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .payment-option-card:hover {
      border-color: var(--clr-primary-h);
      transform: translateY(-2px);
    }
    .payment-option-card.selected {
      border-color: var(--clr-primary);
      background: rgba(108, 99, 255, 0.15);
    }
    .method-card {
      border: 1px solid var(--clr-border);
      border-radius: 10px;
      padding: 1rem;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 0.8rem;
      background: var(--clr-surface2);
      transition: all var(--transition);
    }
    .method-card.selected {
      border-color: var(--clr-secondary);
      background: rgba(0, 212, 170, 0.08);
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

<div class="container" style="max-width: 960px; padding: 2.5rem 1rem;">
  <div style="margin-bottom: 2rem;">
    <h1 style="font-family:'Outfit',sans-serif; font-size:1.8rem; font-weight:800;">🚀 Finaliser votre inscription</h1>
    <p style="color:var(--clr-text-muted);">Choisissez votre formule et votre méthode de règlement sécurisé</p>
  </div>

  <div style="display:grid; grid-template-columns: 1.2fr 1fr; gap: 2rem; align-items: start; flex-wrap:wrap;">
    
    <!-- COLONNE CHOIX -->
    <div>
      <form method="POST" action="../actions/enroll.php?cours=<?= $courseId ?>" id="checkoutForm">
        
        <!-- 1. FORMULE D'INSCRIPTION -->
        <div class="card" style="margin-bottom: 1.5rem;">
          <h3 style="font-family:'Outfit',sans-serif; font-size:1.1rem; font-weight:700; margin-bottom:1.2rem;">📊 1. Choisissez votre formule</h3>
          
          <?php if ($course['prix'] == 0): ?>
            <div class="payment-option-card selected" onclick="selectPlan('unique', 0)">
              <div style="display:flex; justify-content:space-between; font-weight:700; margin-bottom:0.3rem;">
                <span>Accès Gratuit</span>
                <span style="color:var(--clr-secondary);">0.00 €</span>
              </div>
              <p style="font-size:0.8rem; color:var(--clr-text-muted);">Cours ouvert à tous les étudiants de la plateforme.</p>
              <input type="radio" name="plan" value="unique" checked style="display:none;" />
            </div>
          <?php else: ?>
            <div style="display:grid; grid-template-columns: 1fr; gap:0.8rem;">
              <!-- Option Achat Unique -->
              <label style="display:block; cursor:pointer;">
                <input type="radio" name="plan" value="unique" checked onclick="selectPlan('unique', <?= $course['prix'] ?>)" style="display:none;" />
                <div class="payment-option-card selected" id="card-plan-unique">
                  <div style="display:flex; justify-content:space-between; font-weight:700; margin-bottom:0.3rem;">
                    <span>Achat unique</span>
                    <span style="color:var(--clr-primary);"><?= number_format($course['prix'], 2) ?> €</span>
                  </div>
                  <p style="font-size:0.78rem; color:var(--clr-text-muted);">Accès illimité à vie à ce cours uniquement.</p>
                </div>
              </label>

              <!-- Option Mensuelle -->
              <label style="display:block; cursor:pointer;">
                <input type="radio" name="plan" value="mensuel" onclick="selectPlan('mensuel', 9.99)" style="display:none;" />
                <div class="payment-option-card" id="card-plan-mensuel">
                  <div style="display:flex; justify-content:space-between; font-weight:700; margin-bottom:0.3rem;">
                    <span>Mensuel récurrent</span>
                    <span style="color:var(--clr-primary);">9.99 € / mois</span>
                  </div>
                  <p style="font-size:0.78rem; color:var(--clr-text-muted);">Abonnement résiliable à tout moment. Accédez à tous nos cours payants.</p>
                </div>
              </label>

              <!-- Option Annuelle -->
              <label style="display:block; cursor:pointer;">
                <input type="radio" name="plan" value="annuel" onclick="selectPlan('annuel', 79.99)" style="display:none;" />
                <div class="payment-option-card" id="card-plan-annuel">
                  <div style="display:flex; justify-content:space-between; font-weight:700; margin-bottom:0.3rem;">
                    <span>Annuel récurrent 🌟</span>
                    <span style="color:var(--clr-primary);">79.99 € / an</span>
                  </div>
                  <p style="font-size:0.78rem; color:var(--clr-text-muted);">Accès complet pendant 1 an. Économisez plus de 30% par rapport à l'offre mensuelle.</p>
                </div>
              </label>
            </div>
          <?php endif; ?>
        </div>

        <!-- 2. MODE DE RÈGLEMENT -->
        <?php if ($course['prix'] > 0): ?>
          <div class="card" style="margin-bottom: 1.5rem;">
            <h3 style="font-family:'Outfit',sans-serif; font-size:1.1rem; font-weight:700; margin-bottom:1.2rem;">💳 2. Choisissez le mode de paiement</h3>
            
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:0.8rem; margin-bottom:1.2rem;">
              <label style="cursor:pointer;">
                <input type="radio" name="payment_method" value="solde" checked onclick="selectMethod('solde')" style="display:none;" />
                <div class="method-card selected" id="method-solde">
                  <span>💼</span>
                  <div>
                    <div style="font-weight:700; font-size:0.88rem;">Mon Portefeuille</div>
                    <div style="font-size:0.75rem; color:var(--clr-text-muted);"><?= number_format($solde, 2) ?> €</div>
                  </div>
                </div>
              </label>

              <label style="cursor:pointer;">
                <input type="radio" name="payment_method" value="carte" onclick="selectMethod('carte')" style="display:none;" />
                <div class="method-card" id="method-carte">
                  <span>💳</span>
                  <div>
                    <div style="font-weight:700; font-size:0.88rem;">Carte Bancaire</div>
                    <div style="font-size:0.75rem; color:var(--clr-text-muted);">Saisie directe</div>
                  </div>
                </div>
              </label>
            </div>

            <!-- Champs de carte bancaire directe (affichés uniquement si CB sélectionnée) -->
            <div id="direct-card-fields" style="display:none; border-top:1px solid var(--clr-border); padding-top:1rem;">
              <div class="form-group">
                <label class="form-label" for="cnumber">Numéro de carte</label>
                <input id="cnumber" type="text" name="card_number" class="form-control" placeholder="4111 2222 3333 4444" maxlength="19" />
              </div>
              <div style="display:grid; grid-template-columns: 1fr 1fr; gap:0.8rem;">
                <div class="form-group">
                  <label class="form-label" for="cexpiry">Date d'expiration</label>
                  <input id="cexpiry" type="text" name="card_expiry" class="form-control" placeholder="MM/AA" maxlength="5" />
                </div>
                <div class="form-group">
                  <label class="form-label" for="ccvv">Code CVV</label>
                  <input id="ccvv" type="password" name="card_cvv" class="form-control" placeholder="•••" maxlength="3" />
                </div>
              </div>
            </div>
          </div>
        <?php else: ?>
          <input type="hidden" name="payment_method" value="gratuit" />
        <?php endif; ?>

        <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center; font-size:1.05rem; padding: 0.9rem;">
          🚀 Valider et débloquer mon cours
        </button>
      </form>
    </div>

    <!-- COLONNE RÉCAPITULATIF -->
    <div>
      <div class="card" style="box-shadow: var(--shadow-card); position:sticky; top:100px;">
        <h3 style="font-family:'Outfit',sans-serif; font-size:1.1rem; font-weight:700; margin-bottom:1.2rem;">📖 Récapitulatif du cours</h3>
        
        <div style="display:flex; gap:0.8rem; align-items:center; margin-bottom:1rem;">
          <div style="width:48px; height:48px; border-radius:8px; background:var(--grad-primary); display:flex; align-items:center; justify-content:center; font-size:1.5rem; flex-shrink:0;">
            📚
          </div>
          <div>
            <div style="font-weight:700; font-size:0.92rem;"><?= sanitize($course['titre']) ?></div>
            <div style="font-size:0.8rem; color:var(--clr-text-muted);">Par <?= sanitize($course['enseignantNom']) ?></div>
          </div>
        </div>

        <hr style="border-color:var(--clr-border); margin:1rem 0;" />

        <div style="display:flex; flex-direction:column; gap:0.6rem; font-size:0.9rem;">
          <div style="display:flex; justify-content:space-between;">
            <span style="color:var(--clr-text-muted);">Formule choisie</span>
            <strong id="summary-plan">Achat unique</strong>
          </div>
          <div style="display:flex; justify-content:space-between;">
            <span style="color:var(--clr-text-muted);">Prix catalogue</span>
            <strong><?= number_format($course['prix'], 2) ?> €</strong>
          </div>
          
          <hr style="border-color:var(--clr-border); margin:0.5rem 0;" />

          <div style="display:flex; justify-content:space-between; font-size:1.15rem;">
            <span>Total à payer</span>
            <strong style="color:var(--clr-secondary);" id="summary-total"><?= number_format($course['prix'], 2) ?> €</strong>
          </div>
        </div>

        <!-- Alerte solde insuffisant -->
        <?php if ($course['prix'] > 0): ?>
          <div id="insufficient-balance-alert" class="alert alert-error" style="margin-top:1.2rem; display:none;">
            ⚠️ Votre solde (<?= number_format($solde, 2) ?> €) est insuffisant. Veuillez recharger votre compte ou payer directement par carte bancaire.
          </div>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>

<footer class="footer">
  <p>© 2024 EduLearn – Tous droits réservés</p>
</footer>

<script>
let currentPrice = <?= $course['prix'] ?>;
let userSolde = <?= $solde ?>;

function selectPlan(plan, price) {
  currentPrice = price;

  // Mettre à jour l'affichage récap
  let planLabel = "Achat unique";
  if (plan === 'mensuel') planLabel = "Abonnement mensuel";
  if (plan === 'annuel') planLabel = "Abonnement annuel";
  
  document.getElementById('summary-plan').innerText = planLabel;
  document.getElementById('summary-total').innerText = price.toFixed(2) + " €";

  // Mettre à jour la classe selected
  document.querySelectorAll('.payment-option-card').forEach(card => card.classList.remove('selected'));
  const targetCard = document.getElementById('card-plan-' + plan);
  if (targetCard) targetCard.classList.add('selected');

  // Cocher le bouton radio correspondant
  const radio = document.querySelector('input[name="plan"][value="' + plan + '"]');
  if (radio) radio.checked = true;

  checkBalance();
}

function selectMethod(method) {
  // Mettre à jour les classes selected
  document.querySelectorAll('.method-card').forEach(card => card.classList.remove('selected'));
  document.getElementById('method-' + method).classList.add('selected');

  // Afficher / masquer les champs de saisie carte
  const cardFields = document.getElementById('direct-card-fields');
  if (cardFields) {
    cardFields.style.display = (method === 'carte') ? 'block' : 'none';
  }

  // Cocher le bouton radio correspondant
  const radio = document.querySelector('input[name="payment_method"][value="' + method + '"]');
  if (radio) radio.checked = true;

  checkBalance();
}

function checkBalance() {
  const method = document.querySelector('input[name="payment_method"]:checked')?.value;
  const alertBox = document.getElementById('insufficient-balance-alert');
  if (!alertBox) return;

  if (method === 'solde' && userSolde < currentPrice) {
    alertBox.style.display = 'block';
  } else {
    alertBox.style.display = 'none';
  }
}

// Initialisation
<?php if ($course['prix'] > 0): ?>
checkBalance();
<?php endif; ?>
</script>
</body>
</html>
