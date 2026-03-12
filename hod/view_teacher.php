<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['role'], $_SESSION['user_id']) || $_SESSION['role'] !== 'hod') {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['teacher_id'])) { die("Invalid request"); }
$teacher_id = (int) $_GET['teacher_id'];

$teacherQuery = mysqli_query($conn,
    "SELECT username FROM users WHERE id='$teacher_id' AND role='teacher'"
);
$teacher = mysqli_fetch_assoc($teacherQuery);
if (!$teacher) { die("Teacher not found"); }

/* ── ALL SUBJECTS FOR THIS TEACHER ── */
$subjectsQuery = mysqli_query($conn,
    "SELECT DISTINCT s.subject_id, s.subject_name
     FROM teacher_allocation ta
     JOIN subjects s ON ta.subject_id = s.subject_id
     WHERE ta.faculty_id = '$teacher_id'"
);

/* ── OVERALL TEACHER AVERAGE ── */
$overallQ = mysqli_query($conn,
    "SELECT AVG(q1) q1,AVG(q2) q2,AVG(q3) q3,AVG(q4) q4,AVG(q5) q5,
            AVG(q6) q6,AVG(q7) q7,AVG(q8) q8,AVG(q9) q9,AVG(q10) q10,
            AVG(q11) q11,AVG(q12) q12,AVG(q13) q13,AVG(q14) q14,AVG(q15) q15
     FROM feedback f
     JOIN teacher_allocation ta ON f.subject_id = ta.subject_id
     WHERE ta.faculty_id = '$teacher_id'"
);
$overallAvg = mysqli_fetch_assoc($overallQ);
$oTot = 0; $oCnt = 0;
foreach ($overallAvg as $v) { if ($v !== null) { $oTot += $v; $oCnt++; } }
$overallScore = ($oCnt > 0) ? round($oTot / $oCnt, 2) : 0;
$overallPct   = round(($overallScore / 5) * 100);

/* ── TOTAL RESPONSES ── */
$respCount = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) c FROM feedback f
     JOIN teacher_allocation ta ON f.subject_id = ta.subject_id
     WHERE ta.faculty_id = '$teacher_id'"))['c'];

/* ── SUBJECT COUNT ── */
$subjectCount = mysqli_num_rows($subjectsQuery);
mysqli_data_seek($subjectsQuery, 0);

/* ── QUESTIONS MAP ── */
$questions = [
    1  => "Subject Knowledge",        2  => "Teaching Methodology",
    3  => "Communication Skills",     4  => "Clarity of Explanation",
    5  => "Use of Real-life Examples", 6 => "Classroom Control",
    7  => "Punctuality",              8  => "Syllabus Coverage",
    9  => "Student Engagement",       10 => "Encourages Questions",
    11 => "Fair Evaluation",          12 => "Availability Outside Class",
    13 => "Practical Knowledge",      14 => "Motivation Provided",
    15 => "Overall Satisfaction"
];

/* ── Q-WISE OVERALL AVG (for radar) ── */
$qValsOverall = [];
for ($i = 1; $i <= 15; $i++) {
    $qValsOverall[] = isset($overallAvg["q$i"]) ? round($overallAvg["q$i"], 2) : 0;
}

/* ── STATUS ── */
$status      = $overallScore >= 4 ? 'Excellent' : ($overallScore >= 3 ? 'Average' : 'Needs Improvement');
$statusClass = $overallScore >= 4 ? 'good' : ($overallScore >= 3 ? 'avg' : 'low');
$statusColor = $overallScore >= 4 ? '#4a7a5c' : ($overallScore >= 3 ? '#b5722a' : '#8e4a5a');

/* ── INITIALS ── */
$initials = strtoupper(substr($teacher['username'], 0, 2));

/* ── PER-SUBJECT DATA (collect before rendering) ── */
$allSubjects = [];
while ($sub = mysqli_fetch_assoc($subjectsQuery)) {
    $aq  = mysqli_query($conn,
        "SELECT AVG(q1) q1,AVG(q2) q2,AVG(q3) q3,AVG(q4) q4,AVG(q5) q5,
                AVG(q6) q6,AVG(q7) q7,AVG(q8) q8,AVG(q9) q9,AVG(q10) q10,
                AVG(q11) q11,AVG(q12) q12,AVG(q13) q13,AVG(q14) q14,AVG(q15) q15,
                COUNT(*) cnt
         FROM feedback WHERE subject_id='{$sub['subject_id']}'");
    $av  = mysqli_fetch_assoc($aq);
    $tot = 0; $cnt = 0;
    foreach ($av as $k => $v) { if ($k !== 'cnt' && $v !== null) { $tot += $v; $cnt++; } }
    $savg = ($cnt > 0) ? round($tot / $cnt, 2) : 0;
    $allSubjects[] = [
        'id'        => $sub['subject_id'],
        'name'      => $sub['subject_name'],
        'overall'   => $savg,
        'responses' => (int)$av['cnt'],
        'avg'       => $av,
    ];
}

$radarJ = json_encode(array_slice($qValsOverall, 0, 7));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?php echo htmlspecialchars($teacher['username']); ?> — Teacher Report</title>
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Lora:wght@600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}

