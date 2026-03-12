<?php
session_start();
include "../config/db.php";

if (!isset($_GET['subject_id'], $_SESSION['user_id'])) {
    die("Invalid request");
}

$faculty_id = (int) $_SESSION['user_id'];
$subject_id = (int) $_GET['subject_id'];

/* Fetch subject */
$subjectQuery = mysqli_query($conn, "SELECT subject_name FROM subjects WHERE subject_id='$subject_id'");
$subject = mysqli_fetch_assoc($subjectQuery);
if (!$subject) die("Subject not found");

/* Fetch faculty username */
$facQuery = mysqli_query($conn, "SELECT username FROM users WHERE id='$faculty_id'");
$facRow   = mysqli_fetch_assoc($facQuery);
$username = $facRow['username'] ?? 'N/A';

/* Fetch averages */
$avgQuery = mysqli_query($conn,
    "SELECT AVG(q1) q1, AVG(q2) q2, AVG(q3) q3, AVG(q4) q4, AVG(q5) q5,
            AVG(q6) q6, AVG(q7) q7, AVG(q8) q8, AVG(q9) q9, AVG(q10) q10,
            AVG(q11) q11, AVG(q12) q12, AVG(q13) q13, AVG(q14) q14, AVG(q15) q15
     FROM feedback
     WHERE subject_id='$subject_id'"
);
$avg = mysqli_fetch_assoc($avgQuery);

$questions = [
    1  => "Subject knowledge of the teacher",
    2  => "Teaching methodology",
    3  => "Communication skills",
    4  => "Clarity of explanation",
    5  => "Use of real-life examples",
    6  => "Classroom control",
    7  => "Punctuality",
    8  => "Syllabus coverage",
    9  => "Student engagement",
    10 => "Encourages questions",
    11 => "Fair evaluation",
    12 => "Availability outside class",
    13 => "Practical knowledge",
    14 => "Motivation provided",
    15 => "Overall satisfaction",
];

