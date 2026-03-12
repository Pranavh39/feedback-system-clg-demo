<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include "../config/db.php";

/* -------------------------
   ACCESS CONTROL
------------------------- */
if (!isset($_SESSION['role'], $_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$teacher_id = $_SESSION['user_id'];

/* -------------------------
   VERIFY CLASS TEACHER
------------------------- */
$classQuery = mysqli_query(
    $conn,
    "SELECT class FROM class_teacher WHERE teacher_id='$teacher_id'"
);

$classRow = mysqli_fetch_assoc($classQuery);
if (!$classRow) {
    die("Access denied. You are not a Class Teacher.");
}

$class  = $classRow['class'];
$msg    = "";
$errors = [];

/* -------------------------
   CSV UPLOAD
------------------------- */
if (isset($_POST['upload_csv'])) {

    if ($_FILES['csv']['error'] === 0) {

        $file = fopen($_FILES['csv']['tmp_name'], "r");
        fgetcsv($file); // skip header

        while (($row = fgetcsv($file)) !== false) {

            $subject_id       = intval($row[0]);
            $teacher_username = mysqli_real_escape_string($conn, $row[1]);

            /* Validate subject */
            $subQ = mysqli_query(
                $conn,
                "SELECT subject_id FROM subjects WHERE subject_id='$subject_id'"
            );
            if (mysqli_num_rows($subQ) === 0) {
                $errors[] = "Invalid subject ID: $subject_id";
                continue;
            }

            /* Validate teacher */
            $teachQ = mysqli_query(
                $conn,
                "SELECT id FROM users WHERE username='$teacher_username' AND role='teacher'"
            );
            if (mysqli_num_rows($teachQ) === 0) {
                $errors[] = "Invalid teacher username: $teacher_username";
                continue;
            }

            $teacher    = mysqli_fetch_assoc($teachQ);
            $faculty_id = $teacher['id'];

            /* Insert / Update allocation */
            mysqli_query(
                $conn,
                "INSERT INTO teacher_allocation (class, subject_id, faculty_id)
                 VALUES ('$class', '$subject_id', '$faculty_id')
                 ON DUPLICATE KEY UPDATE faculty_id='$faculty_id'"
            );
        }

        fclose($file);

        if (!$errors) {
            $msg = "Allocation uploaded successfully for $class!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Upload Allocation CSV | Feedback System</title>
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
.page { max-width:780px; margin:0 auto; padding:48px 24px 80px; }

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

/* ── Alerts ── */
.alert {
  display:flex; align-items:flex-start; gap:10px;
  padding:14px 18px; border-radius:14px;
  font-size:14px; font-weight:600; margin-bottom:26px;
  animation:slideIn .4s ease;
}
.alert svg { flex-shrink:0; margin-top:1px; }
.alert.success { background:#F0FDF4; color:#15803D; border:1px solid #BBF7D0; }
.alert.error   { background:#FFF1F2; color:#BE123C; border:1px solid #FECDD3; }
.alert ul { margin-left:4px; padding-left:14px; font-weight:500; line-height:1.8; }

@keyframes slideIn {
  from { opacity:0; transform:translateY(-10px); }
  to   { opacity:1; transform:translateY(0); }
}

/* ── Cards ── */
.card {
  background:var(--white); border-radius:20px;
  border:1px solid var(--border); padding:32px 32px 28px;
  box-shadow:var(--shadow); margin-bottom:22px;
  opacity:0; animation:fadeUp .6s ease forwards;
  transition:box-shadow .25s, transform .25s;
}
.card:hover { box-shadow:var(--shadow-lg); transform:translateY(-2px); }
.card:nth-child(1) { animation-delay:.2s; }
.card:nth-child(2) { animation-delay:.32s; }

.card-head {
  display:flex; align-items:center; gap:12px;
  margin-bottom:26px; padding-bottom:18px;
  border-bottom:1px solid var(--border);
}
.card-icon {
  width:42px; height:42px; border-radius:12px;
  background:var(--amber-pale); border:1px solid rgba(245,158,11,.2);
  display:flex; align-items:center; justify-content:center;
  flex-shrink:0; color:var(--amber-dk);
}
.card-head h3 { font-family:'Fraunces',serif; font-size:18px; font-weight:600; color:var(--text); }
.card-head p  { font-size:12.5px; color:var(--sub); font-weight:400; margin-top:2px; }

/* ── File upload zone ── */
.file-zone {
  display:flex; align-items:center; gap:14px;
  padding:16px 20px;
  border:1.5px dashed rgba(245,158,11,.4);
  border-radius:12px; background:var(--amber-pale);
  cursor:pointer; transition:border-color .2s, background .2s;
  margin-bottom:6px;
}
.file-zone:hover { border-color:var(--amber); background:#FEF3C7; }
.file-zone span { font-size:14px; font-weight:600; color:var(--brown-md); }
.file-zone input[type=file] { display:none; }

.file-hint { font-size:12px; color:var(--sub); margin-bottom:20px; padding-left:2px; }

/* ── CSV preview block ── */
.csv-preview { background:#1C1917; border-radius:14px; padding:20px 22px; }
.csv-preview .csv-hdr {
  font-size:11px; font-weight:700; letter-spacing:1px;
  text-transform:uppercase; color:#A8A29E; margin-bottom:10px;
}
.csv-preview pre {
  font-family:'Courier New',monospace; font-size:13px;
  color:#FDE68A; line-height:1.8;
  background:none; padding:0; border:none; overflow-x:auto;
}
.csv-preview pre .dim { color:#57534E; }
.csv-preview pre .kw  { color:#86EFAC; }

/* ── Button ── */
.btn {
  display:inline-flex; align-items:center; justify-content:center;
  gap:8px; padding:12px 28px; border-radius:12px; border:none;
  font-family:'Nunito',sans-serif; font-size:14px; font-weight:700;
  cursor:pointer; position:relative; overflow:hidden;
  transition:transform .2s, box-shadow .2s; width:100%;
}
.btn-primary {
  background:linear-gradient(135deg, var(--amber) 0%, var(--amber-dk) 100%);
  color:#fff; box-shadow:0 4px 16px rgba(245,158,11,.3);
}
.btn-primary:hover { transform:translateY(-2px); box-shadow:0 8px 28px rgba(245,158,11,.42); }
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

/* ── Two-col layout inside card ── */
.two-col { display:grid; grid-template-columns:1fr 1fr; gap:28px; align-items:start; }

/* ── Animations ── */
@keyframes fadeUp {
  from { opacity:0; transform:translateY(18px); }
  to   { opacity:1; transform:translateY(0); }
}

/* ── Responsive ── */
@media(max-width:640px){
  .navbar { padding:0 18px; }
  .page   { padding:28px 14px 60px; }
  .card   { padding:22px 16px; }
  .two-col{ grid-template-columns:1fr; }
  .page-header h1 { font-size:24px; }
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
      <span>Upload Allocation</span>
    </div>
    <h1>Upload Allocation CSV</h1>
    <div class="class-badge">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
      Class: <?php echo htmlspecialchars($class); ?>
    </div>
  </div>

  <!-- Alerts -->
  <?php if ($msg): ?>
  <div class="alert success">
    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
    <span><?php echo htmlspecialchars($msg); ?></span>
  </div>
  <?php endif; ?>

  <?php if ($errors): ?>
  <div class="alert error">
    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <ul>
      <?php foreach ($errors as $e): ?>
        <li><?php echo htmlspecialchars($e); ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <!-- ── Upload + Format card ── -->
  <div class="card">
    <div class="card-head">
      <div class="card-icon">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg>
      </div>
      <div>
        <h3>Bulk Allocation via CSV</h3>
        <p>Assign multiple subjects to teachers in one upload</p>
      </div>
    </div>

    <div class="two-col">

      <!-- Upload form -->
      <form method="post" enctype="multipart/form-data">
        <label style="display:block;font-size:12.5px;font-weight:700;color:var(--sub);letter-spacing:.4px;text-transform:uppercase;margin-bottom:8px;">
          Select CSV File
        </label>
        <label class="file-zone" for="csvFile">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#D97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
          <span id="fileLabel">Choose CSV file to upload</span>
          <input type="file" id="csvFile" name="csv" accept=".csv" required onchange="updateFile(this)">
        </label>
        <div class="file-hint" id="fileHint">No file selected — only .csv files accepted</div>

        <button type="submit" name="upload_csv" class="btn btn-primary">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg>
          Upload Allocation
        </button>
      </form>

      <!-- Format reference -->
      <div>
        <div class="csv-preview">
          <div class="csv-hdr">Expected CSV format</div>
          <pre><span class="dim">subject_id,teacher_username</span>
<span class="kw">301</span>,teacher1
<span class="kw">302</span>,teacher2
<span class="kw">303</span>,teacher3</pre>
        </div>
      </div>

    </div>
  </div>

</div><!-- /page -->

<script>
function updateFile(input) {
  const lbl  = document.getElementById('fileLabel');
  const hint = document.getElementById('fileHint');
  if (input.files.length > 0) {
    lbl.textContent  = input.files[0].name;
    hint.textContent = (input.files[0].size / 1024).toFixed(1) + ' KB · CSV file ready';
    hint.style.color = 'var(--amber-dk)';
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