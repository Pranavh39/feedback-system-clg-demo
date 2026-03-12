<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'hod') {
    header("Location: ../login.php");
    exit;
}

$msg = "";
$msgType = "";

/* -------------------------
   MANUAL ADD SUBJECT
------------------------- */
if (isset($_POST['add_subject'])) {
    $subject_id   = intval($_POST['subject_id']);
    $subject_name = mysqli_real_escape_string($conn, $_POST['subject_name']);
    mysqli_query($conn,
        "INSERT IGNORE INTO subjects (subject_id, subject_name)
         VALUES ('$subject_id', '$subject_name')"
    );
    $msg = "Subject added successfully!";
    $msgType = "success";
}

/* -------------------------
   CSV UPLOAD
------------------------- */
if (isset($_POST['upload_csv'])) {
    if ($_FILES['csv']['error'] === 0) {
        $file = fopen($_FILES['csv']['tmp_name'], "r");
        fgetcsv($file);
        $imported = 0;
        while (($row = fgetcsv($file)) !== false) {
            $subject_id   = intval($row[0]);
            $subject_name = mysqli_real_escape_string($conn, $row[1]);
            mysqli_query($conn,
                "INSERT IGNORE INTO subjects (subject_id, subject_name)
                 VALUES ('$subject_id', '$subject_name')"
            );
            $imported++;
        }
        fclose($file);
        $msg = "$imported subject(s) uploaded successfully!";
        $msgType = "success";
    } else {
        $msg = "File upload failed. Please try again.";
        $msgType = "error";
    }
}

/* Fetch existing subjects */
$subjectsResult = mysqli_query($conn, "SELECT * FROM subjects ORDER BY subject_id ASC");
$subjectCount   = mysqli_num_rows($subjectsResult);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Subjects — HOD Panel</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,300;0,400;0,500;0,700;1,400&family=Syne:wght@600;700;800&display=swap" rel="stylesheet">

<style>
/* ─── RESET & TOKENS ──────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
  /* Slate-warm palette — no neon */
  --bg:       #f4f6fb;
  --bg2:      #eef0f8;
  --surface:  #ffffff;
  --sidebar:  #1e2235;
  --sidebar2: #252a40;

  --indigo:   #4f6af5;
  --indigo-lt:#e8ecff;
  --indigo-dk:#3a52c8;

  --teal:     #2eb8a4;
  --teal-lt:  #e0f7f4;

  --amber:    #e8a832;
  --amber-lt: #fdf3e0;

  --rose:     #e05c75;
  --rose-lt:  #fde8ed;

  --success:  #1ea87e;
  --success-lt:#e1f5ee;

  --text:     #1e2235;
  --text2:    #4b5675;
  --muted:    #8a93b0;
  --border:   #e4e8f2;

  --sidebar-w: 260px;

  --radius-sm: 10px;
  --radius:    16px;
  --radius-lg: 22px;

  --shadow-sm: 0 2px 8px rgba(30,34,53,0.07);
  --shadow:    0 8px 30px rgba(30,34,53,0.09);
  --shadow-lg: 0 20px 60px rgba(30,34,53,0.12);
}

body {
  font-family: "DM Sans", sans-serif;
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  display: flex;
}

/* ─── SIDEBAR ─────────────────────────────── */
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
  padding: 26px 22px 20px;
  border-bottom: 1px solid rgba(255,255,255,0.07);
  display: flex;
  align-items: center;
  gap: 12px;
}

.sidebar-logo img {
  height: 40px;
  filter: brightness(0) invert(1);
}

.sidebar-logo-text {
  font-family: "Syne", sans-serif;
  font-size: 14px;
  font-weight: 700;
  color: #fff;
  line-height: 1.3;
}

.sidebar-logo-text span {
  display: block;
  font-size: 11px;
  font-weight: 600;
  color: rgba(255,255,255,0.4);
  text-transform: uppercase;
  letter-spacing: 1px;
}

.sidebar-section {
  padding: 22px 20px 6px;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.8px;
  color: rgba(255,255,255,0.28);
  text-transform: uppercase;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 11px 16px;
  margin: 2px 10px;
  border-radius: var(--radius-sm);
  color: rgba(255,255,255,0.55);
  text-decoration: none;
  font-size: 14px;
  font-weight: 500;
  transition: all 0.2s;
  position: relative;
}

