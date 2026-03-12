<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['role'], $_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$teacher_id  = $_SESSION['user_id'];
$nameQuery   = mysqli_query($conn, "SELECT username FROM users WHERE id='$teacher_id' LIMIT 1");
$nameRow     = mysqli_fetch_assoc($nameQuery);
$teacherName = $nameRow['username'] ?? 'Class Teacher';

$classQuery = mysqli_query($conn, "SELECT class FROM class_teacher WHERE teacher_id='$teacher_id'");
$classRow   = mysqli_fetch_assoc($classQuery);
if (!$classRow) die("<h2 style='text-align:center;color:red;padding:40px'>Access Denied</h2>");
$class = $classRow['class'];

$totalQ        = mysqli_query($conn, "SELECT COUNT(*) total FROM students WHERE class='$class'");
$totalStudents = mysqli_fetch_assoc($totalQ)['total'];

mysqli_query($conn,
    "UPDATE teacher_allocation SET feedback_status='closed'
     WHERE feedback_deadline IS NOT NULL AND feedback_deadline < CURDATE()"
);

$allocations = mysqli_query($conn,
    "SELECT ta.faculty_id, ta.subject_id, ta.class, ta.feedback_status,
            ta.feedback_deadline, s.subject_name, u.username AS teacher_name
     FROM teacher_allocation ta
     JOIN subjects s ON ta.subject_id = s.subject_id
     JOIN users u ON ta.faculty_id = u.id
     WHERE ta.class = '$class'"
);

$openCount = 0; $closedCount = 0; $subjectCount = 0;
$allocTemp = mysqli_query($conn, "SELECT feedback_status FROM teacher_allocation WHERE class='$class'");
while ($t = mysqli_fetch_assoc($allocTemp)) {
    $subjectCount++;
    $t['feedback_status'] === 'open' ? $openCount++ : $closedCount++;
}

