<?php
session_start();
include "../config/db.php";

/* ACCESS CONTROL */
if (!isset($_SESSION['role'], $_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user_id'];

/* CHECK CLASS TEACHER */
$classQuery = mysqli_query(
    $conn,
    "SELECT class FROM class_teacher WHERE teacher_id='$teacher_id'"
);
$classRow = mysqli_fetch_assoc($classQuery);

if (!$classRow) {
    die("<h2 style='text-align:center;color:red;'>Access Denied</h2>");
}

$class = $classRow['class'];

/* FETCH STUDENTS */
$students = mysqli_query(
    $conn,
    "SELECT roll_no, name
     FROM students
     WHERE class='$class'
     ORDER BY roll_no ASC"
);

/* FETCH STUDENTS WHO SUBMITTED FEEDBACK (new — read-only, no logic change) */
$submittedQuery = mysqli_query(
    $conn,
    "SELECT DISTINCT s.roll_no
     FROM feedback f
     JOIN students s ON f.student_id = s.student_id
     WHERE s.class = '$class'"
);
$submittedRolls = [];
while ($r = mysqli_fetch_assoc($submittedQuery)) {
    $submittedRolls[] = $r['roll_no'];
}

$totalStudents  = mysqli_num_rows($students);
$totalSubmitted = count($submittedRolls);
$totalPending   = $totalStudents - $totalSubmitted;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student List | Feedback System</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;1,9..144,400&display=swap" rel="stylesheet">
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
  --shadow-lg:  0 16px 48px rgba(0,0,0,.11);
}

html { scroll-behavior:smooth; }
body { font-family:'Nunito',sans-serif; background:var(--amber-bg); color:var(--text); min-height:100vh; }

/* ── Navbar ── */
.navbar {
  position:sticky; top:0; z-index:100;
  display:flex; align-items:center; justify-content:space-between;
  padding:0 40px; height:72px;
  background:rgba(255,255,255,.88);
  backdrop-filter:blur(18px); -webkit-backdrop-filter:blur(18px);
  border-bottom:1px solid rgba(245,158,11,.18);
  box-shadow:0 2px 16px rgba(0,0,0,.05);
}
.nav-logo img { height:52px; width:auto; object-fit:contain; display:block; }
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
.page { max-width:900px; margin:0 auto; padding:48px 24px 80px; }

/* ── Page header ── */
.page-header {
  margin-bottom:32px;
  opacity:0; animation:fadeUp .6s ease .08s forwards;
}
.breadcrumb {
  display:flex; align-items:center; gap:6px;
  font-size:12.5px; font-weight:600; color:var(--sub);
  letter-spacing:.5px; text-transform:uppercase; margin-bottom:8px;
}
.breadcrumb span { color:var(--amber-dk); }
.page-header h1 {
  font-family:'Fraunces',serif; font-size:30px; font-weight:600;
  color:var(--text); line-height:1.2;
}
.class-badge {
  display:inline-flex; align-items:center; gap:6px; margin-top:10px;
  background:var(--amber-lt); color:var(--brown);
  font-size:13px; font-weight:700; padding:5px 14px;
  border-radius:20px; border:1px solid rgba(245,158,11,.3);
}

/* ── Stat strip ── */
.stats {
  display:grid; grid-template-columns:repeat(3,1fr);
  gap:14px; margin-bottom:24px;
}
.stat {
  background:var(--white); border-radius:16px; border:1px solid var(--border);
  padding:18px 20px; box-shadow:var(--shadow);
  display:flex; align-items:center; gap:13px;
  opacity:0; animation:fadeUp .55s ease forwards;
  transition:box-shadow .22s, transform .22s;
}
.stat:hover { box-shadow:var(--shadow-lg); transform:translateY(-2px); }
.stat:nth-child(1){ animation-delay:.18s; }
.stat:nth-child(2){ animation-delay:.26s; }
.stat:nth-child(3){ animation-delay:.34s; }
.stat-ico {
  width:42px; height:42px; border-radius:12px; flex-shrink:0;
  display:flex; align-items:center; justify-content:center;
}
.si-amber { background:var(--amber-pale); color:var(--amber-dk); border:1px solid rgba(245,158,11,.2); }
.si-green { background:#F0FDF4; color:#15803D; border:1px solid #BBF7D0; }
.si-rose  { background:#FFF1F2; color:#BE123C; border:1px solid #FECDD3; }
.stat-val { font-family:'Fraunces',serif; font-size:24px; font-weight:600; color:var(--text); line-height:1; }
.stat-lbl { font-size:12px; color:var(--sub); font-weight:500; margin-top:3px; }

/* ── Table card ── */
.table-card {
  background:var(--white); border-radius:20px; border:1px solid var(--border);
  overflow:hidden; box-shadow:var(--shadow);
  opacity:0; animation:fadeUp .6s ease .42s forwards;
}

/* ── Table toolbar ── */
.toolbar {
  display:flex; align-items:center; justify-content:space-between;
  padding:20px 24px 16px; border-bottom:1px solid var(--border); gap:12px;
  flex-wrap:wrap;
}
.toolbar-left h3 {
  font-family:'Fraunces',serif; font-size:18px; font-weight:600; color:var(--text);
}
.toolbar-left p { font-size:13px; color:var(--sub); margin-top:2px; }

.search-wrap { position:relative; }
.search-wrap input {
  padding:9px 14px 9px 38px;
  border:1.5px solid var(--border); border-radius:10px;
  font-family:'Nunito',sans-serif; font-size:13.5px;
  color:var(--text); background:#FAFAF9; outline:none;
  transition:border-color .2s, box-shadow .2s; width:220px;
}
.search-wrap input:focus {
  border-color:var(--amber); background:var(--white);
  box-shadow:0 0 0 3px rgba(245,158,11,.12);
}
.search-wrap svg {
  position:absolute; left:11px; top:50%; transform:translateY(-50%);
  color:#C4BFBC; pointer-events:none;
}

/* filter tabs */
.filter-tabs { display:flex; gap:4px; }
.ftab {
  padding:7px 14px; border-radius:8px; border:none;
  font-family:'Nunito',sans-serif; font-size:12.5px; font-weight:700;
  cursor:pointer; background:transparent; color:var(--sub);
  transition:background .18s, color .18s;
}
.ftab:hover { background:var(--amber-pale); color:var(--brown); }
.ftab.active { background:var(--amber-lt); color:var(--brown); }

/* ── Table ── */
.tbl { width:100%; border-collapse:collapse; }
.tbl thead tr { background:linear-gradient(135deg,#92400E,#B45309); }
.tbl thead th {
  padding:12px 18px; font-size:11.5px; font-weight:700;
  color:rgba(255,255,255,.88); letter-spacing:.6px; text-transform:uppercase;
  text-align:left;
}
.tbl tbody tr { border-bottom:1px solid var(--border); transition:background .15s; }
.tbl tbody tr:last-child { border-bottom:none; }
.tbl tbody tr:hover { background:var(--amber-pale); }
.tbl td { padding:13px 18px; font-size:13.5px; color:var(--text); vertical-align:middle; }

/* serial number */
.td-num { color:var(--sub); font-size:12.5px; font-weight:600; width:48px; }

/* roll no */
.td-roll { font-family:'Courier New',monospace; font-size:13px; font-weight:700; color:var(--brown-md); }

/* name */
.td-name { font-weight:600; }

/* feedback status badge */
.fb-done {
  display:inline-flex; align-items:center; gap:5px;
  background:#F0FDF4; color:#15803D; border:1px solid #BBF7D0;
  font-size:12px; font-weight:700; padding:4px 11px; border-radius:20px;
}
.fb-done::before { content:""; width:6px; height:6px; border-radius:50%; background:#22C55E; }

.fb-pending {
  display:inline-flex; align-items:center; gap:5px;
  background:#FAFAF9; color:#78716C; border:1px solid var(--border);
  font-size:12px; font-weight:700; padding:4px 11px; border-radius:20px;
}
.fb-pending::before { content:""; width:6px; height:6px; border-radius:50%; background:#D4D0CC; }

/* empty state */
.empty-row td {
  text-align:center; padding:48px 24px;
  color:var(--sub); font-size:14px; font-weight:500;
}

/* ── Animations ── */
@keyframes fadeUp {
  from { opacity:0; transform:translateY(18px); }
  to   { opacity:1; transform:translateY(0); }
}

/* ── Responsive ── */
@media(max-width:600px){
  .navbar { padding:0 18px; }
  .page   { padding:28px 14px 60px; }
  .stats  { grid-template-columns:1fr 1fr; }
  .stats .stat:nth-child(3){ grid-column:1/-1; }
  .page-header h1 { font-size:24px; }
  .toolbar { flex-direction:column; align-items:flex-start; }
  .search-wrap input { width:100%; }
}
</style>
</head>
<body>

<!-- ── Navbar ── -->
<nav class="navbar">
  <div class="nav-logo">
    <img src="/feedback_system/assets/logo.png" alt="Feedback System">
  </div>
  <ul class="nav-links">
    <li><a href="dashboard.php">Dashboard</a></li>
    <li><a href="../logout.php" class="logout">Logout</a></li>
  </ul>
</nav>

<div class="page">

  <!-- Page header -->
  <div class="page-header">
    <div class="breadcrumb">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
      Dashboard
      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
      <span>Student List</span>
    </div>
    <h1>Student List</h1>
    <div class="class-badge">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
      Class: <?php echo htmlspecialchars($class); ?>
    </div>
  </div>

  <!-- Stats -->
  <div class="stats">

    <div class="stat">
      <div class="stat-ico si-amber">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      </div>
      <div>
        <div class="stat-val"><?php echo $totalStudents; ?></div>
        <div class="stat-lbl">Total Students</div>
      </div>
    </div>

    <div class="stat">
      <div class="stat-ico si-green">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
      </div>
      <div>
        <div class="stat-val"><?php echo $totalSubmitted; ?></div>
        <div class="stat-lbl">Feedback Submitted</div>
      </div>
    </div>

    <div class="stat">
      <div class="stat-ico si-rose">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      </div>
      <div>
        <div class="stat-val"><?php echo $totalPending; ?></div>
        <div class="stat-lbl">Pending</div>
      </div>
    </div>

  </div>

  <!-- Table card -->
  <div class="table-card">

    <div class="toolbar">
      <div class="toolbar-left">
        <h3>All Students</h3>
        <p>Feedback status shown for each student</p>
      </div>
      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <div class="filter-tabs">
          <button class="ftab active" onclick="filterTable('all', this)">All</button>
          <button class="ftab" onclick="filterTable('submitted', this)">Submitted</button>
          <button class="ftab" onclick="filterTable('pending', this)">Pending</button>
        </div>
        <div class="search-wrap">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="text" id="searchInput" placeholder="Search name or roll no…" oninput="searchTable(this.value)">
        </div>
      </div>
    </div>

    <table class="tbl" id="studentTable">
      <thead>
        <tr>
          <th>#</th>
          <th>Roll No</th>
          <th>Student Name</th>
          <th>Feedback Status</th>
        </tr>
      </thead>
      <tbody id="tableBody">

      <?php if ($totalStudents > 0): ?>
        <?php $i = 1; while ($row = mysqli_fetch_assoc($students)): ?>
          <?php $submitted = in_array($row['roll_no'], $submittedRolls); ?>
          <tr data-status="<?php echo $submitted ? 'submitted' : 'pending'; ?>"
              data-roll="<?php echo strtolower(htmlspecialchars($row['roll_no'])); ?>"
              data-name="<?php echo strtolower(htmlspecialchars($row['name'])); ?>">

            <td class="td-num"><?php echo $i++; ?></td>
            <td class="td-roll"><?php echo htmlspecialchars($row['roll_no']); ?></td>
            <td class="td-name"><?php echo htmlspecialchars($row['name']); ?></td>
            <td>
              <?php if ($submitted): ?>
                <span class="fb-done">
                  <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                  Submitted
                </span>
              <?php else: ?>
                <span class="fb-pending">Pending</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr class="empty-row">
          <td colspan="4">No students found in this class.</td>
        </tr>
      <?php endif; ?>

      </tbody>
    </table>

  </div>

</div><!-- /page -->

<script>
var currentFilter = 'all';

function filterTable(status, btn) {
  currentFilter = status;
  document.querySelectorAll('.ftab').forEach(function(b){ b.classList.remove('active'); });
  btn.classList.add('active');
  applyFilters();
}

function searchTable(query) {
  applyFilters(query);
}

function applyFilters(query) {
  query = (query || document.getElementById('searchInput').value).toLowerCase().trim();
  var rows = document.querySelectorAll('#tableBody tr[data-status]');
  rows.forEach(function(row) {
    var matchStatus = (currentFilter === 'all') || (row.dataset.status === currentFilter);
    var matchSearch = !query ||
      row.dataset.roll.includes(query) ||
      row.dataset.name.includes(query);
    row.style.display = (matchStatus && matchSearch) ? '' : 'none';
  });
}
</script>
</body>
</html>