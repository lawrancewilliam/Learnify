<?php
session_start();
include("db.php");

if ($conn->connect_error) {
    die("DB connection failed: " . $conn->connect_error);
}

if(!isset($_SESSION['user_id'])){
    session_write_close();
    header("Location: signin.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

if($course_id == 0){
    die("Invalid course");
}

// ? Check duplicate enrollment
$check = $conn->prepare("SELECT 1 FROM enrollments WHERE user_id=? AND course_id=? LIMIT 1");
$check->bind_param("ii", $user_id, $course_id);
$check->execute();
$result = $check->get_result();

if($result->num_rows == 0){

    // ? Insert enrollment
    $stmt = $conn->prepare("INSERT INTO enrollments (user_id, course_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $course_id);
    $stmt->execute();

    // ? Topics map
    $topicsMap = [
        1 => 23,
        2 => 28,
        3 => 14
    ];

    $total_topics = $topicsMap[$course_id] ?? 10;

    // ? Check progress exists
    $checkProgress = $conn->prepare("SELECT 1 FROM course_progress WHERE user_id=? AND course_id=? LIMIT 1");
    $checkProgress->bind_param("ii", $user_id, $course_id);
    $checkProgress->execute();
    $resProgress = $checkProgress->get_result();

    if ($resProgress->num_rows == 0) {
        $insertProgress = $conn->prepare(
            "INSERT INTO course_progress 
            (user_id, course_id, total_topics, completed_topics, progress_percent) 
            VALUES (?, ?, ?, 0, 0)"
        );
        $insertProgress->bind_param("iii", $user_id, $course_id, $total_topics);
        $insertProgress->execute();
    }
}

// ? Redirect
switch($course_id){
    case 1: session_write_close(); header("Location: /courses/Python_Courses/python_programming_course_overview.php"); break;
    case 2: session_write_close(); header("Location: /courses/Java_Courses/java_programming_course_overview.php"); break;
    case 3: session_write_close(); header("Location: /courses/Full-Stack_Courses/fullstack_course_overview.php"); break;
    default: session_write_close(); header("Location: /courses.php");
}
exit();
?>