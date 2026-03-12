<?php
session_start();
include "../config/db.php";

/* ACCESS CONTROL */
if (!isset($_SESSION['role'], $_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

/* VALIDATE INPUT */
if (
    !isset($_GET['faculty_id'], $_GET['subject_id'], $_GET['class'], $_GET['action'])
) {
    die("Invalid request");
}

$faculty_id = (int) $_GET['faculty_id'];
$subject_id = (int) $_GET['subject_id'];
$class      = mysqli_real_escape_string($conn, $_GET['class']);
$action     = $_GET['action'];

/* DETERMINE STATUS */
if ($action === 'open') {
    $status = 'open';
} elseif ($action === 'close') {
    $status = 'closed';
} else {
    die("Invalid action");
}

/* UPDATE FEEDBACK STATUS (🔥 COMPOSITE KEY FIX) */
mysqli_query(
    $conn,
    "UPDATE teacher_allocation
     SET feedback_status = '$status'
     WHERE faculty_id = '$faculty_id'
       AND subject_id = '$subject_id'
       AND class = '$class'"
);

/* REDIRECT BACK */
header("Location: dashboard.php");
exit;
