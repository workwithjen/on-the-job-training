<?php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

// ✅ Ensure user is logged in
$user_id = $_SESSION['user_id'] ?? 0;
if ($user_id == 0) {
    echo json_encode(['has_new' => false, 'error' => 'no_session']);
    exit;
}

// ✅ Get the latest alert created by the admin
$sql = "SELECT alert_id, alert_title AS title, alert_message AS message, created_at
        FROM tblalerts
        ORDER BY created_at DESC
        LIMIT 1";
$result = $conn->query($sql);
$alert = $result ? $result->fetch_assoc() : null;

// ✅ Get the last alert the user already responded to
$sql2 = "SELECT alert_id 
         FROM tbl_alert_responses
         WHERE user_id = ?
         ORDER BY responded_at DESC
         LIMIT 1";
$stmt = $conn->prepare($sql2);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
$lastResponse = $res->fetch_assoc();

$has_new = false;

// ✅ Check if the latest admin alert is different from what the user last responded to
if ($alert) {
    if (!$lastResponse || intval($alert['alert_id']) !== intval($lastResponse['alert_id'])) {
        $has_new = true;
    }
}

// ✅ Output response
echo json_encode([
    'has_new' => $has_new,
    'alert' => $alert
]);

$stmt->close();
$conn->close();
?>
