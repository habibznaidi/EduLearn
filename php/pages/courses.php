<?php
require_once __DIR__ . '/../config/db.php';
$pdo = getDB();

// Filtres
$catId  = intval($_GET['cat']  ?? 0);
$level  = $_GET['level'] ?? '';
$search = trim($_GET['q'] ?? '');
$sort   = $_GET['sort'] ?? 'popular';

$where  = ['c.estPublie = 1'];
$params = [];

if($catId) { $where[] = 'c.idCategorie = ?'; $params[] = $catId; }
if($level && in_array($level,['debutant','intermediaire','avance'])) { $where[] = 'c.niveau = ?'; $params[] = $level; }
if($search) { $where[] = '(c.titre LIKE ? OR c.description LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }

$orderBy = match($sort) {
    'newest' => 'c.dateCreation DESC',
    'price_asc' => 'c.prix ASC',
    'price_desc' => 'c.prix DESC',
    'rating' => 'noteMoyenne DESC',
    default => 'nbInscrits DESC'
};

$whereStr = implode(' AND ', $where);
$stmt = $pdo->prepare("
    SELECT c.*,
           cat.nomCategorie,
           CONCAT(u.prenom,' ',u.nom) AS enseignantNom,
           COUNT(DISTINCT i.idInscription) AS nbInscrits,
           ROUND(AVG(a.note),1)            AS noteMoyenne,
           COUNT(DISTINCT ch.idChapitre)   AS nbChapitres
    FROM Cours c
    LEFT JOIN Categorie cat ON cat.idCategorie = c.idCategorie
    JOIN Enseignant en ON en.idEnseignant = c.idEnseignant
    JOIN Utilisateur u ON u.idUser = en.idEnseignant
    LEFT JOIN Inscription i ON i.idCours = c.idCours
    LEFT JOIN Avis a ON a.idCours = c.idCours
    LEFT JOIN Chapitre ch ON ch.idCours = c.idCours
    WHERE $whereStr
    GROUP BY c.idCours
    ORDER BY $orderBy
");
$stmt->execute($params);
$courses = $stmt->fetchAll();

$categories = $pdo->query("SELECT cat.*, COUNT(c.idCours) AS nb FROM Categorie cat LEFT JOIN Cours c ON c.idCategorie=cat.idCategorie AND c.estPublie=1 GROUP BY cat.idCategorie ORDER BY nb DESC")->fetchAll();

$levelLabel = ['debutant'=>'Débutant','intermediaire'=>'Intermédiaire','avance'=>'Avancé'];
$userId = $_SESSION['user_id'] ?? null;
$role   = $_SESSION['user_role'] ?? '';

// Inscriptions de l'étudiant (pour bouton "Déjà inscrit")
$myEnrollments = [];
if($userId && $role==='etudiant') {
    $en = $pdo->prepare('SELECT idCours FROM Inscription WHERE idEtudiant=?');
    $en->execute([$userId]);
    $myEnrollments = array_column($en->fetchAll(),'idCours');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Cours – EduLearn</title>
  <meta name="description" content="Explorez tous les cours disponibles sur EduLearn : programmation, cybersécurité, IA, design."/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<div class="bg-animated"></div>

<nav class="navbar">
  <a class="navbar-brand" href="../index.php">Edu<span>Learn</span></a>
  <div class="nav-links">
    <a href="../index.php">Accueil</a>
    <a href="courses.php" class="active">Cours</a>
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

<div class="container section">
  <!-- Header -->
  <div style="margin-bottom:2rem;">
    <h1 class="section-title">🎓 Tous les cours</h1>
    <p class="section-sub"><?= count($courses) ?> cours trouvés</p>
  </div>

  <div style="display:grid;grid-template-columns:240px 1fr;gap:2rem;">
    <!-- SIDEBAR FILTRES -->
    <aside>
      <div class="card" style="position:sticky;top:90px;">
        <h3 style="font-weight:700;margin-bottom:1rem;font-size:.95rem;">🔍 Recherche</h3>
        <form method="GET" action="">
          <input type="hidden" name="cat"   value="<?= $catId ?>"/>
          <input type="hidden" name="level" value="<?= sanitize($level) ?>"/>
          <input type="hidden" name="sort"  value="<?= sanitize($sort) ?>"/>
          <input type="text" name="q" class="form-control" placeholder="Titre, description..." value="<?= sanitize($search) ?>" style="margin-bottom:.8rem;"/>
          <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Chercher</button>
        </form>

        <hr style="border-color:var(--clr-border);margin:1.2rem 0;"/>

        <h3 style="font-weight:700;margin-bottom:.8rem;font-size:.95rem;">📁 Catégories</h3>
        <a href="courses.php?sort=<?= sanitize($sort) ?>" class="<?= !$catId?'active':'' ?>" style="display:block;padding:.4rem .6rem;border-radius:var(--radius-sm);color:<?= !$catId?'var(--clr-primary)':'var(--clr-text-muted)' ?>;font-size:.88rem;margin-bottom:.3rem;">Toutes (<?= array_sum(array_column($categories,'nb')) ?>)</a>
        <?php foreach($categories as $cat): ?>
        <a href="courses.php?cat=<?= $cat['idCategorie'] ?>&sort=<?= sanitize($sort) ?>" style="display:block;padding:.4rem .6rem;border-radius:var(--radius-sm);color:<?= $catId==$cat['idCategorie']?'var(--clr-primary)':'var(--clr-text-muted)' ?>;font-size:.88rem;margin-bottom:.3rem;">
          <?= sanitize($cat['nomCategorie']) ?> (<?= $cat['nb'] ?>)
        </a>
        <?php endforeach; ?>

        <hr style="border-color:var(--clr-border);margin:1.2rem 0;"/>

        <h3 style="font-weight:700;margin-bottom:.8rem;font-size:.95rem;">📊 Niveau</h3>
        <?php foreach([''=>'Tous','debutant'=>'Débutant','intermediaire'=>'Intermédiaire','avance'=>'Avancé'] as $v=>$lbl): ?>
        <a href="courses.php?cat=<?= $catId ?>&level=<?= $v ?>&sort=<?= sanitize($sort) ?>&q=<?= urlencode($search) ?>"
           style="display:block;padding:.4rem .6rem;border-radius:var(--radius-sm);color:<?= $level===$v?'var(--clr-primary)':'var(--clr-text-muted)' ?>;font-size:.88rem;margin-bottom:.3rem;">
          <?= $lbl ?>
        </a>
        <?php endforeach; ?>
      </div>
    </aside>

    <!-- LISTE COURS -->
    <div>
      <!-- Tri -->
      <div style="display:flex;gap:.6rem;margin-bottom:1.5rem;flex-wrap:wrap;">
        <?php foreach(['popular'=>'🔥 Populaires','newest'=>'🆕 Récents','rating'=>'⭐ Mieux notés','price_asc'=>'💰 Prix ↑','price_desc'=>'💰 Prix ↓'] as $v=>$lbl): ?>
        <a href="courses.php?cat=<?= $catId ?>&level=<?= sanitize($level) ?>&sort=<?= $v ?>&q=<?= urlencode($search) ?>"
           class="btn btn-sm <?= $sort===$v?'btn-primary':'btn-secondary' ?>"><?= $lbl ?></a>
        <?php endforeach; ?>
      </div>

      <?php if(empty($courses)): ?>
        <div class="card" style="text-align:center;padding:4rem;">
          <div style="font-size:4rem;margin-bottom:1rem;">🔍</div>
          <h3>Aucun cours trouvé</h3>
          <p style="color:var(--clr-text-muted);margin-top:.5rem;">Essayez d'autres filtres ou mots-clés.</p>
          <a href="courses.php" class="btn btn-primary" style="margin-top:1rem;">Réinitialiser</a>
        </div>
      <?php else: ?>
        <div class="grid-courses">
          <?php foreach($courses as $c):
            $note = $c['noteMoyenne'] ?? 0;
            $stars = str_repeat('★',round($note)).str_repeat('☆',5-round($note));
            $enrolled = in_array($c['idCours'], $myEnrollments);
          ?>
          <div class="course-card">
            <div class="course-thumb" style="background:linear-gradient(135deg,hsl(<?= ($c['idCours']*47)%360 ?>,60%,30%),hsl(<?= ($c['idCours']*47+120)%360 ?>,60%,20%));">
              <span style="position:relative;z-index:1;">📚</span>
            </div>
            <div class="course-body">
              <span class="course-badge"><?= sanitize($c['nomCategorie'] ?? 'Général') ?></span>
              <div class="course-title"><?= sanitize($c['titre']) ?></div>
              <div style="font-size:.8rem;color:var(--clr-text-muted);margin-bottom:.4rem;">Par <?= sanitize($c['enseignantNom']) ?></div>
              <div class="stars"><?= $stars ?> <span style="color:var(--clr-text-muted);font-size:.78rem;">(<?= $note ?: '–' ?>)</span></div>
              <div class="course-meta">
                <span>⏱ <?= $c['dureeHeures'] ?>h</span>
                <span>📖 <?= $c['nbChapitres'] ?> chap.</span>
                <span>👥 <?= $c['nbInscrits'] ?></span>
              </div>
              <div style="margin-top:.4rem;">
                <span class="badge badge-<?= $c['niveau']==='avance'?'danger':($c['niveau']==='intermediaire'?'warning':'success') ?>"><?= $levelLabel[$c['niveau']] ?></span>
              </div>
              <div style="display:flex;align-items:center;justify-content:space-between;margin-top:1rem;">
                <span class="course-price"><?= $c['prix']>0 ? number_format($c['prix'],2).' €' : '🆓 Gratuit' ?></span>
                <?php if($enrolled): ?>
                  <a href="course_detail.php?id=<?= $c['idCours'] ?>" class="btn btn-secondary btn-sm">✓ Continuer</a>
                <?php else: ?>
                  <a href="course_detail.php?id=<?= $c['idCours'] ?>" class="btn btn-primary btn-sm">Voir →</a>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<footer class="footer"><p>© 2024 EduLearn – Tous droits réservés</p></footer>
</body>
</html>
