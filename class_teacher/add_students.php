<?php
session_start();
include "../config/db.php";

/* ── ACCESS CONTROL ── */
if (!isset($_SESSION['role'], $_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

/* ── CHECK CLASS TEACHER ── */
$classQuery = mysqli_query($conn, "SELECT class FROM class_teacher WHERE teacher_id='$user_id'");
$classRow   = mysqli_fetch_assoc($classQuery);

if (!$classRow) {
    die("<h3 style='text-align:center;color:red;'>Access Denied</h3>
         <p style='text-align:center;'>You are not assigned as a Class Teacher.</p>");
}

$class   = $classRow['class'];
$success = "";
$error   = "";

/* ── MANUAL ADD STUDENT ── */
if (isset($_POST['add_student'])) {
    $roll_no = mysqli_real_escape_string($conn, $_POST['roll_no']);
    $name    = mysqli_real_escape_string($conn, $_POST['name']);
    $check   = mysqli_query($conn, "SELECT student_id FROM students WHERE roll_no='$roll_no'");
    if (mysqli_num_rows($check) > 0) {
        $error = "Student with this Roll No already exists.";
    } else {
        mysqli_query($conn, "INSERT INTO students (roll_no, name, class) VALUES ('$roll_no', '$name', '$class')");
        $success = "Student added successfully!";
    }
}

/* ── DELETE STUDENT ── */
if (isset($_POST['delete_student'])) {
    $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
    mysqli_query($conn, "DELETE FROM students WHERE student_id='$student_id'");
    $success = "Student deleted successfully.";
}

/* ── CSV UPLOAD ── */
if (isset($_POST['upload_csv'])) {
    if ($_FILES['csv']['error'] === 0) {
        $file    = fopen($_FILES['csv']['tmp_name'], "r");
        fgetcsv($file);
        $added   = 0;
        $skipped = 0;
        while (($row = fgetcsv($file)) !== false) {
            $roll_no = mysqli_real_escape_string($conn, $row[0]);
            $name    = mysqli_real_escape_string($conn, $row[1]);
            $check   = mysqli_query($conn, "SELECT student_id FROM students WHERE roll_no='$roll_no'");
            if (mysqli_num_rows($check) === 0) {
                mysqli_query($conn, "INSERT INTO students (roll_no, name, class) VALUES ('$roll_no', '$name', '$class')");
                $added++;
            } else {
                $skipped++;
            }
        }
        fclose($file);
        $success = "$added students added successfully. $skipped duplicates skipped.";
    } else {
        $error = "CSV upload failed.";
    }
}

/* ── FETCH STUDENTS ── */
$studentsQuery = mysqli_query($conn,
    "SELECT student_id, roll_no, name FROM students WHERE class='$class' ORDER BY roll_no");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Students | Feedback System</title>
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
  --shadow-lg:  0 12px 48px rgba(0,0,0,.1);
}

html { scroll-behavior:smooth; }

body {
  font-family:'Nunito',sans-serif;
  background:var(--amber-bg);
  color:var(--text);
  min-height:100vh;
}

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
.nav-logo img { height:50px; width:auto; object-fit:contain; display:block; }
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
.page { max-width:980px; margin:0 auto; padding:48px 24px 80px; }

/* ── Page header ── */
.page-header { margin-bottom:36px; opacity:0; animation:fadeUp .6s ease .1s forwards; }
.breadcrumb {
  font-size:12.5px; font-weight:600; color:var(--sub);
  letter-spacing:.5px; text-transform:uppercase;
  margin-bottom:8px; display:flex; align-items:center; gap:6px;
}
.breadcrumb span { color:var(--amber-dk); }
.page-header h1 {
  font-family:'Fraunces',serif; font-size:32px;
  font-weight:600; color:var(--text); line-height:1.2;
}
.class-badge {
  display:inline-flex; align-items:center; gap:6px; margin-top:10px;
  background:var(--amber-lt); color:var(--brown);
  font-size:13px; font-weight:700; padding:5px 14px;
  border-radius:20px; border:1px solid rgba(245,158,11,.3);
}

/* ── Alerts ── */
.alert {
  display:flex; align-items:center; gap:10px;
  padding:14px 18px; border-radius:14px;
  font-size:14px; font-weight:600; margin-bottom:28px;
  animation:slideIn .4s ease;
}
.alert svg { flex-shrink:0; }
.alert.success { background:#F0FDF4; color:#15803D; border:1px solid #BBF7D0; }
.alert.error   { background:#FFF1F2; color:#BE123C; border:1px solid #FECDD3; }

@keyframes slideIn {
  from { opacity:0; transform:translateY(-10px); }
  to   { opacity:1; transform:translateY(0); }
}

/* ── Grid ── */
.grid { display:grid; grid-template-columns:1fr 1fr; gap:22px; }
.grid .full { grid-column:1 / -1; }

/* ── Card ── */
.card {
  background:var(--white); border-radius:20px;
  border:1px solid var(--border); padding:28px 28px 24px;
  box-shadow:var(--shadow); opacity:0;
  animation:fadeUp .6s ease forwards;
  transition:box-shadow .25s, transform .25s;
}
.card:hover { box-shadow:var(--shadow-lg); transform:translateY(-2px); }
.card:nth-child(1) { animation-delay:.18s; }
.card:nth-child(2) { animation-delay:.26s; }
.card:nth-child(3) { animation-delay:.34s; }

.card-head {
  display:flex; align-items:center; gap:12px;
  margin-bottom:22px; padding-bottom:16px;
  border-bottom:1px solid var(--border);
}
.card-icon {
  width:40px; height:40px; border-radius:12px;
  background:var(--amber-pale); border:1px solid rgba(245,158,11,.2);
  display:flex; align-items:center; justify-content:center;
  flex-shrink:0; color:var(--amber-dk);
}
.card-head h3 {
  font-family:'Fraunces',serif; font-size:17px;
  font-weight:600; color:var(--text); line-height:1.2;
}
.card-head p { font-size:12.5px; color:var(--sub); font-weight:400; margin-top:2px; }

/* ── Form elements ── */
.form-group { margin-bottom:16px; }
.form-group label {
  display:block; font-size:12.5px; font-weight:700;
  color:var(--sub); letter-spacing:.4px; text-transform:uppercase; margin-bottom:7px;
}
.input-wrap { position:relative; }
.input-wrap .ico {
  position:absolute; left:14px; top:50%;
  transform:translateY(-50%); color:#C4BFBC;
  pointer-events:none; display:flex; transition:color .2s;
}
.input-wrap input,
.input-wrap select {
  width:100%; padding:12px 16px 12px 42px;
  border:1.5px solid var(--border); border-radius:12px;
  font-family:'Nunito',sans-serif; font-size:14px;
  color:var(--text); background:#FAFAF9; outline:none;
  transition:border-color .25s, box-shadow .25s, background .25s;
  appearance:none; -webkit-appearance:none;
}
.input-wrap input::placeholder { color:#C4BFBC; }
.input-wrap input:focus,
.input-wrap select:focus {
  border-color:var(--amber); background:var(--white);
  box-shadow:0 0 0 4px rgba(245,158,11,.12);
}
.input-wrap input:focus ~ .ico,
.input-wrap select:focus ~ .ico { color:var(--amber-dk); }

/* file upload */
.file-label {
  display:flex; align-items:center; gap:12px;
  padding:14px 18px;
  border:1.5px dashed rgba(245,158,11,.4);
  border-radius:12px; background:var(--amber-pale);
  cursor:pointer; transition:border-color .2s, background .2s;
}
.file-label:hover { border-color:var(--amber); background:#FEF3C7; }
.file-label span { font-size:13.5px; color:var(--brown-md); font-weight:600; }
.file-label input[type=file] { display:none; }
.file-name { font-size:12px; color:var(--sub); margin-top:6px; padding-left:2px; }

/* csv preview */
.csv-preview { background:#1C1917; border-radius:12px; padding:16px 18px; }
.csv-preview .csv-hdr {
  font-size:11px; font-weight:700; letter-spacing:1px;
  text-transform:uppercase; color:#A8A29E; margin-bottom:8px;
}
.csv-preview pre {
  font-family:'Courier New',monospace; font-size:13px;
  color:#FDE68A; line-height:1.7; overflow-x:auto;
  background:none; padding:0; border:none;
}
.csv-preview pre .dim { color:#57534E; }

/* ── Buttons ── */
.btn {
  display:inline-flex; align-items:center; justify-content:center;
  gap:8px; padding:11px 24px; border-radius:12px; border:none;
  font-family:'Nunito',sans-serif; font-size:14px; font-weight:700;
  cursor:pointer; position:relative; overflow:hidden;
  transition:transform .2s, box-shadow .2s; width:100%; margin-top:4px;
}
.btn-primary {
  background:linear-gradient(135deg, var(--amber) 0%, var(--amber-dk) 100%);
  color:#fff; box-shadow:0 4px 16px rgba(245,158,11,.3);
}
.btn-primary:hover { transform:translateY(-2px); box-shadow:0 8px 28px rgba(245,158,11,.42); }
.btn-danger {
  background:linear-gradient(135deg,#FB7185 0%,#BE123C 100%);
  color:#fff; box-shadow:0 4px 16px rgba(190,18,60,.2);
}
.btn-danger:hover { transform:translateY(-2px); box-shadow:0 8px 28px rgba(190,18,60,.32); }
.btn:active { transform:translateY(0) !important; }
.btn::before {
  content:""; position:absolute; top:0; left:-80%;
  width:50%; height:100%;
  background:linear-gradient(120deg,transparent,rgba(255,255,255,.22),transparent);
  transition:left .5s ease;
}
.btn:hover::before { left:150%; }

.ripple {
  position:absolute; border-radius:50%;
  background:rgba(255,255,255,.28);
  transform:scale(0); animation:rpl .55s linear; pointer-events:none;
}
@keyframes rpl { to { transform:scale(4); opacity:0; } }

@keyframes fadeUp {
  from { opacity:0; transform:translateY(18px); }
  to   { opacity:1; transform:translateY(0); }
}

@media(max-width:700px){
  .navbar { padding:0 20px; }
  .page { padding:32px 16px 60px; }
  .grid { grid-template-columns:1fr; }
  .grid .full { grid-column:1; }
  .page-header h1 { font-size:26px; }
  .csv-inner { grid-template-columns:1fr !important; }
}
</style>
</head>
<body>

<!-- Navbar -->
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

  <!-- Header -->
  <div class="page-header">
    <div class="breadcrumb">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
      Dashboard
      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
      <span>Manage Students</span>
    </div>
    <h1>Manage Students</h1>
    <div class="class-badge">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Class: <?php echo htmlspecialchars($class); ?>
    </div>
  </div>

  <!-- Alerts -->
  <?php if ($success): ?>
  <div class="alert success">
    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
    <?php echo htmlspecialchars($success); ?>
  </div>
  <?php endif; ?>

  <?php if ($error): ?>
  <div class="alert error">
    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <?php echo htmlspecialchars($error); ?>
  </div>
  <?php endif; ?>

  <div class="grid">

    <!-- Add Student -->
    <div class="card">
      <div class="card-head">
        <div class="card-icon">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
        </div>
        <div>
          <h3>Add Student</h3>
          <p>Manually enter a student's details</p>
        </div>
      </div>

      <form method="post">
        <div class="form-group">
          <label>Roll Number</label>
          <div class="input-wrap">
            <input type="text" name="roll_no" placeholder="e.g. CS2024001" required autocomplete="off">
            <span class="ico">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>
            </span>
          </div>
        </div>
        <div class="form-group">
          <label>Student Name</label>
          <div class="input-wrap">
            <input type="text" name="name" placeholder="Full name" required>
            <span class="ico">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </span>
          </div>
        </div>
        <button type="submit" name="add_student" class="btn btn-primary">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Add Student
        </button>
      </form>
    </div>

    <!-- Delete Student -->
    <div class="card">
      <div class="card-head">
        <div class="card-icon" style="background:#FFF1F2;border-color:rgba(190,18,60,.15);color:#BE123C;">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="17" y1="11" x2="23" y2="11"/></svg>
        </div>
        <div>
          <h3>Delete Student</h3>
          <p>Remove a student from the class</p>
        </div>
      </div>

      <form method="post" onsubmit="return confirm('Are you sure you want to delete this student?')">
        <div class="form-group">
          <label>Select Student</label>
          <div class="input-wrap">
            <select name="student_id" required>
              <option value="">— Select a student —</option>
              <?php while ($s = mysqli_fetch_assoc($studentsQuery)): ?>
              <option value="<?php echo $s['student_id']; ?>">
                <?php echo htmlspecialchars($s['roll_no'] . ' — ' . $s['name']); ?>
              </option>
              <?php endwhile; ?>
            </select>
            <span class="ico">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </span>
          </div>
        </div>
        <div style="height:16px;"></div>
        <button type="submit" name="delete_student" class="btn btn-danger">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
          Delete Student
        </button>
      </form>
    </div>

    <!-- CSV Upload -->
    <div class="card full">
      <div class="card-head">
        <div class="card-icon">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg>
        </div>
        <div>
          <h3>Bulk Import via CSV</h3>
          <p>Upload multiple students at once using a CSV file</p>
        </div>
      </div>

      <div class="csv-inner" style="display:grid;grid-template-columns:1fr 1fr;gap:28px;align-items:start;">
        <form method="post" enctype="multipart/form-data">
          <div class="form-group">
            <label>Select CSV File</label>
            <label class="file-label" for="csvFile">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#D97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
              <span id="fileLabel">Choose CSV file to upload</span>
              <input type="file" id="csvFile" name="csv" accept=".csv" required onchange="updateFileName(this)">
            </label>
            <div class="file-name" id="fileName">No file selected</div>
          </div>
          <button type="submit" name="upload_csv" class="btn btn-primary">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg>
            Upload & Import
          </button>
        </form>

        <div>
          <div class="csv-preview">
            <div class="csv-hdr">Expected CSV format</div>
            <pre><span class="dim">roll_no,name</span>
CS101,Aman Patil
CS102,Rahul Deshmukh
CS103,Neha Kulkarni</pre>
          </div>
        </div>
      </div>
    </div>

  </div><!-- /grid -->
</div><!-- /page -->

<script>
function updateFileName(input) {
  const lbl = document.getElementById('fileLabel');
  const nm  = document.getElementById('fileName');
  if (input.files.length > 0) {
    lbl.textContent = input.files[0].name;
    nm.textContent  = (input.files[0].size / 1024).toFixed(1) + ' KB';
  }
}

document.querySelectorAll('.btn').forEach(function(btn) {
  btn.addEventListener('click', function(e) {
    const r    = document.createElement('span');
    const rect = this.getBoundingClientRect();
    const s    = Math.max(rect.width, rect.height);
    r.className = 'ripple';
    r.style.cssText = 'width:'+s+'px;height:'+s+'px;left:'+(e.clientX-rect.left-s/2)+'px;top:'+(e.clientY-rect.top-s/2)+'px;';
    this.appendChild(r);
    r.addEventListener('animationend', function(){ r.remove(); });
  });
});
</script>
</body>
</html>