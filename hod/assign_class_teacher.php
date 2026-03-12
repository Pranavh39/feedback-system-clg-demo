<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['role'], $_SESSION['user_id']) || $_SESSION['role'] !== 'hod') {
    header("Location: ../login.php");
    exit;
}

/* FETCH TEACHERS */
$teachersQuery = mysqli_query($conn, "SELECT id, username FROM users WHERE role='teacher'");

/* HANDLE ASSIGNMENT */
$success = "";
$error   = "";

if (isset($_POST['assign'])) {
    $teacher_id = intval($_POST['teacher_id']);
    $class = mysqli_real_escape_string($conn, $_POST['class']);

    if (!$teacher_id || !$class) {
        $error = "Please select both a class and a teacher.";
    } else {
        mysqli_query($conn, "DELETE FROM class_teacher WHERE class='$class'");
        mysqli_query($conn, "INSERT INTO class_teacher (teacher_id, class) VALUES ('$teacher_id', '$class')");
        mysqli_query($conn, "UPDATE users SET is_class_teacher = 1 WHERE id='$teacher_id'");
        $success = "Class teacher assigned successfully for <strong>$class</strong>.";
    }
}

/* FETCH CURRENT ASSIGNMENTS */
$currentAssignments = mysqli_query($conn,
    "SELECT ct.class, u.username
     FROM class_teacher ct
     JOIN users u ON ct.teacher_id = u.id
     ORDER BY ct.class ASC"
);
$assignCount = mysqli_num_rows($currentAssignments);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Assign Class Teacher — HOD Panel</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">

<style>
/* ─── RESET & TOKENS ───────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
  --bg:       #f4f6fb;
  --bg2:      #eef0f8;
  --surface:  #ffffff;
  --sidebar:  #1e2235;

  --indigo:   #4f6af5;
  --indigo-lt:#e8ecff;
  --indigo-dk:#3a52c8;

  --teal:     #2eb8a4;
  --teal-lt:  #e0f7f4;

  --success:  #1ea87e;
  --success-lt:#e1f5ee;
  --error:    #e05c75;
  --error-lt: #fde8ed;

  --text:     #1e2235;
  --text2:    #4b5675;
  --muted:    #8a93b0;
  --border:   #e4e8f2;

  --sidebar-w: 260px;
  --radius:    14px;
  --radius-lg: 20px;
  --shadow:    0 4px 24px rgba(30,34,53,0.08);
  --shadow-lg: 0 12px 40px rgba(30,34,53,0.11);
}

body {
  font-family: "Inter", sans-serif;
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  display: flex;
}

/* ─── SIDEBAR ──────────────────────────────── */
.sidebar {
  width: var(--sidebar-w);
  min-height: 100vh;
  background: var(--sidebar);
  display: flex;
  flex-direction: column;
  position: fixed;
  top: 0; left: 0;
  z-index: 100;
}

.sidebar-logo {
  padding: 24px 20px 18px;
  border-bottom: 1px solid rgba(255,255,255,0.07);
  display: flex;
  align-items: center;
  gap: 11px;
}

.sidebar-logo img {
  height: 40px;
  filter: brightness(0) invert(1);
}

.sidebar-logo-text {
  font-family: "Manrope", sans-serif;
  font-size: 14px;
  font-weight: 700;
  color: #fff;
  line-height: 1.3;
}

.sidebar-logo-text span {
  display: block;
  font-size: 11px;
  font-weight: 600;
  color: rgba(255,255,255,0.35);
  text-transform: uppercase;
  letter-spacing: 1px;
}

.sidebar-section {
  padding: 20px 20px 5px;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.8px;
  color: rgba(255,255,255,0.28);
  text-transform: uppercase;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 10px 14px;
  margin: 2px 10px;
  border-radius: var(--radius);
  color: rgba(255,255,255,0.52);
  text-decoration: none;
  font-size: 14px;
  font-weight: 500;
  transition: all 0.18s;
  position: relative;
}

.nav-item svg { width: 17px; height: 17px; flex-shrink: 0; }

