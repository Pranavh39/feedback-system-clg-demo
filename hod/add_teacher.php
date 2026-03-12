<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'hod') {
    header("Location: ../login.php");
    exit;
}

$msg     = "";
$msgType = "";

/* DELETE TEACHER */
if (isset($_POST['delete_teacher'])) {
    $teacher_id = intval($_POST['teacher_id']);
    mysqli_query($conn, "DELETE FROM users WHERE id='$teacher_id' AND role='teacher'");
    $msg     = "Teacher deleted successfully.";
    $msgType = "success";
}

/* MANUAL ADD TEACHER */
if (isset($_POST['add_teacher'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    mysqli_query($conn,
        "INSERT IGNORE INTO users (username, password, role)
         VALUES ('$username', '$password', 'teacher')"
    );
    $msg     = "Teacher added successfully.";
    $msgType = "success";
}

/* CSV UPLOAD */
if (isset($_POST['upload_csv'])) {
    if ($_FILES['csv']['error'] === 0) {
        $file     = fopen($_FILES['csv']['tmp_name'], "r");
        fgetcsv($file);
        $imported = 0;
        while (($row = fgetcsv($file)) !== false) {
            $username = mysqli_real_escape_string($conn, $row[0]);
            $password = mysqli_real_escape_string($conn, $row[1]);
            mysqli_query($conn,
                "INSERT IGNORE INTO users (username, password, role)
                 VALUES ('$username', '$password', 'teacher')"
            );
            $imported++;
        }
        fclose($file);
        $msg     = "$imported teacher(s) uploaded successfully.";
        $msgType = "success";
    } else {
        $msg     = "File upload failed. Please try again.";
        $msgType = "error";
    }
}

/* FETCH TEACHERS */
$teachers     = mysqli_query($conn, "SELECT id, username FROM users WHERE role='teacher' ORDER BY username");
$teacherCount = mysqli_num_rows($teachers);

/* Re-fetch for delete dropdown after any changes */
$teachersForDelete = mysqli_query($conn, "SELECT id, username FROM users WHERE role='teacher' ORDER BY username");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Teachers — HOD Panel</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Lora:wght@600;700&display=swap" rel="stylesheet">

<style>
/* ─── RESET & TOKENS ───────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
  --bg:          #f0ede8;
  --bg2:         #e8e4de;
  --surface:     #fdfcfb;
  --surface2:    #f7f5f2;

  --sidebar-bg:  #1c1e26;
  --sidebar-bg2: #22252f;

  --slate:       #3d5a73;
  --slate-lt:    #e8eef3;
  --slate-dk:    #2c4257;

  --teal:        #2e7d6e;
  --teal-lt:     #e3f0ed;

  --amber:       #b5722a;
  --amber-lt:    #f5ead9;

  --rose:        #8e4a5a;
  --rose-lt:     #f2e5e8;

  --sage:        #4a7a5c;
  --sage-lt:     #e4eeea;

  --text:        #1c1e26;
  --text2:       #4a4e5c;
  --muted:       #8a8f9e;
  --border:      #e2ddd7;
  --border2:     rgba(255,255,255,0.08);

  --success:     #2e7d6e;
  --success-lt:  #e3f0ed;
  --error:       #8e4a5a;
  --error-lt:    #f2e5e8;

  --sidebar-w:   258px;
  --radius:      12px;
  --radius-lg:   18px;
  --shadow-sm:   0 1px 4px rgba(28,30,38,0.06);
  --shadow:      0 4px 20px rgba(28,30,38,0.08);
  --shadow-lg:   0 12px 40px rgba(28,30,38,0.11);
}

html { scroll-behavior: smooth; }

body {
  font-family: "Plus Jakarta Sans", sans-serif;
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  display: flex;
  overflow-x: hidden;
}

/* ─── OVERLAY ──────────────────────────────── */
.overlay {
  display: none;
  position: fixed; inset: 0;
  background: rgba(0,0,0,0.42);
  z-index: 90;
}
.overlay.open { display: block; }

/* ─── SIDEBAR ──────────────────────────────── */
.sidebar {
  width: var(--sidebar-w);
  min-height: 100vh;
  background: var(--sidebar-bg);
  display: flex;
  flex-direction: column;
  position: fixed;
  top: 0; left: 0;
  z-index: 100;
  transition: transform 0.28s cubic-bezier(.4,0,.2,1);
  overflow-y: auto;
  overscroll-behavior: contain;
}

.sidebar-logo {
  padding: 26px 22px 20px;
  border-bottom: 1px solid var(--border2);
  display: flex;
  align-items: center;
  gap: 12px;
}

.sidebar-logo img {
  height: 38px;
  filter: brightness(0) invert(1);
  opacity: 0.9;
}

.sidebar-logo-text {
  font-family: "Lora", serif;
  font-size: 15px;
  font-weight: 700;
  color: #fff;
  line-height: 1.3;
}

.sidebar-logo-text small {
  display: block;
  font-family: "Plus Jakarta Sans", sans-serif;
  font-size: 10px;
  font-weight: 500;
  color: rgba(255,255,255,0.35);
  letter-spacing: 1.4px;
  text-transform: uppercase;
  margin-top: 2px;
}

.sidebar-section {
  padding: 20px 20px 5px;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.8px;
  color: rgba(255,255,255,0.25);
  text-transform: uppercase;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 11px 14px;
  margin: 2px 10px;
  border-radius: 10px;
  color: rgba(255,255,255,0.48);
  text-decoration: none;
  font-size: 13.5px;
  font-weight: 500;
  transition: all 0.18s;
  position: relative;
  -webkit-tap-highlight-color: transparent;
}

.nav-item svg { width: 17px; height: 17px; flex-shrink: 0; }

.nav-item:hover {
  background: rgba(255,255,255,0.06);
  color: rgba(255,255,255,0.85);
}

.nav-item.active {
  background: rgba(61,90,115,0.35);
  color: #fff;
}

.nav-item.active::before {
  content: "";
  position: absolute;
  left: 0; top: 50%; transform: translateY(-50%);
  width: 3px; height: 18px;
  background: #7faecb;
  border-radius: 0 3px 3px 0;
}

.nav-badge {
  margin-left: auto;
  background: rgba(61,90,115,0.6);
  color: #aac8e0;
  font-size: 10px; font-weight: 700;
  padding: 2px 8px; border-radius: 20px;
}

.sidebar-bottom {
  margin-top: auto;
  padding: 16px 10px;
  border-top: 1px solid var(--border2);
}

.logout-btn {
  display: flex; align-items: center; gap: 11px;
  padding: 10px 14px; border-radius: 10px;
  color: #e08080; text-decoration: none;
  font-size: 13.5px; font-weight: 500;
  transition: background 0.18s;
  -webkit-tap-highlight-color: transparent;
}

.logout-btn:hover { background: rgba(200,80,80,0.1); }
.logout-btn svg { width: 17px; height: 17px; }

/* ─── MAIN ─────────────────────────────────── */
.main {
  margin-left: var(--sidebar-w);
  flex: 1;
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  min-width: 0;
}

/* ─── TOPBAR ───────────────────────────────── */
.topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 15px 30px;
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  position: sticky; top: 0; z-index: 50;
  box-shadow: var(--shadow-sm);
  gap: 12px;
}

.topbar-left { display: flex; align-items: center; gap: 13px; min-width: 0; }

.hamburger {
  display: none;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  gap: 4px;
  width: 36px; height: 36px;
  background: var(--surface2);
  border: 1px solid var(--border);
  border-radius: 9px;
  cursor: pointer;
  flex-shrink: 0;
  -webkit-tap-highlight-color: transparent;
  transition: background 0.18s;
}

.hamburger:hover { background: var(--bg2); }

.hamburger span {
  display: block;
  width: 17px; height: 1.5px;
  background: var(--text);
  border-radius: 2px;
  transition: all 0.22s;
  transform-origin: center;
}

.hamburger.open span:nth-child(1) { transform: translateY(5.5px) rotate(45deg); }
.hamburger.open span:nth-child(2) { opacity: 0; }
.hamburger.open span:nth-child(3) { transform: translateY(-5.5px) rotate(-45deg); }

.breadcrumb {
  display: flex; align-items: center;
  gap: 6px; font-size: 13px; color: var(--muted);
}

.breadcrumb a { text-decoration: none; color: var(--muted); transition: color 0.15s; }
.breadcrumb a:hover { color: var(--slate); }
.breadcrumb strong { color: var(--text); font-weight: 600; }
.breadcrumb svg { width: 13px; height: 13px; }

.topbar-right { display: flex; align-items: center; gap: 12px; flex-shrink: 0; }

.topbar-date {
  font-size: 12.5px; color: var(--muted);
  background: var(--surface2);
  padding: 5px 12px; border-radius: 20px;
  border: 1px solid var(--border);
}

.avatar {
  width: 36px; height: 36px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--slate), var(--slate-dk));
  color: #fff;
  display: flex; align-items: center; justify-content: center;
  font-weight: 700; font-size: 12px; flex-shrink: 0;
}

