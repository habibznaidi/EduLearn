<?php
// ============================================================
//  EduLearn – Centre de Certificats
// ============================================================
require_once __DIR__ . '/../config/db.php';
requireLogin();
requireRole('etudiant');

$pdo      = getDB();
$userId   = $_SESSION['user_id'];
$user     = getCurrentUser();
$initials = strtoupper(substr($user['prenom'],0,1).substr($user['nom'],0,1));

// Récupérer les certificats de l'étudiant
$stmt = $pdo->prepare("
    SELECT cert.*, c.titre AS coursTitre, c.dureeHeures, cat.nomCategorie, 
           CONCAT(u.prenom,' ',u.nom) AS enseignantNom
    FROM Certificat cert
    JOIN Cours c ON c.idCours = cert.idCours
    LEFT JOIN Categorie cat ON cat.idCategorie = c.idCategorie
    JOIN Enseignant en ON en.idEnseignant = c.idEnseignant
    JOIN Utilisateur u ON u.idUser = en.idEnseignant
    WHERE cert.idEtudiant = ?
    ORDER BY cert.dateObtention DESC
");
$stmt->execute([$userId]);
$certs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Mes Certificats – EduLearn</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <style>
    /* Styles spécifiques pour l'affichage premium du certificat */
    .cert-item {
      background: linear-gradient(135deg, rgba(255,215,0,0.1) 0%, rgba(108,99,255,0.08) 100%);
      border: 1px solid rgba(255,215,0,0.25);
      position: relative;
      overflow: hidden;
    }
    .cert-item::before {
      content: '🏆';
      position: absolute;
      right: -10px;
      bottom: -10px;
      font-size: 8rem;
      opacity: 0.08;
      pointer-events: none;
    }
    .cert-item:hover {
      border-color: var(--clr-gold);
      box-shadow: 0 0 25px rgba(255,215,0,0.2);
    }
    .cert-badge-gold {
      background: rgba(255,215,0,0.15);
      color: var(--clr-gold);
      border: 1px solid rgba(255,215,0,0.3);
    }

    /* Modal / Print styles */
    .modal {
      display: none;
      position: fixed;
      inset: 0;
      z-index: 1000;
      background: rgba(13, 15, 26, 0.95);
      backdrop-filter: blur(10px);
      align-items: center;
      justify-content: center;
      padding: 2rem;
    }
    .modal.active {
      display: flex;
    }
    .cert-document {
      background: #fff;
      color: #1a1a2e;
      width: 100%;
      max-width: 800px;
      padding: 3rem;
      border: 15px double #ffd700;
      border-radius: 4px;
      text-align: center;
      position: relative;
      box-shadow: 0 10px 50px rgba(0,0,0,0.5);
    }
    .cert-document::after {
      content: '';
      position: absolute;
      inset: 0;
      border: 2px solid #ffd700;
      margin: 5px;
      pointer-events: none;
    }
    .cert-title-doc {
      font-family: 'Outfit', sans-serif;
      font-size: 2.2rem;
      font-weight: 800;
      color: #6c63ff;
      text-transform: uppercase;
      letter-spacing: 2px;
      margin-bottom: 1.5rem;
    }
    .cert-text-doc {
      font-size: 1.1rem;
      line-height: 1.8;
      margin: 1.5rem 0;
    }
    .cert-course-doc {
      font-family: 'Outfit', sans-serif;
      font-size: 1.8rem;
      font-weight: 700;
      color: #00d4aa;
      margin: 1rem 0;
      text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
    }
    .cert-footer-doc {
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
      margin-top: 3rem;
      border-top: 1px solid #ddd;
      padding-top: 1.5rem;
    }
    .cert-signature {
      text-align: center;
    }
    .cert-signature-line {
      width: 150px;
      border-bottom: 1px solid #1a1a2e;
      margin: 0.5rem auto;
    }
    .close-modal {
      position: absolute;
      top: 1rem;
      right: 1.5rem;
      font-size: 2.5rem;
      color: #fff;
      cursor: pointer;
      font-weight: 700;
      transition: color .2s;
    }
    .close-modal:hover {
      color: var(--clr-accent);
    }

    @media print {
      body * {
        visibility: hidden;
      }
      .modal, .modal.active {
        display: block !important;
        position: absolute;
        left: 0; top: 0;
        background: transparent;
        backdrop-filter: none;
        width: 100%;
        padding: 0;
      }
      .modal * {
        visibility: visible;
      }
      .cert-document {
        box-shadow: none;
        border: 15px double #ffd700;
        margin: 0 auto;
      }
      .no-print {
        display: none !important;
      }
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
      <div class="sidebar-role">👩‍🎓 Étudiant</div>
    </div>
    <nav class="sidebar-nav">
      <a href="dashboard.php"><span class="icon">📊</span> Dashboard</a>
      <a href="profile.php"><span class="icon">👤</span> Mon Compte</a>
      <a href="courses.php"><span class="icon">📚</span> Explorer les cours</a>
      <a href="mes_cours.php"><span class="icon">🎓</span> Mes cours</a>
      <a href="mes_quiz.php"><span class="icon">📝</span> Mes quiz</a>
      <a href="mes_certificats.php" class="active"><span class="icon">🏆</span> Certificats</a>
      <a href="favoris.php"><span class="icon">❤️</span> Favoris</a>
      <a href="../actions/logout.php" style="color:var(--clr-accent)!important;margin-top:1rem;"><span class="icon">🚪</span> Déconnexion</a>
    </nav>
  </aside>

  <!-- MAIN CONTENT -->
  <main class="main-content">
    <div style="margin-bottom:2rem;">
      <h1 style="font-family:'Outfit',sans-serif;font-size:1.6rem;font-weight:800;">
        🏆 Centre de Certificats
      </h1>
      <p style="color:var(--clr-text-muted);">Consultez et imprimez vos certifications officielles d'accomplissement</p>
    </div>

    <!-- CERTIFICATS -->
    <?php if(empty($certs)): ?>
      <div class="card animate-in" style="text-align:center;padding:4rem;">
        <div style="font-size:4rem;margin-bottom:1.5rem;">🏆</div>
        <h3>Aucun certificat obtenu</h3>
        <p style="color:var(--clr-text-muted);margin-top:.5rem;">
          Vous devez terminer à 100% tous les chapitres d'un cours pour obtenir un certificat officiel.
        </p>
        <a href="mes_cours.php" class="btn btn-primary" style="margin-top:1.5rem;">Continuer mes cours</a>
      </div>
    <?php else: ?>
      <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(320px, 1fr)); gap:1.5rem;" class="animate-in">
        <?php foreach($certs as $c): ?>
          <div class="card cert-item">
            <span class="badge cert-badge-gold" style="margin-bottom:1rem;">🏆 Certifié</span>
            <h3 style="font-family:'Outfit',sans-serif; font-size:1.15rem; font-weight:700; margin-bottom:.5rem; height:48px; overflow:hidden; text-overflow:ellipsis; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical;">
              <?= sanitize($c['coursTitre']) ?>
            </h3>
            <p style="font-size:.8rem; color:var(--clr-text-muted); margin-bottom:.3rem;">
              Délivré le : <strong><?= $c['dateObtention'] ?></strong>
            </p>
            <p style="font-size:.8rem; color:var(--clr-text-muted); margin-bottom:1rem;">
              Code : <code style="color:var(--clr-gold); font-size:.82rem; background:rgba(255,215,0,0.08); padding:.1rem .3rem; border-radius:3px;"><?= $c['codeVerification'] ?></code>
            </p>
            <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid var(--clr-border); padding-top:1rem; margin-top:.5rem;">
              <span style="font-size:.8rem; color:var(--clr-text-dim);">LMS EduLearn Inc.</span>
              <button class="btn btn-primary btn-sm" onclick="showCert('<?= sanitize(addslashes($user['prenom'].' '.$user['nom'])) ?>', '<?= sanitize(addslashes($c['coursTitre'])) ?>', '<?= $c['dateObtention'] ?>', '<?= $c['codeVerification'] ?>', '<?= sanitize(addslashes($c['enseignantNom'])) ?>', '<?= $c['dureeHeures'] ?>')">Voir le certificat</button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
</div>

<!-- MODAL AFFICHAGE CERTIFICAT -->
<div id="certModal" class="modal">
  <span class="close-modal no-print" onclick="closeModal()">&times;</span>
  <div class="cert-document animate-in">
    <div style="display:flex;justify-content:center;margin-bottom:1rem;">
      <span style="font-family:'Outfit',sans-serif;font-size:1.8rem;font-weight:800;background:linear-gradient(135deg,#6c63ff 0%,#00d4aa 100%);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">EduLearn</span>
    </div>
    <div class="cert-title-doc">Certificat d'Accomplissement</div>
    <p style="font-size:1.1rem; font-style:italic; margin-bottom:.5rem;">Ce certificat est fièrement décerné à</p>
    <div style="font-family:'Outfit',sans-serif; font-size:2.2rem; font-weight:800; border-bottom:2px solid #6c63ff; display:inline-block; padding:0 2rem; margin:1rem 0; color:#1a1a2e;" id="modalStudentName">Emma Moreau</div>
    <p class="cert-text-doc">
      pour avoir complété avec succès et brio le cours officiel en ligne de <br>
      <strong><span id="modalCourseTitle" class="cert-course-doc">Python pour débutants</span></strong><br>
      représentant un volume horaire estimé de <strong id="modalHours">20</strong> heures d'apprentissage individuel.
    </p>
    <div class="cert-footer-doc">
      <div style="text-align:left; font-size:.85rem; color:#555;">
        Date de délivrance : <strong id="modalDate">2026-05-20</strong><br>
        Identifiant unique : <code style="color:#6c63ff; font-weight:600; font-size:.9rem;" id="modalCode">CERT-EDU-2024-PY02</code>
      </div>
      <div class="cert-signature">
        <div style="font-family:'Outfit',sans-serif; font-size:.95rem; font-weight:700; color:#1a1a2e;" id="modalTeacherName">Sophie Martin</div>
        <div class="cert-signature-line"></div>
        <div style="font-size:.75rem; color:#777;">Instructeur Expert</div>
      </div>
    </div>
    <div style="margin-top:2.5rem;" class="no-print">
      <button class="btn btn-primary" onclick="window.print()">🖨️ Imprimer / Sauvegarder PDF</button>
      <button class="btn btn-secondary" onclick="closeModal()" style="margin-left:.5rem;">Fermer</button>
    </div>
  </div>
</div>

<footer class="footer">
  <p>© 2024 EduLearn – Tous droits réservés</p>
</footer>

<script>
function showCert(studentName, courseTitle, date, code, teacherName, hours) {
  document.getElementById('modalStudentName').textContent = studentName;
  document.getElementById('modalCourseTitle').textContent = courseTitle;
  document.getElementById('modalDate').textContent = date;
  document.getElementById('modalCode').textContent = code;
  document.getElementById('modalTeacherName').textContent = teacherName;
  document.getElementById('modalHours').textContent = hours;
  
  document.getElementById('certModal').classList.add('active');
}

function closeModal() {
  document.getElementById('certModal').classList.remove('active');
}

// Close when clicking outside of the modal content
window.onclick = function(event) {
  const modal = document.getElementById('certModal');
  if (event.target === modal) {
    closeModal();
  }
}
</script>
</body>
</html>