:root{
  --bg:#f0ede8; --bg2:#e8e4de;
  --surface:#fdfcfb; --surface2:#f7f5f2;
  --sidebar:#1c1e26;

  --slate:#3d5a73;  --slate-lt:#e8eef3; --slate-dk:#2c4257;
  --teal:#2e7d6e;   --teal-lt:#e3f0ed;
  --amber:#b5722a;  --amber-lt:#f5ead9;
  --rose:#8e4a5a;   --rose-lt:#f2e5e8;
  --sage:#4a7a5c;   --sage-lt:#e4eeea;
  --plum:#5c4a7a;   --plum-lt:#eae5f2;

  --text:#1c1e26; --text2:#4a4e5c;
  --muted:#8a8f9e;
  --border:#e2ddd7; --border2:rgba(255,255,255,.08);

  --sidebar-w:258px;
  --r:12px; --rl:18px;
  --sh0:0 1px 4px rgba(28,30,38,.06);
  --sh1:0 4px 20px rgba(28,30,38,.08);
  --sh2:0 12px 40px rgba(28,30,38,.12);
}

html{scroll-behavior:smooth}
body{font-family:"Plus Jakarta Sans",sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex;overflow-x:hidden}

/* ─── OVERLAY ─────────────────────────────── */
.overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:90}
.overlay.open{display:block}