/* ─── PAGE BODY ────────────────────────────── */
.page-body {
  padding: 28px 30px;
  flex: 1; min-width: 0;
}

/* ─── PAGE HEADER ──────────────────────────── */
.page-intro {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  margin-bottom: 26px;
  flex-wrap: wrap;
  gap: 14px;
}

.page-intro-text h1 {
  font-family: "Lora", serif;
  font-size: 22px; font-weight: 700;
  color: var(--text); margin-bottom: 3px;
}

.page-intro-text p { font-size: 13.5px; color: var(--muted); }

.count-pill {
  display: flex; align-items: center; gap: 7px;
  background: var(--surface);
  border: 1px solid var(--border);
  padding: 8px 16px; border-radius: 999px;
  font-size: 13px; font-weight: 600; color: var(--slate);
  box-shadow: var(--shadow-sm);
}

.count-pill svg { width: 15px; height: 15px; }

/* ─── ALERT ────────────────────────────────── */
.alert {
  display: flex; align-items: center; gap: 11px;
  padding: 13px 18px; border-radius: var(--radius);
  font-size: 14px; font-weight: 500;
  margin-bottom: 22px;
}

.alert svg { width: 17px; height: 17px; flex-shrink: 0; }
.alert.success { background: var(--success-lt); color: var(--success); border-left: 3px solid var(--success); }
.alert.error   { background: var(--error-lt);   color: var(--error);   border-left: 3px solid var(--error); }

