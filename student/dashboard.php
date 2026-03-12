<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit;
}

$student_id = $_SESSION['student_id'];

$studentQ = mysqli_query($conn, "SELECT * FROM students WHERE student_id='$student_id' LIMIT 1");
$student  = mysqli_fetch_assoc($studentQ);
if (!$student) die("Student not found");

$class = $student['class'];

$subjectsQuery = mysqli_query($conn,
    "SELECT s.subject_id, s.subject_name, ta.faculty_id, u.username AS faculty_name
     FROM teacher_allocation ta
     JOIN subjects s ON ta.subject_id = s.subject_id
     JOIN users u ON ta.faculty_id = u.id
     WHERE ta.class = '$class' AND ta.feedback_status = 'open'"
);

$totalSubjects  = mysqli_num_rows($subjectsQuery);
$submittedCount = 0;
$subjectRows    = [];
while ($r = mysqli_fetch_assoc($subjectsQuery)) {
    $chk = mysqli_query($conn,
        "SELECT 1 FROM feedback WHERE student_id='$student_id' AND subject_id='{$r['subject_id']}'"
    );
    $r['submitted'] = mysqli_num_rows($chk) > 0;
    if ($r['submitted']) $submittedCount++;
    $subjectRows[] = $r;
}
$pendingCount = $totalSubjects - $submittedCount;
$progressPct  = $totalSubjects > 0 ? round(($submittedCount / $totalSubjects) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Nunito:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
  --cream:          #faf8f4;
  --white:          #ffffff;
  --stone:          #f4f1eb;
  --border:         #e8e2d9;
  --text:           #2c2825;
  --sub:            #6b6460;
  --muted:          #a09890;
  --primary:        #c47d3e;
  --primary-light:  #f5e8d8;
  --primary-dark:   #9d6230;
  --green:          #3d7a50;
  --green-light:    #d8edd8;
  --amber:          #b07d2e;
  --amber-light:    #f5e8cc;
  --blue:           #3a6fa8;
  --blue-light:     #d8e8f5;
  --shadow-sm:      0 2px 8px rgba(44,40,37,.06);
  --shadow:         0 6px 24px rgba(44,40,37,.09);
  --shadow-lg:      0 16px 48px rgba(44,40,37,.13);
  --r:              16px;
}

*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
html { scroll-behavior:smooth; }

body {
  font-family: 'Nunito', sans-serif;
  background: var(--cream);
  color: var(--text);
  min-height: 100vh;
  overflow-x: hidden;
}

