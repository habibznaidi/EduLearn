<?php
require_once __DIR__ . '/../config/db.php';
if(isLoggedIn()) { header('Location: dashboard.php'); exit; }

$error = '';
if($_SERVER['REQUEST_METHOD']==='POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = trim($_POST['password'] ?? '');
    if($email && $pass) {
        $pdo  = getDB();
        $stmt = $pdo->prepare('SELECT * FROM Utilisateur WHERE email = ? AND statut = "actif"');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if($user && $user['motDePasse'] === md5($pass)) {
            $_SESSION['user_id']   = $user['idUser'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_nom']  = $user['prenom'].' '.$user['nom'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Email ou mot de passe incorrect.';
        }
    } else {
        $error = 'Veuillez remplir tous les champs.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1.0" />
  <title>Connexion – EduLearn</title>
  <meta name="description" content="Connectez-vous à votre compte EduLearn." />
  <link rel="stylesheet" href="../assets/css/style.css" />
</head>
<body>
<div class="bg-animated"></div>
<div class="auth-page">
  <div class="auth-card animate-in">
    <a href="../index.php" style="display:flex;justify-content:center;margin-bottom:1.5rem;">
      <span style="font-family:'Outfit',sans-serif;font-size:1.8rem;font-weight:800;background:var(--grad-primary);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">EduLearn</span>
    </a>
    <h1 class="auth-title">Bon retour ! 👋</h1>
    <p class="auth-sub">Connectez-vous pour continuer votre apprentissage</p>

    <?php if($error): ?>
      <div class="alert alert-error"><?= sanitize($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="" id="loginForm">
      <div class="form-group">
        <label class="form-label" for="email">Adresse email</label>
        <input id="email" type="email" name="email" class="form-control"
               placeholder="votre@email.com" required
               value="<?= sanitize($_POST['email'] ?? '') ?>" />
      </div>
      <div class="form-group">
        <label class="form-label" for="password">Mot de passe</label>
        <input id="password" type="password" name="password" class="form-control"
               placeholder="••••••••" required />
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:.5rem;">
        🔐 Se connecter
      </button>
    </form>

    <div style="margin-top:1.5rem;padding-top:1.5rem;border-top:1px solid var(--clr-border);">
      <p style="text-align:center;font-size:.85rem;color:var(--clr-text-muted);">
        Vous n'avez pas de compte ?
        <a href="register.php" style="color:var(--clr-primary);font-weight:600;">S'inscrire gratuitement</a>
      </p>
    </div>

    <!-- Demo accounts -->
    <div style="margin-top:1rem;background:rgba(108,99,255,.08);border-radius:var(--radius-sm);padding:1rem;border:1px solid rgba(108,99,255,.2);">
      <p style="font-size:.78rem;font-weight:600;color:var(--clr-primary);margin-bottom:.6rem;">🧪 Comptes de démonstration :</p>
      <div style="font-size:.78rem;color:var(--clr-text-muted);line-height:1.8;">
        <div>👩‍🎓 Étudiant : <code style="color:var(--clr-text);">emma.moreau@gmail.com</code> / <code>etud002</code></div>
        <div>👨‍🏫 Enseignant : <code style="color:var(--clr-text);">sophie.martin@edulearn.com</code> / <code>pass123</code></div>
        <div>🔧 Admin : <code style="color:var(--clr-text);">admin@edulearn.com</code> / <code>admin999</code></div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
