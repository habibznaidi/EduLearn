<?php
require_once __DIR__ . '/../config/db.php';
$pdo    = getDB();
$courseId = intval($_GET['id'] ?? 0);
if(!$courseId) { header('Location: courses.php'); exit; }

$course = $pdo->prepare("
    SELECT c.*, cat.nomCategorie,
           CONCAT(u.prenom,' ',u.nom) AS enseignantNom,
           en.specialite, en.experience, en.biographie,
           COUNT(DISTINCT i.idInscription) AS nbInscrits,
           COUNT(DISTINCT ch.idChapitre)   AS nbChapitres,
           ROUND(AVG(a.note),1)            AS noteMoyenne,
           SUM(ch.dureeMin)               AS totalMin
     FROM Cours c
     LEFT JOIN Categorie cat ON cat.idCategorie = c.idCategorie
     JOIN Enseignant  en ON en.idEnseignant = c.idEnseignant
     JOIN Utilisateur u  ON u.idUser = en.idEnseignant
     LEFT JOIN Inscription i ON i.idCours = c.idCours
     LEFT JOIN Chapitre ch   ON ch.idCours = c.idCours
     LEFT JOIN Avis a        ON a.idCours  = c.idCours
     WHERE c.idCours = ? AND c.estPublie = 1
     GROUP BY c.idCours
");
$course->execute([$courseId]);
$course = $course->fetch();
if(!$course) { header('Location: courses.php'); exit; }

// Chapitres
$chapitres = $pdo->prepare("SELECT ch.*, COUNT(r.idRessource) AS nbRessources FROM Chapitre ch LEFT JOIN Ressource r ON r.idChapitre = ch.idChapitre WHERE ch.idCours = ? GROUP BY ch.idChapitre ORDER BY ch.ordreChapitre");
$chapitres->execute([$courseId]);
$chapitres = $chapitres->fetchAll();

// Quiz du cours
$quizzes = $pdo->prepare("SELECT q.*, COUNT(qu.idQuestion) AS nbQuestions FROM Quiz q LEFT JOIN Question qu ON qu.idQuiz = q.idQuiz WHERE q.idCours = ? GROUP BY q.idQuiz");
$quizzes->execute([$courseId]);
$quizzes = $quizzes->fetchAll();

// Avis
$avis = $pdo->prepare("SELECT a.*, CONCAT(u.prenom,' ',u.nom) AS etudiantNom FROM Avis a JOIN Etudiant e ON e.idEtudiant = a.idEtudiant JOIN Utilisateur u ON u.idUser = e.idEtudiant WHERE a.idCours = ? ORDER BY a.dateAvis DESC LIMIT 5");
$avis->execute([$courseId]);
$avis = $avis->fetchAll();

// Vérifier si l'étudiant est inscrit
$isEnrolled = false;
$inscriptionId = null;
$userId = $_SESSION['user_id'] ?? null;
$role   = $_SESSION['user_role'] ?? '';
if($userId && $role==='etudiant') {
    $chk = $pdo->prepare('SELECT idInscription FROM Inscription WHERE idEtudiant=? AND idCours=?');
    $chk->execute([$userId, $courseId]);
    $row = $chk->fetch();
    if($row) { $isEnrolled = true; $inscriptionId = $row['idInscription']; }
}

// Déterminer s'il peut ouvrir les chapitres (étudiant inscrit, auteur ou admin)
$canStudy = false;
if ($role === 'admin') {
    $canStudy = true;
} elseif ($role === 'enseignant' && $course['idEnseignant'] == $userId) {
    $canStudy = true;
} elseif ($isEnrolled) {
    $canStudy = true;
}

// Vérifier s'il a déjà laissé un avis
$hasReviewed = false;
if ($userId && $role === 'etudiant') {
    $chkAvis = $pdo->prepare('SELECT 1 FROM Avis WHERE idEtudiant = ? AND idCours = ?');
    $chkAvis->execute([$userId, $courseId]);
    if ($chkAvis->fetch()) {
        $hasReviewed = true;
    }
}

// Progression si inscrit
$progressionMap = [];
if($isEnrolled) {
    $prog = $pdo->prepare('SELECT idChapitre, estTermine FROM Progression WHERE idEtudiant=? AND idChapitre IN (SELECT idChapitre FROM Chapitre WHERE idCours=?)');
    $prog->execute([$userId, $courseId]);
    foreach($prog->fetchAll() as $p) $progressionMap[$p['idChapitre']] = $p['estTermine'];
}

$levelLabel = ['debutant'=>'Débutant','intermediaire'=>'Intermédiaire','avance'=>'Avancé'];
$totalTermines = count(array_filter($progressionMap));
$pctTotal = $course['nbChapitres'] > 0 ? round($totalTermines * 100 / $course['nbChapitres']) : 0;

$initials = $userId ? strtoupper(substr($_SESSION['user_nom'] ?? 'EL', 0, 2)) : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title><?= sanitize($course['titre']) ?> – EduLearn</title>
  <meta name="description" content="<?= sanitize(substr($course['description'],0,160)) ?>"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <style>
    .chapter-interactive-card {
      display: flex;
      align-items: flex-start;
      gap: 1rem;
      padding: 1.2rem;
      border-radius: var(--radius-sm);
      background: var(--clr-surface2);
      margin-bottom: 0.8rem;
      border: 1px solid transparent;
      transition: all var(--transition);
    }
    .chapter-interactive-card:hover {
      border-color: rgba(0, 212, 170, 0.3);
      background: rgba(255, 255, 255, 0.07);
      transform: translateX(4px);
    }
    .review-stars-input {
      display: flex;
      gap: 0.4rem;
      flex-direction: row-reverse;
      justify-content: flex-end;
      margin-bottom: 0.8rem;
    }
    .review-stars-input input {
      display: none;
    }
    .review-stars-input label {
      font-size: 1.8rem;
      color: var(--clr-text-dim);
      cursor: pointer;
      transition: color var(--transition);
    }
    .review-stars-input label:hover,
    .review-stars-input label:hover ~ label,
    .review-stars-input input:checked ~ label {
      color: var(--clr-gold);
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
    <?php if(isLoggedIn()): ?><a href="dashboard.php">Dashboard</a><?php endif; ?>
  </div>
  <div class="nav-user">
    <?php if(isLoggedIn()):
      $u = getCurrentUser();
      $ini = strtoupper(substr($u['prenom'],0,1).substr($u['nom'],0,1));
    ?>
      <div class="avatar"><?= $ini ?></div>
      <a href="../actions/logout.php" class="btn btn-secondary btn-sm">Déconnexion</a>
    <?php else: ?>
      <a href="login.php" class="btn btn-secondary btn-sm">Connexion</a>
      <a href="register.php" class="btn btn-primary btn-sm">S'inscrire</a>
    <?php endif; ?>
  </div>
</nav>

<div class="container" style="padding:2rem;">
  <!-- Breadcrumb -->
  <div style="margin-bottom:1.5rem;font-size:.85rem;color:var(--clr-text-muted);">
    <a href="../index.php" style="color:var(--clr-primary);">Accueil</a> /
    <a href="courses.php" style="color:var(--clr-primary);">Cours</a> /
    <?= sanitize($course['titre']) ?>
  </div>

  <?php if(isset($_GET['success_review'])): ?>
    <div class="alert alert-success animate-in">✨ Votre avis a été enregistré avec succès ! Merci pour votre retour.</div>
  <?php endif; ?>
  <?php if(isset($_GET['error'])): ?>
    <div class="alert alert-error animate-in">⚠️ <?= sanitize($_GET['error']) ?></div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:1fr 340px;gap:2rem;align-items:start;">
    <!-- COLONNE PRINCIPALE -->
    <div>
      <!-- En-tête cours -->
      <div style="margin-bottom:2rem;">
        <span class="badge badge-primary" style="margin-bottom:.8rem;"><?= sanitize($course['nomCategorie'] ?? 'Général') ?></span>
        <h1 style="font-family:'Outfit',sans-serif;font-size:2rem;font-weight:800;line-height:1.3;margin-bottom:1rem;"><?= sanitize($course['titre']) ?></h1>
        <p style="color:var(--clr-text-muted);font-size:1rem;line-height:1.7;margin-bottom:1rem;"><?= sanitize($course['description']) ?></p>
        <div style="display:flex;gap:1.5rem;flex-wrap:wrap;font-size:.88rem;color:var(--clr-text-muted);">
          <span>👨‍🏫 Par <strong style="color:var(--clr-text);"><?= sanitize($course['enseignantNom']) ?></strong></span>
          <span>📅 <?= $course['dateCreation'] ?></span>
          <span>⭐ <?= $course['noteMoyenne'] ?: 'Pas encore noté' ?></span>
          <span>👥 <?= $course['nbInscrits'] ?> inscrits</span>
          <span class="badge badge-<?= $course['niveau']==='avance'?'danger':($course['niveau']==='intermediaire'?'warning':'success') ?>"><?= $levelLabel[$course['niveau']] ?></span>
        </div>
      </div>

      <!-- Progression (si inscrit) -->
      <?php if($isEnrolled): ?>
      <div class="card" style="margin-bottom:1.5rem;background:linear-gradient(135deg,rgba(108,99,255,.1),rgba(0,212,170,.05));">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.8rem;">
          <h3 style="font-weight:700;">📊 Votre progression</h3>
          <span style="font-size:1.2rem;font-weight:800;color:var(--clr-primary);"><?= $pctTotal ?>%</span>
        </div>
        <div class="progress-bar-wrap" style="height:12px;margin-bottom:.5rem;">
          <div class="progress-bar-fill" style="width:<?= $pctTotal ?>%;"></div>
        </div>
        <p style="font-size:.82rem;color:var(--clr-text-muted);"><?= $totalTermines ?> / <?= $course['nbChapitres'] ?> chapitres terminés</p>
      </div>
      <?php endif; ?>

      <!-- Contenu du cours (chapitres) -->
      <div class="card" style="margin-bottom:1.5rem;">
        <h2 style="font-size:1.1rem;font-weight:700;margin-bottom:1.2rem;">📖 Contenu du cours</h2>
        <div style="display:flex;gap:1rem;font-size:.82rem;color:var(--clr-text-muted);margin-bottom:1rem;">
          <span><?= $course['nbChapitres'] ?> chapitres</span>
          <span>⏱ <?= round(($course['totalMin']??0)/60,1) ?> heures</span>
        </div>
        
        <?php foreach($chapitres as $i=>$ch):
          $done = $progressionMap[$ch['idChapitre']] ?? null;
          // Si le user a accès, cliquer sur le chapitre ouvre le lecteur
          $chapterUrl = $canStudy ? "chapter_view.php?id=" . $ch['idChapitre'] : "#";
        ?>
        <div class="chapter-interactive-card">
          <div style="width:36px;height:36px;border-radius:50%;background:<?= $done===null?'var(--clr-surface)':($done?'var(--grad-primary)':'rgba(108,99,255,.2)') ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.85rem;font-weight:700;">
            <?= $done ? '✓' : ($i+1) ?>
          </div>
          <div style="flex:1;min-width:0;">
            <div style="font-weight:600;margin-bottom:.2rem;">
              <?php if($canStudy): ?>
                <a href="<?= $chapterUrl ?>" style="color:var(--clr-text); text-decoration:none; transition:color var(--transition);" onmouseover="this.style.color='var(--clr-primary)'" onmouseout="this.style.color='var(--clr-text)'">
                  <?= sanitize($ch['titreChapitre']) ?>
                </a>
              <?php else: ?>
                <span style="color:var(--clr-text-muted);"><?= sanitize($ch['titreChapitre']) ?></span>
              <?php endif; ?>
            </div>
            <div style="font-size:.8rem;color:var(--clr-text-muted); margin-bottom: 0.5rem;">⏱ <?= $ch['dureeMin'] ?> min · <?= $ch['nbRessources'] ?> ressource(s)</div>
            
            <!-- Liste récursive des ressources s'il a accès -->
            <?php if ($canStudy):
              $stmtRes = $pdo->prepare('SELECT * FROM Ressource WHERE idChapitre = ?');
              $stmtRes->execute([$ch['idChapitre']]);
              $chapResources = $stmtRes->fetchAll();
              if(!empty($chapResources)):
            ?>
              <div style="display:flex; flex-direction:column; gap:0.4rem; margin-top:0.4rem; padding-left:0.5rem; border-left:2px solid var(--clr-border);">
                <?php foreach($chapResources as $r):
                  $rIcon = ($r['type'] === 'pdf') ? '📄' : (($r['type'] === 'video') ? '🎥' : '🔗');
                ?>
                  <a href="<?= sanitize($r['url']) ?>" target="_blank" style="font-size:0.75rem; color:var(--clr-text-muted); display:flex; align-items:center; gap:0.4rem; transition:color var(--transition);" onmouseover="this.style.color='var(--clr-secondary)'" onmouseout="this.style.color='var(--clr-text-muted)'">
                    <span><?= $rIcon ?></span>
                    <span><?= sanitize($r['nomFichier']) ?></span>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php endif; endif; ?>
          </div>

          <?php if($isEnrolled): ?>
          <div>
            <?php if(!$done): ?>
              <a href="../actions/mark_done.php?chapitre=<?= $ch['idChapitre'] ?>&cours=<?= $courseId ?>" class="btn btn-secondary btn-sm">Terminer</a>
            <?php else: ?>
              <span class="badge badge-success">✓ Fait</span>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Quiz -->
      <?php if(!empty($quizzes) && $isEnrolled): ?>
      <div class="card" style="margin-bottom:1.5rem;">
        <h2 style="font-size:1.1rem;font-weight:700;margin-bottom:1.2rem;">📝 Quiz disponibles</h2>
        <?php foreach($quizzes as $q): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:.9rem;background:var(--clr-surface2);border-radius:var(--radius-sm);margin-bottom:.6rem;">
          <div>
            <div style="font-weight:600;"><?= sanitize($q['titreQuiz']) ?></div>
            <div style="font-size:.8rem;color:var(--clr-text-muted);">📝 <?= $q['nbQuestions'] ?> questions · ⏱ <?= $q['dureeMin'] ?> min · Max: <?= $q['scoreMax'] ?> pts</div>
          </div>
          <a href="quiz.php?id=<?= $q['idQuiz'] ?>" class="btn btn-primary btn-sm">Passer le quiz →</a>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <!-- Formulaire pour laisser un avis -->
      <?php if ($isEnrolled && !$hasReviewed): ?>
        <div class="card animate-in" style="margin-bottom:1.5rem; background: linear-gradient(135deg, rgba(255,215,0,0.05), rgba(255,255,255,0.02)); border-color: rgba(255,215,0,0.25);">
          <h2 style="font-size: 1.1rem; font-weight:700; margin-bottom: 0.5rem; display:flex; align-items:center; gap:0.5rem;">
            <span>⭐</span> Votre avis compte
          </h2>
          <p style="font-size:0.82rem; color:var(--clr-text-muted); margin-bottom:1rem;">Partagez votre expérience avec la communauté EduLearn</p>
          
          <form method="POST" action="../actions/add_review.php?cours=<?= $courseId ?>">
            <div class="form-group">
              <label class="form-label">Note globale *</label>
              <div class="review-stars-input">
                <input type="radio" id="star5" name="note" value="5" required />
                <label for="star5" title="5 étoiles">★</label>
                <input type="radio" id="star4" name="note" value="4" />
                <label for="star4" title="4 étoiles">★</label>
                <input type="radio" id="star3" name="note" value="3" />
                <label for="star3" title="3 étoiles">★</label>
                <input type="radio" id="star2" name="note" value="2" />
                <label for="star2" title="2 étoiles">★</label>
                <input type="radio" id="star1" name="note" value="1" />
                <label for="star1" title="1 étoile">★</label>
              </div>
            </div>
            
            <div class="form-group">
              <label class="form-label" for="commText">Votre commentaire (facultatif)</label>
              <textarea id="commText" name="commentaire" class="form-control" placeholder="Racontez-nous ce que vous avez aimé ou comment ce cours peut être amélioré..." rows="3"></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary btn-sm">
              ✨ Publier mon avis
            </button>
          </form>
        </div>
      <?php endif; ?>

      <!-- Avis -->
      <?php if(!empty($avis)): ?>
      <div class="card">
        <h2 style="font-size:1.1rem;font-weight:700;margin-bottom:1.2rem;">⭐ Avis des étudiants</h2>
        <?php foreach($avis as $av): ?>
        <div style="padding:1rem;border-radius:var(--radius-sm);background:var(--clr-surface2);margin-bottom:.8rem;">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem;">
            <strong><?= sanitize($av['etudiantNom']) ?></strong>
            <div>
              <span style="color:var(--clr-gold);"><?= str_repeat('★',$av['note']).str_repeat('☆',5-$av['note']) ?></span>
              <span style="font-size:.78rem;color:var(--clr-text-muted);margin-left:.5rem;"><?= $av['dateAvis'] ?></span>
            </div>
          </div>
          <p style="font-size:.88rem;color:var(--clr-text-muted);"><?= sanitize($av['commentaire'] ?? '') ?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- SIDEBAR INSCRIPTION -->
    <div style="position:sticky;top:90px;">
      <div class="card" style="box-shadow:var(--shadow-glow);">
        <div style="font-family:'Outfit',sans-serif;font-size:2.2rem;font-weight:800;margin-bottom:.5rem;background:var(--grad-primary);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
          <?= $course['prix'] > 0 ? number_format($course['prix'],2).' €' : '🆓 Gratuit' ?>
        </div>

        <?php if($isEnrolled): ?>
          <div class="alert alert-success" style="margin-bottom:1rem;">✓ Vous êtes inscrit à ce cours</div>
          <a href="dashboard.php" class="btn btn-primary" style="width:100%;justify-content:center;">📊 Aller au dashboard</a>
        <?php elseif($role==='etudiant'): ?>
          <a href="checkout.php?cours=<?= $courseId ?>" class="btn btn-primary" style="width:100%;justify-content:center;margin-bottom:.8rem;">🚀 S'inscrire maintenant</a>
        <?php elseif(!isLoggedIn()): ?>
          <a href="login.php" class="btn btn-primary" style="width:100%;justify-content:center;margin-bottom:.8rem;">🔐 Se connecter pour s'inscrire</a>
        <?php else: ?>
          <div class="alert alert-info">Connectez-vous en tant qu'étudiant pour vous inscrire.</div>
        <?php endif; ?>

        <?php if($role === 'etudiant'):
          $chkFav = $pdo->prepare('SELECT 1 FROM Favori WHERE idEtudiant = ? AND idCours = ?');
          $chkFav->execute([$userId, $courseId]);
          $isFav = $chkFav->fetch();
        ?>
          <a href="../actions/toggle_favorite.php?cours=<?= $courseId ?>" class="btn btn-secondary" style="width:100%;justify-content:center;margin-top:.8rem;">
            <?= $isFav ? '❤️ Retirer des favoris' : '🤍 Ajouter aux favoris' ?>
          </a>
        <?php endif; ?>

        <!-- Option de téléchargement du cours en PDF -->
        <?php if ($canStudy): ?>
          <a href="../actions/download_course_pdf.php?cours=<?= $courseId ?>" class="btn btn-secondary" style="width:100%; justify-content:center; margin-top:0.6rem;">
            📄 Télécharger le cours (PDF)
          </a>
        <?php endif; ?>

        <hr style="border-color:var(--clr-border);margin:1.2rem 0;"/>

        <div style="display:flex;flex-direction:column;gap:.7rem;font-size:.88rem;">
          <div style="display:flex;justify-content:space-between;">
            <span style="color:var(--clr-text-muted);">📊 Niveau</span>
            <span class="badge badge-<?= $course['niveau']==='avance'?'danger':($course['niveau']==='intermediaire'?'warning':'success') ?>"><?= $levelLabel[$course['niveau']] ?></span>
          </div>
          <div style="display:flex;justify-content:space-between;">
            <span style="color:var(--clr-text-muted);">📖 Chapitres</span>
            <strong><?= $course['nbChapitres'] ?></strong>
          </div>
          <div style="display:flex;justify-content:space-between;">
            <span style="color:var(--clr-text-muted);">⏱ Durée totale</span>
            <strong><?= $course['dureeHeures'] ?>h</strong>
          </div>
          <div style="display:flex;justify-content:space-between;">
            <span style="color:var(--clr-text-muted);">👥 Inscrits</span>
            <strong><?= $course['nbInscrits'] ?></strong>
          </div>
          <div style="display:flex;justify-content:space-between;">
            <span style="color:var(--clr-text-muted);">📅 Créé le</span>
            <strong><?= $course['dateCreation'] ?></strong>
          </div>
        </div>

        <hr style="border-color:var(--clr-border);margin:1.2rem 0;"/>

        <!-- Enseignant -->
        <div style="display:flex;gap:.8rem;align-items:center;">
          <div style="width:48px;height:48px;border-radius:50%;background:var(--grad-primary);display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0;">
            <?= strtoupper(substr($course['enseignantNom'],0,2)) ?>
          </div>
          <div>
            <div style="font-weight:700;font-size:.9rem;"><?= sanitize($course['enseignantNom']) ?></div>
            <div style="font-size:.78rem;color:var(--clr-text-muted);"><?= sanitize($course['specialite']) ?></div>
            <div style="font-size:.75rem;color:var(--clr-text-dim);"><?= $course['experience'] ?> ans d'expérience</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<footer class="footer"><p>© 2024 EduLearn – Tous droits réservés</p></footer>
</body>
</html>
