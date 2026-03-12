<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['role'], $_SESSION['student_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit;
}

$student_id = $_SESSION['student_id'];
if (!isset($_GET['subject_id'])) die("Invalid Request");
$subject_id = intval($_GET['subject_id']);

$studentQ = mysqli_query($conn, "SELECT class FROM students WHERE student_id='$student_id'");
$student  = mysqli_fetch_assoc($studentQ);
$class    = $student['class'];

$infoQ = mysqli_query($conn,
    "SELECT s.subject_name, u.username AS teacher_name
     FROM teacher_allocation ta
     JOIN subjects s ON ta.subject_id = s.subject_id
     JOIN users u ON ta.faculty_id = u.id
     WHERE ta.subject_id='$subject_id' AND ta.class='$class'"
);
$info = mysqli_fetch_assoc($infoQ);
if (!$info) die("Invalid Subject Allocation");

$check = mysqli_query($conn,
    "SELECT student_id FROM feedback WHERE student_id='$student_id' AND subject_id='$subject_id'"
);
if (mysqli_num_rows($check) > 0) {
    die("<!DOCTYPE html><html><head><meta charset='UTF-8'>
    <link href='https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Nunito:wght@500;600&display=swap' rel='stylesheet'>
    <style>
      *{margin:0;padding:0;box-sizing:border-box;}
      body{font-family:'Nunito',sans-serif;background:#f7f5f2;display:flex;align-items:center;justify-content:center;min-height:100vh;}
      .box{text-align:center;background:#fff;border:1px solid #e4ddd5;border-radius:20px;padding:52px 44px;box-shadow:0 8px 32px rgba(44,40,37,.1);max-width:400px;}
      .icon{width:56px;height:56px;border-radius:50%;background:#d8edd8;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;}
      .icon svg{width:26px;height:26px;stroke:#3d7a50;fill:none;stroke-width:2.5;}
      h2{font-family:'Playfair Display',serif;font-size:22px;color:#2c2825;margin-bottom:8px;}
      p{color:#6b6460;font-size:13.5px;margin-bottom:26px;line-height:1.6;}
      a{display:inline-block;padding:11px 28px;background:#c47d3e;color:#fff;border-radius:999px;text-decoration:none;font-weight:700;font-size:13px;}
    </style></head><body>
    <div class='box'>
      <div class='icon'><svg viewBox='0 0 24 24'><polyline points='20 6 9 17 4 12'/></svg></div>
      <h2>Already Submitted</h2>
      <p>You have already submitted your feedback for this subject. Thank you for your response.</p>
      <a href='dashboard.php'>Back to Dashboard</a>
    </div></body></html>");
}

if (isset($_POST['submit_feedback'])) {
    $values = [];
    for ($i = 1; $i <= 15; $i++) $values[$i] = intval($_POST["q$i"]);
    mysqli_query($conn,
        "INSERT INTO feedback (student_id,subject_id,q1,q2,q3,q4,q5,q6,q7,q8,q9,q10,q11,q12,q13,q14,q15)
         VALUES ('$student_id','$subject_id',
         '{$values[1]}','{$values[2]}','{$values[3]}','{$values[4]}','{$values[5]}',
         '{$values[6]}','{$values[7]}','{$values[8]}','{$values[9]}','{$values[10]}',
         '{$values[11]}','{$values[12]}','{$values[13]}','{$values[14]}','{$values[15]}')"
    );
    header("Location: dashboard.php");
    exit;
}

$questions = [
    "Subject knowledge of the teacher",
    "Teaching methodology",
    "Communication skills",
    "Clarity of explanation",
    "Use of real-life examples",
    "Classroom control",
    "Punctuality",
    "Syllabus coverage",
    "Student engagement",
    "Encourages questions",
    "Fair evaluation",
    "Availability outside class",
    "Practical knowledge",
    "Motivation provided",
    "Overall satisfaction"
];

$ratingLabels = [1 => 'Poor', 2 => 'Fair', 3 => 'Average', 4 => 'Good', 5 => 'Excellent'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Feedback Form</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Nunito:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
  --cream:      #f7f5f2;
  --white:      #ffffff;
  --stone:      #f0ece6;
  --border:     #e4ddd5;
  --text:       #2c2825;
  --sub:        #6b6460;
  --muted:      #a09890;
  --primary:    #c47d3e;
  --primary-l:  #f5e8d8;
  --primary-d:  #9d6230;
  --green:      #3d7a50;
  --green-l:    #d8edd8;
  --green-b:    #a8d8a8;
  --shadow-sm:  0 2px 8px rgba(44,40,37,.06);
  --shadow:     0 6px 24px rgba(44,40,37,.09);
  --shadow-lg:  0 16px 48px rgba(44,40,37,.12);
}

*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
html { scroll-behavior:smooth; }

body {
  font-family: 'Nunito', sans-serif;
  background: var(--cream);
  color: var(--text);
  min-height: 100vh;
}

/* ── Subtle background ── */
body::before {
  content:'';
  position:fixed; inset:0; z-index:0; pointer-events:none;
  background:
    radial-gradient(ellipse 55% 45% at 0% 0%,   rgba(249,216,172,.32) 0%, transparent 60%),
    radial-gradient(ellipse 45% 40% at 100% 80%, rgba(191,222,192,.28) 0%, transparent 60%);
}

/* ── Navbar ── */
.nav {
  position: sticky; top:0; z-index:200;
  background: rgba(247,245,242,.94);
  backdrop-filter: blur(18px);
  border-bottom: 1px solid var(--border);
  display: flex; align-items:center; justify-content:space-between;
  padding: 0 48px; height:64px;
}
.nav-brand { display:flex; align-items:center; gap:10px; }
.nav-logo  { height:38px; }
.nav-title {
  font-family:'Playfair Display',serif;
  font-size:16px; font-weight:700; color:var(--text);
}
.nav-links { list-style:none; display:flex; gap:6px; }
.nav-links a {
  font-size:13px; font-weight:600; text-decoration:none; color:var(--sub);
  padding:7px 16px; border-radius:999px;
  transition: background .18s, color .18s;
}
.nav-links a:hover { background:var(--stone); color:var(--text); }
.nav-links .nl-out a {
  color:#b84040; background:#fdecea; border:1px solid #f5c6c2;
}
.nav-links .nl-out a:hover { background:#f8d6d4; }

/* ── Page ── */
.page {
  position: relative; z-index:1;
  max-width: 800px; margin:0 auto;
  padding: 40px 28px 90px;
}

/* ── Sticky progress ── */
.progress-bar-wrap {
  position: sticky; top:64px; z-index:100;
  background: var(--white);
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 14px 22px;
  margin-bottom: 28px;
  box-shadow: var(--shadow-sm);
  animation: fadeUp .4s ease both;
}
.pb-row {
  display:flex; justify-content:space-between; align-items:center;
  margin-bottom:9px;
}
.pb-label { font-size:12.5px; font-weight:600; color:var(--sub); }
.pb-count { font-size:13px; font-weight:700; color:var(--primary); }
.pb-track {
  height:7px; background:var(--stone); border-radius:999px; overflow:hidden;
}
.pb-fill {
  height:100%; border-radius:999px;
  background:linear-gradient(90deg, var(--primary), #dfa060);
  box-shadow:0 1px 6px rgba(196,125,62,.25);
  width:0%; transition:width .5s cubic-bezier(.4,0,.2,1);
}

/* ── Page title ── */
.page-title {
  margin-bottom:26px;
  animation:fadeUp .4s .05s ease both;
}
.page-title h1 {
  font-family:'Playfair Display',serif;
  font-size:26px; font-weight:700; margin-bottom:5px;
}
.page-title p { font-size:13.5px; color:var(--sub); line-height:1.6; }

/* ── Info banner ── */
.info-banner {
  background: var(--white);
  border: 1px solid var(--border);
  border-radius: 18px;
  padding: 22px 26px;
  margin-bottom:30px;
  box-shadow: var(--shadow);
  position:relative; overflow:hidden;
  animation:fadeUp .4s .08s ease both;
}
.info-banner::after {
  content:'';
  position:absolute; top:0; left:0; right:0; height:3px;
  background:linear-gradient(90deg, var(--primary), #e0a060, #6aae88, #6aaee8, var(--primary));
  background-size:300% 100%; animation:stripe 6s linear infinite;
}
@keyframes stripe {
  from{background-position:0%} to{background-position:300%}
}
.info-fields {
  display:grid; grid-template-columns:repeat(3,1fr); gap:18px;
}
.info-field label {
  display:block; font-size:10.5px; font-weight:700;
  text-transform:uppercase; letter-spacing:.7px;
  color:var(--muted); margin-bottom:4px;
}
.info-field span {
  font-size:14.5px; font-weight:700; color:var(--text);
}

/* ── Question card ── */
.q-wrap {
  opacity:0; animation: cardIn .4s ease forwards;
}
<?php for($i=1;$i<=15;$i++): ?>
.q-wrap:nth-child(<?= $i ?>) { animation-delay: <?= $i*0.04 ?>s; }
<?php endfor; ?>

.q-card {
  background:var(--white); border:1px solid var(--border);
  border-radius:18px; padding:22px 24px 24px;
  margin-bottom:14px;
  box-shadow: var(--shadow-sm);
  transition: transform .25s, box-shadow .25s, border-color .3s;
  position:relative;
}
.q-card::before {
  content:''; position:absolute;
  left:0; top:12px; bottom:12px; width:3px;
  background:var(--border); border-radius:0 3px 3px 0;
  transition:background .3s;
}
.q-card.answered { border-color: #c0dcc2; }
.q-card.answered::before { background:var(--green); }
.q-card:hover { transform:translateY(-3px); box-shadow:var(--shadow); }

.q-header {
  display:flex; align-items:flex-start; gap:12px;
  margin-bottom:18px;
}
.q-badge {
  min-width:28px; height:28px; border-radius:8px;
  display:flex; align-items:center; justify-content:center;
  background:var(--primary-l); color:var(--primary);
  font-size:11.5px; font-weight:800;
  flex-shrink:0; margin-top:1px;
  transition: background .3s, color .3s;
}
.q-card.answered .q-badge { background:var(--green-l); color:var(--green); }
.q-text { font-size:14.5px; font-weight:600; line-height:1.45; color:var(--text); }

/* done checkmark */
.q-done {
  position:absolute; top:18px; right:18px;
  width:22px; height:22px; border-radius:50%;
  background:var(--green-l); border:1.5px solid var(--green-b);
  display:none; align-items:center; justify-content:center;
}
.q-done svg { width:11px; height:11px; stroke:var(--green); stroke-width:2.8; fill:none; }
.q-card.answered .q-done { display:flex; }

/* ── Rating options ── */
.rating-row {
  display:flex; gap:10px; flex-wrap:wrap;
}

.r-opt { position:relative; }
.r-opt input { position:absolute; opacity:0; width:0; height:0; }

.r-opt label {
  display:flex; flex-direction:column; align-items:center;
  justify-content:center; gap:3px;
  width:72px; padding:10px 6px;
  background:var(--stone); border:1.5px solid var(--border);
  border-radius:12px; cursor:pointer;
  transition: all .2s;
  user-select:none;
}

.r-val {
  font-family:'Playfair Display',serif;
  font-size:18px; font-weight:700; color:var(--text);
  line-height:1; transition:color .2s;
}
.r-lbl {
  font-size:10px; font-weight:700;
  color:var(--muted); letter-spacing:.3px;
  text-transform:uppercase; transition:color .2s;
}

/* Dot indicator */
.r-dot {
  width:6px; height:6px; border-radius:50%;
  margin-top:2px;
  background:transparent;
  transition:background .2s;
}

.r-opt label:hover {
  border-color:var(--primary);
  background:var(--primary-l);
  transform:translateY(-3px);
  box-shadow:0 4px 12px rgba(196,125,62,.18);
}
.r-opt label:hover .r-val { color:var(--primary); }
.r-opt label:hover .r-lbl { color:var(--primary-d); }
.r-opt label:hover .r-dot { background:var(--primary); }

.r-opt input:checked + label {
  border-color:var(--primary);
  background:var(--primary-l);
  transform:translateY(-3px);
  box-shadow:0 5px 16px rgba(196,125,62,.22);
}
.r-opt input:checked + label .r-val { color:var(--primary-d); }
.r-opt input:checked + label .r-lbl { color:var(--primary-d); }
.r-opt input:checked + label .r-dot { background:var(--primary); }

/* ── Submit section ── */
.submit-section {
  margin-top:36px; text-align:center;
  animation:fadeUp .4s .28s ease both;
}
.submit-note {
  font-size:13px; color:var(--muted);
  margin-bottom:18px; line-height:1.6;
}
.submit-note.complete { color:var(--green); font-weight:700; }

.btn-submit {
  display:inline-flex; align-items:center; gap:10px;
  padding:13px 42px; border-radius:999px; border:none;
  background:var(--primary); color:#fff;
  font-family:'Nunito',sans-serif;
  font-size:14.5px; font-weight:800;
  cursor:pointer;
  box-shadow:0 6px 20px rgba(196,125,62,.28);
  transition: all .25s;
}
.btn-submit:hover:not(:disabled) {
  background:var(--primary-d);
  box-shadow:0 10px 28px rgba(196,125,62,.4);
  transform:translateY(-2px);
}
.btn-submit:disabled {
  background:#ccc0b4; cursor:not-allowed;
  box-shadow:none;
}
.btn-submit svg {
  width:16px; height:16px;
  stroke:currentColor; fill:none; stroke-width:2.5;
  transition:transform .2s;
}
.btn-submit:hover:not(:disabled) svg { transform:translateX(4px); }

/* ── Animations ── */
@keyframes fadeUp {
  from{opacity:0;transform:translateY(16px);}
  to  {opacity:1;transform:translateY(0);}
}
@keyframes cardIn {
  from{opacity:0;transform:translateY(12px);}
  to  {opacity:1;transform:translateY(0);}
}

/* ── Responsive ── */
@media(max-width:700px){
  .nav{padding:0 18px;}
  .page{padding:28px 14px 70px;}
  .info-fields{grid-template-columns:1fr;}
  .rating-row{gap:7px;}
  .r-opt label{width:58px;}
}
</style>
</head>
<body>

<!-- Navbar -->
<nav class="nav">
  <div class="nav-brand">
    <img src="/feedback_system/assets/logo.png" class="nav-logo" alt="Logo"
         onerror="this.style.display='none'">
    <span class="nav-title">Feedback Portal</span>
  </div>
  <ul class="nav-links">
    <li><a href="dashboard.php">Dashboard</a></li>
    <li class="nl-out"><a href="../logout.php">Logout</a></li>
  </ul>
</nav>

<div class="page">

  <!-- Progress -->
  <div class="progress-bar-wrap">
    <div class="pb-row">
      <span class="pb-label">Form Completion</span>
      <span class="pb-count" id="pbCount">0 / <?= count($questions) ?> answered</span>
    </div>
    <div class="pb-track"><div class="pb-fill" id="pbFill"></div></div>
  </div>

  <!-- Title -->
  <div class="page-title">
    <h1>Student Feedback Form</h1>
    <p>Please rate each parameter carefully. Your honest response contributes to better academic quality.</p>
  </div>

  <!-- Info -->
  <div class="info-banner">
    <div class="info-fields">
      <div class="info-field">
        <label>Subject</label>
        <span><?= htmlspecialchars($info['subject_name']) ?></span>
      </div>
      <div class="info-field">
        <label>Teacher</label>
        <span><?= htmlspecialchars($info['teacher_name']) ?></span>
      </div>
      <div class="info-field">
        <label>Class</label>
        <span><?= htmlspecialchars($class) ?></span>
      </div>
    </div>
  </div>

  <!-- Questions -->
  <form method="post" id="feedbackForm">

    <?php foreach ($questions as $i => $q):
      $n = $i + 1;
    ?>
    <div class="q-wrap">
      <div class="q-card" id="qc<?= $n ?>">
        <div class="q-done">
          <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
        </div>

        <div class="q-header">
          <div class="q-badge"><?= $n ?></div>
          <div class="q-text"><?= htmlspecialchars($q) ?></div>
        </div>

        <div class="rating-row">
          <?php foreach ($ratingLabels as $rv => $rl): ?>
          <div class="r-opt">
            <input type="radio"
                   name="q<?= $n ?>"
                   id="q<?= $n ?>v<?= $rv ?>"
                   value="<?= $rv ?>"
                   required
                   onchange="onRate(<?= $n ?>)">
            <label for="q<?= $n ?>v<?= $rv ?>">
              <span class="r-val"><?= $rv ?></span>
              <span class="r-lbl"><?= $rl ?></span>
              <span class="r-dot"></span>
            </label>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>

    <!-- Submit -->
    <div class="submit-section">
      <p class="submit-note" id="submitNote">
        Please answer all <?= count($questions) ?> questions to enable submission.
      </p>
      <button type="submit" name="submit_feedback" class="btn-submit" id="submitBtn" disabled>
        Submit Feedback
        <svg viewBox="0 0 24 24"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </button>
    </div>

  </form>

</div>

<script>
const total    = <?= count($questions) ?>;
const answered = new Set();

function onRate(n) {
  answered.add(n);

  // Card state
  document.getElementById('qc' + n).classList.add('answered');

  // Progress bar
  const pct = Math.round((answered.size / total) * 100);
  document.getElementById('pbFill').style.width = pct + '%';
  document.getElementById('pbCount').textContent = answered.size + ' / ' + total + ' answered';

  // Submit note + button
  const rem = total - answered.size;
  const note = document.getElementById('submitNote');
  const btn  = document.getElementById('submitBtn');

  if (rem === 0) {
    note.textContent = 'All questions answered. You may now submit your feedback.';
    note.classList.add('complete');
    btn.disabled = false;
  } else {
    note.textContent = rem + ' question' + (rem > 1 ? 's' : '') + ' remaining before you can submit.';
    note.classList.remove('complete');
  }

  // Auto-scroll to next unanswered
  for (let i = n + 1; i <= total; i++) {
    if (!answered.has(i)) {
      setTimeout(() => {
        document.getElementById('qc' + i)
          .scrollIntoView({ behavior:'smooth', block:'center' });
      }, 180);
      break;
    }
  }
}
</script>
</body>
</html>