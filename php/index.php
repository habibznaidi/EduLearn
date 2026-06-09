<?php
require_once __DIR__ . '/config/db.php';
$pdo = getDB();

// Fetch published courses with rating
$courses = $pdo->query("
    SELECT c.*, cat.nomCategorie,
           CONCAT(u.prenom,' ',u.nom) AS enseignantNom,
           COUNT(DISTINCT i.idInscription) AS nbInscrits,
           ROUND(AVG(a.note),1) AS noteMoyenne
    FROM Cours c
    LEFT JOIN Categorie   cat ON cat.idCategorie   = c.idCategorie
    LEFT JOIN Enseignant  en  ON en.idEnseignant   = c.idEnseignant
    LEFT JOIN Utilisateur u   ON u.idUser           = en.idEnseignant
    LEFT JOIN Inscription i   ON i.idCours          = c.idCours
    LEFT JOIN Avis        a   ON a.idCours          = c.idCours
    WHERE c.estPublie = 1
    GROUP BY c.idCours
    ORDER BY nbInscrits DESC
    LIMIT 6
")->fetchAll();

// Platform stats
$stats = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM Cours WHERE estPublie=1) AS nbCours,
        (SELECT COUNT(*) FROM Etudiant)                AS nbEtudiants,
        (SELECT COUNT(*) FROM Enseignant)              AS nbEnseignants,
        (SELECT COUNT(*) FROM Certificat)              AS nbCertificats
")->fetch();

