<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['role'], $_SESSION['user_id']) || $_SESSION['role'] !== 'hod') {
    header("Location: ../login.php");
    exit;
}

/* ── DEPT OVERALL ── */
$deptQ = mysqli_query($conn,
    "SELECT AVG(q1) q1,AVG(q2) q2,AVG(q3) q3,AVG(q4) q4,AVG(q5) q5,
            AVG(q6) q6,AVG(q7) q7,AVG(q8) q8,AVG(q9) q9,AVG(q10) q10,
            AVG(q11) q11,AVG(q12) q12,AVG(q13) q13,AVG(q14) q14,AVG(q15) q15
     FROM feedback");
$deptAvg = mysqli_fetch_assoc($deptQ);
$dTotal  = 0; $dCount = 0;
foreach ($deptAvg as $v) { if ($v !== null) { $dTotal += $v; $dCount++; } }
$deptOverall = ($dCount > 0) ? round($dTotal / $dCount, 2) : 0;

/* ── TOTALS ── */
$fbCount      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM feedback"))['c'];
$teacherCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM users WHERE role='teacher'"))['c'];
$subCount     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM subjects"))['c'] ?? 0;

/* ── PER-TEACHER SCORES ── */
$teachersQ     = mysqli_query($conn, "SELECT id, username FROM users WHERE role='teacher' ORDER BY username");
$teacherScores = [];
while ($t = mysqli_fetch_assoc($teachersQ)) {
    $aq  = mysqli_query($conn,
        "SELECT AVG(q1) q1,AVG(q2) q2,AVG(q3) q3,AVG(q4) q4,AVG(q5) q5,
                AVG(q6) q6,AVG(q7) q7,AVG(q8) q8,AVG(q9) q9,AVG(q10) q10,
                AVG(q11) q11,AVG(q12) q12,AVG(q13) q13,AVG(q14) q14,AVG(q15) q15
         FROM feedback f
         JOIN teacher_allocation ta ON f.subject_id = ta.subject_id
         WHERE ta.faculty_id = '{$t['id']}'");
    $av  = mysqli_fetch_assoc($aq);
    $tot = 0; $cnt = 0;
    foreach ($av as $v) { if ($v !== null) { $tot += $v; $cnt++; } }
    $teacherScores[] = ['id' => $t['id'], 'name' => $t['username'], 'score' => ($cnt > 0) ? round($tot / $cnt, 2) : 0];
}
usort($teacherScores, fn($a, $b) => $b['score'] <=> $a['score']);

/* ── SUBJECT SCORES ── */
$subjectData = [];
$subQ = mysqli_query($conn, "SELECT subject_id, subject_name FROM subjects");
while ($s = mysqli_fetch_assoc($subQ)) {
    $sr  = mysqli_query($conn,
        "SELECT AVG(q1) q1,AVG(q2) q2,AVG(q3) q3,AVG(q4) q4,AVG(q5) q5,
                AVG(q6) q6,AVG(q7) q7,AVG(q8) q8,AVG(q9) q9,AVG(q10) q10,
                AVG(q11) q11,AVG(q12) q12,AVG(q13) q13,AVG(q14) q14,AVG(q15) q15,
                COUNT(*) cnt FROM feedback WHERE subject_id='{$s['subject_id']}'");
    $sv  = mysqli_fetch_assoc($sr);
    $st  = 0; $sc = 0;
    foreach ($sv as $k => $v) { if ($k !== 'cnt' && $v !== null) { $st += $v; $sc++; } }
    $subjectData[] = ['name' => $s['subject_name'], 'score' => ($sc > 0) ? round($st / $sc, 2) : 0, 'cnt' => (int)$sv['cnt']];
}
usort($subjectData, fn($a, $b) => $b['score'] <=> $a['score']);

/* ── Q-WISE (15) ── */
$qLabels = [
    'q1'  => 'Teaching Clarity',    'q2'  => 'Subject Knowledge',
    'q3'  => 'Communication',       'q4'  => 'Student Engagement',
    'q5'  => 'Punctuality',         'q6'  => 'Evaluation Fairness',
    'q7'  => 'Responsiveness',      'q8'  => 'Innovative Methods',
    'q9'  => 'Course Coverage',     'q10' => 'Doubt Resolution',
    'q11' => 'Lab Sessions',        'q12' => 'Assignment Quality',
    'q13' => 'Exam Preparation',    'q14' => 'Motivation',
    'q15' => 'Overall Satisfaction'
];
$qVals = [];
foreach (array_keys($qLabels) as $k) {
    $qVals[] = isset($deptAvg[$k]) ? round($deptAvg[$k], 2) : 0;
}

/* ── DISTRIBUTION ── */
$excellent = count(array_filter($teacherScores, fn($t) => $t['score'] >= 4));
$average   = count(array_filter($teacherScores, fn($t) => $t['score'] >= 3 && $t['score'] < 4));
$needsWork = count(array_filter($teacherScores, fn($t) => $t['score'] < 3));

/* JSON for charts */
$tNamesJ  = json_encode(array_column($teacherScores, 'name'));
$tScoresJ = json_encode(array_column($teacherScores, 'score'));
$radar7J  = json_encode(array_slice($qVals, 0, 7));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Feedback Analytics — HOD Panel</title>
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Lora:wght@600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<style>
/* ─── RESET & TOKENS ─────────────────────────────── */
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

/* ─── OVERLAY ─────────────────────────────────────── */
.overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:90}
.overlay.open{display:block}

/* ─── SIDEBAR ─────────────────────────────────────── */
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

/* ─── MAIN ─────────────────────────────────────────── */
.main{margin-left:var(--sidebar-w);flex:1;min-height:100vh;display:flex;flex-direction:column;min-width:0}

/* ─── TOPBAR ────────────────────────────────────────── */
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

/* ─── PAGE ──────────────────────────────────────────── */
.page{padding:28px 30px;flex:1;min-width:0}

/* ─── HERO BANNER ───────────────────────────────────── */
.hero{
  background:linear-gradient(135deg,var(--slate-dk) 0%,var(--slate) 55%,#4a6f8a 100%);
  border-radius:var(--rl);padding:30px 32px;
  display:flex;align-items:center;justify-content:space-between;
  gap:24px;margin-bottom:26px;overflow:hidden;position:relative;box-shadow:var(--sh2);
}
.hero::before{content:"";position:absolute;right:-60px;top:-60px;width:260px;height:260px;border-radius:50%;background:rgba(255,255,255,.05)}
.hero::after {content:"";position:absolute;right:60px;bottom:-80px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.04)}
.hero-left{position:relative;z-index:1}
.hero-eyebrow{font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:rgba(255,255,255,.45);margin-bottom:7px}
.hero-title{font-family:"Lora",serif;font-size:26px;font-weight:700;color:#fff;line-height:1.2;margin-bottom:6px}
.hero-sub{font-size:13.5px;color:rgba(255,255,255,.58)}
.hero-stats{display:flex;gap:28px;flex-wrap:wrap;position:relative;z-index:1}
.hs{text-align:center}
.hs-val{font-family:"Lora",serif;font-size:28px;font-weight:700;color:#fff;line-height:1;display:block}
.hs-lbl{font-size:11px;color:rgba(255,255,255,.45);display:block;margin-top:3px}

/* ─── SECTION LABEL ─────────────────────────────────── */
.sec-lbl{font-size:11px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted);margin-bottom:14px;display:flex;align-items:center;gap:10px}
.sec-lbl::after{content:"";flex:1;height:1px;background:var(--border)}

/* ─── KPI CARDS ──────────────────────────────────────── */
.kpi-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:26px}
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
.kpi-sub b{font-weight:600} .kpi-sub b.g{color:var(--sage)} .kpi-sub b.a{color:var(--amber)}

/* ─── INSIGHTS STRIP ─────────────────────────────────── */
.insights{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:26px}
.ins{background:var(--surface);border:1px solid var(--border);border-radius:var(--r);padding:16px 18px;display:flex;align-items:center;gap:14px;box-shadow:var(--sh0);transition:box-shadow .2s}
.ins:hover{box-shadow:var(--sh1)}
.ins-icon{width:42px;height:42px;border-radius:11px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.ins-icon svg{width:20px;height:20px}
.ins-lbl{font-size:11.5px;color:var(--muted);margin-bottom:2px}
.ins-val{font-family:"Lora",serif;font-size:17px;font-weight:700;color:var(--text);line-height:1.2}
.ins-val span{font-family:"Plus Jakarta Sans",sans-serif;font-size:11px;color:var(--muted);font-weight:500}

/* ─── CHART CARD ─────────────────────────────────────── */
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

/* ─── GRID LAYOUTS ───────────────────────────────────── */
.g2{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px}
.g3{display:grid;grid-template-columns:1.25fr 1fr;gap:20px;margin-bottom:20px}

/* ─── DONUT ──────────────────────────────────────────── */
.donut-wrap{display:flex;align-items:center;justify-content:center;position:relative;margin-bottom:4px}
.donut-center{position:absolute;text-align:center;pointer-events:none}
.donut-center .big{font-family:"Lora",serif;font-size:28px;font-weight:700;color:var(--slate);line-height:1;display:block}
.donut-center .sm{font-size:10px;color:var(--muted);margin-top:3px;display:block}
.dist-legend{display:flex;flex-direction:column;gap:11px;margin-top:16px}
.dist-row{display:flex;align-items:center;justify-content:space-between}
.dist-dot{width:10px;height:10px;border-radius:50%;display:inline-block;margin-right:7px;flex-shrink:0}
.dist-label{display:flex;align-items:center;font-size:13px;color:var(--text2);font-weight:500}
.dist-count{font-family:"Lora",serif;font-size:17px;font-weight:700}

/* ─── Q-BARS ─────────────────────────────────────────── */
.q-list{display:flex;flex-direction:column;gap:10px}
.q-head{display:flex;justify-content:space-between;margin-bottom:5px;font-size:12.5px}
.q-name{color:var(--text2);font-weight:500}
.q-score{font-weight:700;color:var(--text);font-size:12px}
.q-track{height:7px;background:var(--bg2);border-radius:999px;overflow:hidden}
.q-fill{height:100%;border-radius:999px;transition:width 1.1s cubic-bezier(.23,1,.32,1)}

/* ─── SUBJECT CARDS ──────────────────────────────────── */
.subj-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px;margin-bottom:22px}
.subj-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--rl);padding:18px 16px;box-shadow:var(--sh0);transition:transform .2s,box-shadow .2s}
.subj-card:hover{transform:translateY(-3px);box-shadow:var(--sh1)}
.subj-top{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:10px;gap:6px}
.subj-name{font-size:13px;font-weight:700;color:var(--text);line-height:1.3}
.subj-score{font-family:"Lora",serif;font-size:28px;font-weight:700;line-height:1;margin-bottom:3px}
.subj-cnt{font-size:11.5px;color:var(--muted);margin-bottom:10px}
.subj-bar{height:5px;background:var(--bg2);border-radius:999px;overflow:hidden}
.subj-fill{height:100%;border-radius:999px;transition:width 1s cubic-bezier(.23,1,.32,1)}

