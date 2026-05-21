<?php
session_start();
header('Content-Type: application/json');

$conn = new mysqli("127.0.0.1","cloud_5","cloud_5","eduspring_db",3306);

if ($conn->connect_error) {
    echo json_encode(["status"=>"db_error"]);
    exit();
}

// SESSION CHECK
if(!isset($_SESSION['user_email'])){
    echo json_encode(["status"=>"session_error"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);

$topic = isset($data['topic']) ? $data['topic'] : '';
$course_id = isset($data['course_id']) ? $data['course_id'] : 0;

if(!$topic || !$course_id){
    echo json_encode(["status"=>"invalid_data"]);
    exit();
}

$email = $_SESSION['user_email'];

// GET USER ID
$getUser = $conn->prepare("SELECT id FROM users WHERE email=?");
$getUser->bind_param("s", $email);
$getUser->execute();
$res = $getUser->get_result();
$user = $res->fetch_assoc();

if(!$user){
    echo json_encode(["status"=>"user_not_found"]);
    exit();
}

$user_id = $user['id'];

// ENSURE ROW EXISTS
$conn->query("
INSERT IGNORE INTO course_progress 
(user_id, course_id, completed_topics, total_topics, progress_percent)
VALUES ($user_id, $course_id, 0, 28, 0)
");

// CHECK DUPLICATE
$check = $conn->prepare("
SELECT 1 FROM topic_progress 
WHERE user_id=? AND course_id=? AND topic_name=?
");
$check->bind_param("iis", $user_id, $course_id, $topic);
$check->execute();
$resCheck = $check->get_result();

if($resCheck->num_rows == 0){
    $stmt = $conn->prepare("
    INSERT INTO topic_progress (user_id, course_id, topic_name)
    VALUES (?, ?, ?)
    ");
    $stmt->bind_param("iis", $user_id, $course_id, $topic);
    $stmt->execute();
}

// COUNT
$countStmt = $conn->prepare("
SELECT COUNT(*) as total 
FROM topic_progress 
WHERE user_id=? AND course_id=?
");
$countStmt->bind_param("ii", $user_id, $course_id);
$countStmt->execute();
$resCount = $countStmt->get_result();
$dataCount = $resCount->fetch_assoc();

$completed = (int)$dataCount['total'];

// GET TOTAL
$getTotal = $conn->prepare("
SELECT total_topics FROM course_progress 
WHERE user_id=? AND course_id=?
");
$getTotal->bind_param("ii", $user_id, $course_id);
$getTotal->execute();
$resTotal = $getTotal->get_result();
$totalData = $resTotal->fetch_assoc();

$total = (int)$totalData['total_topics'];

// CALCULATE
$percent = ($total > 0) ? round(($completed / $total) * 100) : 0;

// UPDATE
$update = $conn->prepare("
UPDATE course_progress 
SET completed_topics=?, progress_percent=? 
WHERE user_id=? AND course_id=?
");
$update->bind_param("iiii", $completed, $percent, $user_id, $course_id);
$update->execute();

echo json_encode([
    "status"=>"success",
    "completed"=>$completed,
    "percent"=>$percent
]);
?>