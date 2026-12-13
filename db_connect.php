<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "cec_emergency_alert";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    $conn->set_charset("utf8mb4"); // ensures proper character encoding
} catch (mysqli_sql_exception $e) {
    // Log the detailed error to server logs and show a concise message to the user
    error_log('Database connection error: ' . $e->getMessage());
    http_response_code(500);
    die('Database connection failed. Please check MySQL is running and your database settings in db_connect.php.');
}
?>