.nav-item:hover { background: rgba(255,255,255,0.07); color: #fff; }

.nav-item.active {
  background: rgba(79,106,245,0.18);
  color: #fff;
}

.nav-item.active::before {
  content: "";
  position: absolute;
  left: 0; top: 50%;
  transform: translateY(-50%);
  width: 3px; height: 18px;
  background: var(--indigo);
  border-radius: 0 3px 3px 0;
}

.sidebar-bottom {
  margin-top: auto;
  padding: 16px 10px;
  border-top: 1px solid rgba(255,255,255,0.06);
}

.logout-btn {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 10px 14px;
  border-radius: var(--radius);
  color: #f87171;
  text-decoration: none;
  font-size: 14px;
  font-weight: 500;
  transition: background 0.18s;
}

.logout-btn:hover { background: rgba(248,113,113,0.1); }
.logout-btn svg { width: 17px; height: 17px; }

/* ─── MAIN ─────────────────────────────────── */
.main {
  margin-left: var(--sidebar-w);
  flex: 1;
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}

/* ─── TOPBAR ───────────────────────────────── */
.topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 15px 34px;
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  position: sticky;
  top: 0;
  z-index: 50;
  box-shadow: 0 1px 6px rgba(30,34,53,0.05);
}

.breadcrumb {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: var(--muted);
}

.breadcrumb a {
  text-decoration: none;
  color: var(--muted);
  transition: color 0.15s;
}

.breadcrumb a:hover { color: var(--indigo); }
.breadcrumb strong { color: var(--text); font-weight: 600; }
.breadcrumb svg { width: 13px; height: 13px; }

.topbar-right {
  display: flex;
  align-items: center;
  gap: 12px;
}

.topbar-date { font-size: 13px; color: var(--muted); }

.avatar {
  width: 34px; height: 34px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--indigo), var(--indigo-dk));
  color: #fff;
  display: flex; align-items: center; justify-content: center;
  font-family: "Manrope", sans-serif;
  font-weight: 700;
  font-size: 12px;
}

/* ─── PAGE BODY ────────────────────────────── */
.page-body {
  padding: 32px 34px;
  flex: 1;
}

/* ─── PAGE HEADER ──────────────────────────── */
.page-header {
  margin-bottom: 26px;
}

.page-header h1 {
  font-family: "Manrope", sans-serif;
  font-size: 22px;
  font-weight: 800;
  color: var(--text);
  margin-bottom: 4px;
}

.page-header p {
  font-size: 14px;
  color: var(--muted);
}

/* ─── ALERT ────────────────────────────────── */
.alert {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 13px 18px;
  border-radius: var(--radius);
  font-size: 14px;
  font-weight: 500;
  margin-bottom: 24px;
}

.alert svg { width: 17px; height: 17px; flex-shrink: 0; }
.alert.success { background: var(--success-lt); color: var(--success); border-left: 3px solid var(--success); }
.alert.error   { background: var(--error-lt);   color: var(--error);   border-left: 3px solid var(--error); }

/* ─── TWO-COL LAYOUT ───────────────────────── */
.two-col {
  display: grid;
  grid-template-columns: 420px 1fr;
  gap: 24px;
  align-items: start;
}

/* ─── CARD ─────────────────────────────────── */
.card {
  background: var(--surface);
  border-radius: var(--radius-lg);
  border: 1px solid var(--border);
  box-shadow: var(--shadow);
  overflow: hidden;
}

.card-head {
  padding: 20px 26px;
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  gap: 13px;
}

.card-head-icon {
  width: 40px; height: 40px;
  border-radius: 11px;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}

.card-head-icon svg { width: 19px; height: 19px; }
.card-head-icon.indigo { background: var(--indigo-lt); color: var(--indigo); }
.card-head-icon.teal   { background: var(--teal-lt);   color: var(--teal); }

.card-head-text h3 {
  font-family: "Manrope", sans-serif;
  font-size: 15px;
  font-weight: 700;
  color: var(--text);
  margin-bottom: 2px;
}

.card-head-text p {
  font-size: 12px;
  color: var(--muted);
  margin: 0;
}

.card-body { padding: 24px 26px; }

/* ─── FORM ─────────────────────────────────── */
.form-group { margin-bottom: 18px; }
.form-group:last-child { margin-bottom: 0; }

label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: var(--text2);
  margin-bottom: 6px;
}

.select-wrap { position: relative; }

.select-wrap svg {
  position: absolute;
  right: 14px;
  top: 50%;
  transform: translateY(-50%);
  width: 15px; height: 15px;
  color: var(--muted);
  pointer-events: none;
}

