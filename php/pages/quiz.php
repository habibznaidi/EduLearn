<?php
require_once __DIR__ . '/../config/db.php';
requireLogin();
requireRole('etudiant');

$pdo    = getDB();
$quizId = intval($_GET['id'] ?? 0);
$userId = $_SESSION['user_id'];

if(!$quizId) { header('Location: courses.php'); exit; }

$quiz = $pdo->prepare("
    SELECT q.*, c.titre AS coursTitre, c.idCours
    FROM Quiz q JOIN Cours c ON c.idCours = q.idCours
    WHERE q.idQuiz = ?
");
$quiz->execute([$quizId]);
$quiz = $quiz->fetch();
if(!$quiz) { header('Location: courses.php'); exit; }

// Vérifier que l'étudiant est inscrit au cours
$chk = $pdo->prepare('SELECT 1 FROM Inscription WHERE idEtudiant=? AND idCours=? AND statut="actif"');
$chk->execute([$userId, $quiz['idCours']]);
if(!$chk->fetch()) { header('Location: course_detail.php?id='.$quiz['idCours']); exit; }

// Questions
$questions = $pdo->prepare('SELECT * FROM Question WHERE idQuiz=? ORDER BY idQuestion');
$questions->execute([$quizId]);
$questions = $questions->fetchAll();

$result = null;
$score  = 0;
$details = [];

if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['submit_quiz'])) {
    foreach($questions as $q) {
        $chosen  = $_POST['rep_'.$q['idQuestion']] ?? null;
        $correct = ($chosen === $q['bonneReponse']);
        if($correct) $score += $q['points'];
        $details[$q['idQuestion']] = ['chosen'=>$chosen,'correct'=>$correct,'bonne'=>$q['bonneReponse'],'points'=>$q['points']];
    }
    // Sauvegarder
    $tentative = 1;
    $last = $pdo->prepare('SELECT MAX(tentative) AS t FROM ResultatQuiz WHERE idEtudiant=? AND idQuiz=?');
    $last->execute([$userId,$quizId]);
    $r = $last->fetch();
    if($r['t']) $tentative = $r['t']+1;

    $ins = $pdo->prepare('INSERT INTO ResultatQuiz(score,datePassage,tentative,idEtudiant,idQuiz) VALUES(?,CURDATE(),?,?,?)');
    $ins->execute([$score, $tentative, $userId, $quizId]);
    $result = ['score'=>$score,'tentative'=>$tentative,'total'=>array_sum(array_column($questions,'points'))];
}

