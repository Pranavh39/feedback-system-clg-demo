<?php
session_start();
include "../config/db.php";

/* ── ACCESS CONTROL ── */
if (!isset($_SESSION['role'], $_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user_id'];

/* ── FETCH TEACHER NAME ── */
$nameQ    = mysqli_query($conn, "SELECT username FROM users WHERE id='$teacher_id' LIMIT 1");
$nameRow  = mysqli_fetch_assoc($nameQ);
$myName   = $nameRow['username'] ?? 'Teacher';

/* ── VERIFY CLASS TEACHER ── */
$classQ   = mysqli_query($conn, "SELECT class FROM class_teacher WHERE teacher_id='$teacher_id'");
$classRow = mysqli_fetch_assoc($classQ);
if (!$classRow) die("<h2 style='text-align:center;color:red;'>Access Denied</h2>");
$class = $classRow['class'];

/* ── TOTAL STUDENTS ── */
$totalQ        = mysqli_query($conn, "SELECT COUNT(*) total FROM students WHERE class='$class'");
$totalStudents = mysqli_fetch_assoc($totalQ)['total'];

/* ── ALL ALLOCATED SUBJECTS + FEEDBACK ANALYTICS ── */
/* feedback table has q1–q15 columns; no faculty_id in feedback.
   Category mapping:
     Teaching Quality  → q1, q2, q3, q4
     Subject Knowledge → q5, q6, q7, q8
     Communication     → q9, q10, q11, q12
     Punctuality       → q13, q14, q15
     Overall avg       → all 15 questions                          */
$allocQ = mysqli_query($conn,
    "SELECT
        ta.faculty_id,
        ta.subject_id,
        ta.feedback_status,
        ta.feedback_deadline,
        s.subject_name,
        u.username AS teacher_name,
        COUNT(f.feedback_id) AS total_submitted,
        ROUND(AVG((f.q1+f.q2+f.q3+f.q4+f.q5+f.q6+f.q7+f.q8+f.q9+f.q10+f.q11+f.q12+f.q13+f.q14+f.q15)/15), 2) AS avg_rating,
        ROUND(AVG((f.q1+f.q2+f.q3+f.q4)/4), 2)       AS avg_teaching,
        ROUND(AVG((f.q5+f.q6+f.q7+f.q8)/4), 2)       AS avg_knowledge,
        ROUND(AVG((f.q9+f.q10+f.q11+f.q12)/4), 2)    AS avg_comm,
        ROUND(AVG((f.q13+f.q14+f.q15)/3), 2)          AS avg_punct
     FROM teacher_allocation ta
     JOIN subjects s ON ta.subject_id = s.subject_id
     JOIN users u    ON ta.faculty_id = u.id
     LEFT JOIN feedback f ON f.subject_id = ta.subject_id
     WHERE ta.class = '$class'
     GROUP BY ta.faculty_id, ta.subject_id
     ORDER BY s.subject_name"
);

/* ── MY OWN SUBJECT FEEDBACK (if also a subject teacher) ── */
$mySubjectQ = mysqli_query($conn,
    "SELECT
        s.subject_name,
        ta.class,
        ta.feedback_status,
        COUNT(f.feedback_id) AS total_submitted,
        ROUND(AVG((f.q1+f.q2+f.q3+f.q4+f.q5+f.q6+f.q7+f.q8+f.q9+f.q10+f.q11+f.q12+f.q13+f.q14+f.q15)/15), 2) AS avg_rating,
        ROUND(AVG((f.q1+f.q2+f.q3+f.q4)/4), 2)    AS avg_teaching,
        ROUND(AVG((f.q5+f.q6+f.q7+f.q8)/4), 2)    AS avg_knowledge,
        ROUND(AVG((f.q9+f.q10+f.q11+f.q12)/4), 2) AS avg_comm,
        ROUND(AVG((f.q13+f.q14+f.q15)/3), 2)       AS avg_punct
     FROM teacher_allocation ta
     JOIN subjects s ON ta.subject_id = s.subject_id
     LEFT JOIN feedback f ON f.subject_id = ta.subject_id
     WHERE ta.faculty_id = '$teacher_id'
     GROUP BY ta.subject_id, ta.class
     ORDER BY s.subject_name"
);

/* ── BUILD ROWS ARRAY ── */
$rows        = [];
$totalFeedback    = 0;
$ratingSum        = 0;
$ratingCount      = 0;
$openCount        = 0;
$closedCount      = 0;

while ($r = mysqli_fetch_assoc($allocQ)) {
    $r['percent'] = ($totalStudents > 0)
        ? round(($r['total_submitted'] / $totalStudents) * 100) : 0;
    $r['is_mine'] = ($r['faculty_id'] == $teacher_id);
    $totalFeedback += $r['total_submitted'];
    if ($r['avg_rating']) { $ratingSum += $r['avg_rating']; $ratingCount++; }
    if ($r['feedback_status'] === 'open') $openCount++; else $closedCount++;
    $rows[] = $r;
}
$overallAvg = $ratingCount > 0 ? round($ratingSum / $ratingCount, 1) : null;

/* ── MY ROWS ARRAY ── */
$myRows = [];
$myTotalQ = mysqli_query($conn,
    "SELECT COUNT(*) total FROM teacher_allocation WHERE faculty_id='$teacher_id'");
$iAmSubjectTeacher = (mysqli_fetch_assoc($myTotalQ)['total'] > 0);
while ($r = mysqli_fetch_assoc($mySubjectQ)) { $myRows[] = $r; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Feedback Analytics | Feedback System</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,400&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

:root {
  --amber:      #F59E0B;
  --amber-dk:   #D97706;
  --amber-lt:   #FDE68A;
  --amber-pale: #FFFBEB;
  --amber-bg:   #FFF7ED;
  --brown:      #78350F;
  --brown-md:   #92400E;
  --white:      #FFFFFF;
  --text:       #1C1917;
  --sub:        #78716C;
  --border:     #E7E5E4;
  --shadow:     0 4px 24px rgba(0,0,0,.07);
  --shadow-lg:  0 16px 48px rgba(0,0,0,.12);
}

html { scroll-behavior:smooth; }
body { font-family:'Nunito',sans-serif; background:var(--amber-bg); color:var(--text); min-height:100vh; }

/* ── Navbar ── */
.navbar {
  position:sticky; top:0; z-index:100;
  display:flex; align-items:center; justify-content:space-between;
  padding:0 40px; height:72px;
  background:rgba(255,255,255,.9);
  backdrop-filter:blur(18px); -webkit-backdrop-filter:blur(18px);
  border-bottom:1px solid rgba(245,158,11,.18);
  box-shadow:0 2px 16px rgba(0,0,0,.05);
}
.nav-logo img { height:52px; width:auto; object-fit:contain; display:block; }
.nav-right { display:flex; align-items:center; gap:10px; }
.nav-avatar {
  width:34px; height:34px; border-radius:50%;
  background:var(--amber-lt); border:1.5px solid rgba(245,158,11,.35);
  display:flex; align-items:center; justify-content:center;
  font-size:13px; font-weight:800; color:var(--brown); flex-shrink:0;
}
.nav-name { font-size:13.5px; font-weight:600; color:var(--brown-md); }
.nav-links { display:flex; align-items:center; gap:6px; list-style:none; }
.nav-links a {
  text-decoration:none; font-size:13.5px; font-weight:600;
  color:var(--brown-md); padding:8px 16px; border-radius:10px;
  transition:background .2s, color .2s;
}
.nav-links a:hover { background:var(--amber-pale); color:var(--brown); }
.nav-links a.logout { background:var(--amber); color:#fff; }
.nav-links a.logout:hover { background:var(--amber-dk); }

/* ── Page ── */
.page { max-width:1120px; margin:0 auto; padding:44px 24px 80px; }

/* ── Hero ── */
.hero {
  background:linear-gradient(135deg,var(--brown) 0%,#92400E 55%,#B45309 100%);
  border-radius:24px; padding:34px 40px; margin-bottom:30px;
  position:relative; overflow:hidden;
  opacity:0; animation:fadeUp .65s ease .06s forwards;
}
.hero::before {
  content:""; position:absolute; inset:0;
  background-image:radial-gradient(rgba(255,255,255,.055) 1px,transparent 1px);
  background-size:26px 26px; pointer-events:none;
}
.hero::after {
  content:""; position:absolute; right:-60px; top:-60px;
  width:280px; height:280px; border-radius:50%;
  background:rgba(255,255,255,.03); pointer-events:none;
}
.hero-inner { position:relative; z-index:1; }
.hero-tag {
  display:inline-flex; align-items:center; gap:6px;
  background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.2);
  color:var(--amber-lt); font-size:11px; font-weight:700;
  letter-spacing:1px; text-transform:uppercase;
  padding:4px 12px; border-radius:20px; margin-bottom:12px;
}
.hero h1 {
  font-family:'Fraunces',serif; font-size:28px; font-weight:600;
  color:#fff; line-height:1.25; margin-bottom:5px;
}
.hero h1 em { font-style:italic; color:var(--amber-lt); }
.hero-sub { font-size:13.5px; color:rgba(255,255,255,.55); }
.hero-badges { display:flex; gap:10px; margin-top:16px; flex-wrap:wrap; }
.hero-badge {
  display:inline-flex; align-items:center; gap:6px;
  background:rgba(255,255,255,.1); border:1px solid rgba(255,255,255,.15);
  color:rgba(255,255,255,.85); font-size:12.5px; font-weight:600;
  padding:5px 14px; border-radius:20px;
}

/* ── Stat strip ── */
.stats { display:grid; grid-template-columns:repeat(5,1fr); gap:14px; margin-bottom:26px; }
.stat {
  background:var(--white); border-radius:16px; border:1px solid var(--border);
  padding:18px 16px; box-shadow:var(--shadow);
  display:flex; align-items:center; gap:12px;
  opacity:0; animation:fadeUp .5s ease forwards;
  transition:box-shadow .22s, transform .22s;
}
.stat:hover { box-shadow:var(--shadow-lg); transform:translateY(-2px); }
.stat:nth-child(1){ animation-delay:.16s; }
.stat:nth-child(2){ animation-delay:.22s; }
.stat:nth-child(3){ animation-delay:.28s; }
.stat:nth-child(4){ animation-delay:.34s; }
.stat:nth-child(5){ animation-delay:.40s; }
.stat-ico {
  width:40px; height:40px; border-radius:12px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center;
}
.si-amber { background:var(--amber-pale); color:var(--amber-dk); border:1px solid rgba(245,158,11,.2); }
.si-blue  { background:#EFF6FF; color:#1D4ED8; border:1px solid #BFDBFE; }
.si-green { background:#F0FDF4; color:#15803D; border:1px solid #BBF7D0; }
.si-rose  { background:#FFF1F2; color:#BE123C; border:1px solid #FECDD3; }
.si-purple{ background:#FAF5FF; color:#7C3AED; border:1px solid #DDD6FE; }
.stat-val { font-family:'Fraunces',serif; font-size:22px; font-weight:600; color:var(--text); line-height:1; }
.stat-lbl { font-size:11.5px; color:var(--sub); font-weight:500; margin-top:3px; }

/* ── Section title ── */
.sec-head {
  display:flex; align-items:center; gap:10px; margin-bottom:16px;
  opacity:0; animation:fadeUp .5s ease forwards;
}
.sec-head h2 {
  font-family:'Fraunces',serif; font-size:20px; font-weight:600; color:var(--text);
}
.sec-head .tag {
  background:var(--amber-lt); color:var(--brown);
  font-size:11.5px; font-weight:700; padding:3px 10px;
  border-radius:20px; letter-spacing:.4px;
}
.sec-head.s1 { animation-delay:.44s; }
.sec-head.s2 { animation-delay:.82s; }

/* ── Subject analytics cards grid ── */
.subject-grid { display:grid; grid-template-columns:1fr 1fr; gap:18px; margin-bottom:34px; }

/* ── Analytics card ── */
.a-card {
  background:var(--white); border-radius:20px;
  border:1px solid var(--border); padding:24px 24px 20px;
  box-shadow:var(--shadow); position:relative; overflow:hidden;
  opacity:0; animation:fadeUp .55s ease forwards;
  transition:box-shadow .25s, transform .25s;
}
.a-card:hover { box-shadow:var(--shadow-lg); transform:translateY(-2px); }
.a-card.is-mine {
  border-color:rgba(245,158,11,.35);
}
.a-card.is-mine::before {
  content:"You";
  position:absolute; top:14px; right:14px;
  background:var(--amber); color:#fff;
  font-size:10.5px; font-weight:800; letter-spacing:.6px;
  padding:3px 9px; border-radius:20px;
}

/* subject card animations */
.a-card:nth-child(1){ animation-delay:.48s; }
.a-card:nth-child(2){ animation-delay:.54s; }
.a-card:nth-child(3){ animation-delay:.60s; }
.a-card:nth-child(4){ animation-delay:.66s; }
.a-card:nth-child(5){ animation-delay:.72s; }
.a-card:nth-child(6){ animation-delay:.78s; }

.ac-top {
  display:flex; align-items:flex-start; gap:12px;
  margin-bottom:18px; padding-bottom:16px;
  border-bottom:1px solid var(--border);
}
.ac-icon {
  width:40px; height:40px; border-radius:12px; flex-shrink:0;
  background:var(--amber-pale); border:1px solid rgba(245,158,11,.2);
  display:flex; align-items:center; justify-content:center; color:var(--amber-dk);
}
.ac-title { font-family:'Fraunces',serif; font-size:15.5px; font-weight:600; color:var(--text); line-height:1.3; }
.ac-teacher { font-size:12px; color:var(--sub); font-weight:500; margin-top:3px; }

/* status badge */
.badge-open {
  display:inline-flex; align-items:center; gap:4px;
  background:#F0FDF4; color:#15803D; border:1px solid #BBF7D0;
  font-size:11px; font-weight:700; padding:3px 9px; border-radius:20px;
}
.badge-open::before { content:""; width:5px; height:5px; border-radius:50%; background:#22C55E; animation:pulse 1.8s ease infinite; }
.badge-closed {
  display:inline-flex; align-items:center; gap:4px;
  background:#FAFAF9; color:var(--sub); border:1px solid var(--border);
  font-size:11px; font-weight:700; padding:3px 9px; border-radius:20px;
}
.badge-closed::before { content:""; width:5px; height:5px; border-radius:50%; background:#D4D0CC; }
@keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(1.3)} }

/* ── Big rating display ── */
.ac-rating-row {
  display:flex; align-items:center; gap:16px; margin-bottom:16px;
}
.big-rating {
  font-family:'Fraunces',serif; font-size:38px; font-weight:600;
  color:var(--text); line-height:1;
}
.big-rating span { font-size:16px; color:var(--sub); font-weight:400; }
.stars { display:flex; gap:3px; margin-top:4px; }
.star { font-size:15px; }
.star.filled  { color:var(--amber); }
.star.partial { color:var(--amber); opacity:.4; }
.star.empty   { color:#E7E5E4; }

/* ── Submission progress ── */
.ac-prog-label {
  display:flex; justify-content:space-between;
  font-size:12px; color:var(--sub); font-weight:600; margin-bottom:5px;
}
.ac-prog-bar { height:8px; background:var(--border); border-radius:10px; overflow:hidden; margin-bottom:16px; }
.ac-prog-fill {
  height:100%; border-radius:10px;
  background:linear-gradient(90deg,var(--amber),var(--amber-dk));
  transition:width .7s ease .2s;
}
.ac-prog-fill.done { background:linear-gradient(90deg,#22C55E,#15803D); }

/* ── Criteria bars ── */
.criteria-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px 14px; }
.cr-item { }
.cr-label { font-size:11.5px; color:var(--sub); font-weight:600; margin-bottom:4px; display:flex; justify-content:space-between; }
.cr-bar { height:5px; background:var(--border); border-radius:10px; overflow:hidden; }
.cr-fill { height:100%; border-radius:10px; background:linear-gradient(90deg,#60A5FA,#3B82F6); }
.cr-fill.tq  { background:linear-gradient(90deg,var(--amber),var(--amber-dk)); }
.cr-fill.sk  { background:linear-gradient(90deg,#34D399,#059669); }
.cr-fill.cm  { background:linear-gradient(90deg,#818CF8,#4F46E5); }
.cr-fill.pt  { background:linear-gradient(90deg,#F472B6,#DB2777); }

/* no-rating state */
.no-data {
  text-align:center; padding:20px 10px;
  color:var(--sub); font-size:13px; font-style:italic;
}

/* ── My feedback section ── */
.my-card {
  background:var(--white); border-radius:20px;
  border:2px solid rgba(245,158,11,.3); padding:28px 28px 24px;
  box-shadow:var(--shadow); margin-bottom:34px;
  opacity:0; animation:fadeUp .6s ease .86s forwards;
  transition:box-shadow .25s, transform .25s;
  position:relative; overflow:hidden;
}
.my-card::before {
  content:""; position:absolute; top:0; left:0; right:0; height:3px;
  background:linear-gradient(90deg,var(--amber),var(--amber-dk));
}
.my-card:hover { box-shadow:var(--shadow-lg); transform:translateY(-2px); }

.my-card-head {
  display:flex; align-items:center; gap:13px;
  margin-bottom:24px; padding-bottom:18px;
  border-bottom:1px solid var(--border);
}
.my-card-ico {
  width:44px; height:44px; border-radius:13px;
  background:var(--amber-lt); border:1px solid rgba(245,158,11,.25);
  display:flex; align-items:center; justify-content:center; color:var(--brown); flex-shrink:0;
}
.my-card-head h3 { font-family:'Fraunces',serif; font-size:19px; font-weight:600; color:var(--text); }
.my-card-head p  { font-size:13px; color:var(--sub); margin-top:2px; }

/* My subject table */
.my-tbl { width:100%; border-collapse:collapse; }
.my-tbl thead tr { background:linear-gradient(135deg,#92400E,#B45309); }
.my-tbl thead th {
  padding:12px 16px; font-size:11.5px; font-weight:700;
  color:rgba(255,255,255,.88); letter-spacing:.6px; text-transform:uppercase; text-align:left;
}
.my-tbl tbody tr { border-bottom:1px solid var(--border); transition:background .15s; }
.my-tbl tbody tr:last-child { border-bottom:none; }
.my-tbl tbody tr:hover { background:var(--amber-pale); }
.my-tbl td { padding:13px 16px; font-size:13.5px; color:var(--text); vertical-align:middle; }

/* mini star row */
.mini-stars { display:flex; gap:2px; }
.mstar { font-size:13px; }

/* ── Animations ── */
@keyframes fadeUp {
  from { opacity:0; transform:translateY(18px); }
  to   { opacity:1; transform:translateY(0); }
}

/* ── Responsive ── */
@media(max-width:920px){
  .stats         { grid-template-columns:repeat(3,1fr); }
  .subject-grid  { grid-template-columns:1fr; }
}
@media(max-width:600px){
  .navbar { padding:0 18px; }
  .page   { padding:28px 14px 60px; }
  .hero   { padding:26px 20px; }
  .hero h1{ font-size:22px; }
  .stats  { grid-template-columns:1fr 1fr; }
  .criteria-grid { grid-template-columns:1fr; }
  .my-tbl thead th, .my-tbl td { padding:10px 10px; font-size:12px; }
}
</style>
</head>
<body>

<!-- ── Navbar ── -->
<nav class="navbar">
  <div class="nav-logo">
    <img src="/feedback_system/assets/logo.png" alt="Feedback System">
  </div>
  <div class="nav-right">
    <div class="nav-avatar"><?php echo strtoupper(substr($myName,0,1)); ?></div>
    <span class="nav-name"><?php echo htmlspecialchars($myName); ?></span>
    <ul class="nav-links">
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="../logout.php" class="logout">Logout</a></li>
    </ul>
  </div>
</nav>

<div class="page">

  <!-- ── Hero ── -->
  <div class="hero">
    <div class="hero-inner">
      <div class="hero-tag">
        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
        Feedback Analytics
      </div>
      <h1>Class <em><?php echo htmlspecialchars($class); ?></em> — Analytics</h1>
      <p class="hero-sub">Overview of all feedback submissions and ratings across subjects for your class.</p>
      <div class="hero-badges">
        <span class="hero-badge">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
          <?php echo $totalStudents; ?> Students
        </span>
        <span class="hero-badge">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          <?php echo date('d M Y'); ?>
        </span>
        <?php if ($overallAvg): ?>
        <span class="hero-badge">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
          Avg Rating: <?php echo $overallAvg; ?> / 5
        </span>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- ── Stats strip ── -->
  <div class="stats">
    <div class="stat">
      <div class="stat-ico si-amber">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      </div>
      <div>
        <div class="stat-val"><?php echo $totalStudents; ?></div>
        <div class="stat-lbl">Total Students</div>
      </div>
    </div>

    <div class="stat">
      <div class="stat-ico si-blue">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
      </div>
      <div>
        <div class="stat-val"><?php echo count($rows); ?></div>
        <div class="stat-lbl">Subjects</div>
      </div>
    </div>

    <div class="stat">
      <div class="stat-ico si-green">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
      </div>
      <div>
        <div class="stat-val"><?php echo $totalFeedback; ?></div>
        <div class="stat-lbl">Responses</div>
      </div>
    </div>

    <div class="stat">
      <div class="stat-ico si-purple">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
      </div>
      <div>
        <div class="stat-val"><?php echo $overallAvg ?? '—'; ?></div>
        <div class="stat-lbl">Avg Rating</div>
      </div>
    </div>

    <div class="stat">
      <div class="stat-ico si-green">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
      </div>
      <div>
        <div class="stat-val"><?php echo $openCount; ?></div>
        <div class="stat-lbl">Open Now</div>
      </div>
    </div>
  </div>

  <!-- ── My own feedback (if applicable) ── -->
  <?php if ($iAmSubjectTeacher && !empty($myRows)): ?>
  <div class="sec-head s2" style="animation-delay:.78s;">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--amber-dk)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
    <h2>My Own Feedback</h2>
    <span class="tag">As Subject Teacher</span>
  </div>

  <div class="my-card">
    <div class="my-card-head">
      <div class="my-card-ico">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
      </div>
      <div>
        <h3>Your Subject Feedback Results</h3>
        <p>Student ratings for subjects you teach across all classes</p>
      </div>
    </div>

    <table class="my-tbl">
      <thead>
        <tr>
          <th>Subject</th>
          <th>Class</th>
          <th>Status</th>
          <th>Responses</th>
          <th>Avg Rating</th>
          <th>Stars</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($myRows as $mr): ?>
        <tr>
          <td style="font-weight:700;"><?php echo htmlspecialchars($mr['subject_name']); ?></td>
          <td>
            <span style="background:var(--amber-lt);color:var(--brown);font-size:12px;font-weight:700;padding:3px 10px;border-radius:20px;">
              <?php echo htmlspecialchars($mr['class']); ?>
            </span>
          </td>
          <td>
            <?php if ($mr['feedback_status'] === 'open'): ?>
              <span class="badge-open">Open</span>
            <?php else: ?>
              <span class="badge-closed">Closed</span>
            <?php endif; ?>
          </td>
          <td style="font-weight:700;"><?php echo $mr['total_submitted']; ?></td>
          <td>
            <?php if ($mr['avg_rating']): ?>
              <strong style="font-family:'Fraunces',serif;font-size:18px;"><?php echo $mr['avg_rating']; ?></strong>
              <span style="color:var(--sub);font-size:12px;">/5</span>
            <?php else: ?><span style="color:var(--sub);font-size:13px;font-style:italic;">No ratings yet</span><?php endif; ?>
          </td>
          <td>
            <div class="mini-stars">
              <?php
                $rating = floatval($mr['avg_rating'] ?? 0);
                for ($s = 1; $s <= 5; $s++):
                  if ($s <= floor($rating)) echo '<span class="mstar" style="color:var(--amber)">★</span>';
                  elseif ($s - $rating < 1 && $s - $rating > 0) echo '<span class="mstar" style="color:var(--amber);opacity:.4">★</span>';
                  else echo '<span class="mstar" style="color:#E7E5E4">★</span>';
                endfor;
              ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

  <!-- ── Subject teachers analytics ── -->
  <div class="sec-head s1" style="animation-delay:.44s;">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--amber-dk)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
    <h2>Subject-wise Analytics</h2>
    <span class="tag"><?php echo count($rows); ?> Subjects</span>
  </div>

  <?php if (empty($rows)): ?>
  <div style="text-align:center;padding:60px 24px;color:var(--sub);">
    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--border)" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" style="display:block;margin:0 auto 14px;"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
    <p style="font-size:15px;font-weight:600;">No subjects allocated yet.</p>
  </div>
  <?php else: ?>

  <div class="subject-grid">
    <?php foreach ($rows as $row): ?>
    <?php
      $pct   = $row['percent'];
      $avg   = floatval($row['avg_rating'] ?? 0);
      $tq    = floatval($row['avg_teaching'] ?? 0);
      $sk    = floatval($row['avg_knowledge'] ?? 0);
      $cm    = floatval($row['avg_comm'] ?? 0);
      $pt    = floatval($row['avg_punct'] ?? 0);
      $hasRating = $avg > 0;
    ?>
    <div class="a-card <?php echo $row['is_mine'] ? 'is-mine' : ''; ?>">

      <!-- Card top -->
      <div class="ac-top">
        <div class="ac-icon">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
        </div>
        <div style="flex:1;min-width:0;">
          <div class="ac-title"><?php echo htmlspecialchars($row['subject_name']); ?></div>
          <div class="ac-teacher">
            <?php echo htmlspecialchars($row['teacher_name']); ?>
            <?php if ($row['is_mine']): ?><em style="color:var(--amber-dk);"> (You)</em><?php endif; ?>
          </div>
        </div>
        <div>
          <?php if ($row['feedback_status'] === 'open'): ?>
            <span class="badge-open">Open</span>
          <?php else: ?>
            <span class="badge-closed">Closed</span>
          <?php endif; ?>
        </div>
      </div>

      <!-- Rating display -->
      <?php if ($hasRating): ?>
      <div class="ac-rating-row">
        <div>
          <div class="big-rating"><?php echo number_format($avg,1); ?><span>/5</span></div>
          <div class="stars">
            <?php for ($s=1;$s<=5;$s++):
              if ($s<=floor($avg)) echo '<span class="star filled">★</span>';
              elseif ($s-$avg<1&&$s-$avg>0) echo '<span class="star partial">★</span>';
              else echo '<span class="star empty">★</span>';
            endfor; ?>
          </div>
        </div>
        <div style="flex:1;">
          <div style="font-size:12px;color:var(--sub);margin-bottom:6px;font-weight:600;">Deadline</div>
          <div style="font-size:13px;font-weight:700;color:var(--text);">
            <?php echo $row['feedback_deadline'] ?: '<span style="color:#C4BFBC;font-style:italic;font-weight:400;">Not set</span>'; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Submission progress -->
      <div class="ac-prog-label">
        <span><?php echo $row['total_submitted']; ?> / <?php echo $totalStudents; ?> submitted</span>
        <span style="font-weight:700;"><?php echo $pct; ?>%</span>
      </div>
      <div class="ac-prog-bar">
        <div class="ac-prog-fill <?php echo $pct>=100?'done':''; ?>" style="width:<?php echo $pct; ?>%"></div>
      </div>

      <!-- Criteria breakdown -->
      <?php if ($tq || $sk || $cm || $pt): ?>
      <div class="criteria-grid">
        <?php if ($tq): ?>
        <div class="cr-item">
          <div class="cr-label"><span>Teaching Quality</span><span><?php echo number_format($tq,1); ?></span></div>
          <div class="cr-bar"><div class="cr-fill tq" style="width:<?php echo ($tq/5)*100; ?>%"></div></div>
        </div>
        <?php endif; ?>
        <?php if ($sk): ?>
        <div class="cr-item">
          <div class="cr-label"><span>Subject Knowledge</span><span><?php echo number_format($sk,1); ?></span></div>
          <div class="cr-bar"><div class="cr-fill sk" style="width:<?php echo ($sk/5)*100; ?>%"></div></div>
        </div>
        <?php endif; ?>
        <?php if ($cm): ?>
        <div class="cr-item">
          <div class="cr-label"><span>Communication</span><span><?php echo number_format($cm,1); ?></span></div>
          <div class="cr-bar"><div class="cr-fill cm" style="width:<?php echo ($cm/5)*100; ?>%"></div></div>
        </div>
        <?php endif; ?>
        <?php if ($pt): ?>
        <div class="cr-item">
          <div class="cr-label"><span>Punctuality</span><span><?php echo number_format($pt,1); ?></span></div>
          <div class="cr-bar"><div class="cr-fill pt" style="width:<?php echo ($pt/5)*100; ?>%"></div></div>
        </div>
        <?php endif; ?>
      </div>
      <?php elseif (!$hasRating): ?>
      <div class="no-data">No feedback submitted yet for this subject.</div>
      <?php endif; ?>

    </div>
    <?php endforeach; ?>
  </div>

  <?php endif; ?>

</div><!-- /page -->
</body>
</html>