/* ── Soft background blobs ── */
.bg-blobs {
  position: fixed; inset:0;
  pointer-events: none; z-index:0; overflow:hidden;
}
.blob {
  position: absolute; border-radius:50%;
  filter: blur(90px); opacity:.28;
  animation: driftY 14s ease-in-out infinite;
}
.b1 { width:520px; height:520px; background:radial-gradient(circle,#f9d8ac,transparent 70%); top:-140px; left:-100px; animation-delay:0s; }
.b2 { width:420px; height:420px; background:radial-gradient(circle,#bfdec0,transparent 70%); top:35%; right:-120px; animation-delay:-5s; }
.b3 { width:360px; height:360px; background:radial-gradient(circle,#c5d9f0,transparent 70%); bottom:-80px; left:28%; animation-delay:-9s; }

@keyframes driftY {
  0%,100% { transform:translateY(0) scale(1); }
  50%      { transform:translateY(-28px) scale(1.03); }
}

/* ── Navbar ── */
.nav {
  position: sticky; top:0; z-index:200;
  background: rgba(250,248,244,.9);
  backdrop-filter: blur(18px);
  border-bottom: 1px solid var(--border);
  display: flex; align-items:center; justify-content:space-between;
  padding: 0 48px; height: 64px;
}
.nav-brand { display:flex; align-items:center; gap:10px; }
.nav-logo { height:38px; }
.nav-title {
  font-family:'Playfair Display',serif;
  font-size:16px; font-weight:700; color:var(--text);
}
.nav-links { list-style:none; display:flex; gap:6px; }
.nav-links a {
  font-size:13.5px; font-weight:600;
  text-decoration:none; color:var(--sub);
  padding:7px 16px; border-radius:999px;
  transition: background .2s, color .2s;
}
.nav-links a:hover { background:var(--stone); color:var(--text); }
.nav-links .nl-out a { color:#b84040; background:#fdecea; border:1px solid #f5c6c2; }
.nav-links .nl-out a:hover { background:#f8d6d4; }

/* ── Page ── */
.page {
  position:relative; z-index:1;
  max-width:1100px; margin:0 auto;
  padding:44px 32px 90px;
}

/* ── Welcome banner ── */
.welcome {
  background: var(--white);
  border:1px solid var(--border);
  border-radius:24px;
  padding:32px 36px;
  display:flex; align-items:center; justify-content:space-between; gap:24px;
  margin-bottom:26px;
  box-shadow:var(--shadow);
  position:relative; overflow:hidden;
  animation: fadeUp .5s ease both;
}
/* Animated rainbow top stripe */
.welcome::before {
  content:'';
  position:absolute; top:0; left:0; right:0; height:4px;
  background:linear-gradient(90deg,#c47d3e,#e8b06a,#4a9e60,#6aaee8,#c47d3e);
  background-size:300% 100%;
  animation:stripe 5s linear infinite;
}
@keyframes stripe {
  from { background-position:0% 0%; }
  to   { background-position:300% 0%; }
}

.welcome-left h1 {
  font-family:'Playfair Display',serif;
  font-size:26px; font-weight:700; line-height:1.2;
}
.welcome-left h1 em { font-style:normal; color:var(--primary); }
.welcome-left p { margin-top:6px; font-size:13.5px; color:var(--sub); font-weight:500; }

.welcome-pills { display:flex; gap:10px; flex-wrap:wrap; }
.wpill {
  display:flex; align-items:center; gap:8px;
  background:var(--stone); border:1px solid var(--border);
  border-radius:12px; padding:10px 16px;
  font-size:13px; font-weight:600; color:var(--text);
}

/* ── Stats ── */
.stats {
  display:grid; grid-template-columns:repeat(3,1fr);
  gap:16px; margin-bottom:24px;
}
.stat {
  background:var(--white); border:1px solid var(--border);
  border-radius:var(--r); padding:20px 22px;
  box-shadow:var(--shadow-sm);
  display:flex; align-items:center; gap:16px;
  transition:transform .25s, box-shadow .25s;
  animation:fadeUp .5s ease both;
}
.stat:nth-child(1){animation-delay:.06s;}
.stat:nth-child(2){animation-delay:.12s;}
.stat:nth-child(3){animation-delay:.18s;}
.stat:hover { transform:translateY(-4px); box-shadow:var(--shadow); }

.s-icon {
  width:48px; height:48px; border-radius:14px;
  display:flex; align-items:center; justify-content:center;
  font-size:22px; flex-shrink:0;
}
.stat.s-blue   .s-icon { background:var(--blue-light); }
.stat.s-green  .s-icon { background:var(--green-light); }
.stat.s-amber  .s-icon { background:var(--amber-light); }

.s-num {
  font-family:'Playfair Display',serif;
  font-size:32px; font-weight:700; line-height:1;
}
.stat.s-blue  .s-num  { color:var(--blue); }
.stat.s-green .s-num  { color:var(--green); }
.stat.s-amber .s-num  { color:var(--amber); }
.s-lbl { font-size:12px; color:var(--muted); font-weight:600; text-transform:uppercase; letter-spacing:.5px; margin-top:3px; }

/* ── Progress ── */
.prog-card {
  background:var(--white); border:1px solid var(--border);
  border-radius:var(--r); padding:20px 26px;
  margin-bottom:36px; box-shadow:var(--shadow-sm);
  animation:fadeUp .5s .22s ease both;
}
.prog-head {
  display:flex; justify-content:space-between; align-items:center;
  margin-bottom:12px;
}
.prog-head span { font-size:13.5px; font-weight:600; color:var(--sub); }
.prog-head strong { font-size:14px; color:var(--primary); font-weight:700; }
.prog-track {
  height:9px; background:var(--stone); border-radius:999px; overflow:hidden;
}
.prog-fill {
  height:100%; border-radius:999px;
  background:linear-gradient(90deg, var(--primary), #e8a96a);
  box-shadow:0 2px 10px rgba(196,125,62,.3);
  width:0%; transition:width 1.3s cubic-bezier(.4,0,.2,1);
}

/* ── Section header ── */
.sec-hd {
  display:flex; align-items:center; gap:14px;
  margin-bottom:20px;
  animation:fadeUp .5s .25s ease both;
}
.sec-hd h2 {
  font-family:'Playfair Display',serif;
  font-size:19px; font-weight:700; white-space:nowrap;
}
.sec-hd hr { flex:1; border:none; border-top:1px solid var(--border); }

/* ── Cards ── */
.cards-grid {
  display:grid;
  grid-template-columns:repeat(auto-fill,minmax(305px,1fr));
  gap:20px;
}

.sub-card {
  background:var(--white); border:1px solid var(--border);
  border-radius:20px; padding:26px;
  box-shadow:var(--shadow-sm); position:relative; overflow:hidden;
  transition:transform .3s, box-shadow .3s, border-color .3s;
  opacity:0; animation:cardIn .45s ease forwards;
}
.sub-card:nth-child(1){animation-delay:.08s;}
.sub-card:nth-child(2){animation-delay:.14s;}
.sub-card:nth-child(3){animation-delay:.20s;}
.sub-card:nth-child(4){animation-delay:.26s;}
.sub-card:nth-child(5){animation-delay:.32s;}
.sub-card:nth-child(6){animation-delay:.38s;}

.sub-card:hover {
  transform:translateY(-7px);
  box-shadow:var(--shadow-lg);
  border-color:#d8cfc4;
}
/* top accent on hover */
.sub-card::after {
  content:''; position:absolute;
  top:0; left:0; right:0; height:3px;
  background:linear-gradient(90deg, var(--primary-light), var(--primary));
  border-radius:20px 20px 0 0;
  opacity:0; transition:opacity .3s;
}
.sub-card:hover::after { opacity:1; }

.open-pill {
  position:absolute; top:18px; right:18px;
  font-size:10px; font-weight:700; letter-spacing:.8px;
  text-transform:uppercase; padding:4px 10px; border-radius:999px;
  background:var(--green-light); color:var(--green); border:1px solid #a8d8a8;
}

.card-ico {
  width:44px; height:44px; border-radius:13px;
  background:var(--primary-light);
  display:flex; align-items:center; justify-content:center;
  font-size:20px; margin-bottom:14px;
  transition:background .3s, transform .3s;
}
.sub-card:hover .card-ico { background:#ebd5bc; transform:scale(1.08) rotate(-4deg); }

.card-name {
  font-family:'Playfair Display',serif;
  font-size:17px; font-weight:700;
  margin-bottom:7px; padding-right:72px; line-height:1.35;
}
.card-teacher {
  display:flex; align-items:center; gap:7px;
  font-size:13px; color:var(--sub); font-weight:500;
  margin-bottom:22px;
}
.card-teacher svg { width:14px; height:14px; flex-shrink:0; opacity:.5; }

.btn-go {
  display:inline-flex; align-items:center; gap:8px;
  padding:10px 22px; border-radius:999px;
  font-size:13.5px; font-weight:700;
  text-decoration:none;
  background:var(--primary); color:#fff;
  box-shadow:0 4px 16px rgba(196,125,62,.26);
  transition:background .25s, box-shadow .25s, transform .2s;
  font-family:'Nunito',sans-serif;
}
.btn-go:hover {
  background:var(--primary-dark);
  box-shadow:0 8px 26px rgba(196,125,62,.38);
  transform:translateY(-2px);
}
.btn-go svg { width:14px; height:14px; transition:transform .2s; }
.btn-go:hover svg { transform:translateX(4px); }

.done-pill {
  display:inline-flex; align-items:center; gap:7px;
  padding:9px 18px; border-radius:999px;
  font-size:13px; font-weight:700;
  color:var(--green); background:var(--green-light);
  border:1px solid #a8d8a8;
}

/* ── Empty ── */
.empty-wrap {
  grid-column:1/-1; text-align:center;
  padding:62px 30px;
  background:var(--white); border:1.5px dashed var(--border);
  border-radius:20px; box-shadow:var(--shadow-sm);
}
.empty-wrap .ei { font-size:50px; display:block; margin-bottom:16px; }
.empty-wrap h3 { font-family:'Playfair Display',serif; font-size:21px; margin-bottom:8px; }
.empty-wrap p  { font-size:14px; color:var(--muted); max-width:280px; margin:auto; }

/* ── Animations ── */
@keyframes fadeUp {
  from { opacity:0; transform:translateY(18px); }
  to   { opacity:1; transform:translateY(0); }
}
@keyframes cardIn {
  from { opacity:0; transform:translateY(16px) scale(.98); }
  to   { opacity:1; transform:translateY(0) scale(1); }
}

/* ── Responsive ── */
@media(max-width:768px){
  .nav{ padding:0 18px; }
  .page{ padding:28px 16px 64px; }
  .welcome{ flex-direction:column; align-items:flex-start; padding:24px 20px; }
  .welcome-left h1{ font-size:22px; }
  .stats{ grid-template-columns:1fr 1fr; }
  .stats .stat:last-child{ grid-column:1/-1; }
}
</style>
</head>
<body>

<div class="bg-blobs">
  <div class="blob b1"></div>
  <div class="blob b2"></div>
  <div class="blob b3"></div>
</div>

<!-- Navbar -->
<nav class="nav">
  <div class="nav-brand">
    <img src="/feedback_system/assets/logo.png" class="nav-logo" alt="Logo"
         onerror="this.style.display='none'">
    <span class="nav-title">Feedback Portal</span>
  </div>
  <ul class="nav-links">
    <li><a href="#">Dashboard</a></li>
    <li class="nl-out"><a href="../logout.php">Logout</a></li>
  </ul>
</nav>

<div class="page">

  <!-- Welcome -->
  <div class="welcome">
    <div class="welcome-left">
      <h1>Welcome back, <em><?= htmlspecialchars($student['name']) ?></em> 👋</h1>
      <p>Student Dashboard &nbsp;·&nbsp; <?= date('l, d F Y') ?></p>
    </div>
    <div class="welcome-pills">
      <div class="wpill">🎓 Roll No: <?= htmlspecialchars($student['roll_no']) ?></div>
      <div class="wpill">🏫 Class: <?= htmlspecialchars($class) ?></div>
    </div>
  </div>

  <!-- Stats -->
  <div class="stats">
    <div class="stat s-blue">
      <div class="s-icon">📋</div>
      <div>
        <div class="s-num"><?= $totalSubjects ?></div>
        <div class="s-lbl">Total Subjects</div>
      </div>
    </div>
    <div class="stat s-green">
      <div class="s-icon">✅</div>
      <div>
        <div class="s-num"><?= $submittedCount ?></div>
        <div class="s-lbl">Submitted</div>
      </div>
    </div>
    <div class="stat s-amber">
      <div class="s-icon">⏳</div>
      <div>
        <div class="s-num"><?= $pendingCount ?></div>
        <div class="s-lbl">Pending</div>
      </div>
    </div>
  </div>

  <!-- Progress -->
  <?php if ($totalSubjects > 0): ?>
  <div class="prog-card">
    <div class="prog-head">
      <span>Overall Feedback Completion</span>
      <strong><?= $submittedCount ?> / <?= $totalSubjects ?> &nbsp;·&nbsp; <?= $progressPct ?>%</strong>
    </div>
    <div class="prog-track">
      <div class="prog-fill" id="pf"></div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Section heading -->
  <div class="sec-hd">
    <h2>Active Feedback Forms</h2>
    <hr>
  </div>

  <!-- Cards -->
  <div class="cards-grid">

  <?php if (count($subjectRows) > 0): ?>
    <?php foreach ($subjectRows as $row): ?>
    <div class="sub-card">
      <span class="open-pill">Open</span>

      <div class="card-ico">📚</div>

      <div class="card-name"><?= htmlspecialchars($row['subject_name']) ?></div>

      <div class="card-teacher">
        <svg viewBox="0 0 24 24" fill="currentColor">
          <path d="M12 12c2.67 0 8 1.34 8 4v2H4v-2c0-2.66 5.33-4 8-4zm0-2a4 4 0 1 0 0-8 4 4 0 0 0 0 8z"/>
        </svg>
        <?= htmlspecialchars($row['faculty_name']) ?>
      </div>

      <?php if ($row['submitted']): ?>
        <div class="done-pill">
          <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor">
            <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
          </svg>
          Feedback Submitted
        </div>
      <?php else: ?>
        <a href="feedback.php?subject_id=<?= $row['subject_id'] ?>&faculty_id=<?= $row['faculty_id'] ?>"
           class="btn-go">
          Fill Feedback
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <path d="M5 12h14M12 5l7 7-7 7"/>
          </svg>
        </a>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>

  <?php else: ?>
    <div class="empty-wrap">
      <span class="ei">🔔</span>
      <h3>No Active Forms Yet</h3>
      <p>Your teacher hasn't opened any feedback forms. Please check back later.</p>
    </div>
  <?php endif; ?>

  </div>

</div><!-- /.page -->

<script>
  window.addEventListener('load', () => {
    const pf = document.getElementById('pf');
    if (pf) setTimeout(() => { pf.style.width = '<?= $progressPct ?>%'; }, 350);
  });
</script>

</body>
</html>