.nav-item svg { width: 17px; height: 17px; flex-shrink: 0; }

.nav-item:hover { background: rgba(255,255,255,0.07); color: #fff; }

.nav-item.active {
  background: rgba(79,106,245,0.2);
  color: #fff;
}

.nav-item.active::before {
  content: "";
  position: absolute;
  left: 0; top: 50%;
  transform: translateY(-50%);
  width: 3px; height: 18px;
  background: var(--indigo);
  border-radius: 0 4px 4px 0;
}

.sidebar-bottom {
  margin-top: auto;
  padding: 18px 10px;
  border-top: 1px solid rgba(255,255,255,0.06);
}

.logout-btn {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 11px 16px;
  border-radius: var(--radius-sm);
  color: #f87171;
  text-decoration: none;
  font-size: 14px;
  font-weight: 500;
  transition: background 0.2s;
}

.logout-btn:hover { background: rgba(248,113,113,0.1); }
.logout-btn svg { width: 17px; height: 17px; }

/* ─── MAIN ────────────────────────────────── */
.main {
  margin-left: var(--sidebar-w);
  flex: 1;
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}

/* ─── TOPBAR ──────────────────────────────── */
.topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 36px;
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  position: sticky;
  top: 0;
  z-index: 50;
  box-shadow: var(--shadow-sm);
}

.topbar-left { display: flex; align-items: center; gap: 10px; }

.breadcrumb {
  font-size: 13px;
  color: var(--muted);
  display: flex;
  align-items: center;
  gap: 6px;
}

.breadcrumb a { text-decoration: none; color: var(--muted); transition: color 0.2s; }
.breadcrumb a:hover { color: var(--indigo); }
.breadcrumb span { color: var(--text); font-weight: 600; }
.breadcrumb svg { width: 14px; height: 14px; }

.topbar-right { display: flex; align-items: center; gap: 14px; }

.topbar-date { font-size: 13px; color: var(--muted); }

.avatar {
  width: 36px; height: 36px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--indigo), var(--indigo-dk));
  color: #fff;
  display: flex; align-items: center; justify-content: center;
  font-family: "Syne", sans-serif;
  font-weight: 700;
  font-size: 13px;
}

/* ─── PAGE BODY ───────────────────────────── */
.page-body {
  padding: 36px;
  flex: 1;
}

/* ─── PAGE HEADER ─────────────────────────── */
.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 32px;
  flex-wrap: wrap;
  gap: 14px;
}

.page-header-left h1 {
  font-family: "Syne", sans-serif;
  font-size: 26px;
  font-weight: 800;
  color: var(--text);
  margin-bottom: 4px;
}

.page-header-left p {
  font-size: 14px;
  color: var(--muted);
}

.subject-count-pill {
  background: var(--indigo-lt);
  color: var(--indigo);
  font-size: 13px;
  font-weight: 700;
  padding: 8px 20px;
  border-radius: 999px;
  display: flex;
  align-items: center;
  gap: 7px;
}

.subject-count-pill svg { width: 15px; height: 15px; }

/* ─── ALERT ───────────────────────────────── */
.alert {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 20px;
  border-radius: var(--radius-sm);
  font-size: 14px;
  font-weight: 600;
  margin-bottom: 28px;
  animation: slideIn 0.3s ease;
}

.alert svg { width: 18px; height: 18px; flex-shrink: 0; }
.alert.success { background: var(--success-lt); color: var(--success); border-left: 3px solid var(--success); }
.alert.error   { background: var(--rose-lt); color: var(--rose); border-left: 3px solid var(--rose); }

@keyframes slideIn {
  from { opacity:0; transform: translateY(-8px); }
  to   { opacity:1; transform: translateY(0); }
}

/* ─── GRID ────────────────────────────────── */
.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 24px;
  margin-bottom: 30px;
}

/* ─── CARD ────────────────────────────────── */
.card {
  background: var(--surface);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow);
  overflow: hidden;
  border: 1px solid var(--border);
  transition: box-shadow 0.25s;
}

.card:hover { box-shadow: var(--shadow-lg); }

.card-head {
  padding: 22px 28px;
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  gap: 14px;
}

.card-head-icon {
  width: 42px; height: 42px;
  border-radius: 12px;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}

