<?php
session_start();
header('Content-Type: application/json');

// Connect to database
$conn = new mysqli("127.0.0.1", "cloud_5", "cloud_5", "eduspring_db", 3306);

if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "DB Error: " . $conn->connect_error]);
    exit();
}

if (!isset($_SESSION['user_email'])) {
    echo json_encode(["status" => "error", "message" => "not_logged_in"]);
    exit();
}

// Support both JSON raw bodies and standard URL-encoded forms
$data = json_decode(file_get_contents("php://input"), true);
$course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : (isset($data['course_id']) ? intval($data['course_id']) : 0);
$topic_name = isset($_POST['topic_name']) ? trim($_POST['topic_name']) : (isset($data['topic']) ? trim($data['topic']) : (isset($data['topic_name']) ? trim($data['topic_name']) : ""));

if ($course_id <= 0 || $topic_name == "") {
    echo json_encode(["status" => "error", "message" => "invalid_request"]);
    exit();
}

$email = $_SESSION['user_email'];

// 1. Get User ID from Email
$getUser = $conn->prepare("SELECT id FROM users WHERE email=?");
$getUser->bind_param("s", $email);
$getUser->execute();
$userData = $getUser->get_result()->fetch_assoc();

if (!$userData) {
    echo json_encode(["status" => "error", "message" => "user_not_found"]);
    exit();
}

$user_id = $userData['id'];

// 2. Prevent duplicate entries
$check = $conn->prepare("SELECT id FROM topic_progress WHERE user_id=? AND course_id=? AND topic_name=?");
$check->bind_param("iis", $user_id, $course_id, $topic_name);
$check->execute();
$res = $check->get_result();

if ($res->num_rows > 0) {
    echo json_encode(["status" => "already_completed"]);
    exit();
}

// 3. Insert topic progress
$insert = $conn->prepare("INSERT INTO topic_progress (user_id, course_id, topic_name) VALUES (?, ?, ?)");
$insert->bind_param("iis", $user_id, $course_id, $topic_name);

if (!$insert->execute()) {
    echo json_encode(["status" => "error", "message" => "insert_failed"]);
    exit();
}

// 4. Count completed topics for this user and course
$count = $conn->prepare("SELECT COUNT(*) as total FROM topic_progress WHERE user_id=? AND course_id=?");
$count->bind_param("ii", $user_id, $course_id);
$count->execute();
$completed = (int)$count->get_result()->fetch_assoc()['total'];

// 5. Get total topics
$totalQ = $conn->prepare("SELECT total_topics FROM course_progress WHERE user_id=? AND course_id=?");
$totalQ->bind_param("ii", $user_id, $course_id);
$totalQ->execute();
$row2 = $totalQ->get_result()->fetch_assoc();

// Fallbacks if row doesn't exist yet (Python has 28 topics, Java has 28)
$defaultTotal = 28; 
$total = isset($row2['total_topics']) ? (int)$row2['total_topics'] : $defaultTotal;

$percent = ($total > 0) ? round(($completed / $total) * 100) : 0;
if ($percent > 100) $percent = 100;

// 6. Update or insert into course_progress safely
if ($row2) {
    $update = $conn->prepare("UPDATE course_progress SET completed_topics=?, progress_percent=? WHERE user_id=? AND course_id=?");
    $update->bind_param("iiii", $completed, $percent, $user_id, $course_id);
} else {
    $update = $conn->prepare("INSERT INTO course_progress (user_id, course_id, completed_topics, total_topics, progress_percent) VALUES (?, ?, ?, ?, ?)");
    $update->bind_param("iiiii", $user_id, $course_id, $completed, $total, $percent);
}

if (!$update->execute()) {
    echo json_encode(["status" => "error", "message" => "update_failed"]);
    exit();
}

echo json_encode(["status" => "success", "completed" => $completed, "percent" => $percent]);
exit();