/* ─── FORM GRID ────────────────────────────── */
.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
  margin-bottom: 20px;
}

/* ─── CARD ─────────────────────────────────── */
.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow-sm);
  overflow: hidden;
  transition: box-shadow 0.22s;
}

.card:hover { box-shadow: var(--shadow); }

.card-head {
  padding: 20px 24px;
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center; gap: 12px;
}

.card-head-icon {
  width: 40px; height: 40px;
  border-radius: 11px;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}

.card-head-icon svg { width: 19px; height: 19px; }
.card-head-icon.slate { background: var(--slate-lt); color: var(--slate); }
.card-head-icon.rose  { background: var(--rose-lt);  color: var(--rose); }
.card-head-icon.teal  { background: var(--teal-lt);  color: var(--teal); }

.card-head-text h3 {
  font-family: "Lora", serif;
  font-size: 15px; font-weight: 700;
  color: var(--text); margin-bottom: 2px;
}

.card-head-text p {
  font-size: 12px; color: var(--muted); margin: 0;
}

.card-body { padding: 22px 24px; }

/* ─── FORM ELEMENTS ────────────────────────── */
.form-group { margin-bottom: 16px; }
.form-group:last-child { margin-bottom: 0; }

label {
  display: block;
  font-size: 12.5px; font-weight: 600;
  color: var(--text2); margin-bottom: 6px;
}

.input-wrap { position: relative; }

.input-icon {
  position: absolute;
  left: 13px; top: 50%;
  transform: translateY(-50%);
  color: var(--muted); pointer-events: none;
}

.input-icon svg { width: 15px; height: 15px; }

input[type="text"],
input[type="password"] {
  width: 100%;
  padding: 11px 13px 11px 40px;
  border: 1.5px solid var(--border);
  border-radius: var(--radius);
  font-family: "Plus Jakarta Sans", sans-serif;
  font-size: 14px; color: var(--text);
  background: var(--bg);
  transition: border-color 0.18s, box-shadow 0.18s, background 0.18s;
}

input[type="text"]:focus,
input[type="password"]:focus {
  outline: none;
  border-color: var(--slate);
  background: var(--surface);
  box-shadow: 0 0 0 3px rgba(61,90,115,0.1);
}