$scores   = [];
$total    = 0;
$maxTotal = 75;
for ($i = 1; $i <= 15; $i++) {
    $v = round((float)($avg["q$i"] ?? 0), 2);
    $scores[$i] = $v;
    $total += $v;
}
$total   = round($total, 2);
$percent = $maxTotal > 0 ? round(($total / $maxTotal) * 100, 2) : 0;
$overall = round($total / 15, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Feedback Report – <?= htmlspecialchars($subject['subject_name']) ?></title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }

  body {
    font-family: 'Times New Roman', Times, serif;
    background: #d1d5db;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 28px 16px;
  }

  /* ── Action buttons (hidden on print) ── */
  .action-bar {
    display: flex;
    gap: 10px;
    margin-bottom: 18px;
    width: 210mm;
  }
  .btn {
    padding: 8px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 13px;
    font-family: Arial, sans-serif;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }
  .btn-print { background: #7c3aed; color: #fff; }
  .btn-back  { background: #92400e; color: #fff; }

  /* ── A4 Page ── */
  .page {
    background: #fff;
    width: 210mm;
    min-height: 297mm;
    padding: 16mm 14mm 14mm 14mm;
    box-shadow: 0 4px 20px rgba(0,0,0,.2);
  }

  /* ── Report heading ── */
  .report-title {
    text-align: center;
    font-size: 16px;
    font-weight: bold;
    letter-spacing: .4px;
    margin-bottom: 4px;
  }
  .report-meta {
    display: flex;
    justify-content: space-between;
    font-size: 11.5px;
    margin-bottom: 12px;
    border-bottom: 1.5px solid #333;
    padding-bottom: 6px;
  }
  .report-meta span strong { font-size: 12px; }

  /* ── Summary strip ── */
  .summary-strip {
    display: flex;
    gap: 0;
    margin-bottom: 12px;
  }
  .summary-box {
    flex: 1;
    border: 1px solid #555;
    text-align: center;
    padding: 6px 4px;
    font-size: 11px;
  }
  .summary-box:not(:last-child) { border-right: none; }
  .summary-box .val {
    display: block;
    font-size: 17px;
    font-weight: bold;
    line-height: 1.2;
    margin-top: 2px;
  }
  .summary-box.highlight { background: #1e3a5f; color: #fff; }
  .summary-box.highlight .val { font-size: 20px; }

  /* ── Table ── */
  table.params {
    width: 100%;
    border-collapse: collapse;
    font-size: 10.5px;
    table-layout: fixed;
  }
  table.params th,
  table.params td {
    border: 1px solid #444;
    padding: 3.5px 5px;
    vertical-align: middle;
    line-height: 1.35;
    word-wrap: break-word;
  }
  table.params thead th {
    background: #1e3a5f;
    color: #fff;
    font-weight: bold;
    text-align: center;
    font-size: 10.5px;
  }
  /* Column widths: # | question | score | divider-# | question | score */
  table.params colgroup col:nth-child(1) { width: 22px; }
  table.params colgroup col:nth-child(2) { width: auto; }
  table.params colgroup col:nth-child(3) { width: 38px; }
  table.params colgroup col:nth-child(4) { width: 22px; }
  table.params colgroup col:nth-child(5) { width: auto; }
  table.params colgroup col:nth-child(6) { width: 38px; }

  table.params td.no  { text-align:center; color:#555; font-size:10px; }
  table.params td.sc  {
    text-align: center;
    font-weight: bold;
    font-size: 11px;
  }
  table.params td.sc.good   { color: #166534; }
  table.params td.sc.mid    { color: #92400e; }
  table.params td.sc.low    { color: #991b1b; }
  table.params td.gap       { border-left: 2px solid #333; }

  table.params tbody tr:nth-child(even) td { background: #f5f5f5; }
  table.params tbody tr:hover td { background: #ede9fe; }

  table.params tr.total-row td {
    background: #1e3a5f !important;
    color: #fff;
    font-weight: bold;
    font-size: 11px;
    text-align: center;
    border-color: #1e3a5f;
  }
  table.params tr.total-row td.label {
    text-align: right;
    padding-right: 10px;
    letter-spacing: .2px;
  }

  /* ── Footer note ── */
  .footer-note {
    margin-top: 10px;
    font-size: 10px;
    color: #555;
    text-align: center;
    font-style: italic;
  }

  /* ── Print ── */
  @media print {
    body { background: #fff; padding: 0; }
    .action-bar { display: none !important; }
    .page { box-shadow: none; width: 100%; padding: 10mm 12mm; }
    table.params tbody tr:hover td { background: inherit; }
  }
</style>
</head>
<body>

<!-- Action Bar -->
<div class="action-bar">
  <button class="btn btn-print" onclick="window.print()">🖨&nbsp; Print / Save as PDF</button>
  <a class="btn btn-back" href="dashboard.php">← Back to Dashboard</a>
</div>

<!-- A4 Page -->
<div class="page">

  <div class="report-title">
    Student Feedback Report
  </div>

  <div class="report-meta">
    <span><strong>Subject:</strong> <?= htmlspecialchars($subject['subject_name']) ?></span>
    <span><strong>Faculty:</strong> <?= htmlspecialchars($username) ?></span>
    <span><strong>Date:</strong> <?= date('d/m/Y') ?></span>
  </div>

  <!-- Summary boxes -->
  <div class="summary-strip">
    <div class="summary-box">
      Total Questions<span class="val">15</span>
    </div>
    <div class="summary-box">
      Max Score<span class="val"><?= $maxTotal ?></span>
    </div>
    <div class="summary-box highlight">
      Total Obtained<span class="val"><?= number_format($total, 2) ?></span>
    </div>
    <div class="summary-box">
      Overall Avg (/ 5)<span class="val"><?= number_format($overall, 2) ?></span>
    </div>
    <div class="summary-box highlight">
      Performance<span class="val"><?= $percent ?>%</span>
    </div>
  </div>

  <!-- Two-column parameter table -->
  <table class="params">
    <colgroup>
      <col><col><col><col><col><col>
    </colgroup>
    <thead>
      <tr>
        <th>#</th>
        <th>Parameter</th>
        <th>Avg / 5</th>
        <th>#</th>
        <th>Parameter</th>
        <th>Avg / 5</th>
      </tr>
    </thead>
    <tbody>
    <?php
    function scoreClass(float $v): string {
        if ($v >= 4.0) return 'sc good';
        if ($v >= 3.0) return 'sc mid';
        return 'sc low';
    }

    for ($row = 1; $row <= 8; $row++):
        $li = $row;
        $ri = $row + 8;
        $lv = $scores[$li];
        $rv = isset($scores[$ri]) ? $scores[$ri] : null;
    ?>
      <tr>
        <td class="no"><?= $li ?></td>
        <td><?= htmlspecialchars($questions[$li]) ?></td>
        <td class="<?= scoreClass($lv) ?>"><?= number_format($lv, 2) ?></td>

        <td class="no gap"><?= $ri <= 15 ? $ri : '' ?></td>
        <td><?= $ri <= 15 ? htmlspecialchars($questions[$ri]) : '' ?></td>
        <td class="<?= $rv !== null ? scoreClass($rv) : 'sc' ?>">
          <?= $rv !== null ? number_format($rv, 2) : '' ?>
        </td>
      </tr>
    <?php endfor; ?>

    <!-- Total row -->
    <tr class="total-row">
      <td colspan="2" class="label">Total Score</td>
      <td><?= number_format($total, 2) ?> / <?= $maxTotal ?></td>
      <td colspan="2" class="label">Overall Performance</td>
      <td><?= $percent ?>%</td>
    </tr>
    </tbody>
  </table>

  <p class="footer-note">
    Score colour guide: &nbsp;
    <span style="color:#166534;font-weight:bold;">■ ≥ 4.0 Good</span> &nbsp;
    <span style="color:#92400e;font-weight:bold;">■ ≥ 3.0 Average</span> &nbsp;
    <span style="color:#991b1b;font-weight:bold;">■ &lt; 3.0 Needs Improvement</span>
  </p>

</div>
</body>
</html>