/* ─── TABLE ──────────────────────────────────────────── */
.table-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--rl);overflow:hidden;box-shadow:var(--sh0)}
.table-head{padding:18px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:12px}
.tbl-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
table{width:100%;border-collapse:collapse;min-width:520px}
thead tr{background:var(--surface2)}
th{padding:11px 18px;text-align:left;font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--border);white-space:nowrap}
td{padding:13px 18px;font-size:13.5px;border-bottom:1px solid var(--border);color:var(--text)}
tbody tr:last-child td{border-bottom:none}
tbody tr{transition:background .15s}
tbody tr:hover{background:var(--surface2)}

.rank-circle{width:28px;height:28px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700}
.r1{background:#fef3c7;color:#92400e} .r2{background:#f1f5f9;color:#475569} .r3{background:#fce7e7;color:#7f1d1d} .rn{background:var(--surface2);color:var(--muted)}
.t-cell{display:flex;align-items:center;gap:10px}
.t-av{width:34px;height:34px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px;flex-shrink:0}
.t-nm{font-weight:600}
.sbar-wrap{display:flex;align-items:center;gap:9px}
.sbar{flex:1;max-width:80px;height:5px;background:var(--bg2);border-radius:999px;overflow:hidden}
.sbar-fill{height:100%;border-radius:999px}
.snum{font-weight:700;min-width:34px;font-size:13px}

.badge{display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:6px;font-size:11px;font-weight:600;white-space:nowrap}
.good{background:var(--sage-lt); color:var(--sage); border:1px solid #c2ddc8}
.avg {background:var(--amber-lt);color:var(--amber);border:1px solid #e8d0b0}
.low {background:var(--rose-lt); color:var(--rose); border:1px solid #dfbec6}

.view-btn{display:inline-flex;align-items:center;gap:5px;background:var(--slate-lt);color:var(--slate);border:1px solid #c5d4de;padding:6px 13px;border-radius:8px;text-decoration:none;font-size:12.5px;font-weight:600;transition:all .18s;white-space:nowrap}
.view-btn:hover{background:var(--slate);color:#fff;border-color:var(--slate)}
.view-btn svg{width:13px;height:13px}

/* ─── ANIMATIONS ──────────────────────────────────────── */
@keyframes fadeUp{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:translateY(0)}}
@keyframes scaleIn{from{opacity:0;transform:scale(.93)}to{opacity:1;transform:scale(1)}}

.hero{animation:scaleIn .5s ease both}
.kpi{animation:fadeUp .42s ease both}
.kpi.k1{animation-delay:.05s} .kpi.k2{animation-delay:.10s}
.kpi.k3{animation-delay:.15s} .kpi.k4{animation-delay:.20s}
.ins{animation:fadeUp .38s ease both}
.ins:nth-child(1){animation-delay:.22s} .ins:nth-child(2){animation-delay:.27s} .ins:nth-child(3){animation-delay:.32s}
.chart-row-animate > .card:nth-child(1){animation:fadeUp .42s .30s ease both}
.chart-row-animate > .card:nth-child(2){animation:fadeUp .42s .36s ease both}
.subj-card{animation:scaleIn .38s ease both}
.subj-card:nth-child(1){animation-delay:.38s} .subj-card:nth-child(2){animation-delay:.42s}
.subj-card:nth-child(3){animation-delay:.46s} .subj-card:nth-child(4){animation-delay:.50s}
.subj-card:nth-child(n+5){animation-delay:.53s}
.table-card{animation:fadeUp .42s .55s ease both}

/* ─── RESPONSIVE ──────────────────────────────────────── */
@media(max-width:1100px){
  .kpi-grid{grid-template-columns:repeat(2,1fr)}
  .g2,.g3{grid-template-columns:1fr}
  .insights{grid-template-columns:1fr 1fr}
}
@media(max-width:768px){
  .sidebar{transform:translateX(-100%);box-shadow:none}
  .sidebar.open{transform:translateX(0);box-shadow:12px 0 40px rgba(0,0,0,.35)}
  .main{margin-left:0} .hamburger{display:flex}
  .topbar{padding:13px 16px} .topbar-date{display:none}
  .breadcrumb a,.breadcrumb svg{display:none}
  .page{padding:16px}
  .hero{flex-direction:column;align-items:flex-start;padding:22px 20px}
  .hero-stats{gap:18px}
  .kpi-grid{grid-template-columns:1fr 1fr;gap:12px;margin-bottom:18px}
  .kpi{padding:18px 14px} .kpi-val{font-size:24px}
  .insights{grid-template-columns:1fr;gap:10px;margin-bottom:18px}
  .g2,.g3{grid-template-columns:1fr;gap:14px}
  .card{padding:18px 16px}
  .subj-grid{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:480px){
  .kpi-grid{gap:10px} .kpi-val{font-size:22px}
  .page{padding:12px} .topbar{padding:11px 13px}
  .hero-title{font-size:20px} .hs-val{font-size:22px}
  .subj-grid{gap:10px}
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
  <a href="feedback_analytics.php" class="nav-item active">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
    Feedback Analytics
    <span class="nav-badge">Live</span>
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
        <strong>Feedback Analytics</strong>
      </nav>
    </div>
    <div class="topbar-r">
      <span class="topbar-date" id="js-date"></span>
      <div class="avatar">HD</div>
    </div>
  </div>

  <div class="page">

    <!-- ── HERO ── -->
    <div class="hero">
      <div class="hero-left">
        <div class="hero-eyebrow">Department Analytics</div>
        <div class="hero-title">Feedback Analytics</div>
        <div class="hero-sub">Comprehensive view of faculty &amp; subject performance</div>
      </div>
      <div class="hero-stats">
        <div class="hs"><span class="hs-val"><?php echo $deptOverall; ?></span><span class="hs-lbl">Dept. Avg</span></div>
        <div class="hs"><span class="hs-val"><?php echo $fbCount; ?></span><span class="hs-lbl">Responses</span></div>
        <div class="hs"><span class="hs-val"><?php echo $teacherCount; ?></span><span class="hs-lbl">Teachers</span></div>
        <div class="hs"><span class="hs-val"><?php echo $subCount; ?></span><span class="hs-lbl">Subjects</span></div>
      </div>
    </div>

    <!-- ── KPI ── -->
    <div class="sec-lbl">Key Performance Indicators</div>
    <div class="kpi-grid">

      <div class="kpi k1">
        <div class="kpi-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg></div>
        <div class="kpi-lbl">Total Feedback</div>
        <div class="kpi-val"><?php echo $fbCount; ?></div>
        <div class="kpi-sub">Responses collected</div>
      </div>

      <div class="kpi k2">
        <div class="kpi-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg></div>
        <div class="kpi-lbl">Dept. Average</div>
        <div class="kpi-val"><?php echo $deptOverall; ?></div>
        <div class="kpi-sub">Out of <b class="a">5.00</b></div>
      </div>

      <div class="kpi k3">
        <div class="kpi-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/></svg></div>
        <div class="kpi-lbl">Excellent Teachers</div>
        <div class="kpi-val"><?php echo $excellent; ?></div>
        <div class="kpi-sub">Score ≥ 4.0 — <b class="g"><?php echo $teacherCount > 0 ? round($excellent / $teacherCount * 100) : 0; ?>%</b></div>
      </div>

      <div class="kpi k4">
        <div class="kpi-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg></div>
        <div class="kpi-lbl">Top Performer</div>
        <div class="kpi-val"><?php echo !empty($teacherScores) ? $teacherScores[0]['score'] : 0; ?></div>
        <div class="kpi-sub"><b class="g"><?php echo !empty($teacherScores) ? htmlspecialchars($teacherScores[0]['name']) : '—'; ?></b></div>
      </div>

    </div>

    <!-- ── QUICK INSIGHTS ── -->
    <div class="sec-lbl">Quick Insights</div>
    <div class="insights">
      <div class="ins">
        <div class="ins-icon" style="background:var(--sage-lt);color:var(--sage)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
        <div>
          <div class="ins-lbl">Highest Rated Teacher</div>
          <div class="ins-val"><?php echo !empty($teacherScores) ? htmlspecialchars($teacherScores[0]['name']) : '—'; ?> <span>/ <?php echo !empty($teacherScores) ? $teacherScores[0]['score'] : 0; ?> pts</span></div>
        </div>
      </div>
      <div class="ins">
        <div class="ins-icon" style="background:var(--teal-lt);color:var(--teal)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg></div>
        <div>
          <div class="ins-lbl">Top Rated Subject</div>
          <div class="ins-val"><?php echo !empty($subjectData) ? htmlspecialchars($subjectData[0]['name']) : '—'; ?> <span>/ <?php echo !empty($subjectData) ? $subjectData[0]['score'] : 0; ?> pts</span></div>
        </div>
      </div>
      <div class="ins">
        <div class="ins-icon" style="background:var(--amber-lt);color:var(--amber)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg></div>
        <div>
          <div class="ins-lbl">Needs Improvement</div>
          <div class="ins-val"><?php echo $needsWork; ?> teacher<?php echo $needsWork != 1 ? 's' : ''; ?> <span>score &lt; 3.0</span></div>
        </div>
      </div>
    </div>

    <!-- ── CHARTS ROW 1: Bar + Donut ── -->
    <div class="sec-lbl">Performance Charts</div>
    <div class="g2 chart-row-animate">

      <div class="card">
        <div class="card-head">
          <div><div class="card-title">Teacher Score Comparison</div><div class="card-sub">Average rating across all 15 questions</div></div>
          <span class="chip s">Bar Chart</span>
        </div>
        <canvas id="barChart" height="270"></canvas>
      </div>

      <div class="card">
        <div class="card-head">
          <div><div class="card-title">Performance Distribution</div><div class="card-sub">Faculty split by tier</div></div>
          <span class="chip t">Donut</span>
        </div>
        <div class="donut-wrap">
          <canvas id="distDonut" width="200" height="200" style="max-width:200px"></canvas>
          <div class="donut-center">
            <span class="big"><?php echo $teacherCount; ?></span>
            <span class="sm">Faculty</span>
          </div>
        </div>
        <div class="dist-legend">
          <div class="dist-row">
            <span class="dist-label"><span class="dist-dot" style="background:#4a7a5c"></span>Excellent (≥ 4.0)</span>
            <span class="dist-count" style="color:var(--sage)"><?php echo $excellent; ?></span>
          </div>
          <div class="dist-row">
            <span class="dist-label"><span class="dist-dot" style="background:#b5722a"></span>Average (3.0 – 3.9)</span>
            <span class="dist-count" style="color:var(--amber)"><?php echo $average; ?></span>
          </div>
          <div class="dist-row">
            <span class="dist-label"><span class="dist-dot" style="background:#8e4a5a"></span>Needs Work (&lt; 3.0)</span>
            <span class="dist-count" style="color:var(--rose)"><?php echo $needsWork; ?></span>
          </div>
        </div>
      </div>

    </div>

    <!-- ── CHARTS ROW 2: Radar + Q-bars ── -->
    <div class="g3 chart-row-animate" style="animation-delay:.12s">

      <div class="card">
        <div class="card-head">
          <div><div class="card-title">Question-wise Averages</div><div class="card-sub">All 15 feedback dimensions</div></div>
          <span class="chip a">Q1 – Q15</span>
        </div>
        <div class="q-list">
          <?php
          $bc = ['#3d5a73','#2e7d6e','#b5722a','#4a7a5c','#8e4a5a','#5c4a7a','#3d5a73','#2e7d6e','#b5722a','#4a7a5c','#8e4a5a','#5c4a7a','#3d5a73','#2e7d6e','#b5722a'];
          $qi = 0;
          foreach ($qLabels as $k => $lbl):
            $v  = isset($deptAvg[$k]) ? round($deptAvg[$k], 2) : 0;
            $p  = ($v / 5) * 100;
            $c  = $bc[$qi++];
          ?>
          <div>
            <div class="q-head"><span class="q-name"><?php echo $lbl; ?></span><span class="q-score"><?php echo $v; ?>/5</span></div>
            <div class="q-track"><div class="q-fill" style="width:<?php echo $p; ?>%;background:<?php echo $c; ?>;opacity:.82"></div></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="card">
        <div class="card-head">
          <div><div class="card-title">Radar Overview</div><div class="card-sub">7 core teaching dimensions</div></div>
          <span class="chip p">Radar</span>
        </div>
        <div style="max-width:300px;margin:0 auto">
          <canvas id="radarChart" height="280"></canvas>
        </div>
      </div>

    </div>

    <!-- ── SUBJECTS ── -->
    <?php if (!empty($subjectData)): ?>
    <div class="sec-lbl">Subject-wise Performance</div>
    <div class="subj-grid">
      <?php
      $sc = ['#3d5a73','#2e7d6e','#b5722a','#4a7a5c','#8e4a5a','#5c4a7a'];
      $si = 0;
      foreach ($subjectData as $sub):
        $sp   = ($sub['score'] / 5) * 100;
        $c    = $sc[$si % count($sc)]; $si++;
        $sbdg = $sub['score'] >= 4 ? 'good' : ($sub['score'] >= 3 ? 'avg' : 'low');
        $sbl  = $sub['score'] >= 4 ? 'Excellent' : ($sub['score'] >= 3 ? 'Average' : 'Low');
      ?>
      <div class="subj-card">
        <div class="subj-top">
          <div class="subj-name"><?php echo htmlspecialchars($sub['name']); ?></div>
          <span class="badge <?php echo $sbdg; ?>"><?php echo $sbl; ?></span>
        </div>
        <div class="subj-score" style="color:<?php echo $c; ?>"><?php echo $sub['score']; ?></div>
        <div class="subj-cnt"><?php echo $sub['cnt']; ?> responses</div>
        <div class="subj-bar"><div class="subj-fill" style="width:<?php echo $sp; ?>%;background:<?php echo $c; ?>;opacity:.75"></div></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- ── RANKINGS TABLE ── -->
    <div class="sec-lbl">Faculty Rankings</div>
    <div class="table-card">
      <div class="table-head">
        <div><div class="card-title">Teacher Performance Rankings</div><div class="card-sub" style="margin-top:2px">Sorted by overall average score</div></div>
        <span class="chip s"><?php echo count($teacherScores); ?> teachers</span>
      </div>
      <div class="tbl-wrap">
        <table>
          <thead>
            <tr><th>Rank</th><th>Teacher</th><th>Score</th><th>Rating</th><th>Status</th><th>Action</th></tr>
          </thead>
          <tbody>
            <?php
            $ap = [['#e8eef3','#3d5a73'],['#e3f0ed','#2e7d6e'],['#f5ead9','#b5722a'],['#e4eeea','#4a7a5c'],['#f2e5e8','#8e4a5a'],['#eae5f2','#5c4a7a']];
            foreach ($teacherScores as $idx => $ts):
              $rank  = $idx + 1;
              $pct   = round(($ts['score'] / 5) * 100);
              $bg    = $ts['score'] >= 4 ? 'good' : ($ts['score'] >= 3 ? 'avg' : 'low');
              $bl    = $ts['score'] >= 4 ? 'Excellent' : ($ts['score'] >= 3 ? 'Average' : 'Needs Improvement');
              $sc    = $ts['score'] >= 4 ? '#4a7a5c' : ($ts['score'] >= 3 ? '#b5722a' : '#8e4a5a');
              $pair  = $ap[$idx % count($ap)];
              $rc    = $rank === 1 ? 'r1' : ($rank === 2 ? 'r2' : ($rank === 3 ? 'r3' : 'rn'));
              $init  = strtoupper(substr($ts['name'], 0, 2));
            ?>
            <tr>
              <td><span class="rank-circle <?php echo $rc; ?>"><?php echo $rank; ?></span></td>
              <td>
                <div class="t-cell">
                  <div class="t-av" style="background:<?php echo $pair[0]; ?>;color:<?php echo $pair[1]; ?>"><?php echo $init; ?></div>
                  <span class="t-nm"><?php echo htmlspecialchars($ts['name']); ?></span>
                </div>
              </td>
              <td>
                <div class="sbar-wrap">
                  <div class="sbar"><div class="sbar-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $sc; ?>;opacity:.8"></div></div>
                  <span class="snum" style="color:<?php echo $sc; ?>"><?php echo $ts['score']; ?></span>
                </div>
              </td>
              <td style="font-weight:700;font-size:13px;color:<?php echo $sc; ?>"><?php echo $pct; ?>%</td>
              <td><span class="badge <?php echo $bg; ?>"><?php echo $bl; ?></span></td>
              <td>
                <a class="view-btn" href="view_teacher.php?teacher_id=<?php echo $ts['id']; ?>">
                  <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                  View
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div><!-- /page -->
</div><!-- /main -->

<script>
/* Date */
document.getElementById('js-date').textContent =
  new Date().toLocaleDateString('en-GB', {weekday:'short',day:'2-digit',month:'short',year:'numeric'});

/* Chart.js defaults */
Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
Chart.defaults.color        = '#8a8f9e';

const palette = ['#3d5a73','#2e7d6e','#b5722a','#4a7a5c','#8e4a5a','#5c4a7a'];
const tip = {backgroundColor:'#1c1e26',titleColor:'#fff',bodyColor:'#94a3b8',padding:12,cornerRadius:8};

/* ── Bar: Teachers ── */
const tNames  = <?php echo $tNamesJ; ?>;
const tScores = <?php echo $tScoresJ; ?>;

new Chart(document.getElementById('barChart'), {
  type: 'bar',
  data: {
    labels: tNames,
    datasets: [{
      label: 'Avg Score',
      data: tScores,
      backgroundColor: tNames.map((_,i) => palette[i % palette.length] + 'bb'),
      borderColor:     tNames.map((_,i) => palette[i % palette.length]),
      borderWidth: 1.5,
      borderRadius: 8,
      borderSkipped: false,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: true,
    plugins: {
      legend: { display: false },
      tooltip: { ...tip, callbacks: { label: c => `  Score: ${c.parsed.y} / 5` }}
    },
    scales: {
      y: { min:0, max:5, grid:{color:'rgba(0,0,0,0.05)'}, ticks:{stepSize:1} },
      x: { grid:{display:false}, ticks:{maxRotation:35, font:{size:11}} }
    },
    animation: { duration: 900, easing: 'easeOutQuart' }
  }
});

/* ── Donut: Distribution ── */
new Chart(document.getElementById('distDonut'), {
  type: 'doughnut',
  data: {
    labels: ['Excellent', 'Average', 'Needs Work'],
    datasets: [{
      data: [<?php echo "$excellent,$average,$needsWork"; ?>],
      backgroundColor: ['#4a7a5c', '#b5722a', '#8e4a5a'],
      borderColor: ['#e4eeea','#f5ead9','#f2e5e8'],
      borderWidth: 3,
      hoverOffset: 6
    }]
  },
  options: {
    responsive: false, cutout: '68%',
    plugins: { legend:{display:false}, tooltip:{...tip} },
    animation: { animateRotate:true, duration:1100 }
  }
});

/* ── Radar ── */
new Chart(document.getElementById('radarChart'), {
  type: 'radar',
  data: {
    labels: ['Clarity','Knowledge','Communication','Engagement','Punctuality','Fairness','Responsiveness'],
    datasets: [{
      label: 'Dept Average',
      data: <?php echo $radar7J; ?>,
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

/* ── Animate progress bars ── */
window.addEventListener('load', () => {
  document.querySelectorAll('.q-fill, .subj-fill, .sbar-fill').forEach(el => {
    const w = el.style.width;
    el.style.width = '0%';
    setTimeout(() => { el.style.width = w; }, 250);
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