select {
  width: 100%;
  padding: 11px 38px 11px 14px;
  border: 1.5px solid var(--border);
  border-radius: var(--radius);
  font-family: "Inter", sans-serif;
  font-size: 14px;
  color: var(--text);
  background: var(--bg);
  appearance: none;
  cursor: pointer;
  transition: border-color 0.18s, box-shadow 0.18s;
}

select:focus {
  outline: none;
  border-color: var(--indigo);
  background: #fff;
  box-shadow: 0 0 0 3px rgba(79,106,245,0.12);
}

/* ─── BUTTON ───────────────────────────────── */
.btn {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 11px 26px;
  border-radius: 999px;
  border: none;
  font-family: "Inter", sans-serif;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: transform 0.18s, box-shadow 0.18s, filter 0.18s;
  text-decoration: none;
}

.btn svg { width: 15px; height: 15px; }

.btn:hover {
  transform: translateY(-2px);
  filter: brightness(1.06);
}

.btn-indigo {
  background: linear-gradient(135deg, var(--indigo), var(--indigo-dk));
  color: #fff;
  box-shadow: 0 4px 16px rgba(79,106,245,0.28);
}

/* ─── TABLE ────────────────────────────────── */
.table-head-bar {
  padding: 18px 26px;
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.table-head-bar h3 {
  font-family: "Manrope", sans-serif;
  font-size: 15px;
  font-weight: 700;
}

.count-pill {
  background: var(--indigo-lt);
  color: var(--indigo);
  font-size: 12px;
  font-weight: 700;
  padding: 3px 12px;
  border-radius: 999px;
}

.tbl-wrap { overflow-x: auto; }

table {
  width: 100%;
  border-collapse: collapse;
}

thead tr { background: #f8f9fe; }

th {
  padding: 12px 20px;
  text-align: left;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 1px;
  text-transform: uppercase;
  color: var(--muted);
  border-bottom: 1px solid var(--border);
}

td {
  padding: 14px 20px;
  font-size: 14px;
  border-bottom: 1px solid var(--border);
  color: var(--text);
}

tbody tr:last-child td { border-bottom: none; }
tbody tr { transition: background 0.15s; }
tbody tr:hover { background: #f5f7ff; }

/* Class badge */
.class-badge {
  display: inline-block;
  background: var(--indigo-lt);
  color: var(--indigo);
  font-size: 12px;
  font-weight: 700;
  padding: 4px 12px;
  border-radius: 6px;
  letter-spacing: 0.4px;
}

/* Teacher cell */
.teacher-cell {
  display: flex;
  align-items: center;
  gap: 10px;
}

.t-avatar {
  width: 32px; height: 32px;
  border-radius: 9px;
  background: var(--teal-lt);
  color: var(--teal);
  display: flex; align-items: center; justify-content: center;
  font-family: "Manrope", sans-serif;
  font-weight: 700;
  font-size: 12px;
  flex-shrink: 0;
}

.t-name { font-weight: 500; font-size: 14px; }

/* Empty state */
.empty-state {
  text-align: center;
  padding: 42px 20px;
  color: var(--muted);
  font-size: 14px;
}

.empty-state svg {
  width: 38px; height: 38px;
  margin-bottom: 12px;
  opacity: 0.28;
  display: block;
  margin-inline: auto;
}

/* ─── RESPONSIVE ───────────────────────────── */
@media (max-width: 960px) {
  .two-col { grid-template-columns: 1fr; }
}

@media (max-width: 768px) {
  .sidebar { transform: translateX(-100%); }
  .main { margin-left: 0; }
  .page-body { padding: 20px; }
  .topbar { padding: 13px 18px; }
}

/* ─── FADE-IN ──────────────────────────────── */
@keyframes fadeUp {
  from { opacity:0; transform: translateY(14px); }
  to   { opacity:1; transform: translateY(0); }
}

.card   { animation: fadeUp 0.4s ease both; }
.card:nth-child(2) { animation-delay: 0.07s; }
</style>
</head>

<body>

<!-- ════════ SIDEBAR ════════ -->
<aside class="sidebar">

  <div class="sidebar-logo">
    <img src="/feedback_system/assets/logo.png" alt="Logo">
    <div class="sidebar-logo-text">
      Feedback System
      <span>HOD Panel</span>
    </div>
  </div>

  <div class="sidebar-section">Main</div>

  <a href="dashboard.php" class="nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
      <path d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/>
    </svg>
    Dashboard
  </a>

  <div class="sidebar-section">Management</div>

  <a href="assign_class_teacher.php" class="nav-item active">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
      <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
    </svg>
    Assign Class Teacher
  </a>

  <a href="add_teacher.php" class="nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
      <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
    </svg>
    Add Teacher
  </a>

  <a href="add_subject.php" class="nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
      <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
    </svg>
    Add Subject
  </a>

  <div class="sidebar-section">Reports</div>

  <a href="#" class="nav-item">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
      <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
    </svg>
    Feedback Analytics
  </a>

  <div class="sidebar-bottom">
    <a href="../logout.php" class="logout-btn">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
      </svg>
      Logout
    </a>
  </div>

</aside>

<!-- ════════ MAIN ════════ -->
<div class="main">

  <!-- Topbar -->
  <div class="topbar">
    <nav class="breadcrumb">
      <a href="dashboard.php">Dashboard</a>
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M9 5l7 7-7 7"/></svg>
      <strong>Assign Class Teacher</strong>
    </nav>
    <div class="topbar-right">
      <span class="topbar-date" id="js-date"></span>
      <div class="avatar">HD</div>
    </div>
  </div>

  <!-- Page Body -->
  <div class="page-body">

    <!-- Header -->
    <div class="page-header">
      <h1>Assign Class Teacher</h1>
      <p>Assign a teacher as class teacher for a specific class</p>
    </div>

    <!-- Alerts -->
    <?php if ($success): ?>
    <div class="alert success">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
      </svg>
      <?php echo $success; ?>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert error">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
      </svg>
      <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <!-- Two-col layout -->
    <div class="two-col">

      <!-- Assign Form -->
      <div class="card">
        <div class="card-head">
          <div class="card-head-icon indigo">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/>
            </svg>
          </div>
          <div class="card-head-text">
            <h3>New Assignment</h3>
            <p>Select class and teacher to assign</p>
          </div>
        </div>

        <div class="card-body">
          <form method="post">

            <div class="form-group">
              <label for="class">Select Class</label>
              <div class="select-wrap">
                <select name="class" id="class" required>
                  <option value="">— Choose a class —</option>
                  <option value="FY-CS">FY-CS</option>
                  <option value="SY-CS">SY-CS</option>
                  <option value="TY-CS">TY-CS</option>
                </select>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
              </div>
            </div>

            <div class="form-group">
              <label for="teacher_id">Select Teacher</label>
              <div class="select-wrap">
                <select name="teacher_id" id="teacher_id" required>
                  <option value="">— Choose a teacher —</option>
                  <?php while ($t = mysqli_fetch_assoc($teachersQuery)): ?>
                    <option value="<?php echo $t['id']; ?>">
                      <?php echo htmlspecialchars($t['username']); ?>
                    </option>
                  <?php endwhile; ?>
                </select>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
              </div>
            </div>

            <div style="margin-top:6px;">
              <button type="submit" name="assign" class="btn btn-indigo">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                Assign Class Teacher
              </button>
            </div>

          </form>
        </div>
      </div>

      <!-- Current Assignments Table -->
      <div class="card">
        <div class="table-head-bar">
          <h3>Current Assignments</h3>
          <span class="count-pill"><?php echo $assignCount; ?> assigned</span>
        </div>
        <div class="tbl-wrap">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Class</th>
                <th>Class Teacher</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($assignCount > 0):
                $row = 0;
                while ($a = mysqli_fetch_assoc($currentAssignments)):
                  $row++;
                  $initials = strtoupper(substr($a['username'], 0, 2));
              ?>
              <tr>
                <td style="color:var(--muted);font-size:13px;"><?php echo $row; ?></td>
                <td><span class="class-badge"><?php echo htmlspecialchars($a['class']); ?></span></td>
                <td>
                  <div class="teacher-cell">
                    <div class="t-avatar"><?php echo $initials; ?></div>
                    <span class="t-name"><?php echo htmlspecialchars($a['username']); ?></span>
                  </div>
                </td>
              </tr>
              <?php endwhile;
              else: ?>
              <tr>
                <td colspan="3">
                  <div class="empty-state">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/>
                    </svg>
                    No class teachers assigned yet.
                  </div>
                </td>
              </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div><!-- /two-col -->

  </div><!-- /page-body -->
</div><!-- /main -->

<script>
document.getElementById('js-date').textContent =
  new Date().toLocaleDateString('en-GB', { weekday:'short', day:'2-digit', month:'short', year:'numeric' });
</script>

</body>
</html>