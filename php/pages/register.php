<?php
require_once __DIR__ . '/../config/db.php';
if(isLoggedIn()) { header('Location: dashboard.php'); exit; }

$error = $success = '';
if($_SERVER['REQUEST_METHOD']==='POST') {
    $nom    = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $pass   = trim($_POST['password'] ?? '');
    $role   = $_POST['role'] ?? 'etudiant';
    $spec   = trim($_POST['specialite'] ?? '');
    $exp    = intval($_POST['experience'] ?? 0);
    $niveau = $_POST['niveau'] ?? 'debutant';

    if(!$nom||!$prenom||!$email||!$pass) {
        $error = 'Tous les champs obligatoires doivent être remplis.';
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse email invalide.';
    } elseif(strlen($pass) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
    } elseif(!in_array($role, ['etudiant','enseignant'])) {
        $error = 'Rôle invalide.';
    } else {
        $pdo = getDB();
        $check = $pdo->prepare('SELECT idUser FROM Utilisateur WHERE email = ?');
        $check->execute([$email]);
        if($check->fetch()) {
            $error = 'Cet email est déjà utilisé.';
        } else {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('INSERT INTO Utilisateur(nom,prenom,email,motDePasse,role,dateCreation,statut) VALUES(?,?,?,MD5(?),?,CURDATE(),"actif")');
                $stmt->execute([$nom,$prenom,$email,$pass,$role]);
                $userId = $pdo->lastInsertId();

                if($role === 'etudiant') {
                    $pdo->prepare('INSERT INTO Etudiant(idEtudiant,niveau,dateInscription) VALUES(?,?,CURDATE())')->execute([$userId,$niveau]);
                } else {
                    if(!$spec) $spec = 'Non défini';
                    $pdo->prepare('INSERT INTO Enseignant(idEnseignant,specialite,experience) VALUES(?,?,?)')->execute([$userId,$spec,$exp]);
                }
                $pdo->commit();
                // Auto-login
                $_SESSION['user_id']   = $userId;
                $_SESSION['user_role'] = $role;
                $_SESSION['user_nom']  = $prenom.' '.$nom;
                header('Location: dashboard.php');
                exit;
            } catch(Exception $e) {
                $pdo->rollBack();
                $error = 'Erreur lors de l\'inscription : '.$e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Inscription – EduLearn</title>
  <meta name="description" content="Créez votre compte EduLearn et commencez à apprendre."/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<div class="bg-animated"></div>
<div class="auth-page">
  <div class="auth-card animate-in" style="max-width:520px;">
    <a href="../index.php" style="display:flex;justify-content:center;margin-bottom:1.5rem;">
      <span style="font-family:'Outfit',sans-serif;font-size:1.8rem;font-weight:800;background:var(--grad-primary);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">EduLearn</span>
    </a>
    <h1 class="auth-title">Créer un compte 🚀</h1>
    <p class="auth-sub">Rejoignez des milliers d'apprenants sur EduLearn</p>

    <?php if($error): ?>
      <div class="alert alert-error"><?= sanitize($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="" id="registerForm">
      <!-- Rôle -->
      <div class="form-group">
        <label class="form-label">Je suis ...</label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem;">
          <label style="cursor:pointer;">
            <input type="radio" name="role" value="etudiant" <?= (($_POST['role']??'etudiant')==='etudiant')?'checked':'' ?> onchange="toggleRole()" style="display:none;" />
            <div class="role-btn" id="btn-etudiant" style="padding:1rem;border-radius:var(--radius-sm);border:2px solid var(--clr-primary);background:rgba(108,99,255,.1);text-align:center;">
              <div style="font-size:1.8rem;">👩‍🎓</div>
              <div style="font-weight:600;margin-top:.3rem;">Étudiant</div>
            </div>
          </label>
          <label style="cursor:pointer;">
            <input type="radio" name="role" value="enseignant" <?= (($_POST['role']??'')==='enseignant')?'checked':'' ?> onchange="toggleRole()" style="display:none;" />
            <div class="role-btn" id="btn-enseignant" style="padding:1rem;border-radius:var(--radius-sm);border:2px solid var(--clr-border);text-align:center;">
              <div style="font-size:1.8rem;">👨‍🏫</div>
              <div style="font-weight:600;margin-top:.3rem;">Enseignant</div>
            </div>
          </label>
        </div>
      </div>

      <!-- Nom & Prénom -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
        <div class="form-group">
          <label class="form-label" for="prenom">Prénom *</label>
          <input id="prenom" type="text" name="prenom" class="form-control" placeholder="Jean" required value="<?= sanitize($_POST['prenom']??'') ?>"/>
        </div>
        <div class="form-group">
          <label class="form-label" for="nom">Nom *</label>
          <input id="nom" type="text" name="nom" class="form-control" placeholder="Dupont" required value="<?= sanitize($_POST['nom']??'') ?>"/>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="remail">Email *</label>
        <input id="remail" type="email" name="email" class="form-control" placeholder="votre@email.com" required value="<?= sanitize($_POST['email']??'') ?>"/>
      </div>

      <div class="form-group">
        <label class="form-label" for="rpassword">Mot de passe * (min. 6 caractères)</label>
        <input id="rpassword" type="password" name="password" class="form-control" placeholder="••••••••" required/>
      </div>

      <!-- Champs étudiant -->
      <div id="etudiant-fields">
        <div class="form-group">
          <label class="form-label" for="niveau">Niveau</label>
          <select id="niveau" name="niveau" class="form-control">
            <option value="debutant" <?= (($_POST['niveau']??'')==='debutant')?'selected':'' ?>>🟢 Débutant</option>
            <option value="intermediaire" <?= (($_POST['niveau']??'')==='intermediaire')?'selected':'' ?>>🟡 Intermédiaire</option>
            <option value="avance" <?= (($_POST['niveau']??'')==='avance')?'selected':'' ?>>🔴 Avancé</option>
          </select>
        </div>
      </div>

      <!-- Champs enseignant -->
      <div id="enseignant-fields" style="display:none;">
        <div class="form-group">
          <label class="form-label" for="specialite">Spécialité</label>
          <input id="specialite" type="text" name="specialite" class="form-control" placeholder="Ex: Développement Web, IA..." value="<?= sanitize($_POST['specialite']??'') ?>"/>
        </div>
        <div class="form-group">
          <label class="form-label" for="experience">Années d'expérience</label>
          <input id="experience" type="number" name="experience" class="form-control" min="0" max="50" value="<?= intval($_POST['experience']??0) ?>"/>
        </div>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:.5rem;">
        ✨ Créer mon compte
      </button>
    </form>

    <div style="margin-top:1.5rem;padding-top:1.5rem;border-top:1px solid var(--clr-border);">
      <p style="text-align:center;font-size:.85rem;color:var(--clr-text-muted);">
        Vous avez déjà un compte ?
        <a href="login.php" style="color:var(--clr-primary);font-weight:600;">Se connecter</a>
      </p>
    </div>
  </div>
</div>

<script>
function toggleRole() {
  const role = document.querySelector('input[name="role"]:checked')?.value;
  document.getElementById('etudiant-fields').style.display  = role==='etudiant'  ? 'block' : 'none';
  document.getElementById('enseignant-fields').style.display = role==='enseignant' ? 'block' : 'none';
  document.getElementById('btn-etudiant').style.borderColor   = role==='etudiant'  ? 'var(--clr-primary)' : 'var(--clr-border)';
  document.getElementById('btn-enseignant').style.borderColor = role==='enseignant' ? 'var(--clr-primary)' : 'var(--clr-border)';
  document.getElementById('btn-etudiant').style.background    = role==='etudiant'  ? 'rgba(108,99,255,.1)' : 'transparent';
  document.getElementById('btn-enseignant').style.background  = role==='enseignant' ? 'rgba(108,99,255,.1)' : 'transparent';
}
document.querySelectorAll('input[name="role"]').forEach(r => r.addEventListener('change', toggleRole));
toggleRole();
</script>
</body>
</html>