.select-wrap { position: relative; }

.select-wrap::after {
  content: "";
  position: absolute;
  right: 13px; top: 50%;
  transform: translateY(-50%);
  width: 0; height: 0;
  border-left: 5px solid transparent;
  border-right: 5px solid transparent;
  border-top: 5px solid var(--muted);
  pointer-events: none;
}

select {
  width: 100%;
  padding: 11px 36px 11px 13px;
  border: 1.5px solid var(--border);
  border-radius: var(--radius);
  font-family: "Plus Jakarta Sans", sans-serif;
  font-size: 14px; color: var(--text);
  background: var(--bg);
  appearance: none;
  cursor: pointer;
  transition: border-color 0.18s, box-shadow 0.18s;
}

select:focus {
  outline: none;
  border-color: var(--slate);
  background: var(--surface);
  box-shadow: 0 0 0 3px rgba(61,90,115,0.1);
}

/* File drop zone */
.file-drop {
  border: 2px dashed var(--border);
  border-radius: var(--radius);
  padding: 30px 20px;
  text-align: center;
  background: var(--surface2);
  cursor: pointer;
  transition: border-color 0.2s, background 0.2s;
  position: relative;
}

.file-drop:hover, .file-drop.dragover {
  border-color: var(--teal);
  background: var(--teal-lt);
}

.file-drop input[type="file"] {
  position: absolute; inset: 0;
  opacity: 0; cursor: pointer;
  width: 100%; height: 100%; padding: 0;
}

.file-drop-icon {
  width: 44px; height: 44px;
  background: var(--teal-lt);
  border-radius: 12px;
  display: flex; align-items: center; justify-content: center;
  margin: 0 auto 12px; color: var(--teal);
}

.file-drop-icon svg { width: 21px; height: 21px; }
.file-drop-title  { font-size: 14px; font-weight: 600; color: var(--text); margin-bottom: 4px; }
.file-drop-sub    { font-size: 12px; color: var(--muted); }
.file-drop-sub strong { color: var(--teal); }

#file-chosen { font-size: 12px; color: var(--teal); font-weight: 600; margin-top: 8px; display: none; }

/* ─── BUTTONS ───────────────────────────────── */
.btn-row { display: flex; gap: 10px; margin-top: 6px; flex-wrap: wrap; }

.btn {
  display: inline-flex; align-items: center; gap: 7px;
  padding: 10px 22px; border-radius: 999px;
  border: none; font-family: "Plus Jakarta Sans", sans-serif;
  font-size: 13.5px; font-weight: 600;
  cursor: pointer; text-decoration: none;
  transition: transform 0.18s, box-shadow 0.18s, filter 0.18s;
  -webkit-tap-highlight-color: transparent;
}

.btn svg { width: 15px; height: 15px; }

.btn:hover { transform: translateY(-2px); filter: brightness(1.05); }
.btn:active { transform: translateY(0); }

.btn-slate {
  background: linear-gradient(135deg, var(--slate), var(--slate-dk));
  color: #fff;
  box-shadow: 0 4px 14px rgba(61,90,115,0.28);
}

