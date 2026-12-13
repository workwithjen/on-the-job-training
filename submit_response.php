<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');
include 'db_connect.php';

// ✅ Read the JSON data sent from JavaScript
$data = json_decode(file_get_contents("php://input"), true);

// ✅ Get the values safely
$alert_id = $data['alert_id'] ?? 0;
$response_choice = $data['response_choice'] ?? null;

// ✅ Convert number to text (1 = SAFE, 2 = UNSAFE)
$response_text = ($response_choice == 1) ? 'SAFE' : (($response_choice == 2) ? 'UNSAFE' : 'UNKNOWN');

// ✅ Check if user is logged in
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    echo json_encode(['success' => false, 'error' => 'Session missing or not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'] ?? 0;

// ✅ Insert into your database
if ($alert_id && in_array($response_text, ['SAFE', 'UNSAFE'])) {
    $stmt = $conn->prepare("INSERT INTO tbl_alert_responses (alert_id, user_id, response) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $alert_id, $user_id, $response_text);
    $stmt->execute();
    echo json_encode(['success' => true]);
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid input', 'debug' => $data]);
}
?>