.card-head-icon svg { width: 20px; height: 20px; }

.card-head-icon.blue  { background: var(--indigo-lt); color: var(--indigo); }
.card-head-icon.teal  { background: var(--teal-lt);   color: var(--teal); }

.card-head-text h3 {
  font-family: "Syne", sans-serif;
  font-size: 16px;
  font-weight: 700;
  color: var(--text);
  margin-bottom: 2px;
}

.card-head-text p {
  font-size: 12px;
  color: var(--muted);
  margin: 0;
}

.card-body { padding: 28px; }

/* ─── FORM ELEMENTS ───────────────────────── */
.form-group { margin-bottom: 20px; }
.form-group:last-child { margin-bottom: 0; }

label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: var(--text2);
  margin-bottom: 7px;
}

.input-wrap { position: relative; }

.input-icon {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--muted);
  pointer-events: none;
}

.input-icon svg { width: 16px; height: 16px; }

input[type="text"],
input[type="number"] {
  width: 100%;
  padding: 12px 14px 12px 42px;
  border: 1.5px solid var(--border);
  border-radius: var(--radius-sm);
  font-family: "DM Sans", sans-serif;
  font-size: 14px;
  color: var(--text);
  background: var(--bg);
  transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
}

input[type="text"]:focus,
input[type="number"]:focus {
  outline: none;
  border-color: var(--indigo);
  background: #fff;
  box-shadow: 0 0 0 4px rgba(79,106,245,0.1);
}

/* File upload custom */
.file-drop {
  border: 2px dashed var(--border);
  border-radius: var(--radius-sm);
  padding: 36px 20px;
  text-align: center;
  background: var(--bg);
  cursor: pointer;
  transition: border-color 0.2s, background 0.2s;
  position: relative;
}

.file-drop:hover, .file-drop.dragover {
  border-color: var(--teal);
  background: var(--teal-lt);
}

.file-drop input[type="file"] {
  position: absolute;
  inset: 0;
  opacity: 0;
  cursor: pointer;
  width: 100%;
  height: 100%;
  padding: 0;
}

.file-drop-icon {
  width: 48px; height: 48px;
  background: var(--teal-lt);
  border-radius: 14px;
  display: flex; align-items: center; justify-content: center;
  margin: 0 auto 14px;
  color: var(--teal);
}

.file-drop-icon svg { width: 22px; height: 22px; }

.file-drop-title {
  font-size: 15px;
  font-weight: 600;
  color: var(--text);
  margin-bottom: 5px;
}

.file-drop-sub {
  font-size: 12px;
  color: var(--muted);
}

.file-drop-sub strong {
  color: var(--teal);
}

#file-chosen-label {
  font-size: 12px;
  color: var(--teal);
  font-weight: 600;
  margin-top: 10px;
  display: none;
}

/* ─── BUTTONS ─────────────────────────────── */
.btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 12px 28px;
  border-radius: 999px;
  border: none;
  font-family: "DM Sans", sans-serif;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: transform 0.2s, box-shadow 0.2s, filter 0.2s;
  text-decoration: none;
}

.btn svg { width: 16px; height: 16px; }

.btn:hover {
  transform: translateY(-2px);
  filter: brightness(1.05);
}

.btn:active { transform: translateY(0); }

.btn-indigo {
  background: linear-gradient(135deg, var(--indigo), var(--indigo-dk));
  color: #fff;
  box-shadow: 0 6px 20px rgba(79,106,245,0.3);
}