.btn-rose {
  background: linear-gradient(135deg, var(--rose), #7a3d4c);
  color: #fff;
  box-shadow: 0 4px 14px rgba(142,74,90,0.28);
}

.btn-teal {
  background: linear-gradient(135deg, var(--teal), #236b5e);
  color: #fff;
  box-shadow: 0 4px 14px rgba(46,125,110,0.28);
}

.btn-ghost {
  background: var(--surface2);
  color: var(--text2);
  border: 1.5px solid var(--border);
  box-shadow: none;
}

.btn-ghost:hover { background: var(--bg2); filter: none; }

/* ─── CSV HINT ──────────────────────────────── */
.csv-hint {
  margin-top: 18px;
  background: var(--surface2);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 16px;
}

.csv-hint-title {
  display: flex; align-items: center; gap: 6px;
  font-size: 11px; font-weight: 700;
  color: var(--text2); text-transform: uppercase;
  letter-spacing: 0.8px; margin-bottom: 10px;
}

.csv-hint-title svg { width: 13px; height: 13px; color: var(--amber); }

pre {
  background: #1c1e26;
  color: #9cb8ce;
  padding: 14px 16px;
  border-radius: 10px;
  font-size: 12.5px;
  overflow-x: auto;
  font-family: "Courier New", monospace;
  line-height: 1.8;
}

pre .h { color: #7faecb; }
pre .v { color: #a8d5b5; }

/* ─── FULL-WIDTH CSV CARD ───────────────────── */
.card-full { margin-bottom: 20px; }

/* ─── TEACHERS TABLE ────────────────────────── */
.table-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  overflow: hidden;
  box-shadow: var(--shadow-sm);
}

.table-bar {
  padding: 18px 24px;
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center;
  justify-content: space-between; gap: 10px;
}

.table-bar h3 {
  font-family: "Lora", serif;
  font-size: 15px; font-weight: 700; color: var(--text);
}

.tbl-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }

table { width: 100%; border-collapse: collapse; min-width: 400px; }

thead tr { background: var(--surface2); }

th {
  padding: 12px 18px;
  text-align: left;
  font-size: 11px; font-weight: 700;
  letter-spacing: 1px; text-transform: uppercase;
  color: var(--muted); border-bottom: 1px solid var(--border);
}

td {
  padding: 13px 18px;
  font-size: 13.5px;
  border-bottom: 1px solid var(--border);
  color: var(--text);
}

tbody tr:last-child td { border-bottom: none; }
tbody tr { transition: background 0.15s; }
tbody tr:hover { background: var(--surface2); }

.teacher-cell { display: flex; align-items: center; gap: 10px; }

.t-avatar {
  width: 34px; height: 34px;
  border-radius: 9px;
  background: var(--slate-lt);
  color: var(--slate);
  display: flex; align-items: center; justify-content: center;
  font-weight: 700; font-size: 12px; flex-shrink: 0;
}

.t-name { font-weight: 600; }

.empty-state {
  text-align: center; padding: 44px 20px;
  color: var(--muted); font-size: 14px;
}

.empty-state svg {
  width: 38px; height: 38px;
  margin: 0 auto 12px; display: block;
  opacity: 0.25;
}

/* ─── ANIMATIONS ────────────────────────────── */
@keyframes fadeUp {
  from { opacity:0; transform:translateY(14px); }
  to   { opacity:1; transform:translateY(0); }
}

.card     { animation: fadeUp 0.4s ease both; }
.card:nth-child(1) { animation-delay:.04s; }
.card:nth-child(2) { animation-delay:.09s; }
.card-full         { animation: fadeUp 0.4s .14s ease both; }
.table-card        { animation: fadeUp 0.4s .18s ease both; }

/* ─── RESPONSIVE ────────────────────────────── */
@media (max-width: 960px) {
  .form-grid { grid-template-columns: 1fr; }
}

@media (max-width: 768px) {
  .sidebar { transform: translateX(-100%); box-shadow: none; }
  .sidebar.open { transform: translateX(0); box-shadow: 10px 0 40px rgba(0,0,0,0.3); }
  .main { margin-left: 0; }
  .hamburger { display: flex; }
  .topbar { padding: 13px 16px; }
  .topbar-date { display: none; }
  .page-body { padding: 16px; }
  .page-intro { flex-direction: column; align-items: flex-start; }
}

@media (max-width: 480px) {
  .page-body { padding: 12px; }
  .topbar { padding: 11px 13px; }
  .card-body { padding: 18px 16px; }
  .card-head { padding: 16px 18px; }
}
</style>
</head>
<body>

<div class="overlay" id="overlay"></div>

<!-- ════ SIDEBAR ════ -->
<aside class="sidebar" id="sidebar">

  <div class="sidebar-logo">
    <img src="/feedback_system/assets/logo.png" alt="Logo">
    <div class="sidebar-logo-text">
      Feedback System
      <small>HOD Panel</small>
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

  <a href="add_teacher.php" class="nav-item active">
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

<!-- ════ MAIN ════ -->
<div class="main">

  <!-- Topbar -->
  <div class="topbar">
    <div class="topbar-left">
      <button class="hamburger" id="hamburger" aria-label="Toggle menu">
        <span></span><span></span><span></span>
      </button>
      <nav class="breadcrumb">
        <a href="dashboard.php">Dashboard</a>
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M9 5l7 7-7 7"/></svg>
        <strong>Manage Teachers</strong>
      </nav>
    </div>
    <div class="topbar-right">
      <span class="topbar-date" id="js-date"></span>
      <div class="avatar">HD</div>
    </div>
  </div>

  <div class="page-body">

    <!-- Page Header -->
    <div class="page-intro">
      <div class="page-intro-text">
        <h1>Manage Teachers</h1>
        <p>Add, remove, or bulk-import faculty members</p>
      </div>
      <div class="count-pill">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/>
        </svg>
        <?php echo $teacherCount; ?> Teachers
      </div>
    </div>

    <!-- Alert -->
    <?php if ($msg): ?>
    <div class="alert <?php echo $msgType; ?>">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
        <?php if ($msgType === 'success'): ?>
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        <?php else: ?>
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        <?php endif; ?>
      </svg>
      <?php echo htmlspecialchars($msg); ?>
    </div>
    <?php endif; ?>

    <!-- Add & Delete row -->
    <div class="form-grid">

      <!-- Add Teacher -->
      <div class="card">
        <div class="card-head">
          <div class="card-head-icon slate">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
            </svg>
          </div>
          <div class="card-head-text">
            <h3>Add Teacher</h3>
            <p>Create a new faculty account</p>
          </div>
        </div>
        <div class="card-body">
          <form method="post">
            <div class="form-group">
              <label for="username">Username</label>
              <div class="input-wrap">
                <span class="input-icon">
                  <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                  </svg>
                </span>
                <input type="text" id="username" name="username" placeholder="e.g. prof_sharma" required>
              </div>
            </div>
            <div class="form-group">
              <label for="password">Password</label>
              <div class="input-wrap">
                <span class="input-icon">
                  <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                  </svg>
                </span>
                <input type="text" id="password" name="password" placeholder="Set a password" required>
              </div>
            </div>
            <div class="btn-row">
              <button type="submit" name="add_teacher" class="btn btn-slate">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Add Teacher
              </button>
              <button type="reset" class="btn btn-ghost">Clear</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Delete Teacher -->
      <div class="card">
        <div class="card-head">
          <div class="card-head-icon rose">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
            </svg>
          </div>
          <div class="card-head-text">
            <h3>Remove Teacher</h3>
            <p>Permanently delete a faculty account</p>
          </div>
        </div>
        <div class="card-body">
          <form method="post" onsubmit="return confirm('Are you sure you want to delete this teacher? This action cannot be undone.')">
            <div class="form-group">
              <label for="teacher_id">Select Teacher</label>
              <div class="select-wrap">
                <select name="teacher_id" id="teacher_id" required>
                  <option value="">— Choose a teacher —</option>
                  <?php while ($t = mysqli_fetch_assoc($teachersForDelete)): ?>
                    <option value="<?php echo $t['id']; ?>">
                      <?php echo htmlspecialchars($t['username']); ?>
                    </option>
                  <?php endwhile; ?>
                </select>
              </div>
            </div>
            <div style="background:var(--rose-lt);border:1px solid #dfbec6;border-radius:10px;padding:11px 14px;margin-bottom:16px;font-size:12.5px;color:var(--rose);display:flex;align-items:center;gap:8px;">
              <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;flex-shrink:0;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
              </svg>
              This will permanently remove the teacher and all associated data.
            </div>
            <div class="btn-row">
              <button type="submit" name="delete_teacher" class="btn btn-rose">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                Delete Teacher
              </button>
            </div>
          </form>
        </div>
      </div>

    </div><!-- /form-grid -->

    <!-- CSV Upload -->
    <div class="card card-full">
      <div class="card-head">
        <div class="card-head-icon teal">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
          </svg>
        </div>
        <div class="card-head-text">
          <h3>Bulk CSV Upload</h3>
          <p>Import multiple teachers at once from a CSV file</p>
        </div>
      </div>
      <div class="card-body" style="display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:start;">

        <form method="post" enctype="multipart/form-data">
          <div class="form-group">
            <label>Select CSV File</label>
            <div class="file-drop" id="fileDrop">
              <input type="file" name="csv" accept=".csv" required id="csvInput">
              <div class="file-drop-icon">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
              </div>
              <div class="file-drop-title">Drag & drop CSV here</div>
              <div class="file-drop-sub">or click to browse — <strong>.csv only</strong></div>
              <div id="file-chosen"></div>
            </div>
          </div>
          <button type="submit" name="upload_csv" class="btn btn-teal">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
            </svg>
            Upload Teachers
          </button>
        </form>

        <div>
          <div class="csv-hint">
            <div class="csv-hint-title">
              <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
              </svg>
              Expected CSV Format
            </div>
            <pre><span class="h">username,password</span>
<span class="v">prof_sharma,pass123</span>
<span class="v">dr_mehta,secure456</span>
<span class="v">ms_joshi,teach789</span></pre>
          </div>
        </div>

      </div>
    </div>

    <!-- Teachers Table -->
    <div class="table-card">
      <div class="table-bar">
        <h3>All Teachers</h3>
        <span style="font-size:12px;color:var(--muted);"><?php echo $teacherCount; ?> total</span>
      </div>
      <div class="tbl-wrap">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Teacher</th>
              <th>Username</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($teacherCount > 0):
              $n = 0;
              $avatarPairs = [
                ['#e8eef3','#3d5a73'],['#e3f0ed','#2e7d6e'],
                ['#f5ead9','#b5722a'],['#e4eeea','#4a7a5c'],
                ['#f2e5e8','#8e4a5a'],
              ];
              mysqli_data_seek($teachers, 0);
              while ($t = mysqli_fetch_assoc($teachers)):
                $n++;
                $pair = $avatarPairs[($n-1) % count($avatarPairs)];
                $init = strtoupper(substr($t['username'], 0, 2));
            ?>
            <tr>
              <td style="color:var(--muted);font-size:12px;font-weight:600;"><?php echo $n; ?></td>
              <td>
                <div class="teacher-cell">
                  <div class="t-avatar" style="background:<?php echo $pair[0]; ?>;color:<?php echo $pair[1]; ?>;"><?php echo $init; ?></div>
                  <span class="t-name"><?php echo htmlspecialchars($t['username']); ?></span>
                </div>
              </td>
              <td style="color:var(--muted);font-size:13px;"><?php echo htmlspecialchars($t['username']); ?></td>
            </tr>
            <?php endwhile;
            else: ?>
            <tr><td colspan="3">
              <div class="empty-state">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/>
                </svg>
                No teachers added yet.
              </div>
            </td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div><!-- /page-body -->
</div><!-- /main -->

<script>
/* Date */
document.getElementById('js-date').textContent =
  new Date().toLocaleDateString('en-GB', { weekday:'short', day:'2-digit', month:'short', year:'numeric' });

/* File input */
const csvInput = document.getElementById('csvInput');
const fileChosen = document.getElementById('file-chosen');
const fileDrop = document.getElementById('fileDrop');

csvInput.addEventListener('change', () => {
  if (csvInput.files.length > 0) {
    fileChosen.textContent = '✓ ' + csvInput.files[0].name;
    fileChosen.style.display = 'block';
    fileDrop.style.borderColor = 'var(--teal)';
  }
});

fileDrop.addEventListener('dragover', e => { e.preventDefault(); fileDrop.classList.add('dragover'); });
fileDrop.addEventListener('dragleave', () => fileDrop.classList.remove('dragover'));
fileDrop.addEventListener('drop', () => fileDrop.classList.remove('dragover'));

/* Sidebar */
const hamburger = document.getElementById('hamburger');
const sidebar   = document.getElementById('sidebar');
const overlay   = document.getElementById('overlay');

const open  = () => { sidebar.classList.add('open'); overlay.classList.add('open'); hamburger.classList.add('open'); document.body.style.overflow = 'hidden'; };
const close = () => { sidebar.classList.remove('open'); overlay.classList.remove('open'); hamburger.classList.remove('open'); document.body.style.overflow = ''; };

hamburger.addEventListener('click', () => sidebar.classList.contains('open') ? close() : open());
overlay.addEventListener('click', close);
sidebar.querySelectorAll('.nav-item,.logout-btn').forEach(l => l.addEventListener('click', () => { if (window.innerWidth <= 768) close(); }));
window.addEventListener('resize', () => { if (window.innerWidth > 768) close(); });
</script>

</body>
</html>