/* ─── SIDEBAR ─────────────────────────────── */
.sidebar{
  width:var(--sidebar-w);min-height:100vh;background:var(--sidebar);
  display:flex;flex-direction:column;position:fixed;top:0;left:0;z-index:100;
  transition:transform .28s cubic-bezier(.4,0,.2,1);overflow-y:auto;overscroll-behavior:contain;
}
.sidebar-logo{padding:18px 20px;border-bottom:1px solid var(--border2);display:flex;align-items:center;gap:12px}
.logo-frame{flex-shrink:0;background:#fff;border-radius:10px;padding:4px 6px;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(0,0,0,.25)}
.logo-frame img{height:40px;width:auto;display:block}
.logo-text{font-family:"Lora",serif;font-size:13px;font-weight:700;color:#fff;line-height:1.35}
.logo-text small{display:block;font-family:"Plus Jakarta Sans",sans-serif;font-size:10px;font-weight:500;color:rgba(255,255,255,.35);letter-spacing:1.4px;text-transform:uppercase;margin-top:2px}
.sb-sec{padding:20px 20px 5px;font-size:10px;font-weight:700;letter-spacing:1.8px;color:rgba(255,255,255,.25);text-transform:uppercase}
.nav-item{display:flex;align-items:center;gap:11px;padding:11px 14px;margin:2px 10px;border-radius:10px;color:rgba(255,255,255,.48);text-decoration:none;font-size:13.5px;font-weight:500;transition:all .18s;position:relative;-webkit-tap-highlight-color:transparent}
.nav-item svg{width:17px;height:17px;flex-shrink:0}
.nav-item:hover{background:rgba(255,255,255,.06);color:rgba(255,255,255,.85)}
.nav-item.active{background:rgba(61,90,115,.35);color:#fff}
.nav-item.active::before{content:"";position:absolute;left:0;top:50%;transform:translateY(-50%);width:3px;height:18px;background:#7faecb;border-radius:0 3px 3px 0}
.nav-badge{margin-left:auto;background:rgba(61,90,115,.6);color:#aac8e0;font-size:10px;font-weight:700;padding:2px 8px;border-radius:20px}
.sb-bottom{margin-top:auto;padding:16px 10px;border-top:1px solid var(--border2)}
.logout-btn{display:flex;align-items:center;gap:11px;padding:10px 14px;border-radius:10px;color:#e08080;text-decoration:none;font-size:13.5px;font-weight:500;transition:background .18s;-webkit-tap-highlight-color:transparent}
.logout-btn:hover{background:rgba(200,80,80,.1)}
.logout-btn svg{width:17px;height:17px}

/* ─── MAIN ─────────────────────────────────── */
.main{margin-left:var(--sidebar-w);flex:1;min-height:100vh;display:flex;flex-direction:column;min-width:0}

/* ─── TOPBAR ─────────────────────────────────── */
.topbar{display:flex;align-items:center;justify-content:space-between;padding:15px 30px;background:var(--surface);border-bottom:1px solid var(--border);position:sticky;top:0;z-index:50;box-shadow:var(--sh0);gap:12px}
.topbar-l{display:flex;align-items:center;gap:13px;min-width:0}
.hamburger{display:none;flex-direction:column;justify-content:center;align-items:center;gap:4px;width:36px;height:36px;background:var(--surface2);border:1px solid var(--border);border-radius:9px;cursor:pointer;flex-shrink:0;-webkit-tap-highlight-color:transparent;transition:background .18s}
.hamburger:hover{background:var(--bg2)}
.hamburger span{display:block;width:17px;height:1.5px;background:var(--text);border-radius:2px;transition:all .22s;transform-origin:center}
.hamburger.open span:nth-child(1){transform:translateY(5.5px) rotate(45deg)}
.hamburger.open span:nth-child(2){opacity:0}
.hamburger.open span:nth-child(3){transform:translateY(-5.5px) rotate(-45deg)}
.breadcrumb{display:flex;align-items:center;gap:6px;font-size:13px;color:var(--muted)}
.breadcrumb a{text-decoration:none;color:var(--muted);transition:color .15s}
.breadcrumb a:hover{color:var(--slate)}
.breadcrumb strong{color:var(--text);font-weight:600}
.breadcrumb svg{width:12px;height:12px}
.topbar-r{display:flex;align-items:center;gap:14px;flex-shrink:0}
.topbar-date{font-size:12.5px;color:var(--muted);background:var(--surface2);padding:5px 12px;border-radius:20px;border:1px solid var(--border)}
.avatar{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--slate),var(--slate-dk));color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px;flex-shrink:0}

/* ─── PAGE ───────────────────────────────────── */
.page{padding:28px 30px;flex:1;min-width:0}

/* ─── SECTION LABEL ──────────────────────────── */
.sec-lbl{font-size:11px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted);margin-bottom:14px;display:flex;align-items:center;gap:10px}
.sec-lbl::after{content:"";flex:1;height:1px;background:var(--border)}

/* ─── PROFILE HERO ────────────────────────────── */
.profile-hero{
  background:linear-gradient(135deg,var(--slate-dk) 0%,var(--slate) 60%,#4a6f8a 100%);
  border-radius:var(--rl);padding:30px 32px;
  display:flex;align-items:center;gap:28px;
  margin-bottom:26px;overflow:hidden;position:relative;box-shadow:var(--sh2);
  flex-wrap:wrap;
}
.profile-hero::before{content:"";position:absolute;right:-60px;top:-60px;width:260px;height:260px;border-radius:50%;background:rgba(255,255,255,.05)}
.profile-hero::after{content:"";position:absolute;right:60px;bottom:-80px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.04)}

.profile-avatar{
  width:80px;height:80px;border-radius:20px;
  background:rgba(255,255,255,.15);
  border:2px solid rgba(255,255,255,.25);
  display:flex;align-items:center;justify-content:center;
  font-family:"Lora",serif;font-size:28px;font-weight:700;color:#fff;
  flex-shrink:0;position:relative;z-index:1;
  backdrop-filter:blur(8px);
}
.profile-info{position:relative;z-index:1;flex:1;min-width:180px}
.profile-tag{font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:rgba(255,255,255,.45);margin-bottom:5px}
.profile-name{font-family:"Lora",serif;font-size:26px;font-weight:700;color:#fff;margin-bottom:8px;line-height:1.2}
.profile-badges{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.profile-badge{
  display:inline-flex;align-items:center;gap:6px;
  background:rgba(255,255,255,.12);color:rgba(255,255,255,.85);
  border:1px solid rgba(255,255,255,.18);
  font-size:12px;font-weight:600;padding:5px 12px;border-radius:20px;
}
.profile-badge svg{width:13px;height:13px;opacity:.75}
.status-pill{
  font-size:12px;font-weight:700;
  padding:5px 14px;border-radius:20px;
}
.profile-stats{
  display:flex;gap:28px;position:relative;z-index:1;flex-wrap:wrap;
}
.ps{text-align:center}
.ps-val{font-family:"Lora",serif;font-size:28px;font-weight:700;color:#fff;line-height:1;display:block}
.ps-lbl{font-size:11px;color:rgba(255,255,255,.45);margin-top:3px;display:block}

/* ─── KPI ROW ─────────────────────────────────── */
.kpi-row{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:26px}
.kpi{background:var(--surface);border:1px solid var(--border);border-radius:var(--rl);padding:20px 18px;position:relative;overflow:hidden;transition:transform .22s,box-shadow .22s;min-width:0}
.kpi:hover{transform:translateY(-3px);box-shadow:var(--sh2)}
.kpi::after{content:"";position:absolute;right:-16px;top:-16px;width:70px;height:70px;border-radius:50%;opacity:.08}
.kpi.k1{border-left:3px solid var(--slate)} .kpi.k1::after{background:var(--slate)}
.kpi.k2{border-left:3px solid var(--teal)}  .kpi.k2::after{background:var(--teal)}
.kpi.k3{border-left:3px solid var(--amber)} .kpi.k3::after{background:var(--amber)}
.kpi.k4{border-left:3px solid var(--sage)}  .kpi.k4::after{background:var(--sage)}
.kpi-icon{width:36px;height:36px;border-radius:9px;display:flex;align-items:center;justify-content:center;margin-bottom:12px}
.kpi-icon svg{width:17px;height:17px}
.kpi.k1 .kpi-icon{background:var(--slate-lt);color:var(--slate)}
.kpi.k2 .kpi-icon{background:var(--teal-lt); color:var(--teal)}
.kpi.k3 .kpi-icon{background:var(--amber-lt);color:var(--amber)}
.kpi.k4 .kpi-icon{background:var(--sage-lt); color:var(--sage)}
.kpi-lbl{font-size:11px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:var(--muted);margin-bottom:4px}
.kpi-val{font-family:"Lora",serif;font-size:28px;font-weight:700;color:var(--text);line-height:1;margin-bottom:5px}
.kpi-sub{font-size:12px;color:var(--muted)}
.kpi-sub b{font-weight:600} .kpi-sub b.g{color:var(--sage)} .kpi-sub b.a{color:var(--amber)} .kpi-sub b.r{color:var(--rose)}

/* ─── CARD BASE ────────────────────────────────── */
.card{background:var(--surface);border:1px solid var(--border);border-radius:var(--rl);padding:24px;box-shadow:var(--sh0);min-width:0;transition:box-shadow .22s}
.card:hover{box-shadow:var(--sh1)}
.card-head{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:20px;gap:10px;flex-wrap:wrap}
.card-title{font-family:"Lora",serif;font-size:15px;font-weight:700;color:var(--text);margin-bottom:2px}
.card-sub{font-size:12px;color:var(--muted)}
.chip{font-size:11px;font-weight:700;padding:4px 11px;border-radius:20px;white-space:nowrap;flex-shrink:0}
.chip.s{background:var(--slate-lt);color:var(--slate)}
.chip.t{background:var(--teal-lt); color:var(--teal)}
.chip.a{background:var(--amber-lt);color:var(--amber)}
.chip.g{background:var(--sage-lt); color:var(--sage)}
.chip.p{background:var(--plum-lt); color:var(--plum)}
.chip.r{background:var(--rose-lt); color:var(--rose)}

/* ─── GRID ──────────────────────────────────────── */
.g2{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px}

/* ─── DONUT ─────────────────────────────────────── */
.donut-wrap{display:flex;align-items:center;justify-content:center;position:relative;margin-bottom:16px}
.donut-center{position:absolute;text-align:center;pointer-events:none}
.donut-center .big{font-family:"Lora",serif;font-size:30px;font-weight:700;color:var(--slate);line-height:1;display:block}
.donut-center .sm{font-size:10px;color:var(--muted);margin-top:3px;display:block}

.score-row{display:flex;flex-direction:column;gap:12px}
.score-item{display:flex;align-items:center;justify-content:space-between;gap:10px}
.score-name{font-size:13px;color:var(--text2);font-weight:500;min-width:0;flex:1}
.score-bar-wrap{display:flex;align-items:center;gap:8px;flex-shrink:0;width:140px}
.score-bar{flex:1;height:6px;background:var(--bg2);border-radius:999px;overflow:hidden}
.score-bar-fill{height:100%;border-radius:999px;transition:width 1.1s cubic-bezier(.23,1,.32,1)}
.score-num{font-weight:700;font-size:12px;min-width:28px;text-align:right}

/* ─── SUBJECT SECTION ────────────────────────────── */
.subject-block{
  background:var(--surface);border:1px solid var(--border);
  border-radius:var(--rl);overflow:hidden;
  box-shadow:var(--sh0);margin-bottom:20px;
  transition:box-shadow .22s;
}
.subject-block:hover{box-shadow:var(--sh1)}

.subject-head{
  padding:20px 24px;
  display:flex;align-items:center;justify-content:space-between;
  gap:14px;flex-wrap:wrap;
  border-bottom:1px solid var(--border);
}
.subject-head-left{display:flex;align-items:center;gap:14px;min-width:0}
.subject-icon{
  width:42px;height:42px;border-radius:11px;
  display:flex;align-items:center;justify-content:center;
  flex-shrink:0;
}
.subject-icon svg{width:20px;height:20px}
.subject-name{font-family:"Lora",serif;font-size:16px;font-weight:700;color:var(--text)}
.subject-meta{font-size:12px;color:var(--muted);margin-top:2px}
.subject-score{
  display:flex;align-items:center;gap:16px;flex-wrap:wrap;flex-shrink:0;
}
.subject-score-val{
  font-family:"Lora",serif;font-size:26px;font-weight:700;
}
.export-btn{
  display:inline-flex;align-items:center;gap:6px;
  background:var(--slate);color:#fff;
  border:none;padding:8px 16px;border-radius:9px;
  font-family:"Plus Jakarta Sans",sans-serif;
  font-size:12.5px;font-weight:600;cursor:pointer;
  text-decoration:none;transition:all .18s;white-space:nowrap;
}
.export-btn:hover{background:var(--slate-dk);box-shadow:0 4px 14px rgba(61,90,115,.3)}
.export-btn svg{width:14px;height:14px}

.subject-body{padding:22px 24px}

/* Question table inside subject */
.q-table{width:100%;border-collapse:collapse}
.q-table th{
  padding:10px 14px;text-align:left;font-size:11px;font-weight:700;
  letter-spacing:1px;text-transform:uppercase;color:var(--muted);
  background:var(--surface2);border-bottom:1px solid var(--border);
  white-space:nowrap;
}
.q-table th:last-child{text-align:center}
.q-table td{padding:11px 14px;font-size:13.5px;border-bottom:1px solid var(--border);color:var(--text)}
.q-table tbody tr:last-child td{border-bottom:none}
.q-table tbody tr{transition:background .14s}
.q-table tbody tr:hover{background:var(--surface2)}
.q-num{font-weight:700;color:var(--muted);font-size:12px;width:32px;display:inline-block}
.q-score-cell{display:flex;align-items:center;justify-content:center;gap:8px}
.q-mini-bar{width:60px;height:5px;background:var(--bg2);border-radius:999px;overflow:hidden}
.q-mini-fill{height:100%;border-radius:999px;transition:width 1s cubic-bezier(.23,1,.32,1)}
.q-score-num{font-weight:700;font-size:13px;min-width:28px;text-align:right}

/* ─── BADGE ──────────────────────────────────────── */
.badge{display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:6px;font-size:11px;font-weight:600;white-space:nowrap}
.good{background:var(--sage-lt); color:var(--sage); border:1px solid #c2ddc8}
.avg {background:var(--amber-lt);color:var(--amber);border:1px solid #e8d0b0}
.low {background:var(--rose-lt); color:var(--rose); border:1px solid #dfbec6}

/* ─── EMPTY STATE ────────────────────────────────── */
.empty{
  text-align:center;padding:60px 24px;
  background:var(--surface);border:1px solid var(--border);
  border-radius:var(--rl);box-shadow:var(--sh0);
}
.empty svg{width:48px;height:48px;color:var(--muted);opacity:.5;margin-bottom:14px}
.empty h3{font-family:"Lora",serif;font-size:18px;color:var(--text);margin-bottom:6px}
.empty p{font-size:13.5px;color:var(--muted)}

/* ─── ANIMATIONS ──────────────────────────────────── */
@keyframes fadeUp{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:translateY(0)}}
@keyframes scaleIn{from{opacity:0;transform:scale(.93)}to{opacity:1;transform:scale(1)}}

.profile-hero{animation:scaleIn .5s ease both}
.kpi{animation:fadeUp .42s ease both}
.kpi.k1{animation-delay:.05s} .kpi.k2{animation-delay:.10s}
.kpi.k3{animation-delay:.15s} .kpi.k4{animation-delay:.20s}
.g2 .card{animation:fadeUp .42s ease both}
.g2 .card:nth-child(1){animation-delay:.22s}
.g2 .card:nth-child(2){animation-delay:.28s}
.subject-block{animation:fadeUp .42s ease both}
.subject-block:nth-child(1){animation-delay:.32s}
.subject-block:nth-child(2){animation-delay:.38s}
.subject-block:nth-child(n+3){animation-delay:.44s}

/* ─── RESPONSIVE ──────────────────────────────────── */
@media(max-width:1100px){
  .kpi-row{grid-template-columns:repeat(2,1fr)}
  .g2{grid-template-columns:1fr}
}
@media(max-width:768px){
  .sidebar{transform:translateX(-100%);box-shadow:none}
  .sidebar.open{transform:translateX(0);box-shadow:12px 0 40px rgba(0,0,0,.35)}
  .main{margin-left:0} .hamburger{display:flex}
  .topbar{padding:13px 16px} .topbar-date{display:none}
  .breadcrumb a,.breadcrumb svg{display:none}
  .page{padding:16px}
  .profile-hero{padding:22px 20px;flex-direction:column;gap:18px}
  .profile-stats{gap:18px}
  .kpi-row{grid-template-columns:1fr 1fr;gap:12px;margin-bottom:18px}
  .kpi{padding:18px 14px} .kpi-val{font-size:24px}
  .g2{grid-template-columns:1fr;gap:14px}
  .subject-head{flex-direction:column;align-items:flex-start}
  .subject-score{justify-content:flex-start}
  .score-bar-wrap{width:110px}
  .q-table th,.q-table td{padding:9px 12px}
}
@media(max-width:480px){
  .kpi-row{gap:10px} .kpi-val{font-size:22px}
  .page{padding:12px} .topbar{padding:11px 13px}
  .profile-name{font-size:20px}
  .q-mini-bar{display:none}
}
</style>
</head>
<body>
<div class="overlay" id="overlay"></div>

<!-- ════ SIDEBAR ════ -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-frame"><img src="assets/logo.png" alt="RIT"></div>
    <div class="logo-text">Feedback System<small>HOD Panel</small></div>
  </div>

  <div class="sb-sec">Main</div>
  <a href="dashboard.php" class="nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/></svg>
    Dashboard
  </a>

  <div class="sb-sec">Management</div>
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

  <div class="sb-sec">Reports</div>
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

  <!-- Topbar -->
  <div class="topbar">
    <div class="topbar-l">
      <button class="hamburger" id="hamburger" aria-label="Menu"><span></span><span></span><span></span></button>
      <nav class="breadcrumb">
        <a href="dashboard.php">Dashboard</a>
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M9 5l7 7-7 7"/></svg>
        <a href="feedback_analytics.php">Analytics</a>
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M9 5l7 7-7 7"/></svg>
        <strong><?php echo htmlspecialchars($teacher['username']); ?></strong>
      </nav>
    </div>
    <div class="topbar-r">
      <span class="topbar-date" id="js-date"></span>
      <div class="avatar">HD</div>
    </div>
  </div>

  <div class="page">

    <!-- ── PROFILE HERO ── -->
    <div class="profile-hero">
      <div class="profile-avatar"><?php echo $initials; ?></div>
      <div class="profile-info">
        <div class="profile-tag">Teacher Report</div>
        <div class="profile-name"><?php echo htmlspecialchars($teacher['username']); ?></div>
        <div class="profile-badges">
          <span class="profile-badge">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            <?php echo $subjectCount; ?> Subject<?php echo $subjectCount !== 1 ? 's' : ''; ?>
          </span>
          <span class="profile-badge">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            <?php echo $respCount; ?> Response<?php echo $respCount !== 1 ? 's' : ''; ?>
          </span>
          <?php
          $pillBg = $overallScore >= 4 ? 'rgba(74,122,92,.25)' : ($overallScore >= 3 ? 'rgba(181,114,42,.25)' : 'rgba(142,74,90,.25)');
          $pillClr= $overallScore >= 4 ? '#a8d5b8' : ($overallScore >= 3 ? '#f5c980' : '#e8a0b0');
          ?>
          <span class="status-pill" style="background:<?php echo $pillBg;?>;color:<?php echo $pillClr;?>;border:1px solid <?php echo $pillClr;?>44"><?php echo $status; ?></span>
        </div>
      </div>
      <div class="profile-stats">
        <div class="ps"><span class="ps-val"><?php echo $overallScore; ?></span><span class="ps-lbl">Overall Score</span></div>
        <div class="ps"><span class="ps-val"><?php echo $overallPct; ?>%</span><span class="ps-lbl">Rating</span></div>
        <div class="ps"><span class="ps-val"><?php echo $respCount; ?></span><span class="ps-lbl">Responses</span></div>
      </div>
    </div>

    <!-- ── KPI CARDS ── -->
    <div class="sec-lbl">Performance Summary</div>
    <div class="kpi-row">
      <div class="kpi k1">
        <div class="kpi-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg></div>
        <div class="kpi-lbl">Overall Score</div>
        <div class="kpi-val"><?php echo $overallScore; ?></div>
        <div class="kpi-sub">Out of <b class="a">5.00</b></div>
      </div>
      <div class="kpi k2">
        <div class="kpi-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg></div>
        <div class="kpi-lbl">Rating</div>
        <div class="kpi-val"><?php echo $overallPct; ?>%</div>
        <div class="kpi-sub">Performance rating</div>
      </div>
      <div class="kpi k3">
        <div class="kpi-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg></div>
        <div class="kpi-lbl">Responses</div>
        <div class="kpi-val"><?php echo $respCount; ?></div>
        <div class="kpi-sub">Total feedback received</div>
      </div>
      <div class="kpi k4">
        <div class="kpi-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg></div>
        <div class="kpi-lbl">Subjects</div>
        <div class="kpi-val"><?php echo $subjectCount; ?></div>
        <div class="kpi-sub">Subjects assigned</div>
      </div>
    </div>

    <!-- ── OVERVIEW CHARTS ── -->
    <div class="sec-lbl">Overview Charts</div>
    <div class="g2">

      <!-- Radar -->
      <div class="card">
        <div class="card-head">
          <div><div class="card-title">Skill Radar</div><div class="card-sub">7 core teaching dimensions</div></div>
          <span class="chip p">Radar</span>
        </div>
        <div style="max-width:320px;margin:0 auto">
          <canvas id="radarChart" height="280"></canvas>
        </div>
      </div>

      <!-- Q1–Q7 bars -->
      <div class="card">
        <div class="card-head">
          <div><div class="card-title">Top Dimensions</div><div class="card-sub">Score breakdown Q1–Q15</div></div>
          <span class="chip a">All Qs</span>
        </div>
        <div class="score-row">
          <?php
          $bc = ['#3d5a73','#2e7d6e','#b5722a','#4a7a5c','#8e4a5a','#5c4a7a','#3d5a73','#2e7d6e','#b5722a','#4a7a5c','#8e4a5a','#5c4a7a','#3d5a73','#2e7d6e','#b5722a'];
          foreach ($questions as $qi => $qlbl):
            $v  = round($overallAvg["q$qi"] ?? 0, 2);
            $p  = ($v / 5) * 100;
            $c  = $bc[$qi - 1];
          ?>
          <div class="score-item">
            <span class="score-name"><span class="q-num">Q<?php echo $qi; ?></span><?php echo $qlbl; ?></span>
            <div class="score-bar-wrap">
              <div class="score-bar"><div class="score-bar-fill" style="width:<?php echo $p; ?>%;background:<?php echo $c; ?>;opacity:.82"></div></div>
              <span class="score-num" style="color:<?php echo $c; ?>"><?php echo $v; ?></span>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

    </div>

    <!-- ── PER-SUBJECT BREAKDOWN ── -->
    <?php if (!empty($allSubjects)): ?>
    <div class="sec-lbl">Subject-wise Breakdown</div>

    <?php
    $subjectColors = ['#3d5a73','#2e7d6e','#b5722a','#4a7a5c','#8e4a5a','#5c4a7a'];
    $subjectColorLt = ['#e8eef3','#e3f0ed','#f5ead9','#e4eeea','#f2e5e8','#eae5f2'];
    $si = 0;
    foreach ($allSubjects as $sub):
      $sc    = $subjectColors[$si % count($subjectColors)];
      $scLt  = $subjectColorLt[$si % count($subjectColorLt)];
      $spct  = round(($sub['overall'] / 5) * 100);
      $sbdg  = $sub['overall'] >= 4 ? 'good' : ($sub['overall'] >= 3 ? 'avg' : 'low');
      $sbl   = $sub['overall'] >= 4 ? 'Excellent' : ($sub['overall'] >= 3 ? 'Average' : 'Needs Improvement');
      $si++;
    ?>
    <div class="subject-block">
      <div class="subject-head">
        <div class="subject-head-left">
          <div class="subject-icon" style="background:<?php echo $scLt; ?>;color:<?php echo $sc; ?>">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
          </div>
          <div>
            <div class="subject-name"><?php echo htmlspecialchars($sub['name']); ?></div>
            <div class="subject-meta"><?php echo $sub['responses']; ?> responses collected</div>
          </div>
        </div>
        <div class="subject-score">
          <span class="subject-score-val" style="color:<?php echo $sc; ?>"><?php echo $sub['overall']; ?><span style="font-size:14px;color:var(--muted);font-family:'Plus Jakarta Sans',sans-serif;font-weight:500">/5</span></span>
          <span class="badge <?php echo $sbdg; ?>"><?php echo $sbl; ?></span>
          <a href="export_teacher_report.php?teacher_id=<?php echo $teacher_id; ?>" class="export-btn" target="_blank">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Export
          </a>
        </div>
      </div>

      <div class="subject-body">
        <table class="q-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Question</th>
              <th style="text-align:center">Score</th>
            </tr>
          </thead>
          <tbody>
            <?php for ($i = 1; $i <= 15; $i++):
              $val  = round($sub['avg']["q$i"] ?? 0, 2);
              $vpct = ($val / 5) * 100;
              $vc   = $val >= 4 ? '#4a7a5c' : ($val >= 3 ? '#b5722a' : '#8e4a5a');
            ?>
            <tr>
              <td><span class="q-num">Q<?php echo $i; ?></span></td>
              <td><?php echo $questions[$i]; ?></td>
              <td>
                <div class="q-score-cell">
                  <div class="q-mini-bar"><div class="q-mini-fill" style="width:<?php echo $vpct; ?>%;background:<?php echo $vc; ?>;opacity:.8"></div></div>
                  <span class="q-score-num" style="color:<?php echo $vc; ?>"><?php echo $val; ?></span>
                </div>
              </td>
            </tr>
            <?php endfor; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endforeach; ?>

    <?php else: ?>
    <div class="empty">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
      <h3>No subjects assigned</h3>
      <p>This teacher hasn't been assigned to any subjects yet.</p>
    </div>
    <?php endif; ?>

  </div><!-- /page -->
</div><!-- /main -->

<script>
/* Date */
document.getElementById('js-date').textContent =
  new Date().toLocaleDateString('en-GB', {weekday:'short',day:'2-digit',month:'short',year:'numeric'});

Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
Chart.defaults.color        = '#8a8f9e';

const tip = {backgroundColor:'#1c1e26',titleColor:'#fff',bodyColor:'#94a3b8',padding:12,cornerRadius:8};

/* ── Radar ── */
new Chart(document.getElementById('radarChart'), {
  type: 'radar',
  data: {
    labels: ['Clarity','Knowledge','Communication','Engagement','Punctuality','Fairness','Responsiveness'],
    datasets: [{
      label: 'Score',
      data: <?php echo $radarJ; ?>,
      backgroundColor: 'rgba(61,90,115,0.12)',
      borderColor: '#3d5a73',
      borderWidth: 2,
      pointBackgroundColor: '#3d5a73',
      pointBorderColor: '#e8eef3',
      pointBorderWidth: 2,
      pointRadius: 5,
      pointHoverRadius: 7
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: true,
    plugins: { legend:{display:false}, tooltip:{...tip} },
    scales: {
      r: {
        min:0, max:5,
        ticks: { stepSize:1, font:{size:10}, backdropColor:'transparent' },
        grid: { color:'rgba(0,0,0,0.07)' },
        angleLines: { color:'rgba(0,0,0,0.07)' },
        pointLabels: { font:{size:10}, color:'#4a4e5c' }
      }
    },
    animation: { duration: 1000 }
  }
});

/* ── Animate bars ── */
window.addEventListener('load', () => {
  document.querySelectorAll('.score-bar-fill, .q-mini-fill').forEach(el => {
    const w = el.style.width;
    el.style.width = '0%';
    setTimeout(() => { el.style.width = w; }, 200);
  });
});

/* ── Sidebar ── */
const hbg = document.getElementById('hamburger');
const sb  = document.getElementById('sidebar');
const ov  = document.getElementById('overlay');
const openSb  = () => { sb.classList.add('open'); ov.classList.add('open'); hbg.classList.add('open'); document.body.style.overflow = 'hidden'; };
const closeSb = () => { sb.classList.remove('open'); ov.classList.remove('open'); hbg.classList.remove('open'); document.body.style.overflow = ''; };
hbg.addEventListener('click', () => sb.classList.contains('open') ? closeSb() : openSb());
ov.addEventListener('click', closeSb);
sb.querySelectorAll('.nav-item,.logout-btn').forEach(l => l.addEventListener('click', () => { if (window.innerWidth <= 768) closeSb(); }));
window.addEventListener('resize', () => { if (window.innerWidth > 768) closeSb(); });
</script>

</body>
</html>