// Categories
$categories = $pdo->query("
    SELECT cat.*, COUNT(c.idCours) AS nbCours
    FROM Categorie cat
    LEFT JOIN Cours c ON c.idCategorie = cat.idCategorie AND c.estPublie = 1
    GROUP BY cat.idCategorie ORDER BY nbCours DESC LIMIT 6
")->fetchAll();

$icons = ['💻','🎨','🛡️','🗄️','🤖','🌐','📊','⚙️'];
$levelLabel = ['debutant'=>'Débutant','intermediaire'=>'Intermédiaire','avance'=>'Avancé'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>EduLearn – La plateforme de cours en ligne</title>
  <meta name="description" content="EduLearn : apprenez la programmation, la cybersécurité, le design et plus encore avec des experts passionnés." />
  <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body>
<div class="bg-animated"></div>

<!-- NAVBAR -->
<nav class="navbar">
  <a class="navbar-brand" href="index.php">Edu<span>Learn</span></a>
  <div class="nav-links">
    <a href="index.php" class="active">Accueil</a>
    <a href="pages/courses.php">Cours</a>
    <?php if(isLoggedIn()): ?>
      <a href="pages/dashboard.php">Dashboard</a>
    <?php endif; ?>
  </div>
  <div class="nav-user">
    <?php if(isLoggedIn()):
      $u = getCurrentUser();
      $initials = strtoupper(substr($u['prenom'],0,1).substr($u['nom'],0,1));
    ?>
      <div class="avatar"><?= $initials ?></div>
      <a href="actions/logout.php" class="btn btn-secondary btn-sm">Déconnexion</a>
    <?php else: ?>
      <a href="pages/login.php" class="btn btn-secondary btn-sm">Connexion</a>
      <a href="pages/register.php" class="btn btn-primary btn-sm">S'inscrire</a>
    <?php endif; ?>
  </div>
</nav>

<!-- HERO -->
<section class="hero container">
  <div class="hero-badge">✨ +<?= number_format($stats['nbEtudiants']) ?> étudiants nous font confiance</div>
  <h1 class="hero-title">
    Apprenez les<br>
    <span class="grad">compétences du futur</span><br>
    avec EduLearn
  </h1>
  <p class="hero-sub">
    Des cours de qualité sur la programmation, la cybersécurité, l'IA et bien plus.
    Certifications reconnues, instructeurs experts, apprenez à votre rythme.
  </p>
  <div class="hero-actions">
    <a href="pages/courses.php" class="btn btn-primary">🚀 Explorer les cours</a>
    <?php if(!isLoggedIn()): ?>
      <a href="pages/register.php" class="btn btn-outline">Commencer gratuitement</a>
    <?php endif; ?>
  </div>
</section>

<!-- STATS -->
<section class="section container">
  <div class="grid-stats">
    <div class="stat-card animate-in">
      <div class="stat-icon">📚</div>
      <div>
        <div class="stat-val"><?= $stats['nbCours'] ?>+</div>
        <div class="stat-lbl">Cours disponibles</div>
      </div>
    </div>
    <div class="stat-card animate-in">
      <div class="stat-icon">👩‍🎓</div>
      <div>
        <div class="stat-val"><?= $stats['nbEtudiants'] ?>+</div>
        <div class="stat-lbl">Étudiants inscrits</div>
      </div>
    </div>
    <div class="stat-card animate-in">
      <div class="stat-icon">👨‍🏫</div>
      <div>
        <div class="stat-val"><?= $stats['nbEnseignants'] ?></div>
        <div class="stat-lbl">Enseignants experts</div>
      </div>
    </div>
    <div class="stat-card animate-in">
      <div class="stat-icon">🏆</div>
      <div>
        <div class="stat-val"><?= $stats['nbCertificats'] ?>+</div>
        <div class="stat-lbl">Certificats délivrés</div>
      </div>
    </div>
  </div>
</section>

<!-- CATEGORIES -->
<section class="section container">
  <h2 class="section-title">Explorez par catégorie</h2>
  <p class="section-sub">Des domaines couverts par des experts passionnés</p>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:1rem;">
    <?php foreach($categories as $i=>$cat): ?>
    <a href="pages/courses.php?cat=<?= $cat['idCategorie'] ?>" class="card" style="text-align:center;padding:1.5rem 1rem;cursor:pointer;">
      <div style="font-size:2.5rem;margin-bottom:.8rem;"><?= $icons[$i % count($icons)] ?></div>
      <div style="font-weight:700;margin-bottom:.3rem;"><?= sanitize($cat['nomCategorie']) ?></div>
      <div style="font-size:.8rem;color:var(--clr-text-muted);"><?= $cat['nbCours'] ?> cours</div>
    </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- COURSES -->
<section class="section container">
  <h2 class="section-title">Cours les plus populaires</h2>
  <p class="section-sub">Les préférés de notre communauté d'apprenants</p>
  <div class="grid-courses">
    <?php foreach($courses as $c):
      $note = $c['noteMoyenne'] ?? 0;
      $stars = str_repeat('★', round($note)) . str_repeat('☆', 5-round($note));
    ?>
    <div class="course-card">
      <div class="course-thumb">
        <?= ['💻','🎨','🛡️','🗄️','🤖','🌐'][array_search($c['idCategorie'], array_column($categories,'idCategorie')) % 6] ?? '📖' ?>
      </div>
      <div class="course-body">
        <span class="course-badge"><?= sanitize($c['nomCategorie'] ?? 'Général') ?></span>
        <div class="course-title"><?= sanitize($c['titre']) ?></div>
        <div style="font-size:.82rem;color:var(--clr-text-muted);margin-bottom:.5rem;">
          Par <?= sanitize($c['enseignantNom']) ?>
        </div>
        <div class="stars"><?= $stars ?> <span style="color:var(--clr-text-muted);font-size:.8rem;">(<?= $note ?>)</span></div>
        <div class="course-meta">
          <span>⏱ <?= $c['dureeHeures'] ?>h</span>
          <span>👥 <?= $c['nbInscrits'] ?></span>
          <span class="badge badge-<?= $c['niveau']==='avance'?'danger':($c['niveau']==='intermediaire'?'warning':'success') ?>"><?= $levelLabel[$c['niveau']] ?></span>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-top:1rem;">
          <span class="course-price"><?= $c['prix']>0 ? number_format($c['prix'],2).' €' : 'Gratuit' ?></span>
          <a href="pages/course_detail.php?id=<?= $c['idCours'] ?>" class="btn btn-primary btn-sm">Voir le cours</a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <div style="text-align:center;margin-top:2rem;">
    <a href="pages/courses.php" class="btn btn-outline">Voir tous les cours →</a>
  </div>
</section>

<!-- WHY EDULEARN -->
<section class="section container">
  <h2 class="section-title">Pourquoi choisir EduLearn ?</h2>
  <p class="section-sub">Une expérience d'apprentissage pensée pour vous</p>
  <div class="grid-2">
    <?php $features = [
      ['🎯','Apprentissage ciblé','Des parcours structurés pour atteindre vos objectifs rapidement.'],
      ['🏆','Certifications reconnues','Obtenez des certificats valorisés par les employeurs.'],
      ['🧑‍🏫','Experts du domaine','Apprenez avec des professionnels aux années d\'expérience.'],
      ['📱','Apprenez partout','Accédez à vos cours depuis n\'importe quel appareil.'],
      ['🔒','Paiement sécurisé','Vos transactions sont protégées et sécurisées.'],
      ['♾️','Accès à vie','Achetez une fois, accédez pour toujours à votre contenu.'],
    ];
    foreach($features as $f): ?>
    <div class="card" style="display:flex;gap:1rem;align-items:flex-start;">
      <div style="font-size:2rem;flex-shrink:0;"><?= $f[0] ?></div>
      <div>
        <div style="font-weight:700;margin-bottom:.3rem;"><?= $f[1] ?></div>
        <div style="font-size:.85rem;color:var(--clr-text-muted);"><?= $f[2] ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- FOOTER -->
<footer class="footer">
  <p>© 2024 <a href="index.php">EduLearn</a> — La plateforme de cours en ligne. Tous droits réservés.</p>
  <p style="margin-top:.5rem;">Projet académique – Base de données relationnelle – MySQL + PHP</p>
</footer>
</body>
</html>
