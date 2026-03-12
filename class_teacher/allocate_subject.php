<?php
session_start();
include "../config/db.php";

/* ACCESS CONTROL */
if (!isset($_SESSION['role'], $_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

/* CHECK CLASS TEACHER */
$classQuery = mysqli_query(
    $conn,
    "SELECT class FROM class_teacher WHERE teacher_id='$user_id' LIMIT 1"
);

$classRow = mysqli_fetch_assoc($classQuery);
if (!$classRow) {
    die("Access denied");
}

$class = $classRow['class'];

/* FETCH SUBJECTS */
$subjects = mysqli_query(
    $conn,
    "SELECT subject_id, subject_name FROM subjects ORDER BY subject_name"
);

/* FETCH TEACHERS */
$teachers = mysqli_query(
    $conn,
    "SELECT id, username FROM users WHERE role='teacher' ORDER BY username"
);

$success = "";
$error   = "";

/* ASSIGN SUBJECT */
if (isset($_POST['assign'])) {

    $subject_id = (int) $_POST['subject_id'];
    $faculty_id = (int) $_POST['faculty_id'];

    /* PREVENT DUPLICATE ALLOCATION */
    $check = mysqli_query(
        $conn,
        "SELECT 1 FROM teacher_allocation
         WHERE subject_id='$subject_id' AND class='$class'"
    );

    if (mysqli_num_rows($check) > 0) {
        $error = "This subject is already assigned for class $class.";
    } else {
        mysqli_query(
            $conn,
            "INSERT INTO teacher_allocation
            (faculty_id, subject_id, class, feedback_status)
            VALUES
            ('$faculty_id', '$subject_id', '$class', 'closed')"
        );
        $success = "Subject successfully assigned to $class!";
    }
}

if (isset($_POST['revoke'])) {

    list($subject_id, $faculty_id) = explode("|", $_POST['allocation']);

    $subject_id = (int)$subject_id;
    $faculty_id = (int)$faculty_id;

    mysqli_query(
        $conn,
        "DELETE FROM teacher_allocation
         WHERE subject_id='$subject_id'
         AND faculty_id='$faculty_id'
         AND class='$class'"
    );

    $success = "Subject successfully taken back from teacher!";
}

$currentAlloc = mysqli_query(
    $conn,
    "SELECT ta.subject_id, ta.faculty_id,
            s.subject_name, u.username
     FROM teacher_allocation ta
     JOIN subjects s ON ta.subject_id = s.subject_id
     JOIN users u ON ta.faculty_id = u.id
     WHERE ta.class='$class'
     ORDER BY s.subject_name"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Assign Subject | Feedback System</title>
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
.page { max-width:820px; margin:0 auto; padding:48px 24px 80px; }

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
.card-icon.red-ico { background:#FFF1F2; border-color:rgba(190,18,60,.15); color:#BE123C; }
.card-head h3 { font-family:'Fraunces',serif; font-size:18px; font-weight:600; color:var(--text); line-height:1.2; }
.card-head p  { font-size:12.5px; color:var(--sub); font-weight:400; margin-top:2px; }

/* ── Form elements ── */
.form-group { margin-bottom:18px; }
.form-group label {
  display:block; font-size:12.5px; font-weight:700;
  color:var(--sub); letter-spacing:.4px; text-transform:uppercase; margin-bottom:8px;
}
.input-wrap { position:relative; }
.input-wrap .ico {
  position:absolute; left:14px; top:50%;
  transform:translateY(-50%); color:#C4BFBC;
  pointer-events:none; display:flex; transition:color .2s;
}
.input-wrap select {
  width:100%; padding:13px 16px 13px 42px;
  border:1.5px solid var(--border); border-radius:12px;
  font-family:'Nunito',sans-serif; font-size:14px;
  color:var(--text); background:#FAFAF9; outline:none;
  appearance:none; -webkit-appearance:none;
  transition:border-color .25s, box-shadow .25s, background .25s;
  cursor:pointer;
}
.input-wrap select:focus {
  border-color:var(--amber); background:var(--white);
  box-shadow:0 0 0 4px rgba(245,158,11,.12);
}
.input-wrap select:focus ~ .ico { color:var(--amber-dk); }

/* custom select caret */
.input-wrap::after {
  content:""; position:absolute; right:14px; top:50%;
  transform:translateY(-50%);
  width:0; height:0;
  border-left:5px solid transparent;
  border-right:5px solid transparent;
  border-top:5px solid #C4BFBC;
  pointer-events:none;
}

/* ── Buttons ── */
.btn {
  display:inline-flex; align-items:center; justify-content:center;
  gap:8px; padding:12px 28px; border-radius:12px; border:none;
  font-family:'Nunito',sans-serif; font-size:14px; font-weight:700;
  cursor:pointer; position:relative; overflow:hidden;
  transition:transform .2s, box-shadow .2s; width:100%; margin-top:6px;
}
.btn-primary {
  background:linear-gradient(135deg, var(--amber) 0%, var(--amber-dk) 100%);
  color:#fff; box-shadow:0 4px 16px rgba(245,158,11,.3);
}
.btn-primary:hover { transform:translateY(-2px); box-shadow:0 8px 28px rgba(245,158,11,.42); }
.btn-danger {
  background:linear-gradient(135deg, #FB7185 0%, #BE123C 100%);
  color:#fff; box-shadow:0 4px 16px rgba(190,18,60,.22);
}
.btn-danger:hover { transform:translateY(-2px); box-shadow:0 8px 28px rgba(190,18,60,.35); }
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

/* ── Animations ── */
@keyframes fadeUp {
  from { opacity:0; transform:translateY(18px); }
  to   { opacity:1; transform:translateY(0); }
}

/* ── Responsive ── */
@media(max-width:600px){
  .navbar { padding:0 18px; }
  .page   { padding:28px 14px 60px; }
  .card   { padding:24px 18px; }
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
      <span>Assign Subject</span>
    </div>
    <h1>Assign Subject to Teacher</h1>
    <div class="class-badge">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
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

  <!-- ── Assign card ── -->
  <div class="card">
    <div class="card-head">
      <div class="card-icon">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
      </div>
      <div>
        <h3>Assign a Subject</h3>
        <p>Link a subject to a faculty member for this class</p>
      </div>
    </div>

    <form method="post">
      <div class="form-group">
        <label>Subject</label>
        <div class="input-wrap">
          <select name="subject_id" required>
            <option value="">— Select a subject —</option>
            <?php while ($s = mysqli_fetch_assoc($subjects)): ?>
            <option value="<?php echo $s['subject_id']; ?>">
              <?php echo htmlspecialchars($s['subject_name']); ?>
            </option>
            <?php endwhile; ?>
          </select>
          <span class="ico">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
          </span>
        </div>
      </div>

      <div class="form-group">
        <label>Teacher</label>
        <div class="input-wrap">
          <select name="faculty_id" required>
            <option value="">— Select a teacher —</option>
            <?php while ($t = mysqli_fetch_assoc($teachers)): ?>
            <option value="<?php echo $t['id']; ?>">
              <?php echo htmlspecialchars($t['username']); ?>
            </option>
            <?php endwhile; ?>
          </select>
          <span class="ico">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          </span>
        </div>
      </div>

      <button type="submit" name="assign" class="btn btn-primary" id="assignBtn">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
        Assign Subject
      </button>
    </form>
  </div>

  <!-- ── Revoke card ── -->
  <?php if (mysqli_num_rows($currentAlloc) > 0): ?>
  <div class="card">
    <div class="card-head">
      <div class="card-icon red-ico">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
      </div>
      <div>
        <h3>Revoke Subject</h3>
        <p>Remove a subject allocation from a teacher</p>
      </div>
    </div>

    <form method="post" onsubmit="return confirm('Are you sure you want to take back this subject?')">
      <div class="form-group">
        <label>Select Allocation</label>
        <div class="input-wrap">
          <select name="allocation" required>
            <option value="">— Select subject allocation —</option>
            <?php while ($row = mysqli_fetch_assoc($currentAlloc)): ?>
            <option value="<?php echo $row['subject_id'].'|'.$row['faculty_id']; ?>">
              <?php echo htmlspecialchars($row['subject_name'] . ' — ' . $row['username']); ?>
            </option>
            <?php endwhile; ?>
          </select>
          <span class="ico">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
          </span>
        </div>
      </div>

      <button type="submit" name="revoke" class="btn btn-danger" id="revokeBtn">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
        Take Back Subject
      </button>
    </form>
  </div>
  <?php endif; ?>

</div><!-- /page -->

<script>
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