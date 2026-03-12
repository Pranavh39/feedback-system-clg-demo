<?php
session_start();
include "../config/db.php";

if (!isset($_GET['teacher_id'])) {
    die("Invalid request");
}

$teacher_id = (int) $_GET['teacher_id'];

$teacherQuery = mysqli_query(
    $conn,
    "SELECT username FROM users WHERE id='$teacher_id' AND role='teacher'"
);

$teacher = mysqli_fetch_assoc($teacherQuery);

if (!$teacher) {
    die("Teacher not found");
}

$subjectsQuery = mysqli_query(
    $conn,
    "SELECT DISTINCT s.subject_id, s.subject_name
     FROM teacher_allocation ta
     JOIN subjects s ON ta.subject_id = s.subject_id
     WHERE ta.faculty_id = '$teacher_id'"
);

$questions = [
    1 => "Subject knowledge of the teacher",
    2 => "Teaching methodology",
    3 => "Communication skills",
    4 => "Clarity of explanation",
    5 => "Use of real-life examples",
    6 => "Classroom control",
    7 => "Punctuality",
    8 => "Syllabus coverage",
    9 => "Student engagement",
    10 => "Encourages questions",
    11 => "Fair evaluation",
    12 => "Availability outside class",
    13 => "Practical knowledge",
    14 => "Motivation provided",
    15 => "Overall satisfaction"
];
?>

<!DOCTYPE html>
<html>
<head>
<title>Teacher Report</title>

<style>
body {
    font-family: Arial, sans-serif;
    padding: 40px;
}

h2 {
    text-align: center;
}

h3 {
    margin-top: 30px;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

th, td {
    border: 1px solid #000;
    padding: 8px;
}

th {
    background: #f59e0b;
    color: #fff;
}

@media print {
    button {
        display: none;
    }
}
</style>
</head>

<body>

<button onclick="window.print()" style="
    padding:10px 20px;
    background:#f59e0b;
    color:#fff;
    border:none;
    cursor:pointer;
    margin-bottom:20px;">
Print / Save as PDF
</button>

<a href="dashboard.php" style="
    padding:10px 20px;
    background:#92400e;
    color:#fff;
    text-decoration:none;
    border-radius:6px;
    margin-right:10px;
    display:inline-block;">
    Back to Dashboard
</a>


<h2>Teacher Report: <?php echo htmlspecialchars($teacher['username']); ?></h2>

<?php while ($sub = mysqli_fetch_assoc($subjectsQuery)): ?>

<?php
$subject_id = $sub['subject_id'];

$avgQuery = mysqli_query(
    $conn,
    "SELECT 
        AVG(q1) q1, AVG(q2) q2, AVG(q3) q3, AVG(q4) q4, AVG(q5) q5,
        AVG(q6) q6, AVG(q7) q7, AVG(q8) q8, AVG(q9) q9, AVG(q10) q10,
        AVG(q11) q11, AVG(q12) q12, AVG(q13) q13, AVG(q14) q14, AVG(q15) q15
     FROM feedback
     WHERE subject_id='$subject_id'"
);

$avg = mysqli_fetch_assoc($avgQuery);
?>

<h3><?php echo htmlspecialchars($sub['subject_name']); ?></h3>

<table>
<tr>
    <th>Question</th>
    <th>Average</th>
</tr>

<?php for ($i = 1; $i <= 15; $i++): ?>
<tr>
    <td><?php echo $questions[$i]; ?></td>
    <td><?php echo round($avg["q$i"] ?? 0, 2); ?></td>
</tr>
<?php endfor; ?>

</table>

<?php endwhile; ?>

</body>
</html>
