<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['role'], $_SESSION['user_id']) || $_SESSION['role'] !== 'hod') {
    header("Location: ../login.php");
    exit;
}

$teachersQuery = mysqli_query($conn, "SELECT id, username FROM users WHERE role='teacher'");

$deptQuery = mysqli_query($conn,
    "SELECT AVG(q1) q1,AVG(q2) q2,AVG(q3) q3,AVG(q4) q4,AVG(q5) q5,
            AVG(q6) q6,AVG(q7) q7,AVG(q8) q8,AVG(q9) q9,AVG(q10) q10,
            AVG(q11) q11,AVG(q12) q12,AVG(q13) q13,AVG(q14) q14,AVG(q15) q15
     FROM feedback"
);
$deptAvg = mysqli_fetch_assoc($deptQuery);

$total = 0; $count = 0;
foreach ($deptAvg as $v) { if ($v !== null) { $total += $v; $count++; } }
$deptOverall  = ($count > 0) ? round($total / $count, 2) : 0;
$fbCount      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM feedback"))['c'];
$subCount     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM subjects"))['c'] ?? 0;
$teacherCount = mysqli_num_rows($teachersQuery);

/* Pre-fetch all teacher rows so we can reuse in both table and mobile cards */
$avatarPairs = [
    ['#e8eef3','#3d5a73'], ['#e3f0ed','#2e7d6e'],
    ['#f5ead9','#b5722a'], ['#e4eeea','#4a7a5c'],
    ['#f2e5e8','#8e4a5a'], ['#e8eef3','#3d5a73'],
];
$teacherRows = [];
$rowNum = 0;
mysqli_data_seek($teachersQuery, 0);
while ($t = mysqli_fetch_assoc($teachersQuery)) {
    $rowNum++;
    $tid  = $t['id'];
    $avgQ = mysqli_query($conn,
        "SELECT AVG(q1) q1,AVG(q2) q2,AVG(q3) q3,AVG(q4) q4,AVG(q5) q5,
                AVG(q6) q6,AVG(q7) q7,AVG(q8) q8,AVG(q9) q9,AVG(q10) q10,
                AVG(q11) q11,AVG(q12) q12,AVG(q13) q13,AVG(q14) q14,AVG(q15) q15
         FROM feedback f
         JOIN teacher_allocation ta ON f.subject_id = ta.subject_id
         WHERE ta.faculty_id = '$tid'"
    );
    $avg = mysqli_fetch_assoc($avgQ);
    $tot = 0; $cnt = 0;
    foreach ($avg as $v) { if ($v !== null) { $tot += $v; $cnt++; } }
    $overall = ($cnt > 0) ? round($tot / $cnt, 2) : 0;
    $pct     = round(($overall / 5) * 100);
    $t['overall']     = $overall;
    $t['pct']         = $pct;
    $t['badge']       = $overall >= 4 ? 'good' : ($overall >= 3 ? 'avg' : 'low');
    $t['blabel']      = $overall >= 4 ? 'Excellent' : ($overall >= 3 ? 'Average' : 'Needs Improvement');
    $t['scoreColor']  = $overall >= 4 ? '#4a7a5c' : ($overall >= 3 ? '#b5722a' : '#8e4a5a');
    $t['initials']    = strtoupper(substr($t['username'], 0, 2));
    $t['pair']        = $avatarPairs[($rowNum - 1) % count($avatarPairs)];
    $t['rowNum']      = $rowNum;
    $teacherRows[]    = $t;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>HOD Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Lora:wght@600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
/* ── Reset ── */
*, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
html { scroll-behavior:smooth; -webkit-text-size-adjust:100%; }

:root {
  --bg:         #f0ede8;
  --bg2:        #e8e4de;
  --surface:    #fdfcfb;
  --surface2:   #f7f5f2;
  --sidebar-bg: #1c1e26;
  --slate:      #3d5a73;
  --slate-lt:   #e8eef3;
  --slate-dk:   #2c4257;
  --teal:       #2e7d6e;
  --teal-lt:    #e3f0ed;
  --amber:      #b5722a;
  --amber-lt:   #f5ead9;
  --rose:       #8e4a5a;
  --rose-lt:    #f2e5e8;
  --sage:       #4a7a5c;
  --sage-lt:    #e4eeea;
  --text:       #1c1e26;
  --text2:      #4a4e5c;
  --muted:      #8a8f9e;
  --border:     #e2ddd7;
  --border2:    rgba(255,255,255,.08);
  --sidebar-w:  252px;
  --r:          12px;
  --rlg:        18px;
  --sh-sm:      0 1px 4px rgba(28,30,38,.06);
  --sh:         0 4px 20px rgba(28,30,38,.08);
  --sh-lg:      0 12px 40px rgba(28,30,38,.11);
}

body {
  font-family:'Plus Jakarta Sans',sans-serif;
  background:var(--bg); color:var(--text);
  min-height:100vh; display:flex; overflow-x:hidden;
}

/* ── Overlay ── */
.overlay {
  display:none; position:fixed; inset:0;
  background:rgba(0,0,0,.45); z-index:90;
}
.overlay.open { display:block; }

/* ════════════════════════
   SIDEBAR
════════════════════════ */
.sidebar {
  width:var(--sidebar-w); min-height:100vh;
  background:var(--sidebar-bg);
  display:flex; flex-direction:column;
  position:fixed; top:0; left:0;
  z-index:100;
  transition:transform .28s cubic-bezier(.4,0,.2,1);
  overflow-y:auto; overscroll-behavior:contain;
}

.sb-logo {
  padding:16px 18px; border-bottom:1px solid var(--border2);
  display:flex; align-items:center; gap:12px;
}
.sb-logo-frame {
  flex-shrink:0; background:#fff; border-radius:10px;
  padding:4px 6px; display:flex; align-items:center; justify-content:center;
  box-shadow:0 2px 8px rgba(0,0,0,.25);
}
.sb-logo-frame img { height:46px; width:auto; display:block; }
.sb-logo-text {
  font-family:'Lora',serif; font-size:13px; font-weight:700;
  color:#ffc400; line-height:1.35;
}
.sb-logo-text small {
  display:block; font-family:'Plus Jakarta Sans',sans-serif;
  font-size:10px; font-weight:500;
  color:rgba(255,255,255,.35); letter-spacing:1.4px;
  text-transform:uppercase; margin-top:2px;
}

.sb-section {
  padding:18px 18px 4px;
  font-size:10px; font-weight:700; letter-spacing:1.8px;
  color:rgba(255,255,255,.22); text-transform:uppercase;
}

.nav-item {
  display:flex; align-items:center; gap:11px;
  padding:11px 13px; margin:2px 10px; border-radius:10px;
  color:rgba(255,255,255,.45); text-decoration:none;
  font-size:13.5px; font-weight:500;
  transition:all .18s; position:relative;
  -webkit-tap-highlight-color:transparent;
}
.nav-item svg { width:17px; height:17px; flex-shrink:0; }
.nav-item:hover { background:rgba(255,255,255,.06); color:rgba(255,255,255,.85); }
.nav-item.active { background:rgba(61,90,115,.35); color:#fff; }
.nav-item.active::before {
  content:''; position:absolute; left:0; top:50%; transform:translateY(-50%);
  width:3px; height:18px; background:#7faecb; border-radius:0 3px 3px 0;
}
.nav-badge {
  margin-left:auto; background:rgba(61,90,115,.6);
  color:#aac8e0; font-size:10px; font-weight:700;
  padding:2px 8px; border-radius:20px;
}

.sb-bottom {
  margin-top:auto; padding:14px 10px;
  border-top:1px solid var(--border2);
}
.logout-btn {
  display:flex; align-items:center; gap:11px;
  padding:10px 13px; border-radius:10px;
  color:#e08080; text-decoration:none;
  font-size:13.5px; font-weight:500;
  transition:background .18s;
  -webkit-tap-highlight-color:transparent;
}
.logout-btn:hover { background:rgba(200,80,80,.1); }
.logout-btn svg { width:17px; height:17px; }

/* ════════════════════════
   MAIN
════════════════════════ */
.main {
  margin-left:var(--sidebar-w); flex:1;
  min-height:100vh; display:flex; flex-direction:column; min-width:0;
}

/* ── Topbar ── */
.topbar {
  display:flex; align-items:center; justify-content:space-between;
  padding:14px 28px; background:var(--surface);
  border-bottom:1px solid var(--border);
  position:sticky; top:0; z-index:50;
  box-shadow:var(--sh-sm); gap:12px;
}
.tb-left { display:flex; align-items:center; gap:12px; min-width:0; }

.hamburger {
  display:none; flex-direction:column; align-items:center; justify-content:center;
  gap:4px; width:36px; height:36px;
  background:var(--surface2); border:1px solid var(--border);
  border-radius:9px; cursor:pointer; flex-shrink:0;
  -webkit-tap-highlight-color:transparent; transition:background .18s;
}
.hamburger:hover { background:var(--bg2); }
.hamburger span {
  display:block; width:17px; height:1.5px;
  background:var(--text); border-radius:2px;
  transition:all .22s; transform-origin:center;
}
.hamburger.open span:nth-child(1) { transform:translateY(5.5px) rotate(45deg); }
.hamburger.open span:nth-child(2) { opacity:0; }
.hamburger.open span:nth-child(3) { transform:translateY(-5.5px) rotate(-45deg); }

.tb-title {
  font-family:'Lora',serif; font-size:18px; font-weight:700; color:var(--text);
  white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
}
.tb-title span { color:var(--slate); }

.tb-right { display:flex; align-items:center; gap:12px; flex-shrink:0; }
.tb-date {
  font-size:12.5px; color:var(--muted);
  background:var(--surface2); padding:5px 12px;
  border-radius:20px; border:1px solid var(--border);
  white-space:nowrap;
}
.avatar {
  width:36px; height:36px; border-radius:50%;
  background:linear-gradient(135deg,var(--slate),var(--slate-dk));
  color:#fff; display:flex; align-items:center; justify-content:center;
  font-weight:700; font-size:12px; flex-shrink:0;
}

/* ── Page body ── */
.page-body { padding:26px 28px; flex:1; min-width:0; }

.page-intro { margin-bottom:22px; }
.page-intro h1 {
  font-family:'Lora',serif; font-size:22px; font-weight:700;
  color:var(--text); margin-bottom:3px;
}
.page-intro p { font-size:13.5px; color:var(--muted); }

/* ════════════════════════
   STAT CARDS
════════════════════════ */
.stats-grid {
  display:grid; grid-template-columns:repeat(4,1fr);
  gap:16px; margin-bottom:22px;
}
.stat-card {
  background:var(--surface); border:1px solid var(--border);
  border-radius:var(--rlg); padding:20px 18px;
  position:relative; overflow:hidden;
  transition:transform .22s, box-shadow .22s; min-width:0;
  animation:fadeUp .42s ease both;
}
.stat-card:hover { transform:translateY(-3px); box-shadow:var(--sh-lg); }
.stat-card::after {
  content:''; position:absolute; right:-20px; top:-20px;
  width:80px; height:80px; border-radius:50%; opacity:.07;
}
.stat-card.c1 { border-left:3px solid var(--slate); }
.stat-card.c2 { border-left:3px solid var(--teal); }
.stat-card.c3 { border-left:3px solid var(--amber); }
.stat-card.c4 { border-left:3px solid var(--sage); }
.stat-card.c1::after { background:var(--slate); }
.stat-card.c2::after { background:var(--teal); }
.stat-card.c3::after { background:var(--amber); }
.stat-card.c4::after { background:var(--sage); }
.stat-card:nth-child(1){animation-delay:.04s}
.stat-card:nth-child(2){animation-delay:.08s}
.stat-card:nth-child(3){animation-delay:.12s}
.stat-card:nth-child(4){animation-delay:.16s}

.stat-icon {
  width:38px; height:38px; border-radius:10px;
  display:flex; align-items:center; justify-content:center; margin-bottom:14px;
}
.stat-icon svg { width:18px; height:18px; }
.c1 .stat-icon { background:var(--slate-lt); color:var(--slate); }
.c2 .stat-icon { background:var(--teal-lt);  color:var(--teal); }
.c3 .stat-icon { background:var(--amber-lt); color:var(--amber); }
.c4 .stat-icon { background:var(--sage-lt);  color:var(--sage); }

.stat-label {
  font-size:11px; font-weight:700; letter-spacing:.8px;
  text-transform:uppercase; color:var(--muted); margin-bottom:5px;
}
.stat-value {
  font-family:'Lora',serif; font-size:30px; font-weight:700;
  line-height:1; margin-bottom:6px;
}
.stat-sub { font-size:12px; color:var(--muted); }
.stat-sub strong { color:var(--teal); font-weight:600; }

/* ════════════════════════
   TWO-COL (Chart + Bars)
════════════════════════ */
.two-col {
  display:grid; grid-template-columns:290px 1fr;
  gap:18px; margin-bottom:22px;
}

.rating-card {
  background:var(--surface); border:1px solid var(--border);
  border-radius:var(--rlg); padding:22px 18px;
  display:flex; flex-direction:column; align-items:center; gap:18px;
  box-shadow:var(--sh-sm);
  animation:fadeUp .42s .2s ease both;
}
.card-title {
  font-family:'Lora',serif; font-size:15px; font-weight:700;
  color:var(--text); align-self:flex-start; width:100%;
}
.card-title span {
  display:block; font-family:'Plus Jakarta Sans',sans-serif;
  font-size:11px; font-weight:500; color:var(--muted); margin-top:2px;
}

.donut-wrap { position:relative; width:152px; height:152px; flex-shrink:0; }
.donut-wrap canvas { width:152px !important; height:152px !important; }
.donut-center {
  position:absolute; inset:0;
  display:flex; flex-direction:column; align-items:center; justify-content:center;
  pointer-events:none;
}
.donut-score {
  font-family:'Lora',serif; font-size:30px; font-weight:700;
  color:var(--slate); line-height:1;
}
.donut-oof { font-size:11px; color:var(--muted); margin-top:3px; }

.rating-legend { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; width:100%; }
.lp {
  text-align:center; padding:10px 5px; border-radius:10px;
  font-size:11px; color:var(--text2);
  border:1px solid var(--border); background:var(--surface2);
}
.lp strong {
  display:block; font-family:'Lora',serif;
  font-size:17px; font-weight:700; margin-bottom:2px;
}
.lp1 strong{color:var(--slate)} .lp2 strong{color:var(--teal)} .lp3 strong{color:var(--amber)}

.qstats-card {
  background:var(--surface); border:1px solid var(--border);
  border-radius:var(--rlg); padding:22px 20px;
  box-shadow:var(--sh-sm); min-width:0;
  animation:fadeUp .42s .24s ease both;
}
.qstats-card .card-title { margin-bottom:16px; }
.q-bar-row { display:flex; flex-direction:column; gap:12px; }
.q-bar-header { display:flex; justify-content:space-between; margin-bottom:5px; font-size:12.5px; }
.q-bar-label { color:var(--text2); font-weight:500; }
.q-bar-val   { font-weight:700; color:var(--text); font-size:12px; }
.q-bar-track { height:6px; background:var(--bg2); border-radius:999px; overflow:hidden; }
.q-bar-fill  { height:100%; border-radius:999px; transition:width .9s cubic-bezier(.23,1,.32,1); }

/* ════════════════════════
   TEACHER TABLE / CARDS
════════════════════════ */
.table-card {
  background:var(--surface); border:1px solid var(--border);
  border-radius:var(--rlg); overflow:hidden; box-shadow:var(--sh-sm);
  animation:fadeUp .42s .28s ease both;
}
.table-header {
  padding:16px 22px; display:flex; align-items:center;
  justify-content:space-between; border-bottom:1px solid var(--border); gap:10px;
  flex-wrap:wrap;
}
.table-header .card-title { margin:0; }
.table-count {
  font-size:12px; color:var(--muted); background:var(--surface2);
  border:1px solid var(--border); padding:4px 12px; border-radius:20px; white-space:nowrap;
}

/* Desktop table */
.tbl-desktop { width:100%; overflow-x:auto; -webkit-overflow-scrolling:touch; }
.tbl-desktop table { width:100%; border-collapse:collapse; min-width:540px; }
.tbl-desktop thead tr { background:var(--surface2); }
.tbl-desktop th {
  padding:12px 16px; text-align:left; font-size:11px; font-weight:700;
  letter-spacing:1px; text-transform:uppercase; color:var(--muted);
  border-bottom:1px solid var(--border); white-space:nowrap;
}
.tbl-desktop td {
  padding:13px 16px; font-size:13.5px; border-bottom:1px solid var(--border);
  color:var(--text);
}
.tbl-desktop tbody tr:last-child td { border-bottom:none; }
.tbl-desktop tbody tr { transition:background .15s; }
.tbl-desktop tbody tr:hover { background:var(--surface2); }

.teacher-cell { display:flex; align-items:center; gap:10px; }
.teacher-avatar {
  width:34px; height:34px; border-radius:9px;
  display:flex; align-items:center; justify-content:center;
  font-weight:700; font-size:12px; flex-shrink:0;
}
.teacher-name { font-weight:600; }
.score-cell { display:flex; align-items:center; gap:9px; }
.score-bar { flex:1; max-width:80px; height:5px; background:var(--bg2); border-radius:999px; overflow:hidden; }
.score-bar-fill { height:100%; border-radius:999px; }
.score-num { font-weight:700; min-width:34px; font-size:13px; }

.badge {
  display:inline-flex; align-items:center; gap:5px;
  padding:4px 10px; border-radius:6px; font-size:11.5px; font-weight:600; white-space:nowrap;
}
.good { background:var(--sage-lt);  color:var(--sage);  border:1px solid #c2ddc8; }
.avg  { background:var(--amber-lt); color:var(--amber); border:1px solid #e8d0b0; }
.low  { background:var(--rose-lt);  color:var(--rose);  border:1px solid #dfbec6; }

.view-btn {
  display:inline-flex; align-items:center; gap:5px;
  background:var(--slate-lt); color:var(--slate);
  border:1px solid #c5d4de; padding:6px 12px; border-radius:8px;
  text-decoration:none; font-size:13px; font-weight:600;
  transition:all .18s; white-space:nowrap;
  -webkit-tap-highlight-color:transparent;
}
.view-btn:hover { background:var(--slate); color:#fff; border-color:var(--slate); }
.view-btn svg { width:13px; height:13px; }

/* Mobile teacher cards (hidden on desktop) */
.tbl-mobile { display:none; }
.t-card {
  padding:16px 18px; border-bottom:1px solid var(--border);
}
.t-card:last-child { border-bottom:none; }
.t-card-top {
  display:flex; align-items:center; justify-content:space-between;
  gap:12px; margin-bottom:14px;
}
.t-card-left { display:flex; align-items:center; gap:10px; }
.t-card-num { font-size:11px; font-weight:700; color:var(--muted); min-width:20px; }
.t-card-name { font-weight:700; font-size:14px; }

.t-card-metrics {
  display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:14px;
}
.t-metric label {
  display:block; font-size:10px; font-weight:700;
  text-transform:uppercase; letter-spacing:.5px; color:var(--muted); margin-bottom:3px;
}
.t-metric span { font-size:13.5px; font-weight:700; }

.t-card-bar { margin-bottom:14px; }
.t-card-bar-track { height:7px; background:var(--bg2); border-radius:999px; overflow:hidden; }
.t-card-bar-fill  { height:100%; border-radius:999px; }

.t-card-footer { display:flex; align-items:center; justify-content:space-between; gap:10px; }

/* ════════════════════════
   ANIMATIONS
════════════════════════ */
@keyframes fadeUp {
  from{opacity:0;transform:translateY(14px);}
  to  {opacity:1;transform:translateY(0);}
}

/* ════════════════════════════════════════════════
   RESPONSIVE
════════════════════════════════════════════════ */

/* ── ≤ 1100px: 4→2 stats, 2-col layout ── */
@media(max-width:1100px){
  .stats-grid { grid-template-columns:repeat(2,1fr); }
  .two-col    { grid-template-columns:1fr 1fr; }
}

/* ── ≤ 900px: stack two-col ── */
@media(max-width:900px){
  .two-col { grid-template-columns:1fr; }
  .rating-card { flex-direction:row; flex-wrap:wrap; align-items:flex-start; }
  .rating-card .card-title { width:100%; }
  .rating-legend { flex:1; align-self:center; min-width:180px; }
}

/* ── ≤ 768px: sidebar slides off, hamburger shows, table→cards ── */
@media(max-width:768px){
  .sidebar { transform:translateX(-100%); box-shadow:none; }
  .sidebar.open { transform:translateX(0); box-shadow:12px 0 40px rgba(0,0,0,.35); }
  .main { margin-left:0; }
  .hamburger { display:flex; }

  .topbar   { padding:12px 16px; }
  .tb-date  { display:none; }
  .tb-title { font-size:16px; }

  .page-body { padding:16px; }

  .stats-grid { grid-template-columns:repeat(2,1fr); gap:12px; margin-bottom:16px; }
  .stat-card  { padding:16px 14px; }
  .stat-value { font-size:26px; }

  .two-col { gap:14px; margin-bottom:16px; }

  /* Rating card horizontal on mid-size mobile */
  .donut-wrap { width:130px; height:130px; }
  .donut-wrap canvas { width:130px !important; height:130px !important; }
  .donut-score { font-size:26px; }

  /* Switch table → mobile cards */
  .tbl-desktop { display:none; }
  .tbl-mobile  { display:block; }

  .table-header { padding:14px 16px; }
}

/* ── ≤ 520px: smaller phones ── */
@media(max-width:520px){
  .page-body { padding:12px; }
  .topbar    { padding:11px 13px; }

  .stats-grid { gap:10px; }
  .stat-value { font-size:22px; }
  .stat-label { font-size:10px; }
  .stat-sub   { font-size:11px; }
  .stat-icon  { width:34px; height:34px; }

  /* Stack rating card on very small */
  .rating-card { flex-direction:column; align-items:center; }
  .rating-legend { min-width:unset; }
  .lp { padding:8px 4px; font-size:10px; }
  .lp strong { font-size:15px; }

  .badge   { padding:4px 8px; font-size:11px; }
  .view-btn{ padding:5px 10px; font-size:12px; }

  .t-card { padding:14px 14px; }
  .t-card-metrics { grid-template-columns:1fr; gap:8px; }
}

/* ── ≤ 380px: very small ── */
@media(max-width:380px){
  .stats-grid { grid-template-columns:1fr; }
  .tb-title   { font-size:14px; }
}
</style>
</head>
<body>

<div class="overlay" id="overlay"></div>

<!-- ════ SIDEBAR ════ -->
<aside class="sidebar" id="sidebar">
  <div class="sb-logo">
    <div class="sb-logo-frame">
      <img src="../assets/logo.png" alt="Logo" onerror="this.style.display='none'">
    </div>
    <div class="sb-logo-text">Feedback System<small>HOD Panel</small></div>
  </div>

  <div class="sb-section">Main</div>
  <a href="#" class="nav-item active">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/></svg>
    Dashboard<span class="nav-badge">HOD</span>
  </a>

  <div class="sb-section">Management</div>
  <a href="assign_class_teacher.php" class="nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
    Assign Class Teacher
  </a>
  <a href="add_teacher.php" class="nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
    Add Teacher
  </a>
  <a href="add_subject.php" class="nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
    Add Subject
  </a>

  <div class="sb-section">Reports</div>
  <a href="feedback_analytics.php" class="nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
    Feedback Analytics
  </a>

  <div class="sb-bottom">
    <a href="../logout.php" class="logout-btn">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
      Logout
    </a>
  </div>
</aside>

<!-- ════ MAIN ════ -->
<div class="main">

  <div class="topbar">
    <div class="tb-left">
      <button class="hamburger" id="hamburger" aria-label="Toggle sidebar">
        <span></span><span></span><span></span>
      </button>
      <div class="tb-title">HOD <span>Dashboard</span></div>
    </div>
    <div class="tb-right">
      <span class="tb-date" id="js-date"></span>
      <div class="avatar">HD</div>
    </div>
  </div>

  <div class="page-body">

    <div class="page-intro">
      <h1>Department Overview</h1>
      <p>Monitor faculty performance and manage department resources</p>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
      <div class="stat-card c1">
        <div class="stat-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/></svg></div>
        <div class="stat-label">Total Teachers</div>
        <div class="stat-value"><?= $teacherCount ?></div>
        <div class="stat-sub">Faculty members</div>
      </div>
      <div class="stat-card c2">
        <div class="stat-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg></div>
        <div class="stat-label">Dept. Average</div>
        <div class="stat-value"><?= $deptOverall ?></div>
        <div class="stat-sub">Out of <strong>5.00</strong></div>
      </div>
      <div class="stat-card c3">
        <div class="stat-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg></div>
        <div class="stat-label">Total Feedback</div>
        <div class="stat-value"><?= $fbCount ?></div>
        <div class="stat-sub">Responses collected</div>
      </div>
      <div class="stat-card c4">
        <div class="stat-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg></div>
        <div class="stat-label">Subjects</div>
        <div class="stat-value"><?= $subCount ?></div>
        <div class="stat-sub">Active subjects</div>
      </div>
    </div>

    <!-- Two-col -->
    <div class="two-col">
      <div class="rating-card">
        <div class="card-title">Overall Rating<span>Department average score</span></div>
        <div class="donut-wrap">
          <canvas id="deptChart"></canvas>
          <div class="donut-center">
            <div class="donut-score"><?= $deptOverall ?></div>
            <div class="donut-oof">out of 5.00</div>
          </div>
        </div>
        <div class="rating-legend">
          <div class="lp lp1"><strong><?= $deptOverall ?></strong>Score</div>
          <div class="lp lp2"><strong><?= round(($deptOverall/5)*100) ?>%</strong>Rating</div>
          <div class="lp lp3"><strong><?= $fbCount ?></strong>Responses</div>
        </div>
      </div>

      <div class="qstats-card">
        <div class="card-title">Question-wise Average<span>Breakdown across all dimensions</span></div>
        <div class="q-bar-row">
          <?php
          $qLabels = [
              'q1'=>'Teaching Clarity', 'q2'=>'Subject Knowledge',
              'q3'=>'Communication',    'q4'=>'Student Engagement',
              'q5'=>'Punctuality',      'q6'=>'Evaluation Fairness',
              'q7'=>'Responsiveness',
          ];
          $barColors = ['#3d5a73','#2e7d6e','#b5722a','#4a7a5c','#8e4a5a','#3d5a73','#2e7d6e'];
          $qi = 0;
          foreach ($qLabels as $key => $label):
              $val = isset($deptAvg[$key]) ? round($deptAvg[$key],2) : 0;
              $pct = ($val/5)*100;
              $col = $barColors[$qi++ % count($barColors)];
          ?>
          <div>
            <div class="q-bar-header">
              <span class="q-bar-label"><?= $label ?></span>
              <span class="q-bar-val"><?= $val ?> / 5</span>
            </div>
            <div class="q-bar-track">
              <div class="q-bar-fill" style="width:<?= $pct ?>%;background:<?= $col ?>;opacity:.85"></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Teacher table -->
    <div class="table-card">
      <div class="table-header">
        <div class="card-title">Teacher Performance<span>Individual faculty scores</span></div>
        <span class="table-count"><?= $teacherCount ?> teachers</span>
      </div>

      <!-- Desktop table -->
      <div class="tbl-desktop">
        <table>
          <thead>
            <tr>
              <th>#</th><th>Teacher</th><th>Score</th>
              <th>Rating %</th><th>Status</th><th>Action</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($teacherRows as $t): ?>
          <tr>
            <td style="color:var(--muted);font-size:12px;font-weight:600"><?= $t['rowNum'] ?></td>
            <td>
              <div class="teacher-cell">
                <div class="teacher-avatar" style="background:<?= $t['pair'][0] ?>;color:<?= $t['pair'][1] ?>"><?= $t['initials'] ?></div>
                <span class="teacher-name"><?= htmlspecialchars($t['username']) ?></span>
              </div>
            </td>
            <td>
              <div class="score-cell">
                <div class="score-bar"><div class="score-bar-fill" style="width:<?= $t['pct'] ?>%;background:<?= $t['scoreColor'] ?>;opacity:.8"></div></div>
                <span class="score-num" style="color:<?= $t['scoreColor'] ?>"><?= $t['overall'] ?></span>
              </div>
            </td>
            <td style="font-weight:700;font-size:13px;color:<?= $t['scoreColor'] ?>"><?= $t['pct'] ?>%</td>
            <td><span class="badge <?= $t['badge'] ?>"><?= $t['blabel'] ?></span></td>
            <td>
              <a class="view-btn" href="view_teacher.php?teacher_id=<?= $t['id'] ?>">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                View
              </a>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Mobile cards -->
      <div class="tbl-mobile">
        <?php foreach ($teacherRows as $t): ?>
        <div class="t-card">
          <div class="t-card-top">
            <div class="t-card-left">
              <span class="t-card-num"><?= $t['rowNum'] ?></span>
              <div class="teacher-avatar" style="background:<?= $t['pair'][0] ?>;color:<?= $t['pair'][1] ?>"><?= $t['initials'] ?></div>
              <span class="t-card-name"><?= htmlspecialchars($t['username']) ?></span>
            </div>
            <span class="badge <?= $t['badge'] ?>"><?= $t['blabel'] ?></span>
          </div>

          <div class="t-card-metrics">
            <div class="t-metric">
              <label>Score</label>
              <span style="color:<?= $t['scoreColor'] ?>"><?= $t['overall'] ?> / 5</span>
            </div>
            <div class="t-metric">
              <label>Rating</label>
              <span style="color:<?= $t['scoreColor'] ?>"><?= $t['pct'] ?>%</span>
            </div>
          </div>

          <div class="t-card-bar">
            <div class="t-card-bar-track">
              <div class="t-card-bar-fill score-bar-fill" style="width:<?= $t['pct'] ?>%;background:<?= $t['scoreColor'] ?>;opacity:.8"></div>
            </div>
          </div>

          <div class="t-card-footer">
            <a class="view-btn" href="view_teacher.php?teacher_id=<?= $t['id'] ?>">
              <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
              View Details
            </a>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

    </div><!-- /.table-card -->

  </div><!-- /.page-body -->
</div><!-- /.main -->

<script>
/* Donut chart */
new Chart(document.getElementById('deptChart'),{
  type:'doughnut',
  data:{datasets:[{
    data:[<?= $deptOverall ?>,<?= max(0,5-$deptOverall) ?>],
    backgroundColor:['#3d5a73','#e8e4de'],
    borderWidth:0, hoverOffset:3
  }]},
  options:{
    responsive:false, cutout:'75%',
    plugins:{legend:{display:false},tooltip:{enabled:false}},
    animation:{animateRotate:true,duration:1100}
  }
});

/* Live date */
document.getElementById('js-date').textContent =
  new Date().toLocaleDateString('en-GB',{weekday:'short',day:'2-digit',month:'short',year:'numeric'});

/* Animate bars on load */
window.addEventListener('load',()=>{
  document.querySelectorAll('.q-bar-fill,.score-bar-fill,.t-card-bar-fill').forEach(el=>{
    const w = el.style.width;
    el.style.width='0%';
    setTimeout(()=>{ el.style.width=w; },120);
  });
});

/* Sidebar toggle */
const hamburger = document.getElementById('hamburger');
const sidebar   = document.getElementById('sidebar');
const overlay   = document.getElementById('overlay');

const openSB  = ()=>{ sidebar.classList.add('open'); overlay.classList.add('open'); hamburger.classList.add('open'); document.body.style.overflow='hidden'; };
const closeSB = ()=>{ sidebar.classList.remove('open'); overlay.classList.remove('open'); hamburger.classList.remove('open'); document.body.style.overflow=''; };

hamburger.addEventListener('click',()=> sidebar.classList.contains('open')?closeSB():openSB());
overlay.addEventListener('click', closeSB);
sidebar.querySelectorAll('.nav-item,.logout-btn').forEach(l=> l.addEventListener('click',()=>{ if(window.innerWidth<=768) closeSB(); }));
window.addEventListener('resize',()=>{ if(window.innerWidth>768) closeSB(); });
</script>
</body>
</html>