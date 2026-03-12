<?php
session_start();
include "../config/db.php";

/* ACCESS CONTROL */
if (!isset($_SESSION['role'], $_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$faculty_id = (int) $_SESSION['user_id'];

/* FETCH TEACHER NAME */
$teacherQuery = mysqli_query(
    $conn,
    "SELECT username FROM users WHERE id='$faculty_id' LIMIT 1"
);
$teacher     = mysqli_fetch_assoc($teacherQuery);
$teacherName = $teacher['username'] ?? 'Teacher';

/* FETCH SUBJECTS TAUGHT */
$subjectsQuery = mysqli_query(
    $conn,
    "SELECT DISTINCT s.subject_id, s.subject_name
     FROM teacher_allocation ta
     JOIN subjects s ON ta.subject_id = s.subject_id
     WHERE ta.faculty_id = '$faculty_id'"
);

/* ── Pre-build all subject data so we can show summary stats ── */
$allSubjects   = [];
$totalResponses = 0;
$ratingSum     = 0;
$ratingCount   = 0;

$tempQ = mysqli_query($conn,
    "SELECT DISTINCT s.subject_id, s.subject_name
     FROM teacher_allocation ta
     JOIN subjects s ON ta.subject_id = s.subject_id
     WHERE ta.faculty_id = '$faculty_id'"
);

while ($sub = mysqli_fetch_assoc($tempQ)) {
    $sid  = $sub['subject_id'];

    $avgQ = mysqli_query($conn,
        "SELECT AVG(q1) q1,AVG(q2) q2,AVG(q3) q3,AVG(q4) q4,AVG(q5) q5,
                AVG(q6) q6,AVG(q7) q7,AVG(q8) q8,AVG(q9) q9,AVG(q10) q10,
                AVG(q11) q11,AVG(q12) q12,AVG(q13) q13,AVG(q14) q14,AVG(q15) q15,
                COUNT(*) total
         FROM feedback WHERE subject_id='$sid'"
    );
    $avgRow  = mysqli_fetch_assoc($avgQ);
    $cnt     = $avgRow['total'];
    $totalResponses += $cnt;

    $qsum = 0; $qcnt = 0;
    for ($i = 1; $i <= 15; $i++) {
        if ($avgRow["q$i"] !== null) { $qsum += $avgRow["q$i"]; $qcnt++; }
    }
    $overall = $qcnt ? round($qsum / $qcnt, 2) : 0;
    if ($overall > 0) { $ratingSum += $overall; $ratingCount++; }

    $allSubjects[] = [
        'id'      => $sid,
        'name'    => $sub['subject_name'],
        'avg'     => $avgRow,
        'overall' => $overall,
        'total'   => $cnt,
    ];
}

$overallAvg    = $ratingCount > 0 ? round($ratingSum / $ratingCount, 2) : 0;
$subjectCount  = count($allSubjects);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Teacher Dashboard | Feedback System</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,400&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
.page { max-width:1200px; margin:0 auto; padding:44px 24px 80px; }

/* ── Hero ── */
.hero {
  background:linear-gradient(135deg, var(--brown) 0%, #92400E 55%, #B45309 100%);
  border-radius:24px; padding:36px 40px; margin-bottom:30px;
  position:relative; overflow:hidden;
  opacity:0; animation:fadeUp .65s ease .06s forwards;
}
.hero::before {
  content:""; position:absolute; inset:0;
  background-image:radial-gradient(rgba(255,255,255,.055) 1px, transparent 1px);
  background-size:26px 26px; pointer-events:none;
}
.hero::after {
  content:""; position:absolute; right:-60px; top:-60px;
  width:280px; height:280px; border-radius:50%;
  background:rgba(255,255,255,.035); pointer-events:none;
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
  font-family:'Fraunces',serif; font-size:30px; font-weight:600;
  color:#fff; line-height:1.25; margin-bottom:6px;
}
.hero h1 em { font-style:italic; color:var(--amber-lt); }
.hero-sub { font-size:14px; color:rgba(255,255,255,.55); }
.hero-badges { display:flex; gap:10px; margin-top:18px; flex-wrap:wrap; }
.hero-badge {
  display:inline-flex; align-items:center; gap:6px;
  background:rgba(255,255,255,.1); border:1px solid rgba(255,255,255,.16);
  color:rgba(255,255,255,.85); font-size:12.5px; font-weight:600;
  padding:5px 14px; border-radius:20px;
}

/* ── Stat strip ── */
.stats { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:30px; }
.stat {
  background:var(--white); border-radius:18px; border:1px solid var(--border);
  padding:20px 18px; box-shadow:var(--shadow);
  display:flex; align-items:center; gap:14px;
  opacity:0; animation:fadeUp .5s ease forwards;
  transition:box-shadow .22s, transform .22s;
}
.stat:hover { box-shadow:var(--shadow-lg); transform:translateY(-2px); }
.stat:nth-child(1){ animation-delay:.18s; }
.stat:nth-child(2){ animation-delay:.25s; }
.stat:nth-child(3){ animation-delay:.32s; }
.stat:nth-child(4){ animation-delay:.39s; }
.stat-ico {
  width:44px; height:44px; border-radius:13px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center;
}
.si-amber  { background:var(--amber-pale); color:var(--amber-dk); border:1px solid rgba(245,158,11,.2); }
.si-blue   { background:#EFF6FF; color:#1D4ED8; border:1px solid #BFDBFE; }
.si-green  { background:#F0FDF4; color:#15803D; border:1px solid #BBF7D0; }
.si-purple { background:#FAF5FF; color:#7C3AED; border:1px solid #DDD6FE; }
.stat-val  { font-family:'Fraunces',serif; font-size:26px; font-weight:600; color:var(--text); line-height:1; }
.stat-lbl  { font-size:12px; color:var(--sub); font-weight:500; margin-top:3px; }

/* ── Section heading ── */
.sec-head {
  display:flex; align-items:center; gap:10px; margin-bottom:18px;
  opacity:0; animation:fadeUp .5s ease .44s forwards;
}
.sec-head h2 { font-family:'Fraunces',serif; font-size:20px; font-weight:600; color:var(--text); }
.sec-head .cnt {
  background:var(--amber-lt); color:var(--brown);
  font-size:11.5px; font-weight:700; padding:3px 10px;
  border-radius:20px;
}

/* ── Subject block ── */
.subject-block {
  background:var(--white); border-radius:22px;
  border:1px solid var(--border); padding:28px 28px 24px;
  box-shadow:var(--shadow); margin-bottom:24px;
  opacity:0; animation:fadeUp .55s ease forwards;
  transition:box-shadow .25s;
}
.subject-block:hover { box-shadow:var(--shadow-lg); }
.subject-block:nth-child(1){ animation-delay:.48s; }
.subject-block:nth-child(2){ animation-delay:.56s; }
.subject-block:nth-child(3){ animation-delay:.64s; }

/* subject header */
.subj-hdr {
  display:flex; align-items:center; justify-content:space-between;
  padding-bottom:18px; margin-bottom:22px;
  border-bottom:1px solid var(--border); flex-wrap:wrap; gap:10px;
}
.subj-hdr-left { display:flex; align-items:center; gap:12px; }
.subj-ico {
  width:44px; height:44px; border-radius:13px; flex-shrink:0;
  background:var(--amber-pale); border:1px solid rgba(245,158,11,.2);
  display:flex; align-items:center; justify-content:center; color:var(--amber-dk);
}
.subj-name { font-family:'Fraunces',serif; font-size:18px; font-weight:600; color:var(--text); }
.subj-meta { font-size:12.5px; color:var(--sub); margin-top:2px; }
.btn-export {
  display:inline-flex; align-items:center; gap:7px;
  padding:9px 20px; border-radius:10px; border:none;
  background:linear-gradient(135deg, var(--amber), var(--amber-dk));
  color:#fff; font-family:'Nunito',sans-serif; font-size:13px; font-weight:700;
  text-decoration:none; cursor:pointer;
  transition:transform .2s, box-shadow .2s; position:relative; overflow:hidden;
  box-shadow:0 3px 12px rgba(245,158,11,.3);
}
.btn-export:hover { transform:translateY(-2px); box-shadow:0 7px 22px rgba(245,158,11,.4); }
.btn-export::before {
  content:""; position:absolute; top:0; left:-80%;
  width:50%; height:100%;
  background:linear-gradient(120deg,transparent,rgba(255,255,255,.22),transparent);
  transition:left .5s ease;
}
.btn-export:hover::before { left:150%; }

/* ── Analytics 3-col grid ── */
.analytics-grid {
  display:grid;
  grid-template-columns: 220px 1fr 1fr;
  gap:20px; align-items:start;
}

/* ── Overall donut card ── */
.donut-card {
  background:var(--amber-pale); border-radius:16px;
  border:1px solid rgba(245,158,11,.2);
  padding:20px 16px; text-align:center;
}
.donut-card h4 {
  font-family:'Fraunces',serif; font-size:14px; font-weight:600;
  color:var(--brown); margin-bottom:14px;
}
.donut-wrap { position:relative; width:140px; height:140px; margin:0 auto 12px; }
.donut-wrap canvas { width:140px !important; height:140px !important; }
.donut-center {
  position:absolute; inset:0;
  display:flex; flex-direction:column;
  align-items:center; justify-content:center; pointer-events:none;
}
.donut-num {
  font-family:'Fraunces',serif; font-size:26px; font-weight:600; color:var(--text); line-height:1;
}
.donut-sub { font-size:11px; color:var(--sub); font-weight:500; margin-top:2px; }

/* star row */
.stars { display:flex; justify-content:center; gap:3px; margin-top:8px; }
.star { font-size:16px; }

/* responses pill */
.resp-pill {
  display:inline-flex; align-items:center; gap:5px; margin-top:10px;
  background:rgba(245,158,11,.15); color:var(--brown-md);
  font-size:12px; font-weight:700; padding:4px 12px; border-radius:20px;
}

/* ── Question breakdown ── */
.q-card {
  background:#FAFAF9; border-radius:14px;
  border:1px solid var(--border); padding:18px 18px 14px;
}
.q-card h4 {
  font-family:'Fraunces',serif; font-size:14px; font-weight:600;
  color:var(--text); margin-bottom:14px;
}
.q-item { display:flex; align-items:center; gap:10px; margin-bottom:9px; }
.q-label { font-size:11.5px; color:var(--sub); font-weight:500; width:170px; flex-shrink:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.q-bar-wrap { flex:1; height:6px; background:var(--border); border-radius:10px; overflow:hidden; }
.q-bar-fill { height:100%; border-radius:10px; background:linear-gradient(90deg,var(--amber),var(--amber-dk)); }
.q-score { font-size:12px; font-weight:700; color:var(--text); width:32px; text-align:right; flex-shrink:0; }

/* ── Class-wise card ── */
.cls-card {
  background:#FAFAF9; border-radius:14px;
  border:1px solid var(--border); padding:18px 18px 14px;
}
.cls-card h4 {
  font-family:'Fraunces',serif; font-size:14px; font-weight:600;
  color:var(--text); margin-bottom:14px;
}
.cls-chart-wrap { position:relative; height:180px; }

/* category summary */
.cat-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:16px; }
.cat-item { background:var(--white); border-radius:10px; border:1px solid var(--border); padding:10px 12px; }
.cat-item-label { font-size:11px; color:var(--sub); font-weight:600; text-transform:uppercase; letter-spacing:.4px; margin-bottom:4px; }
.cat-item-val { font-family:'Fraunces',serif; font-size:18px; font-weight:600; color:var(--text); }
.cat-item-bar { height:4px; border-radius:10px; margin-top:6px; }
.cb-tq  { background:linear-gradient(90deg,var(--amber),var(--amber-dk)); }
.cb-sk  { background:linear-gradient(90deg,#34D399,#059669); }
.cb-cm  { background:linear-gradient(90deg,#818CF8,#4F46E5); }
.cb-pt  { background:linear-gradient(90deg,#F472B6,#DB2777); }

/* empty */
.no-subjects {
  text-align:center; padding:64px 24px;
  color:var(--sub); font-size:15px; font-weight:600;
}
.no-subjects svg { display:block; margin:0 auto 16px; }

/* ── Animations ── */
@keyframes fadeUp {
  from { opacity:0; transform:translateY(18px); }
  to   { opacity:1; transform:translateY(0); }
}

/* ── Responsive ── */
@media(max-width:1020px){
  .analytics-grid { grid-template-columns:180px 1fr; }
  .cls-card { grid-column:1/-1; }
}
@media(max-width:720px){
  .stats { grid-template-columns:1fr 1fr; }
  .analytics-grid { grid-template-columns:1fr; }
  .donut-card { display:flex; align-items:center; gap:20px; text-align:left; }
  .donut-wrap { margin:0; }
  .stars { justify-content:flex-start; }
  .navbar { padding:0 18px; }
  .page   { padding:28px 14px 60px; }
  .hero   { padding:26px 20px; }
  .hero h1{ font-size:24px; }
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
    <div class="nav-avatar"><?php echo strtoupper(substr($teacherName,0,1)); ?></div>
    <span class="nav-name"><?php echo htmlspecialchars($teacherName); ?></span>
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
        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        Subject Teacher
      </div>
      <h1>Welcome back, <em><?php echo htmlspecialchars($teacherName); ?></em></h1>
      <p class="hero-sub">View your subject feedback analytics, question-wise scores and class-wise performance.</p>
      <div class="hero-badges">
        <span class="hero-badge">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
          <?php echo $subjectCount; ?> Subject<?php echo $subjectCount != 1 ? 's' : ''; ?>
        </span>
        <span class="hero-badge">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
          <?php echo $totalResponses; ?> Total Responses
        </span>
        <?php if ($overallAvg > 0): ?>
        <span class="hero-badge">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
          Overall <?php echo $overallAvg; ?> / 5
        </span>
        <?php endif; ?>
        <span class="hero-badge">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          <?php echo date('d M Y'); ?>
        </span>
      </div>
    </div>
  </div>

  <!-- ── Stats ── -->
  <div class="stats">
    <div class="stat">
      <div class="stat-ico si-amber">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
      </div>
      <div>
        <div class="stat-val"><?php echo $subjectCount; ?></div>
        <div class="stat-lbl">Subjects Taught</div>
      </div>
    </div>
    <div class="stat">
      <div class="stat-ico si-green">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
      </div>
      <div>
        <div class="stat-val"><?php echo $totalResponses; ?></div>
        <div class="stat-lbl">Total Responses</div>
      </div>
    </div>
    <div class="stat">
      <div class="stat-ico si-purple">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
      </div>
      <div>
        <div class="stat-val"><?php echo $overallAvg > 0 ? $overallAvg : '—'; ?></div>
        <div class="stat-lbl">Overall Avg Rating</div>
      </div>
    </div>
    <div class="stat">
      <div class="stat-ico si-blue">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
      </div>
      <div>
        <div class="stat-val">15</div>
        <div class="stat-lbl">Questions Tracked</div>
      </div>
    </div>
  </div>

  <?php if (empty($allSubjects)): ?>
  <div class="no-subjects">
    <svg width="52" height="52" viewBox="0 0 24 24" fill="none" stroke="var(--border)" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
    No subjects assigned yet. Please contact your class teacher.
  </div>
  <?php else: ?>

  <!-- ── Section heading ── -->
  <div class="sec-head">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--amber-dk)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
    <h2>Subject Analytics</h2>
    <span class="cnt"><?php echo $subjectCount; ?> Subject<?php echo $subjectCount!=1?'s':''; ?></span>
  </div>

  <?php

  $questions = [
    1  => "Subject Knowledge",
    2  => "Teaching Methodology",
    3  => "Communication Skills",
    4  => "Clarity of Explanation",
    5  => "Use of Real-life Examples",
    6  => "Classroom Control",
    7  => "Punctuality",
    8  => "Syllabus Coverage",
    9  => "Student Engagement",
    10 => "Encourages Questions",
    11 => "Fair Evaluation",
    12 => "Availability Outside Class",
    13 => "Practical Knowledge",
    14 => "Motivation Provided",
    15 => "Overall Satisfaction"
  ];

  /* Refetch for loop since we already consumed the result above */
  $subjectsQuery = mysqli_query($conn,
    "SELECT DISTINCT s.subject_id, s.subject_name
     FROM teacher_allocation ta
     JOIN subjects s ON ta.subject_id = s.subject_id
     WHERE ta.faculty_id = '$faculty_id'"
  );

  $blockIdx = 0;
  while ($sub = mysqli_fetch_assoc($subjectsQuery)):
    $subject_id = $sub['subject_id'];
    $blockIdx++;

    /* QUESTION-WISE AVG */
    $avgQ = mysqli_query($conn,
      "SELECT
          AVG(q1) q1, AVG(q2) q2, AVG(q3) q3, AVG(q4) q4, AVG(q5) q5,
          AVG(q6) q6, AVG(q7) q7, AVG(q8) q8, AVG(q9) q9, AVG(q10) q10,
          AVG(q11) q11, AVG(q12) q12, AVG(q13) q13, AVG(q14) q14, AVG(q15) q15,
          COUNT(*) total
       FROM feedback WHERE subject_id='$subject_id'"
    );
    $avg   = mysqli_fetch_assoc($avgQ);
    $total = $avg['total'];

    /* OVERALL AVG */
    $qsum = 0; $qcnt = 0;
    for ($i=1;$i<=15;$i++) {
      if ($avg["q$i"] !== null) { $qsum += $avg["q$i"]; $qcnt++; }
    }
    $overall   = $qcnt ? round($qsum/$qcnt,2) : 0;
    $remaining = max(0, 5 - $overall);

    /* CATEGORY AVERAGES */
    $cat_tq = round((($avg['q1']+$avg['q2']+$avg['q3']+$avg['q4'])/4),2);
    $cat_sk = round((($avg['q5']+$avg['q6']+$avg['q7']+$avg['q8'])/4),2);
    $cat_cm = round((($avg['q9']+$avg['q10']+$avg['q11']+$avg['q12'])/4),2);
    $cat_pt = round((($avg['q13']+$avg['q14']+$avg['q15'])/3),2);

    /* CLASS-WISE AVG */
    $classAvgQ = mysqli_query($conn,
      "SELECT ta.class, ROUND(AVG(
          (q1+q2+q3+q4+q5+q6+q7+q8+q9+q10+q11+q12+q13+q14+q15)/15
       ),2) avg_score
       FROM feedback f
       JOIN teacher_allocation ta ON f.subject_id = ta.subject_id
       WHERE ta.faculty_id='$faculty_id'
         AND ta.subject_id='$subject_id'
       GROUP BY ta.class"
    );
    $classLabels = []; $classScores = [];
    while ($c = mysqli_fetch_assoc($classAvgQ)) {
      $classLabels[] = $c['class'];
      $classScores[] = $c['avg_score'];
    }
  ?>

  <!-- ── Subject block ── -->
  <div class="subject-block">

    <!-- Header -->
    <div class="subj-hdr">
      <div class="subj-hdr-left">
        <div class="subj-ico">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
        </div>
        <div>
          <div class="subj-name"><?php echo htmlspecialchars($sub['subject_name']); ?></div>
          <div class="subj-meta"><?php echo $total; ?> response<?php echo $total!=1?'s':''; ?> collected</div>
        </div>
      </div>
      <form method="get" action="export_teacher_subject.php" target="_blank" style="display:inline;">
        <input type="hidden" name="subject_id" value="<?php echo $subject_id; ?>">
        <button type="submit" class="btn-export">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Export Report
        </button>
      </form>
    </div>

    <?php if ($total == 0): ?>
    <div style="text-align:center;padding:32px;color:var(--sub);font-size:14px;font-style:italic;">
      No feedback responses received yet for this subject.
    </div>
    <?php else: ?>

    <!-- Analytics grid -->
    <div class="analytics-grid">

      <!-- Col 1: Overall donut -->
      <div class="donut-card">
        <h4>Overall Rating</h4>
        <div class="donut-wrap">
          <canvas id="donut_<?php echo $subject_id; ?>"></canvas>
          <div class="donut-center">
            <div class="donut-num"><?php echo $overall; ?></div>
            <div class="donut-sub">out of 5</div>
          </div>
        </div>
        <div class="stars">
          <?php for ($s=1;$s<=5;$s++):
            if ($s<=floor($overall)) echo '<span class="star" style="color:var(--amber)">★</span>';
            elseif ($s-$overall<1&&$s-$overall>0) echo '<span class="star" style="color:var(--amber);opacity:.45">★</span>';
            else echo '<span class="star" style="color:#E7E5E4">★</span>';
          endfor; ?>
        </div>
        <div class="resp-pill">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
          <?php echo $total; ?> responses
        </div>

        <!-- Category mini bars -->
        <div style="margin-top:16px;text-align:left;">
          <?php
          $cats = [
            ['Teaching',   $cat_tq, '#F59E0B'],
            ['Knowledge',  $cat_sk, '#22C55E'],
            ['Communication', $cat_cm, '#818CF8'],
            ['Punctuality',$cat_pt, '#F472B6'],
          ];
          foreach ($cats as [$label,$val,$color]):
          ?>
          <div style="margin-bottom:8px;">
            <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--sub);font-weight:600;margin-bottom:3px;">
              <span><?php echo $label; ?></span>
              <span><?php echo $val; ?></span>
            </div>
            <div style="height:5px;background:var(--border);border-radius:10px;overflow:hidden;">
              <div style="height:100%;width:<?php echo ($val/5)*100; ?>%;background:<?php echo $color; ?>;border-radius:10px;"></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Col 2: Question-wise bars -->
      <div class="q-card">
        <h4>Question-wise Average</h4>
        <?php for ($i=1;$i<=15;$i++): ?>
        <div class="q-item">
          <div class="q-label" title="<?php echo $questions[$i]; ?>"><?php echo "Q$i. ".$questions[$i]; ?></div>
          <div class="q-bar-wrap">
            <div class="q-bar-fill" style="width:<?php echo round(($avg["q$i"]/5)*100,1); ?>%"></div>
          </div>
          <div class="q-score"><?php echo round($avg["q$i"],1); ?></div>
        </div>
        <?php endfor; ?>
      </div>

      <!-- Col 3: Class-wise chart + category cards -->
      <div class="cls-card">
        <h4>Class-wise Performance</h4>
        <?php if (!empty($classLabels)): ?>
        <div class="cls-chart-wrap">
          <canvas id="bar_<?php echo $subject_id; ?>"></canvas>
        </div>
        <?php else: ?>
        <p style="font-size:13px;color:var(--sub);font-style:italic;padding:20px 0;">No class data available.</p>
        <?php endif; ?>

        <!-- Category summary cards -->
        <div class="cat-grid">
          <div class="cat-item">
            <div class="cat-item-label">Teaching Quality</div>
            <div class="cat-item-val"><?php echo $cat_tq; ?><span style="font-size:12px;color:var(--sub);font-family:'Nunito',sans-serif;font-weight:400;">/5</span></div>
            <div class="cat-item-bar cb-tq" style="width:<?php echo ($cat_tq/5)*100; ?>%"></div>
          </div>
          <div class="cat-item">
            <div class="cat-item-label">Subject Knowledge</div>
            <div class="cat-item-val"><?php echo $cat_sk; ?><span style="font-size:12px;color:var(--sub);font-family:'Nunito',sans-serif;font-weight:400;">/5</span></div>
            <div class="cat-item-bar cb-sk" style="width:<?php echo ($cat_sk/5)*100; ?>%"></div>
          </div>
          <div class="cat-item">
            <div class="cat-item-label">Communication</div>
            <div class="cat-item-val"><?php echo $cat_cm; ?><span style="font-size:12px;color:var(--sub);font-family:'Nunito',sans-serif;font-weight:400;">/5</span></div>
            <div class="cat-item-bar cb-cm" style="width:<?php echo ($cat_cm/5)*100; ?>%"></div>
          </div>
          <div class="cat-item">
            <div class="cat-item-label">Punctuality</div>
            <div class="cat-item-val"><?php echo $cat_pt; ?><span style="font-size:12px;color:var(--sub);font-family:'Nunito',sans-serif;font-weight:400;">/5</span></div>
            <div class="cat-item-bar cb-pt" style="width:<?php echo ($cat_pt/5)*100; ?>%"></div>
          </div>
        </div>
      </div>

    </div><!-- /analytics-grid -->

    <script>
    /* ── Donut chart ── */
    new Chart(document.getElementById("donut_<?php echo $subject_id; ?>"), {
      type: "doughnut",
      data: {
        datasets: [{
          data: [<?php echo $overall; ?>, <?php echo $remaining; ?>],
          backgroundColor: ["#F59E0B","#E7E5E4"],
          borderWidth: 0,
          hoverOffset: 4
        }]
      },
      options: {
        responsive: false,
        cutout: "72%",
        plugins: { legend:{ display:false }, tooltip:{ enabled:false } }
      }
    });

    <?php if (!empty($classLabels)): ?>
    /* ── Bar chart ── */
    new Chart(document.getElementById("bar_<?php echo $subject_id; ?>"), {
      type: "bar",
      data: {
        labels: <?php echo json_encode($classLabels); ?>,
        datasets: [{
          label: "Avg Rating",
          data: <?php echo json_encode($classScores); ?>,
          backgroundColor: "rgba(245,158,11,.85)",
          borderRadius: 8,
          borderSkipped: false,
          hoverBackgroundColor: "#D97706"
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: {
            min:0, max:5,
            ticks:{ font:{family:"Nunito",size:11}, color:"#78716C", stepSize:1 },
            grid:{ color:"#E7E5E4" }
          },
          x: {
            ticks:{ font:{family:"Nunito",size:11}, color:"#78716C" },
            grid:{ display:false }
          }
        },
        plugins: {
          legend:{ display:false },
          tooltip:{
            backgroundColor:"#1C1917",
            titleFont:{family:"Nunito",size:12},
            bodyFont:{family:"Nunito",size:12},
            callbacks:{
              label: ctx => " Rating: "+ctx.raw+" / 5"
            }
          }
        }
      }
    });
    <?php endif; ?>
    </script>

    <?php endif; /* total > 0 */ ?>
  </div>

  <?php endwhile; ?>
  <?php endif; ?>

</div><!-- /page -->
</body>
</html>