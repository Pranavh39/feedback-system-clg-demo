<?php
session_start();
include "config/db.php";

$error = "";

if (isset($_POST['login'])) {

    $uid = trim(mysqli_real_escape_string($conn, $_POST['uid']));
    $password = trim(mysqli_real_escape_string($conn, $_POST['password']));

    /* STUDENT LOGIN */
    if ($uid === $password) {
        $studentQuery = mysqli_query(
            $conn,
            "SELECT * FROM students WHERE roll_no='$uid'"
        );

        if (mysqli_num_rows($studentQuery) === 1) {
            $student = mysqli_fetch_assoc($studentQuery);

            $_SESSION['role'] = 'student';
            $_SESSION['student_id'] = $student['student_id'];
            $_SESSION['roll_no'] = $student['roll_no'];

            header("Location: student/dashboard.php");
            exit;
        }
    }

    /* TEACHER / HOD LOGIN */
    $userQuery = mysqli_query(
        $conn,
        "SELECT * FROM users WHERE username='$uid' AND password='$password'"
    );

    if (mysqli_num_rows($userQuery) === 1) {
        $user = mysqli_fetch_assoc($userQuery);

        $_SESSION['role'] = $user['role'];
        $_SESSION['user_id'] = $user['id'];

        if ($user['role'] === 'hod') {
            header("Location: hod/dashboard.php");
            exit;
        }

        if ($user['role'] === 'teacher') {
            $ctCheck = mysqli_query(
                $conn,
                "SELECT * FROM class_teacher WHERE teacher_id='{$user['id']}'"
            );

            if (mysqli_num_rows($ctCheck) === 1) {
                header("Location: class_teacher/dashboard.php");
            } else {
                header("Location: teacher/dashboard.php");
            }
            exit;
        }
    }

    $error = "Invalid Roll Number / Username or Password";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login | Feedback System</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
@font-face {
  font-family: 'Surgena';
  src: url('assets/fonts/surgena.ttf');
}

*{
  margin:0;
  padding:0;
  box-sizing:border-box;
}

body{
  font-family:Poppins,sans-serif;
  height:100vh;
  display:flex;
  justify-content:center;
  align-items:center;
  background:url('assets/bg1.png') center center / cover no-repeat fixed;
  position:relative;
  overflow:hidden;
}

/* Dark overlay */
body::before{
  content:"";
  position:absolute;
  inset:0;
  background:rgba(0,0,0,0.45);
  z-index:0;
}

/* Glass Form */
.glass-form{
  width:420px;
  padding:40px;
  border-radius:20px;
  background:rgba(255,255,255,0.15);
  backdrop-filter:blur(20px);
  -webkit-backdrop-filter:blur(20px);
  box-shadow:0 25px 60px rgba(0,0,0,.4);
  color:#fff;
  position:relative;
  z-index:1;
}

/* Logo */
.logo{
  display:flex;
  flex-direction:column;
  align-items:center;
  margin-bottom:25px;
}

.logo img{
  height:90px;
  margin-bottom:10px;
}

.logo span{
  font-family:Surgena;
  font-size:30px;
  letter-spacing:1px;
}

h2{
  text-align:center;
  margin-bottom:20px;
}

.form-group{
  margin-bottom:16px;
}

.form-group input{
  width:100%;
  padding:14px 18px;
  border-radius:30px;
  border:none;
  outline:none;
}

.form-options{
  display:flex;
  justify-content:space-between;
  font-size:13px;
  margin-bottom:20px;
}

.form-options a{
  color:#fff;
  text-decoration:none;
}

.login-btn{
  width:100%;
  padding:14px;
  border:none;
  border-radius:30px;
  background:#fff;
  color:#ff6a5c;
  font-weight:600;
  cursor:pointer;
  transition:.3s;
}

.login-btn:hover{
  transform:translateY(-2px);
  box-shadow:0 10px 25px rgba(0,0,0,.3);
}

/* Responsive */
@media(max-width:600px){
  .glass-form{
    width:90%;
    padding:30px;
  }
}
</style>
</head>

<body>

<div class="glass-form">

  <div class="logo">
    <img src="assets/logo.png">
    <span>FEEDBACK SYSTEM</span>
  </div>

  <h2>Sign In</h2>

  <?php if($error): ?>
    <p style="margin-bottom:15px;text-align:center;"><?php echo $error; ?></p>
  <?php endif; ?>

  <form method="post">
    <div class="form-group">
      <input type="text" name="uid" placeholder="Username / Roll Number" required>
    </div>

    <div class="form-group">
      <input type="password" name="password" placeholder="Password" required>
    </div>

    <div class="form-options">
      <label><input type="checkbox"> Remember me</label>
      <a href="#">Forgot Password?</a>
    </div>

    <button class="login-btn" name="login">LOGIN</button>
  </form>

</div>

</body>
</html>