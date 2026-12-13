<?php
include 'db_connect.php';

$email = 'admin@EmergencyAlert.com';
$plain = 'admin123456789'; // change this to the password you want

$hashed = password_hash($plain, PASSWORD_DEFAULT);

// if you want to INSERT a new admin:
$stmt = $conn->prepare("INSERT INTO tbladmin (email, password) VALUES (?, ?)");
$stmt->bind_param("ss", $email, $hashed);
if ($stmt->execute()) echo "Admin created";
else echo "Error: " . $stmt->error;

// OR to UPDATE existing admin password:
// $stmt = $conn->prepare("UPDATE tbladmin SET password = ? WHERE email = ?");
// $stmt->bind_param("ss", $hashed, $email);
// $stmt->execute();
?>