/* Pre-collect rows */
$rows = [];
while ($row = mysqli_fetch_assoc($allocations)) {
    $sid = $row['subject_id'];
    $subQ = mysqli_query($conn, "SELECT COUNT(*) total FROM feedback WHERE subject_id='$sid'");
    $row['submitted'] = mysqli_fetch_assoc($subQ)['total'];
    $row['percent']   = ($totalStudents > 0) ? round(($row['submitted'] / $totalStudents) * 100) : 0;
    $rows[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Class Teacher Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
/* ══════════════════════════════════════
   RESET & VARIABLES
══════════════════════════════════════ */
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
html { scroll-behavior:smooth; -webkit-text-size-adjust:100%; }

:root {
  --cream:     #f7f5f1;
  --white:     #ffffff;
  --stone:     #f0ece5;
  --border:    #e4ddd4;
  --text:      #2c2723;
  --sub:       #6b6460;
  --muted:     #a09890;
  --primary:   #c47d3e;
  --primary-l: #f5e8d8;
  --primary-d: #9d6230;
  --brown:     #78350f;
  --brown-md:  #92400e;
  --green:     #3d7a50;
  --green-l:   #d8edd8;
  --green-b:   #a8d8a8;
  --blue:      #3a6fa8;
  --blue-l:    #d8e8f5;
  --red:       #be123c;
  --red-l:     #fde8ec;
  --red-b:     #fecdd3;
  --purple:    #6b46c1;
  --purple-l:  #ede9fe;
  --panel-w:   260px;
  --sh-sm:     0 2px 8px rgba(44,40,37,.06);
  --sh:        0 6px 24px rgba(44,40,37,.09);
  --sh-lg:     0 16px 48px rgba(44,40,37,.13);
}

body {
  font-family:'Nunito',sans-serif;
  background:var(--cream); color:var(--text);
  min-height:100vh;
}
body::before {
  content:''; position:fixed; inset:0; z-index:0; pointer-events:none;
  background:
    radial-gradient(ellipse 55% 40% at 0% 0%,   rgba(249,216,172,.26) 0%, transparent 60%),
    radial-gradient(ellipse 45% 35% at 100% 90%, rgba(191,222,192,.2)  0%, transparent 60%);
}

/* ══════════════════════════════════════
   NAVBAR
══════════════════════════════════════ */
.nav {
  position:sticky; top:0; z-index:300;
  background:rgba(247,245,241,.94);
  backdrop-filter:blur(18px);
  border-bottom:1px solid var(--border);
  display:flex; align-items:center; justify-content:space-between;
  padding:0 32px; height:64px;
  box-shadow:var(--sh-sm);
}
.nav-left  { display:flex; align-items:center; gap:12px; }
.nav-logo  { height:38px; display:block; }
.nav-title {
  font-family:'Playfair Display',serif;
  font-size:15px; font-weight:700; color:var(--text);
}
.nav-right { display:flex; align-items:center; gap:10px; }
.nav-user  { display:flex; align-items:center; gap:8px; font-size:13px; font-weight:600; color:var(--brown-md); }
.nav-avatar {
  width:34px; height:34px; border-radius:50%;
  background:var(--primary-l); border:1.5px solid rgba(196,125,62,.3);
  display:flex; align-items:center; justify-content:center;
  font-size:13px; font-weight:800; color:var(--brown); flex-shrink:0;
}
.nav-name { display:none; }
.nav-links { display:flex; align-items:center; gap:6px; list-style:none; }
.nav-links a {
  font-size:13px; font-weight:600; text-decoration:none; color:var(--sub);
  padding:7px 13px; border-radius:10px; transition:background .2s, color .2s; white-space:nowrap;
}
.nav-links a:hover { background:var(--stone); color:var(--text); }
.nl-out a  { background:var(--primary) !important; color:#fff !important; box-shadow:0 2px 8px rgba(196,125,62,.28); }
.nl-out a:hover { background:var(--primary-d) !important; }

/* Panel toggle button — only on mobile */
.panel-toggle {
  display:none; align-items:center; justify-content:center;
  width:36px; height:36px; border-radius:10px;
  background:var(--primary-l); border:1px solid rgba(196,125,62,.25);
  color:var(--primary-d); cursor:pointer;
  -webkit-tap-highlight-color:transparent;
  transition:background .2s;
}
.panel-toggle:hover { background:var(--primary); color:#fff; }
.panel-toggle svg { width:18px; height:18px; }

/* ══════════════════════════════════════
   OUTER WRAPPER: main + right panel
══════════════════════════════════════ */
.outer {
  position:relative; z-index:1;
  max-width:1280px; margin:0 auto;
  padding:30px 24px 80px;
  display:grid;
  grid-template-columns: 1fr var(--panel-w);
  gap:22px;
  align-items:start;
}

/* ══════════════════════════════════════
   MAIN CONTENT
══════════════════════════════════════ */
.main-col { min-width:0; }

/* ── Hero ── */
.hero {
  background:linear-gradient(135deg, var(--brown) 0%, #92400e 55%, #b45309 100%);
  border-radius:20px; padding:30px 32px;
  margin-bottom:22px; position:relative; overflow:hidden;
  animation:fadeUp .5s ease both;
}
.hero::before {
  content:''; position:absolute; inset:0; pointer-events:none;
  background-image:radial-gradient(rgba(255,255,255,.05) 1px, transparent 1px);
  background-size:24px 24px;
}
.hero::after {
  content:''; position:absolute; right:-55px; top:-55px;
  width:240px; height:240px; border-radius:50%;
  background:rgba(255,255,255,.04); pointer-events:none;
}
.hero-inner { position:relative; z-index:1; }
.hero-tag {
  display:inline-flex; align-items:center; gap:6px;
  background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.18);
  color:rgba(255,220,130,1); font-size:11px; font-weight:700;
  letter-spacing:1px; text-transform:uppercase;
  padding:4px 12px; border-radius:20px; margin-bottom:10px;
}
.hero h1 {
  font-family:'Playfair Display',serif;
  font-size:clamp(19px,2.5vw,26px); font-weight:700;
  color:#fff; line-height:1.25; margin-bottom:4px;
}
.hero h1 em { font-style:italic; color:rgba(255,220,130,1); }
.hero-sub { font-size:13px; color:rgba(255,255,255,.52); }
.hero-badges { display:flex; gap:9px; margin-top:16px; flex-wrap:wrap; }
.hero-badge {
  display:inline-flex; align-items:center; gap:6px;
  background:rgba(255,255,255,.1); border:1px solid rgba(255,255,255,.15);
  color:rgba(255,255,255,.82); font-size:12px; font-weight:600;
  padding:4px 12px; border-radius:20px; white-space:nowrap;
}

/* ── Stats ── */
.stats {
  display:grid; grid-template-columns:repeat(4,1fr);
  gap:13px; margin-bottom:22px;
}
.stat {
  background:var(--white); border:1px solid var(--border);
  border-radius:15px; padding:18px 16px;
  box-shadow:var(--sh-sm);
  display:flex; align-items:center; gap:13px;
  transition:transform .25s, box-shadow .25s;
  animation:fadeUp .5s ease both;
}
.stat:hover { transform:translateY(-3px); box-shadow:var(--sh); }
.stat:nth-child(1){animation-delay:.08s}
.stat:nth-child(2){animation-delay:.13s}
.stat:nth-child(3){animation-delay:.18s}
.stat:nth-child(4){animation-delay:.23s}
.s-ico {
  width:42px; height:42px; border-radius:12px;
  display:flex; align-items:center; justify-content:center; flex-shrink:0;
}
.si-amber { background:var(--primary-l); color:var(--primary-d); border:1px solid rgba(196,125,62,.2); }
.si-blue  { background:var(--blue-l);    color:var(--blue);      border:1px solid #bfdbfe; }
.si-green { background:var(--green-l);   color:var(--green);     border:1px solid var(--green-b); }
.si-red   { background:var(--red-l);     color:var(--red);       border:1px solid var(--red-b); }
.s-val { font-family:'Playfair Display',serif; font-size:26px; font-weight:700; color:var(--text); line-height:1; }
.s-lbl { font-size:11.5px; color:var(--muted); font-weight:600; margin-top:3px; white-space:nowrap; }

/* ── Section heading ── */
.sec-hd {
  font-family:'Playfair Display',serif;
  font-size:17px; font-weight:700; color:var(--text); margin-bottom:12px;
}

/* ── Quick Actions ── */
.actions { display:grid; grid-template-columns:repeat(5,1fr); gap:11px; margin-bottom:24px; }
.action-card {
  background:var(--white); border:1px solid var(--border);
  border-radius:15px; padding:18px 10px 14px;
  text-align:center; box-shadow:var(--sh-sm);
  text-decoration:none; color:var(--text);
  display:flex; flex-direction:column; align-items:center; gap:9px;
  transition:transform .25s, box-shadow .25s, border-color .25s;
  animation:fadeUp .5s ease both; opacity:0; animation-fill-mode:forwards;
}
.action-card:hover { transform:translateY(-4px); box-shadow:var(--sh); border-color:rgba(196,125,62,.32); }
.action-card:nth-child(1){animation-delay:.3s}
.action-card:nth-child(2){animation-delay:.35s}
.action-card:nth-child(3){animation-delay:.4s}
.action-card:nth-child(4){animation-delay:.45s}
.action-card:nth-child(5){animation-delay:.5s}
.a-ico {
  width:40px; height:40px; border-radius:11px;
  background:var(--primary-l); border:1px solid rgba(196,125,62,.18);
  display:flex; align-items:center; justify-content:center; color:var(--primary-d);
}
.action-card span { font-size:12px; font-weight:700; color:var(--text); line-height:1.3; }

/* ── Table card ── */
.tbl-card {
  background:var(--white); border:1px solid var(--border);
  border-radius:18px; overflow:hidden; box-shadow:var(--sh);
  animation:fadeUp .5s .55s ease both; opacity:0; animation-fill-mode:forwards;
}
.tbl-head {
  display:flex; align-items:center; justify-content:space-between;
  padding:18px 22px 14px; border-bottom:1px solid var(--border);
  flex-wrap:wrap; gap:8px;
}
.tbl-head h3 { font-family:'Playfair Display',serif; font-size:17px; font-weight:700; color:var(--text); }
.tbl-head p  { font-size:12px; color:var(--sub); margin-top:2px; }

/* desktop table */
.tbl-desktop { width:100%; border-collapse:collapse; }
.tbl-desktop thead tr { background:linear-gradient(135deg,var(--brown),#b45309); }
.tbl-desktop thead th {
  padding:11px 14px; font-size:10.5px; font-weight:700;
  color:rgba(255,255,255,.85); letter-spacing:.7px;
  text-transform:uppercase; text-align:left; white-space:nowrap;
}
.tbl-desktop tbody tr { border-bottom:1px solid var(--border); transition:background .15s; }
.tbl-desktop tbody tr:last-child { border-bottom:none; }
.tbl-desktop tbody tr:hover { background:var(--stone); }
.tbl-desktop td { padding:12px 14px; font-size:12.5px; color:var(--text); vertical-align:middle; }
.c-sub  { font-weight:700; }
.c-name { font-size:11.5px; color:var(--sub); margin-top:2px; }

/* mobile cards */
.tbl-mobile { display:none; }
.row-card { padding:16px 18px; border-bottom:1px solid var(--border); }
.row-card:last-child { border-bottom:none; }
.rc-top { display:flex; align-items:flex-start; justify-content:space-between; margin-bottom:11px; gap:10px; }
.rc-subject { font-size:14px; font-weight:700; }
.rc-teacher { font-size:12px; color:var(--sub); margin-top:2px; }
.rc-grid { display:grid; grid-template-columns:1fr 1fr; gap:9px 13px; margin-bottom:13px; }
.rc-item label {
  display:block; font-size:10px; font-weight:700;
  text-transform:uppercase; letter-spacing:.5px; color:var(--muted); margin-bottom:3px;
}
.rc-item span { font-size:12.5px; font-weight:600; }
.rc-actions { display:flex; gap:8px; flex-wrap:wrap; }

/* badges */
.badge-open {
  display:inline-flex; align-items:center; gap:5px;
  background:var(--green-l); color:var(--green); border:1px solid var(--green-b);
  font-size:11px; font-weight:700; padding:4px 10px; border-radius:20px; white-space:nowrap;
}
.badge-open::before { content:''; width:6px; height:6px; border-radius:50%; background:var(--green); animation:pulse 1.8s ease infinite; }
.badge-closed {
  display:inline-flex; align-items:center; gap:5px;
  background:var(--red-l); color:var(--red); border:1px solid var(--red-b);
  font-size:11px; font-weight:700; padding:4px 10px; border-radius:20px; white-space:nowrap;
}
.badge-closed::before { content:''; width:6px; height:6px; border-radius:50%; background:var(--red); }
@keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(1.4)} }

.deadline-na { color:var(--muted); font-style:italic; font-size:12px; }

/* progress */
.prog-wrap { min-width:120px; }
.prog-meta { display:flex; justify-content:space-between; font-size:11px; color:var(--sub); margin-bottom:4px; font-weight:600; }
.prog-bar  { height:6px; background:var(--stone); border-radius:999px; overflow:hidden; }
.prog-fill { height:100%; border-radius:999px; background:linear-gradient(90deg,var(--primary),#dfa060); transition:width .6s ease; }
.prog-fill.done { background:linear-gradient(90deg,var(--green),#5aab72); }

/* buttons */
.btn-pub, .btn-cls {
  display:inline-flex; align-items:center; gap:5px;
  padding:6px 13px; border-radius:9px; border:none;
  font-family:'Nunito',sans-serif; font-size:12.5px; font-weight:700;
  text-decoration:none; cursor:pointer; white-space:nowrap;
  transition:transform .2s, box-shadow .2s;
  position:relative; overflow:hidden;
}
.btn-pub { background:linear-gradient(135deg,var(--primary),var(--primary-d)); color:#fff; box-shadow:0 3px 10px rgba(196,125,62,.3); }
.btn-pub:hover { transform:translateY(-2px); box-shadow:0 6px 18px rgba(196,125,62,.4); }
.btn-cls { background:linear-gradient(135deg,#fb7185,var(--red)); color:#fff; box-shadow:0 3px 10px rgba(190,18,60,.22); }
.btn-cls:hover { transform:translateY(-2px); box-shadow:0 6px 18px rgba(190,18,60,.35); }
.btn-pub::before, .btn-cls::before {
  content:''; position:absolute; top:0; left:-80%; width:50%; height:100%;
  background:linear-gradient(120deg,transparent,rgba(255,255,255,.22),transparent);
  transition:left .45s;
}
.btn-pub:hover::before, .btn-cls:hover::before { left:150%; }

/* empty */
.empty { text-align:center; padding:48px 24px; color:var(--sub); }
.empty svg { display:block; margin:0 auto 12px; color:var(--border); }
.empty p  { font-size:14px; font-weight:600; }
.empty small { font-size:12.5px; }
.empty a { color:var(--primary-d); font-weight:700; text-decoration:none; }

/* ══════════════════════════════════════
   RIGHT PANEL
══════════════════════════════════════ */
.right-panel {
  position:sticky;
  top:80px;           /* sticks below navbar */
  width:var(--panel-w);
  display:flex; flex-direction:column; gap:14px;
  animation:fadeUp .55s .12s ease both;
}

/* ── Panel card base ── */
.pc {
  background:var(--white);
  border:1px solid var(--border);
  border-radius:16px;
  overflow:hidden;
  box-shadow:var(--sh-sm);
}
.pc-head {
  display:flex; align-items:center; gap:9px;
  padding:14px 16px 11px;
  border-bottom:1px solid var(--border);
}
.pc-head-icon {
  width:30px; height:30px; border-radius:9px;
  display:flex; align-items:center; justify-content:center; flex-shrink:0;
}
.pc-head h4 {
  font-family:'Playfair Display',serif;
  font-size:13.5px; font-weight:700; color:var(--text);
}

/* ── Navigation links panel ── */
.nav-panel-links { padding:8px 0; }
.npl-item {
  display:flex; align-items:center; gap:10px;
  padding:10px 16px; text-decoration:none; color:var(--text);
  font-size:13px; font-weight:600;
  transition:background .18s, color .18s;
  border-left:3px solid transparent;
}
.npl-item:hover {
  background:var(--stone);
  border-left-color:var(--primary);
  color:var(--primary-d);
}
.npl-item.active {
  background:var(--primary-l);
  border-left-color:var(--primary);
  color:var(--primary-d);
}
.npl-ico {
  width:30px; height:30px; border-radius:8px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center;
  background:var(--stone); color:var(--sub);
  transition:background .18s, color .18s;
}
.npl-item:hover .npl-ico,
.npl-item.active .npl-ico { background:var(--primary-l); color:var(--primary-d); }
.npl-ico svg { width:15px; height:15px; }
.npl-badge {
  margin-left:auto; font-size:10.5px; font-weight:800;
  background:var(--primary-l); color:var(--primary-d);
  border:1px solid rgba(196,125,62,.2);
  padding:2px 8px; border-radius:20px; white-space:nowrap;
}

/* ── At-a-glance stat mini panel ── */
.glance-grid { padding:12px 14px; display:flex; flex-direction:column; gap:10px; }
.glance-row  { display:flex; align-items:center; gap:11px; }
.glance-icon {
  width:32px; height:32px; border-radius:9px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center;
}
.gi-amber { background:var(--primary-l); color:var(--primary-d); }
.gi-blue  { background:var(--blue-l);    color:var(--blue); }
.gi-green { background:var(--green-l);   color:var(--green); }
.gi-red   { background:var(--red-l);     color:var(--red); }
.glance-icon svg { width:15px; height:15px; }
.glance-info { flex:1; min-width:0; }
.glance-label { font-size:11px; color:var(--muted); font-weight:600; }
.glance-val   { font-family:'Playfair Display',serif; font-size:18px; font-weight:700; color:var(--text); line-height:1.1; }

/* ── Completion meter panel ── */
.meter-body { padding:14px 16px; }
.meter-label { font-size:12px; font-weight:600; color:var(--sub); margin-bottom:10px; display:flex; justify-content:space-between; align-items:center; }
.meter-label strong { font-size:14px; color:var(--text); }
.subject-bars { display:flex; flex-direction:column; gap:9px; }
.sb-row { }
.sb-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:4px; }
.sb-name  { font-size:11.5px; font-weight:700; color:var(--text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:130px; }
.sb-pct   { font-size:11px; font-weight:700; color:var(--primary-d); }
.sb-track { height:5px; background:var(--stone); border-radius:999px; overflow:hidden; }
.sb-fill  { height:100%; border-radius:999px; background:linear-gradient(90deg,var(--primary),#dfa060); }
.sb-fill.sb-done { background:linear-gradient(90deg,var(--green),#5aab72); }
.meter-empty { font-size:12.5px; color:var(--muted); text-align:center; padding:10px 0; font-style:italic; }

/* ── Quick-add panel ── */
.qa-grid { padding:10px 12px; display:grid; grid-template-columns:1fr 1fr; gap:8px; }
.qa-btn {
  display:flex; flex-direction:column; align-items:center; gap:6px;
  padding:12px 8px 10px; border-radius:11px;
  background:var(--stone); border:1px solid var(--border);
  text-decoration:none; color:var(--text);
  font-size:11px; font-weight:700; text-align:center;
  transition:all .2s;
  -webkit-tap-highlight-color:transparent;
}
.qa-btn:hover { background:var(--primary-l); border-color:rgba(196,125,62,.28); color:var(--primary-d); transform:translateY(-2px); box-shadow:var(--sh-sm); }
.qa-ico { width:28px; height:28px; border-radius:8px; display:flex; align-items:center; justify-content:center; background:var(--white); }
.qa-btn:hover .qa-ico { background:var(--primary-l); }
.qa-ico svg { width:14px; height:14px; }

/* ── Logout panel button ── */
.logout-block {
  display:flex; align-items:center; gap:10px;
  padding:13px 16px; text-decoration:none; color:var(--red);
  font-size:13px; font-weight:700; border-radius:16px;
  background:var(--white); border:1px solid var(--red-b);
  box-shadow:var(--sh-sm);
  transition:background .2s, box-shadow .2s;
}
.logout-block:hover { background:var(--red-l); box-shadow:var(--sh); }
.logout-block svg { width:16px; height:16px; flex-shrink:0; }

/* panel overlay for mobile */
.panel-overlay {
  display:none; position:fixed; inset:0;
  background:rgba(0,0,0,.4); z-index:200;
}
.panel-overlay.open { display:block; }

/* ══════════════════════════════════════
   ANIMATIONS
══════════════════════════════════════ */
@keyframes fadeUp {
  from{opacity:0;transform:translateY(14px);}
  to  {opacity:1;transform:translateY(0);}
}

/* ══════════════════════════════════════
   RESPONSIVE
══════════════════════════════════════ */

/* ── ≤ 1200px ── */
@media(max-width:1200px){
  --panel-w: 230px;
  .stats   { grid-template-columns:repeat(2,1fr); }
  .actions { grid-template-columns:repeat(3,1fr); }
}

/* ── ≤ 980px: panel becomes overlay drawer from right ── */
@media(max-width:980px){
  .outer {
    grid-template-columns:1fr;
    padding:22px 18px 70px;
  }

  /* Panel becomes fixed slide-in from right */
  .right-panel {
    position:fixed;
    top:0; right:0; bottom:0;
    width:min(var(--panel-w), 82vw);
    z-index:250;
    background:var(--white);
    border-left:1px solid var(--border);
    box-shadow:-8px 0 40px rgba(44,40,37,.14);
    padding:70px 0 30px;
    overflow-y:auto;
    overscroll-behavior:contain;
    transform:translateX(110%);
    transition:transform .3s cubic-bezier(.4,0,.2,1);
    animation:none;
    opacity:1;
    border-radius:0;
  }
  .right-panel.panel-open {
    transform:translateX(0);
  }
  .panel-overlay { display:none; }
  .panel-overlay.open { display:block; }

  /* Show toggle button */
  .panel-toggle { display:flex; }

  /* close btn inside panel */
  .panel-close-btn {
    display:flex;
    position:absolute; top:14px; right:14px;
    width:32px; height:32px; border-radius:9px;
    background:var(--stone); border:1px solid var(--border);
    align-items:center; justify-content:center;
    cursor:pointer; color:var(--sub);
    -webkit-tap-highlight-color:transparent;
  }
}

/* ── ≤ 768px ── */
@media(max-width:768px){
  .nav { padding:0 16px; height:58px; }
  .nav-name { display:none !important; }
  .nav-links a { padding:6px 10px; font-size:12px; }
  .nav-title { font-size:14px; }

  .hero { padding:22px 20px; border-radius:16px; }
  .hero::after { display:none; }
  .hero-badges { gap:7px; }
  .hero-badge { font-size:11.5px; padding:4px 10px; }

  .stats   { grid-template-columns:1fr 1fr; gap:10px; }
  .actions { grid-template-columns:repeat(3,1fr); gap:10px; }

  .tbl-desktop { display:none; }
  .tbl-mobile  { display:block; }
}

/* ── ≤ 520px ── */
@media(max-width:520px){
  .nav { padding:0 12px; }
  .nav-title { display:none; }

  .outer { padding:16px 12px 60px; }
  .hero  { padding:18px 16px; }
  .hero h1 { font-size:19px; }
  .hero-badges { flex-direction:column; gap:5px; }

  .stats   { gap:9px; }
  .s-val   { font-size:22px; }
  .s-lbl   { font-size:10.5px; }
  .s-ico   { width:36px; height:36px; }

  .actions { grid-template-columns:1fr 1fr; gap:9px; }
  .tbl-head h3 { font-size:16px; }
  .row-card { padding:14px 14px; }
  .rc-grid { grid-template-columns:1fr; }
}

/* ── ≤ 380px ── */
@media(max-width:380px){
  .stats   { grid-template-columns:1fr; }
  .actions { grid-template-columns:1fr; }
}

/* ── Show nav-name ≥ 640px ── */
@media(min-width:640px){
  .nav-name  { display:inline; }
}

/* ── Hide panel close btn on desktop ── */
.panel-close-btn { display:none; }
</style>
</head>
<body>

<div class="panel-overlay" id="panelOverlay"></div>

<!-- ══ NAVBAR ══ -->
<nav class="nav">
  <div class="nav-left">
    <img src="/feedback_system/assets/logo.png" class="nav-logo" alt="Logo" onerror="this.style.display='none'">
    <span class="nav-title">Feedback Portal</span>
  </div>
  <div class="nav-right">
    <div class="nav-user">
      <div class="nav-avatar"><?= strtoupper(substr($teacherName,0,1)) ?></div>
      <span class="nav-name"><?= htmlspecialchars($teacherName) ?></span>
    </div>
    <ul class="nav-links">
      <li><a href="dashboard.php">Dashboard</a></li>
      <li class="nl-out"><a href="../logout.php">Logout</a></li>
    </ul>
    <!-- Panel toggle (mobile only) -->
    <button class="panel-toggle" id="panelToggle" aria-label="Open panel">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
    </button>
  </div>
</nav>

<!-- ══ OUTER GRID ══ -->
<div class="outer">

  <!-- ════ MAIN COLUMN ════ -->
  <div class="main-col">

    <!-- Hero -->
    <div class="hero">
      <div class="hero-inner">
        <div class="hero-tag">
          <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
          Class Teacher
        </div>
        <h1>Welcome, <em><?= htmlspecialchars($teacherName) ?></em></h1>
        <p class="hero-sub">Manage your class, control feedback windows and track submission progress.</p>
        <div class="hero-badges">
          <span class="hero-badge">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            Class: <?= htmlspecialchars($class) ?>
          </span>
          <span class="hero-badge">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <?= date('d M Y') ?>
          </span>
          <span class="hero-badge">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            <?= $totalStudents ?> Students
          </span>
        </div>
      </div>
    </div>

    <!-- Stats -->
    <div class="stats">
      <div class="stat">
        <div class="s-ico si-amber"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
        <div><div class="s-val"><?= $totalStudents ?></div><div class="s-lbl">Total Students</div></div>
      </div>
      <div class="stat">
        <div class="s-ico si-blue"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg></div>
        <div><div class="s-val"><?= $subjectCount ?></div><div class="s-lbl">Subjects Allocated</div></div>
      </div>
      <div class="stat">
        <div class="s-ico si-green"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
        <div><div class="s-val"><?= $openCount ?></div><div class="s-lbl">Feedback Open</div></div>
      </div>
      <div class="stat">
        <div class="s-ico si-red"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg></div>
        <div><div class="s-val"><?= $closedCount ?></div><div class="s-lbl">Feedback Closed</div></div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="sec-hd">Quick Actions</div>
    <div class="actions">
      <a href="add_students.php" class="action-card">
        <div class="a-ico"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg></div>
        <span>Add Students</span>
      </a>
      <a href="view_students.php" class="action-card">
        <div class="a-ico"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
        <span>View Students</span>
      </a>
      <a href="allocate_subject.php" class="action-card">
        <div class="a-ico"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg></div>
        <span>Assign Subjects</span>
      </a>
      <a href="upload_allocation.php" class="action-card">
        <div class="a-ico"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg></div>
        <span>Upload CSV</span>
      </a>
      <a href="feedback_analytics.php" class="action-card">
        <div class="a-ico"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></div>
        <span>View Reports</span>
      </a>
    </div>

    <!-- Feedback Control -->
    <div class="tbl-card">
      <div class="tbl-head">
        <div>
          <h3>Feedback Control Panel</h3>
          <p>Open or close feedback windows for each allocated subject</p>
        </div>
      </div>

      <?php if (count($rows) > 0): ?>

      <!-- Desktop table -->
      <table class="tbl-desktop">
        <thead>
          <tr>
            <th>Subject &amp; Teacher</th>
            <th>Status</th>
            <th>Deadline</th>
            <th>Progress</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
        <tr>
          <td>
            <div class="c-sub"><?= htmlspecialchars($row['subject_name']) ?></div>
            <div class="c-name"><?= htmlspecialchars($row['teacher_name']) ?></div>
          </td>
          <td>
            <?php if ($row['feedback_status']==='open'): ?>
              <span class="badge-open">Open</span>
            <?php else: ?>
              <span class="badge-closed">Closed</span>
            <?php endif; ?>
          </td>
          <td>
            <?= $row['feedback_deadline']
                ? htmlspecialchars($row['feedback_deadline'])
                : '<span class="deadline-na">Not set</span>' ?>
          </td>
          <td>
            <div class="prog-wrap">
              <div class="prog-meta">
                <span><?= $row['submitted'] ?> / <?= $totalStudents ?></span>
                <span><?= $row['percent'] ?>%</span>
              </div>
              <div class="prog-bar">
                <div class="prog-fill <?= $row['percent']>=100?'done':'' ?>" style="width:<?= $row['percent'] ?>%"></div>
              </div>
            </div>
          </td>
          <td>
            <?php if ($row['feedback_status']==='closed'): ?>
              <a class="btn-pub" href="toggle_feedback.php?faculty_id=<?= $row['faculty_id'] ?>&subject_id=<?= $row['subject_id'] ?>&class=<?= urlencode($class) ?>&action=open">
                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Publish
              </a>
            <?php else: ?>
              <a class="btn-cls" href="toggle_feedback.php?faculty_id=<?= $row['faculty_id'] ?>&subject_id=<?= $row['subject_id'] ?>&class=<?= urlencode($class) ?>&action=close">
                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>Close
              </a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>

      <!-- Mobile cards -->
      <div class="tbl-mobile">
        <?php foreach ($rows as $row): ?>
        <div class="row-card">
          <div class="rc-top">
            <div>
              <div class="rc-subject"><?= htmlspecialchars($row['subject_name']) ?></div>
              <div class="rc-teacher"><?= htmlspecialchars($row['teacher_name']) ?></div>
            </div>
            <?php if ($row['feedback_status']==='open'): ?>
              <span class="badge-open">Open</span>
            <?php else: ?>
              <span class="badge-closed">Closed</span>
            <?php endif; ?>
          </div>
          <div class="rc-grid">
            <div class="rc-item">
              <label>Deadline</label>
              <span><?= $row['feedback_deadline'] ? htmlspecialchars($row['feedback_deadline']) : '<span class="deadline-na">Not set</span>' ?></span>
            </div>
            <div class="rc-item">
              <label>Submissions</label>
              <span><?= $row['submitted'] ?> / <?= $totalStudents ?> (<?= $row['percent'] ?>%)</span>
            </div>
          </div>
          <div class="prog-bar" style="margin-bottom:13px">
            <div class="prog-fill <?= $row['percent']>=100?'done':'' ?>" style="width:<?= $row['percent'] ?>%"></div>
          </div>
          <div class="rc-actions">
            <?php if ($row['feedback_status']==='closed'): ?>
              <a class="btn-pub" href="toggle_feedback.php?faculty_id=<?= $row['faculty_id'] ?>&subject_id=<?= $row['subject_id'] ?>&class=<?= urlencode($class) ?>&action=open">
                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Publish
              </a>
            <?php else: ?>
              <a class="btn-cls" href="toggle_feedback.php?faculty_id=<?= $row['faculty_id'] ?>&subject_id=<?= $row['subject_id'] ?>&class=<?= urlencode($class) ?>&action=close">
                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>Close
              </a>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <?php else: ?>
      <div class="empty">
        <svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
        <p>No subjects allocated yet.</p>
        <small>Go to <a href="allocate_subject.php">Assign Subjects</a> to get started.</small>
      </div>
      <?php endif; ?>
    </div>

  </div><!-- /main-col -->

  <!-- ════ RIGHT PANEL ════ -->
  <aside class="right-panel" id="rightPanel">

    <!-- Close btn (mobile only) -->
    <button class="panel-close-btn" id="panelCloseBtn" aria-label="Close panel">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>

    <!-- ── Navigation ── -->
    <div class="pc">
      <div class="pc-head">
        <div class="pc-head-icon" style="background:var(--primary-l);color:var(--primary-d)">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
        </div>
        <h4>Navigation</h4>
      </div>
      <div class="nav-panel-links">

        <a href="dashboard.php" class="npl-item active">
          <div class="npl-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg></div>
          Dashboard
        </a>

        <a href="add_students.php" class="npl-item">
          <div class="npl-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg></div>
          Add Students
        </a>

        <a href="view_students.php" class="npl-item">
          <div class="npl-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/></svg></div>
          View Students
          <span class="npl-badge"><?= $totalStudents ?></span>
        </a>

        <a href="allocate_subject.php" class="npl-item">
          <div class="npl-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg></div>
          Assign Subjects
        </a>

        <a href="upload_allocation.php" class="npl-item">
          <div class="npl-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg></div>
          Upload CSV
        </a>

        <a href="feedback_analytics.php" class="npl-item">
          <div class="npl-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></div>
          View Reports
        </a>

      </div>
    </div>

    <!-- ── At-a-Glance ── -->
    <div class="pc">
      <div class="pc-head">
        <div class="pc-head-icon" style="background:var(--blue-l);color:var(--blue)">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
        </div>
        <h4>At a Glance</h4>
      </div>
      <div class="glance-grid">
        <div class="glance-row">
          <div class="glance-icon gi-amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
          <div class="glance-info"><div class="glance-label">Students</div><div class="glance-val"><?= $totalStudents ?></div></div>
        </div>
        <div class="glance-row">
          <div class="glance-icon gi-blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg></div>
          <div class="glance-info"><div class="glance-label">Subjects</div><div class="glance-val"><?= $subjectCount ?></div></div>
        </div>
        <div class="glance-row">
          <div class="glance-icon gi-green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
          <div class="glance-info"><div class="glance-label">Feedback Open</div><div class="glance-val"><?= $openCount ?></div></div>
        </div>
        <div class="glance-row">
          <div class="glance-icon gi-red"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg></div>
          <div class="glance-info"><div class="glance-label">Feedback Closed</div><div class="glance-val"><?= $closedCount ?></div></div>
        </div>
      </div>
    </div>

    <!-- ── Submission Progress ── -->
    <div class="pc">
      <div class="pc-head">
        <div class="pc-head-icon" style="background:var(--green-l);color:var(--green)">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
        </div>
        <h4>Submission Progress</h4>
      </div>
      <div class="meter-body">
        <div class="meter-label">
          Per subject — of <?= $totalStudents ?> students
        </div>
        <div class="subject-bars">
          <?php if (count($rows) > 0): ?>
            <?php foreach ($rows as $r): ?>
            <div class="sb-row">
              <div class="sb-top">
                <span class="sb-name"><?= htmlspecialchars($r['subject_name']) ?></span>
                <span class="sb-pct"><?= $r['percent'] ?>%</span>
              </div>
              <div class="sb-track">
                <div class="sb-fill <?= $r['percent']>=100?'sb-done':'' ?>" style="width:<?= $r['percent'] ?>%"></div>
              </div>
            </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="meter-empty">No subjects yet</div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- ── Quick Add ── -->
    <div class="pc">
      <div class="pc-head">
        <div class="pc-head-icon" style="background:var(--purple-l);color:var(--purple)">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        </div>
        <h4>Quick Add</h4>
      </div>
      <div class="qa-grid">
        <a href="add_students.php" class="qa-btn">
          <div class="qa-ico"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg></div>
          Add Student
        </a>
        <a href="allocate_subject.php" class="qa-btn">
          <div class="qa-ico"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg></div>
          Add Subject
        </a>
        <a href="upload_allocation.php" class="qa-btn">
          <div class="qa-ico"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg></div>
          Upload CSV
        </a>
        <a href="feedback_analytics.php" class="qa-btn">
          <div class="qa-ico"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></div>
          Reports
        </a>
      </div>
    </div>

    <!-- ── Logout ── -->
    <a href="../logout.php" class="logout-block">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
      Sign Out
    </a>

  </aside><!-- /right-panel -->

</div><!-- /outer -->

<script>
/* ── Panel toggle (mobile) ── */
const panel   = document.getElementById('rightPanel');
const toggle  = document.getElementById('panelToggle');
const overlay = document.getElementById('panelOverlay');
const closeBtn = document.getElementById('panelCloseBtn');

const openPanel  = () => { panel.classList.add('panel-open'); overlay.classList.add('open'); document.body.style.overflow='hidden'; };
const closePanel = () => { panel.classList.remove('panel-open'); overlay.classList.remove('open'); document.body.style.overflow=''; };

toggle?.addEventListener('click', () => panel.classList.contains('panel-open') ? closePanel() : openPanel());
overlay.addEventListener('click', closePanel);
closeBtn?.addEventListener('click', closePanel);
window.addEventListener('resize', () => { if(window.innerWidth > 980) closePanel(); });

/* ── Show close btn only on mobile ── */
function checkPanelCloseBtn() {
  if(closeBtn) closeBtn.style.display = window.innerWidth <= 980 ? 'flex' : 'none';
}
checkPanelCloseBtn();
window.addEventListener('resize', checkPanelCloseBtn);
</script>
</body>
</html>