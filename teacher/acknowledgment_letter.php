<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['role'], $_SESSION['user_id']) || $_SESSION['role'] !== 'hod') {
    header("Location: ../login.php"); exit;
}

if (!isset($_GET['teacher_id'], $_GET['subject_id'])) { die("Invalid request"); }

$teacher_id = (int) $_GET['teacher_id'];
$subject_id = (int) $_GET['subject_id'];

/* ── TEACHER ── */
$tQ = mysqli_query($conn, "SELECT username FROM users WHERE id='$teacher_id' AND role='teacher'");
$teacher = mysqli_fetch_assoc($tQ);
if (!$teacher) { die("Teacher not found"); }

/* ── SUBJECT ── */
$sQ = mysqli_query($conn, "SELECT subject_name FROM subjects WHERE subject_id='$subject_id'");
$subject = mysqli_fetch_assoc($sQ);
if (!$subject) { die("Subject not found"); }

/* ── CLASS from feedback.class e.g. "SY-CS", "FY-CS" ── */
$classVal = '—';
$classQ   = mysqli_query($conn,
    "SELECT DISTINCT `class` FROM feedback WHERE subject_id='$subject_id' LIMIT 1");
if ($classQ && $classRow = mysqli_fetch_assoc($classQ)) {
    $classVal = $classRow['class'] ?? '—';
}