.btn-teal {
  background: linear-gradient(135deg, var(--teal), #1d9d8c);
  color: #fff;
  box-shadow: 0 6px 20px rgba(46,184,164,0.3);
}

.btn-ghost {
  background: var(--bg2);
  color: var(--text2);
  border: 1.5px solid var(--border);
  box-shadow: none;
}

.btn-ghost:hover { background: var(--border); }

/* ─── CSV FORMAT BOX ──────────────────────── */
.csv-hint {
  margin-top: 22px;
  background: var(--bg2);
  border-radius: var(--radius-sm);
  padding: 18px;
  border: 1px solid var(--border);
}

.csv-hint-title {
  display: flex;
  align-items: center;
  gap: 7px;
  font-size: 12px;
  font-weight: 700;
  color: var(--text2);
  margin-bottom: 10px;
  text-transform: uppercase;
  letter-spacing: 0.7px;
}

.csv-hint-title svg { width: 14px; height: 14px; color: var(--amber); }

pre {
  background: #1e2235;
  color: #a5b4fc;
  padding: 16px;
  border-radius: 10px;
  font-size: 13px;
  overflow-x: auto;
  font-family: "Courier New", monospace;
  line-height: 1.7;
}

pre .csv-header { color: #60d4c7; }
pre .csv-val    { color: #f0abfc; }

/* ─── SUBJECTS TABLE ──────────────────────── */
.table-card {
  background: var(--surface);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow);
  border: 1px solid var(--border);
  overflow: hidden;
}

.table-head-bar {
  padding: 20px 28px;
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.table-head-bar h3 {
  font-family: "Syne", sans-serif;
  font-size: 16px;
  font-weight: 700;
}

.tbl-wrap { overflow-x: auto; }

table {
  width: 100%;
  border-collapse: collapse;
}

thead tr { background: #f8f9fe; }

th {
  padding: 13px 20px;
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

tbody tr { transition: background 0.18s; }
tbody tr:hover { background: #f5f7ff; }

.subj-code {
  display: inline-block;
  background: var(--indigo-lt);
  color: var(--indigo);
  font-weight: 700;
  font-size: 12px;
  padding: 4px 12px;
  border-radius: 6px;
  letter-spacing: 0.5px;
}

.subj-name { font-weight: 500; }

.empty-state {
  text-align: center;
  padding: 50px 20px;
  color: var(--muted);
}

.empty-state svg {
  width: 42px; height: 42px;
  margin-bottom: 14px;
  opacity: 0.3;
}

/* ─── RESPONSIVE ──────────────────────────── */
@media (max-width: 900px) {
  .form-grid { grid-template-columns: 1fr; }
}

@media (max-width: 768px) {
  .sidebar { transform: translateX(-100%); }
  .main { margin-left: 0; }
  .page-body { padding: 20px; }
  .topbar { padding: 14px 20px; }
}

/* ─── ANIMATIONS ──────────────────────────── */
@keyframes fadeUp {
  from { opacity:0; transform: translateY(18px); }
  to   { opacity:1; transform: translateY(0); }
}

.card:nth-child(1) { animation: fadeUp 0.45s 0.05s ease both; }
.card:nth-child(2) { animation: fadeUp 0.45s 0.12s ease both; }
.table-card        { animation: fadeUp 0.45s 0.2s ease both; }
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

  <a href="assign_class_teacher.php" class="nav-item">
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

  <a href="add_subject.php" class="nav-item active">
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
    <div class="topbar-left">
      <nav class="breadcrumb">
        <a href="dashboard.php">Dashboard</a>
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M9 5l7 7-7 7"/></svg>
        <span>Add Subjects</span>
      </nav>
    </div>
    <div class="topbar-right">
      <span class="topbar-date" id="js-date"></span>
      <div class="avatar">HD</div>
    </div>
  </div>

  <!-- Page Body -->
  <div class="page-body">

    <!-- Page Header -->
    <div class="page-header">
      <div class="page-header-left">
        <h1>Add Subjects</h1>
        <p>Manage department subjects manually or via bulk CSV upload</p>
      </div>
      <div class="subject-count-pill">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
        </svg>
        <?php echo $subjectCount; ?> Subjects in System
      </div>
    </div>

    <!-- Alert -->
    <?php if ($msg): ?>
    <div class="alert <?php echo $msgType; ?>">
      <?php if ($msgType === 'success'): ?>
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
      <?php else: ?>
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
      <?php endif; ?>
      <?php echo htmlspecialchars($msg); ?>
    </div>
    <?php endif; ?>

    <!-- ── Forms Grid ── -->
    <div class="form-grid">

      <!-- Manual Add -->
      <div class="card">
        <div class="card-head">
          <div class="card-head-icon blue">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
          </div>
          <div class="card-head-text">
            <h3>Add Manually</h3>
            <p>Enter subject details one at a time</p>
          </div>
        </div>
        <div class="card-body">
          <form method="post">

            <div class="form-group">
              <label for="subject_id">Subject Code</label>
              <div class="input-wrap">
                <span class="input-icon">
                  <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/>
                  </svg>
                </span>
                <input type="number" id="subject_id" name="subject_id" placeholder="e.g. 301" required>
              </div>
            </div>

            <div class="form-group">
              <label for="subject_name">Subject Name</label>
              <div class="input-wrap">
                <span class="input-icon">
                  <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                  </svg>
                </span>
                <input type="text" id="subject_name" name="subject_name" placeholder="e.g. Database Management" required>
              </div>
            </div>

            <div style="display:flex; gap:10px; margin-top:8px;">
              <button type="submit" name="add_subject" class="btn btn-indigo">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Add Subject
              </button>
              <button type="reset" class="btn btn-ghost">Clear</button>
            </div>

          </form>
        </div>
      </div>

      <!-- CSV Upload -->
      <div class="card">
        <div class="card-head">
          <div class="card-head-icon teal">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
            </svg>
          </div>
          <div class="card-head-text">
            <h3>Bulk CSV Upload</h3>
            <p>Import multiple subjects at once</p>
          </div>
        </div>
        <div class="card-body">
          <form method="post" enctype="multipart/form-data">

            <div class="form-group">
              <label>Select CSV File</label>
              <div class="file-drop" id="fileDrop">
                <input type="file" name="csv" accept=".csv" required id="csvFileInput">
                <div class="file-drop-icon">
                  <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                  </svg>
                </div>
                <div class="file-drop-title">Drag & drop your CSV here</div>
                <div class="file-drop-sub">or click to browse — <strong>.csv files only</strong></div>
                <div id="file-chosen-label"></div>
              </div>
            </div>

            <button type="submit" name="upload_csv" class="btn btn-teal" style="margin-top:4px;">
              <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
              </svg>
              Upload Subjects
            </button>

            <div class="csv-hint">
              <div class="csv-hint-title">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Expected CSV Format
              </div>
              <pre><span class="csv-header">subject_id,subject_name</span>
<span class="csv-val">301,DBMS</span>
<span class="csv-val">302,Operating Systems</span>
<span class="csv-val">303,Computer Networks</span></pre>
            </div>

          </form>
        </div>
      </div>

    </div><!-- /form-grid -->

    <!-- ── Subjects Table ── -->
    <div class="table-card">
      <div class="table-head-bar">
        <h3>All Subjects</h3>
        <span style="font-size:13px;color:var(--muted);"><?php echo $subjectCount; ?> total</span>
      </div>
      <div class="tbl-wrap">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Subject Code</th>
              <th>Subject Name</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($subjectCount > 0):
              $rowNum = 0;
              while ($sub = mysqli_fetch_assoc($subjectsResult)):
                $rowNum++;
            ?>
            <tr>
              <td style="color:var(--muted);font-size:13px;"><?php echo $rowNum; ?></td>
              <td><span class="subj-code"><?php echo htmlspecialchars($sub['subject_id']); ?></span></td>
              <td class="subj-name"><?php echo htmlspecialchars($sub['subject_name']); ?></td>
            </tr>
            <?php endwhile;
            else: ?>
            <tr>
              <td colspan="3">
                <div class="empty-state">
                  <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                  <p>No subjects added yet. Use the forms above to get started.</p>
                </div>
              </td>
            </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div><!-- /page-body -->
</div><!-- /main -->

<script>
/* Live date */
document.getElementById('js-date').textContent =
  new Date().toLocaleDateString('en-GB', { weekday:'short', day:'2-digit', month:'short', year:'numeric' });

/* File input label */
const csvInput = document.getElementById('csvFileInput');
const fileLabel = document.getElementById('file-chosen-label');
const fileDrop  = document.getElementById('fileDrop');

csvInput.addEventListener('change', () => {
  if (csvInput.files.length > 0) {
    fileLabel.textContent = '✓ ' + csvInput.files[0].name;
    fileLabel.style.display = 'block';
    fileDrop.style.borderColor = 'var(--teal)';
  }
});

/* Drag & drop visual */
fileDrop.addEventListener('dragover', e => { e.preventDefault(); fileDrop.classList.add('dragover'); });
fileDrop.addEventListener('dragleave', () => fileDrop.classList.remove('dragover'));
fileDrop.addEventListener('drop', e => { fileDrop.classList.remove('dragover'); });
</script>

</body>
</html>