$optLabels = ['A'=>'A','B'=>'B','C'=>'C','D'=>'D'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title><?= sanitize($quiz['titreQuiz']) ?> – EduLearn</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<div class="bg-animated"></div>

<nav class="navbar">
  <a class="navbar-brand" href="../index.php">Edu<span>Learn</span></a>
  <div class="nav-links">
    <a href="course_detail.php?id=<?= $quiz['idCours'] ?>">← Retour au cours</a>
    <a href="dashboard.php">Dashboard</a>
  </div>
  <div class="nav-user">
    <?php $u=getCurrentUser(); $ini=strtoupper(substr($u['prenom'],0,1).substr($u['nom'],0,1)); ?>
    <div class="avatar"><?= $ini ?></div>
    <a href="../actions/logout.php" class="btn btn-secondary btn-sm">Déconnexion</a>
  </div>
</nav>

<div class="container" style="padding:2rem;max-width:800px;">
  <!-- En-tête quiz -->
  <div class="card" style="margin-bottom:2rem;background:linear-gradient(135deg,rgba(108,99,255,.15),rgba(0,212,170,.08));">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;">
      <div>
        <h1 style="font-family:'Outfit',sans-serif;font-size:1.6rem;font-weight:800;margin-bottom:.4rem;">📝 <?= sanitize($quiz['titreQuiz']) ?></h1>
        <p style="color:var(--clr-text-muted);font-size:.9rem;">Cours : <?= sanitize($quiz['coursTitre']) ?></p>
      </div>
      <div style="display:flex;gap:1rem;flex-wrap:wrap;">
        <div style="text-align:center;padding:.8rem 1.2rem;background:var(--clr-surface2);border-radius:var(--radius-sm);">
          <div style="font-size:1.3rem;font-weight:800;"><?= count($questions) ?></div>
          <div style="font-size:.75rem;color:var(--clr-text-muted);">Questions</div>
        </div>
        <div style="text-align:center;padding:.8rem 1.2rem;background:var(--clr-surface2);border-radius:var(--radius-sm);">
          <div style="font-size:1.3rem;font-weight:800;"><?= $quiz['scoreMax'] ?></div>
          <div style="font-size:.75rem;color:var(--clr-text-muted);">Points max</div>
        </div>
        <div style="text-align:center;padding:.8rem 1.2rem;background:var(--clr-surface2);border-radius:var(--radius-sm);">
          <div style="font-size:1.3rem;font-weight:800;" id="timer"><?= $quiz['dureeMin'] ?>:00</div>
          <div style="font-size:.75rem;color:var(--clr-text-muted);">Durée</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Résultat -->
  <?php if($result): ?>
  <div class="card" style="margin-bottom:2rem;text-align:center;background:linear-gradient(135deg,rgba(<?= $result['score']>=$result['total']*0.7?'0,212,170':'255,101,132' ?>,.15),transparent);">
    <div style="font-size:4rem;margin-bottom:1rem;"><?= $result['score']>=$result['total']*0.7 ? '🏆' : '💪' ?></div>
    <h2 style="font-family:'Outfit',sans-serif;font-size:2rem;font-weight:800;margin-bottom:.5rem;">
      <?= $result['score'] ?> / <?= $result['total'] ?> points
    </h2>
    <div style="font-size:1.5rem;font-weight:700;color:var(--clr-<?= $result['score']>=$result['total']*0.7?'secondary':'accent' ?>);margin-bottom:.5rem;">
      <?= round($result['score']*100/$result['total']) ?>%
    </div>
    <p style="color:var(--clr-text-muted);">
      <?= $result['score']>=$result['total']*0.7 ? 'Félicitations ! Vous avez réussi ce quiz.' : 'Continuez à vous entraîner, vous pouvez faire mieux !' ?>
    </p>
    <p style="font-size:.82rem;color:var(--clr-text-dim);margin-top:.5rem;">Tentative n°<?= $result['tentative'] ?></p>
    <div style="display:flex;gap:1rem;justify-content:center;margin-top:1.5rem;">
      <a href="course_detail.php?id=<?= $quiz['idCours'] ?>" class="btn btn-secondary">← Retour au cours</a>
      <a href="dashboard.php" class="btn btn-primary">📊 Dashboard</a>
    </div>
  </div>

  <!-- Correction détaillée -->
  <h2 style="font-size:1.1rem;font-weight:700;margin-bottom:1rem;">📋 Correction détaillée</h2>
  <?php foreach($questions as $idx=>$q):
    $det = $details[$q['idQuestion']] ?? null;
  ?>
  <div class="card" style="margin-bottom:1rem;border-color:<?= $det&&$det['correct']?'rgba(0,212,170,.3)':'rgba(255,101,132,.3)' ?>;">
    <div style="display:flex;gap:.8rem;margin-bottom:1rem;">
      <div style="width:32px;height:32px;border-radius:50%;background:<?= $det&&$det['correct']?'var(--clr-secondary)':'var(--clr-accent)' ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-weight:700;">
        <?= $det&&$det['correct'] ? '✓' : '✗' ?>
      </div>
      <div>
        <div style="font-weight:600;margin-bottom:.2rem;">Q<?= $idx+1 ?>. <?= sanitize($q['contenuQuestion']) ?></div>
        <div style="font-size:.78rem;color:var(--clr-text-muted);"><?= $q['points'] ?> point(s)</div>
      </div>
    </div>
    <?php foreach(['A'=>$q['optionA'],'B'=>$q['optionB'],'C'=>$q['optionC'],'D'=>$q['optionD']] as $letter=>$opt):
      if(!$opt) continue;
      $isCorrect = $letter === $q['bonneReponse'];
      $isChosen  = $det && $det['chosen'] === $letter;
    ?>
    <div style="display:flex;align-items:center;gap:.8rem;padding:.6rem .8rem;border-radius:var(--radius-sm);margin-bottom:.4rem;background:<?= $isCorrect?'rgba(0,212,170,.1)':($isChosen&&!$isCorrect?'rgba(255,101,132,.1)':'var(--clr-surface2)') ?>;border:1px solid <?= $isCorrect?'rgba(0,212,170,.3)':($isChosen&&!$isCorrect?'rgba(255,101,132,.3)':'transparent') ?>;">
      <div style="width:28px;height:28px;border-radius:50%;background:var(--clr-surface);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.82rem;flex-shrink:0;"><?= $letter ?></div>
      <span style="font-size:.88rem;"><?= sanitize($opt) ?></span>
      <?php if($isCorrect): ?><span style="margin-left:auto;font-size:.8rem;color:var(--clr-secondary);">✓ Correcte</span><?php endif; ?>
      <?php if($isChosen&&!$isCorrect): ?><span style="margin-left:auto;font-size:.8rem;color:var(--clr-accent);">✗ Votre réponse</span><?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>

  <?php else: ?>
  <!-- FORMULAIRE QUIZ -->
  <form method="POST" action="" id="quizForm">
    <?php foreach($questions as $idx=>$q): ?>
    <div class="card" style="margin-bottom:1.2rem;" id="question-<?= $q['idQuestion'] ?>">
      <div style="display:flex;gap:.8rem;margin-bottom:1rem;">
        <div style="width:36px;height:36px;border-radius:50%;background:var(--grad-primary);display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0;"><?= $idx+1 ?></div>
        <div>
          <div style="font-weight:600;font-size:1rem;"><?= sanitize($q['contenuQuestion']) ?></div>
          <div style="font-size:.78rem;color:var(--clr-text-muted);"><?= $q['points'] ?> point(s)</div>
        </div>
      </div>
      <?php foreach(['A'=>$q['optionA'],'B'=>$q['optionB'],'C'=>$q['optionC'],'D'=>$q['optionD']] as $letter=>$opt):
        if(!$opt) continue;
      ?>
      <label class="quiz-option" id="opt-<?= $q['idQuestion'].$letter ?>">
        <input type="radio" name="rep_<?= $q['idQuestion'] ?>" value="<?= $letter ?>" style="display:none;"
               onchange="selectOption(<?= $q['idQuestion'] ?>,'<?= $letter ?>')"/>
        <div class="option-letter"><?= $letter ?></div>
        <span><?= sanitize($opt) ?></span>
      </label>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:2rem;">
      <span style="font-size:.85rem;color:var(--clr-text-muted);" id="answered">0 / <?= count($questions) ?> réponses</span>
      <button type="submit" name="submit_quiz" class="btn btn-primary" id="submitBtn">
        🏁 Soumettre le quiz
      </button>
    </div>
  </form>
  <?php endif; ?>
</div>

<footer class="footer"><p>© 2024 EduLearn</p></footer>

<script>
// Timer
<?php if(!$result): ?>
let seconds = <?= $quiz['dureeMin'] ?> * 60;
const timer = document.getElementById('timer');
const iv = setInterval(() => {
  if(seconds <= 0) { clearInterval(iv); document.getElementById('quizForm').submit(); return; }
  seconds--;
  const m = Math.floor(seconds/60), s = seconds%60;
  timer.textContent = m+':'+(s<10?'0':'')+s;
  if(seconds < 60) timer.style.color = 'var(--clr-accent)';
}, 1000);

// Option selection
let answered = 0;
const total   = <?= count($questions) ?>;
const counts  = {};

function selectOption(qId, letter) {
  if(!counts[qId]) { counts[qId]=true; answered++; }
  document.getElementById('answered').textContent = answered+' / '+total+' réponses';

  ['A','B','C','D'].forEach(l => {
    const el = document.getElementById('opt-'+qId+l);
    if(el) el.classList.remove('selected');
  });
  const sel = document.getElementById('opt-'+qId+letter);
  if(sel) sel.classList.add('selected');
}
<?php endif; ?>
</script>
</body>
</html>