/* ── FEEDBACK AVERAGES ── */
$avgQ = mysqli_query($conn,
    "SELECT AVG(q1) q1,AVG(q2) q2,AVG(q3) q3,AVG(q4) q4,AVG(q5) q5,
            AVG(q6) q6,AVG(q7) q7,AVG(q8) q8,AVG(q9) q9,AVG(q10) q10,
            AVG(q11) q11,AVG(q12) q12,AVG(q13) q13,AVG(q14) q14,AVG(q15) q15,
            COUNT(*) cnt
     FROM feedback WHERE subject_id='$subject_id'");
$avg  = mysqli_fetch_assoc($avgQ);
$responses = (int)$avg['cnt'];

/* ── TOTAL SCORE (out of 75) ── */
$totalScore = 0;
for ($i = 1; $i <= 15; $i++) {
    $totalScore += round($avg["q$i"] ?? 0, 2);
}
$totalScore   = round($totalScore, 2);
$overallPct   = round(($totalScore / 75) * 100, 2);
$overallScore = round($totalScore / 15, 2);

/* ── QUESTIONS ── */
$questions = [
    1  => "Coverage of syllabus",
    2  => "Covering relevant topics beyond the syllabus",
    3  => "Effectiveness in terms of technical contents / course contents",
    4  => "Effectiveness in terms of communication skills",
    5  => "Effectiveness in terms of Teaching aids",
    6  => "Motivation and inspiration for students to learn in self-learning mode",
    7  => "Support for development of student skills: Practical Performance",
    8  => "Support for development of student skills: Project and Seminar preparation",
    9  => "Feedback provided on student progress",
    10 => "Punctuality and discipline",
    11 => "Domain Knowledge",
    12 => "Interaction with students",
    13 => "Ability to resolve difficulties",
    14 => "Encourage to participate in cocurricular activities",
    15 => "Encourage to participate in Extracurricular activities",
];

/* ── POSITIVE OBSERVATIONS (score >= 4.0) ── */
$positive = [];
for ($i = 1; $i <= 15; $i++) {
    $v = round($avg["q$i"] ?? 0, 2);
    if ($v >= 4.0) { $positive[] = ['q' => $i, 'label' => $questions[$i], 'score' => $v]; }
}

/* ── SUGGESTIONS (score < 3.5) ── */
$suggestions = [];
for ($i = 1; $i <= 15; $i++) {
    $v = round($avg["q$i"] ?? 0, 2);
    if ($v < 3.5) { $suggestions[] = ['q' => $i, 'label' => $questions[$i], 'score' => $v]; }
}

/* ── REF & DATE ── */
$refNum  = 'RIT/DIP/' . date('Y') . '/' . str_pad($teacher_id, 3, '0', STR_PAD_LEFT);
$dateStr = date('d/m/Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Acknowledgment Letter — <?php echo htmlspecialchars($teacher['username']); ?></title>
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Times+New+Roman&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Lora:wght@600;700&display=swap" rel="stylesheet">

<style>
/* ─── SCREEN TOOLBAR ─────────────────────── */
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}

:root{
  --slate:#3d5a73; --slate-lt:#e8eef3; --slate-dk:#2c4257;
  --bg:#f0ede8; --surface:#fdfcfb; --border:#e2ddd7;
  --text:#1c1e26; --muted:#8a8f9e;
}

body{font-family:"Plus Jakarta Sans",sans-serif;background:var(--bg);color:var(--text)}

/* ── Screen toolbar ── */
.toolbar{
  background:var(--surface);border-bottom:1px solid var(--border);
  padding:12px 28px;display:flex;align-items:center;
  justify-content:space-between;gap:14px;flex-wrap:wrap;
  position:sticky;top:0;z-index:50;
  box-shadow:0 1px 4px rgba(28,30,38,.06);
}
.toolbar-left{display:flex;align-items:center;gap:12px}
.back-btn{
  display:inline-flex;align-items:center;gap:6px;
  background:var(--slate-lt);color:var(--slate);
  border:1px solid #c5d4de;padding:8px 15px;border-radius:8px;
  text-decoration:none;font-size:13px;font-weight:600;transition:all .18s;
}
.back-btn:hover{background:var(--slate);color:#fff}
.back-btn svg{width:14px;height:14px}
.toolbar-title{font-family:"Lora",serif;font-size:15px;font-weight:700;color:var(--text)}
.toolbar-right{display:flex;align-items:center;gap:10px}
.print-btn{
  display:inline-flex;align-items:center;gap:7px;
  background:var(--slate);color:#fff;border:none;
  padding:9px 18px;border-radius:8px;cursor:pointer;
  font-family:"Plus Jakarta Sans",sans-serif;
  font-size:13px;font-weight:700;transition:all .18s;
}
.print-btn:hover{background:var(--slate-dk);box-shadow:0 4px 14px rgba(61,90,115,.3)}
.print-btn svg{width:15px;height:15px}

/* ── Letter wrapper ── */
.letter-outer{
  max-width:820px;margin:28px auto 50px;padding:0 20px;
}

/* ── The actual letter paper ── */
.letter{
  background:#fff;
  border:1px solid #d0c8be;
  border-radius:4px;
  padding:0;
  box-shadow:0 4px 30px rgba(0,0,0,.10);
  overflow:hidden;
  font-family:"Times New Roman",Times,serif;
  font-size:13.5px;
  color:#111;
  line-height:1.5;
}

/* ── LETTERHEAD ── */
.lh{
  padding:14px 30px 10px;
  border-bottom:3px double #888;
  display:flex;align-items:center;
  justify-content:space-between;
  gap:10px;
}
.lh-center{text-align:center;flex:1}
.lh-kes{font-size:12px;font-style:italic;margin-bottom:2px}
.lh-title{font-size:19px;font-weight:900;letter-spacing:.5px;font-family:"Times New Roman",serif}
.lh-diploma{font-size:12px;margin-top:2px}
.lh-accreditations{
  display:flex;align-items:center;justify-content:center;
  gap:18px;margin-top:5px;
  font-size:11.5px;
}
.lh-accreditations span::before{content:"✦ "}
.lh-logo-left{flex-shrink:0;display:flex;align-items:center}
.lh-logo-left img{height:80px;width:auto}
.lh-logo-right{flex-shrink:0;display:flex;align-items:center}
.lh-logo-right img{height:72px;width:auto}

/* ── REF / DATE ROW ── */
.ref-row{
  padding:10px 30px;
  display:flex;justify-content:space-between;
  font-size:13px;border-bottom:1px solid #ccc;
}

/* ── BODY ── */
.letter-body{padding:16px 30px 24px}

.to-block{margin-bottom:14px}
.to-block .to-label{font-weight:700;margin-bottom:3px}

.subject-line{
  font-size:13.5px;margin-bottom:12px;
}
.subject-line u{font-weight:700}

.body-para{margin-bottom:12px;text-align:justify}

/* ── TABLE ── */
.feedback-table{
  width:100%;border-collapse:collapse;
  margin:14px 0;font-size:12.5px;
}
.feedback-table th{
  background:#e8e4de;
  border:1px solid #888;padding:7px 9px;
  font-weight:700;font-family:"Times New Roman",serif;
  font-size:12.5px;text-align:center;
}
.feedback-table th.left{text-align:left}
.feedback-table td{
  border:1px solid #888;padding:6px 9px;
  vertical-align:top;font-size:12px;
}
.feedback-table td.center{text-align:center;font-weight:700;vertical-align:middle}
.feedback-table td.marks{text-align:center;font-weight:700;vertical-align:middle;width:52px}
.feedback-table .total-row td{
  background:#f0ede8;font-weight:700;font-size:13px;
}
.feedback-table .total-row td.marks{font-size:14px}

.param-num{font-weight:700;display:inline-block;min-width:18px}

/* ── OBSERVATIONS ── */
.obs-section{margin-top:14px}
.obs-title{font-weight:700;font-size:13.5px;margin-bottom:6px}
.obs-list{list-style:none;padding:0;margin:0 0 10px 14px}
.obs-list li{margin-bottom:4px;font-size:13px}
.obs-list li::before{content:"◆ ";font-size:10px;color:#555}

.overall-line{
  font-weight:700;font-size:13.5px;margin-top:12px;
}
.overall-line span{color:#1a1a1a;text-decoration:underline}

/* ── SIGNATURES ── */
.sig-section{
  display:flex;justify-content:space-between;
  margin-top:32px;padding-top:12px;gap:10px;
}
.sig-block{text-align:center;flex:1}
.sig-line{
  height:48px;border-bottom:1px solid #444;
  margin-bottom:6px;position:relative;
}
.sig-name{font-size:12.5px;font-weight:700}
.sig-title{font-size:12px;color:#333}

/* ─── ANIMATIONS ─────────────────────────── */
@keyframes fadeIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
.letter{animation:fadeIn .4s ease both}

/* ─── RESPONSIVE ──────────────────────────── */
@media(max-width:600px){
  .lh{flex-direction:column;align-items:center;text-align:center}
  .lh-logo-left,.lh-logo-right{display:none}
  .letter-body{padding:14px 16px 20px}
  .ref-row{flex-direction:column;gap:4px;padding:8px 16px}
  .lh{padding:12px 16px 10px}
}

/* ════════════════════════════════════════════
   PRINT STYLES — clean A4
════════════════════════════════════════════ */
@media print{
  @page{margin:12mm 14mm;size:A4 portrait}
  body{background:#fff !important}
  .toolbar{display:none !important}
  .letter-outer{max-width:100%;margin:0;padding:0}
  .letter{
    border:none;box-shadow:none;
    border-radius:0;animation:none;
  }
  .lh{border-bottom:3px double #666}
  .feedback-table th{
    background:#e8e4de !important;
    -webkit-print-color-adjust:exact;print-color-adjust:exact;
  }
  .feedback-table .total-row td{
    background:#f0ede8 !important;
    -webkit-print-color-adjust:exact;print-color-adjust:exact;
  }
  .letter{page-break-inside:avoid}
  .sig-section{page-break-inside:avoid}
}
</style>
</head>
<body>

<!-- ════ TOOLBAR ════ -->
<div class="toolbar">
  <div class="toolbar-left">
    <a href="javascript:history.back()" class="back-btn">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M15 19l-7-7 7-7"/></svg>
      Back
    </a>
    <span class="toolbar-title">Acknowledgment Letter — <?php echo htmlspecialchars($teacher['username']); ?></span>
  </div>
  <div class="toolbar-right">
    <button class="print-btn" onclick="window.print()">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
      Print / Save PDF
    </button>
  </div>
</div>

<!-- ════ LETTER ════ -->
<div class="letter-outer">
<div class="letter">

  <!-- ── LETTERHEAD ── -->
  <div class="lh">
    <div class="lh-logo-left">
      <img src="/feedback_system/assets/logo.png" alt="RIT Logo">
    </div>

    <div class="lh-center">
      <div class="lh-kes">K. E. Society's</div>
      <div class="lh-title">RAJARAMBAPU INSTITUTE OF TECHNOLOGY</div>
      <div class="lh-diploma">Diploma &nbsp;| &nbsp;DTE Code : DN 6214, MSBTE Code 1740</div>
      <div class="lh-accreditations">
        <span>NBA Accredited</span>
        <span>Affiliated to MSBTE, Mumbai</span>
        <span>Approved by AICTE New Delhi, D.T.E. Govt. of Maharashtra</span>
      </div>
    </div>

    <div class="lh-logo-right">
      <img src="/feedback_system/assets/logo.png" alt="RIT">
    </div>
  </div>

  <!-- ── REF / DATE ── -->
  <div class="ref-row">
    <div>Ref: <?php echo $refNum; ?></div>
    <div>Date : <?php echo $dateStr; ?></div>
  </div>

  <!-- ── BODY ── -->
  <div class="letter-body">

    <!-- To block -->
    <div class="to-block">
      <div class="to-label">To,</div>
      <div><?php echo htmlspecialchars($teacher['username']); ?></div>
      <div>Lecturer, Department of Computer Engineering</div>
      <div>Diploma, RIT, Rajaramnagar.</div>
    </div>

    <!-- Subject -->
    <div class="subject-line">
      <u>Sub.</u> – Acknowledgment Letter for your feedback taken from Students.
    </div>

    <!-- Body para -->
    <div class="body-para">
      Dear Sir/Madam,<br><br>
      &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;As a part of Curriculum, we the undersigned have taken feedback from the
      students of Computer Engineering Department (Div-<?php echo htmlspecialchars($classVal); ?>).
      The feedback process was strictly as per the Curriculum Implementation &amp; Assessment Norms (CIANN).
    </div>

    <div class="body-para">
      Following is the evaluation report based on Parameters in feedback form:
      <strong>Course (<?php echo htmlspecialchars($subject['subject_name']); ?>)</strong>
    </div>

    <!-- ── FEEDBACK TABLE (split 8 left / 7 right) ── -->
    <table class="feedback-table">
      <thead>
        <tr>
          <th class="left" style="width:38%">Parameter</th>
          <th style="width:9%">Marks</th>
          <th class="left" style="width:38%">Parameter</th>
          <th style="width:9%">Marks</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $left  = range(1, 8);   /* Q1–Q8  */
        $right = range(9, 15);  /* Q9–Q15 */
        $maxRows = max(count($left), count($right));

        for ($row = 0; $row < $maxRows; $row++):
          $li = isset($left[$row])  ? $left[$row]  : null;
          $ri = isset($right[$row]) ? $right[$row] : null;

          $lv = $li ? round($avg["q$li"] ?? 0, 2) : null;
          $rv = $ri ? round($avg["q$ri"] ?? 0, 2) : null;

          $lc = $lv !== null ? ($lv >= 4 ? '#2e7d6e' : ($lv >= 3 ? '#b5722a' : '#8e4a5a')) : '';
          $rc = $rv !== null ? ($rv >= 4 ? '#2e7d6e' : ($rv >= 3 ? '#b5722a' : '#8e4a5a')) : '';
        ?>
        <tr>
          <td>
            <?php if ($li): ?>
              <span class="param-num"><?php echo $li; ?>.</span><?php echo $questions[$li]; ?>
            <?php endif; ?>
          </td>
          <td class="marks" style="color:<?php echo $lc; ?>">
            <?php echo $lv !== null ? number_format($lv, 2) : ''; ?>
          </td>
          <td>
            <?php if ($ri): ?>
              <span class="param-num"><?php echo $ri; ?>.</span><?php echo $questions[$ri]; ?>
            <?php endif; ?>
          </td>
          <td class="marks" style="color:<?php echo $rc; ?>">
            <?php echo $rv !== null ? number_format($rv, 2) : ''; ?>
          </td>
        </tr>
        <?php endfor; ?>

        <!-- Total row -->
        <tr class="total-row">
          <td colspan="3" style="text-align:right;padding-right:14px;font-size:13px">
            Total Marks (75)
          </td>
          <td class="marks" style="font-size:14px;color:<?php
            echo $totalScore >= 60 ? '#2e7d6e' : ($totalScore >= 45 ? '#b5722a' : '#8e4a5a');
          ?>">
            <?php echo number_format($totalScore, 2); ?>
          </td>
        </tr>
      </tbody>
    </table>

    <!-- ── POSITIVE OBSERVATIONS ── -->
    <div class="obs-section">
      <div class="obs-title">Positive Observations:</div>
      <?php if (!empty($positive)): ?>
      <ul class="obs-list">
        <?php foreach ($positive as $idx => $obs): ?>
        <li><?php echo ($idx + 1) . '. ' . $obs['label'] . '. <em style="color:#555;font-size:11.5px">(' . $obs['score'] . '/5)</em>'; ?></li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
      <p style="font-size:13px;color:#555;margin-left:14px">No parameters scored above 4.0 in this period.</p>
      <?php endif; ?>
    </div>

    <!-- ── SUGGESTIONS ── -->
    <div class="obs-section">
      <div class="obs-title">Suggestions:</div>
      <?php if (!empty($suggestions)): ?>
      <ul class="obs-list">
        <?php foreach ($suggestions as $idx => $sug): ?>
        <li><?php echo ($idx + 1) . '. Need to improve: ' . $sug['label'] . '. <em style="color:#555;font-size:11.5px">(' . $sug['score'] . '/5)</em>'; ?></li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
      <p style="font-size:13px;color:#4a7a5c;margin-left:14px">✓ No areas of concern — all parameters are satisfactory.</p>
      <?php endif; ?>
    </div>

    <!-- ── OVERALL ── -->
    <div class="overall-line" style="margin-top:14px">
      Your Overall Performance for
      <span><?php echo htmlspecialchars($subject['subject_name']); ?></span>
      &nbsp;–&nbsp;
      <span><?php echo $overallPct; ?>%</span>
      &nbsp;(<?php echo $overallScore; ?> / 5.00)
    </div>

    <!-- ── SIGNATURES ── -->
    <div class="sig-section">
      <div class="sig-block">
        <div class="sig-line"></div>
        <div class="sig-name">Class Coordinator</div>
        <div class="sig-title">&nbsp;</div>
      </div>
      <div class="sig-block">
        <div class="sig-line"></div>
        <div class="sig-name">HOD</div>
        <div class="sig-title">Department of Computer Engineering</div>
      </div>
      <div class="sig-block">
        <div class="sig-line"></div>
        <div class="sig-name">Dean Diploma</div>
        <div class="sig-title">RIT, Rajaramnagar</div>
      </div>
    </div>

  </div><!-- /letter-body -->
</div><!-- /letter -->
</div><!-- /letter-outer -->

</body>
</html>