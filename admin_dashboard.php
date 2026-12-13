<?php
session_start();
include 'db_connect.php';

// ✅ Check database connection
if (!$conn) {
  die("Database connection failed: " . mysqli_connect_error());
}

// ----------------- ADMIN AUTH -----------------
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
  header("Location: admin_login.php");
  exit;
}

$role = $_SESSION['admin_role'] ?? '';
$errorMsg = '';
$successMsg = '';

// ----------------- Read one-time messages -----------------
if (isset($_SESSION['success'])) {
  $successMsg = $_SESSION['success'];
  unset($_SESSION['success']);
}
if (isset($_SESSION['error'])) {
  $errorMsg = $_SESSION['error'];
  unset($_SESSION['error']);
}

// ----------------- DELETE USERS -----------------
if (isset($_GET['delete_user_id'])) {
  $user_id = intval($_GET['delete_user_id']);
  $stmt = $conn->prepare("DELETE FROM tblusers WHERE id = ?");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $stmt->close();
  header("Location: admin_dashboard.php");
  exit;
}

// ----------------- DELETE ADMINS -----------------
if (isset($_GET['delete_admin_id']) && $role === 'superadmin') {
  $admin_id = intval($_GET['delete_admin_id']);
  $stmt = $conn->prepare("DELETE FROM tbladmin WHERE admin_id = ?");
  $stmt->bind_param("i", $admin_id);
  $stmt->execute();
  $stmt->close();
  header("Location: admin_dashboard.php");
  exit;
}

// ----------------- ADD USER / ADMIN -----------------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_user'])) {
  $full_name = trim($_POST['full_name']);
  $email = strtolower(trim($_POST['email_address']));
  $password_raw = trim($_POST['password']);
  $role_user = ucfirst(strtolower(trim($_POST['role'])));
  $contact = trim($_POST['contact_number']);
  $alert_pref = trim($_POST['alert_preference']);
  $contact_person = trim($_POST['contact_person']);
  $contact_person_number = trim($_POST['contact_person_number']);
  $contact_person_email = trim($_POST['contact_person_email']);
  $hashed_password = password_hash($password_raw, PASSWORD_DEFAULT);

  // ========== ADMIN CREATION ==========
  if ($role_user === 'Admin' || $role_user === 'Sub admin') {
    if ($role === 'superadmin') {
      $stmt_check = $conn->prepare("SELECT 1 FROM tbladmin WHERE LOWER(email) = ? LIMIT 1");
      $stmt_check->bind_param("s", $email);
      $stmt_check->execute();
      $stmt_check->store_result();

      if ($stmt_check->num_rows > 0) {
        $_SESSION['error'] = "⚠️ Admin with this email already exists.";
        header("Location: admin_dashboard.php");
        exit;
      }
      $stmt_check->close();

      $stmt = $conn->prepare("INSERT INTO tbladmin (full_name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
      $admin_db_role = 'Admin';
      $stmt->bind_param("ssss", $full_name, $email, $hashed_password, $admin_db_role);
      if ($stmt->execute()) {
        $_SESSION['success'] = "✅ Admin account created successfully.";
      } else {
        $_SESSION['error'] = "Database error while creating admin: " . $stmt->error;
      }
      $stmt->close();
      header("Location: admin_dashboard.php");
      exit;
    } else {
      $_SESSION['error'] = "❌ Only superadmin can add Admin or Sub Admin accounts.";
      header("Location: admin_dashboard.php");
      exit;
    }
  }

  // ========== USER CREATION ==========
  $stmt_check = $conn->prepare("SELECT 1 FROM tblusers WHERE LOWER(email_address) = ? LIMIT 1");
  $stmt_check->bind_param("s", $email);
  $stmt_check->execute();
  $stmt_check->store_result();
  if ($stmt_check->num_rows > 0) {
    $_SESSION['error'] = "⚠️ A user with this email already exists. Please use a different email.";
    header("Location: admin_dashboard.php");
    exit;
  }
  $stmt_check->close();

  $db_role = (stripos($role_user, 'admin') !== false) ? 'Admin' : 'User';
  $stmt = $conn->prepare("INSERT INTO tblusers (full_name, email_address, password, contact_number, contact_person, contact_person_number, contact_person_email, role, alert_preference, created_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
  $stmt->bind_param("sssssssss", $full_name, $email, $hashed_password, $contact, $contact_person, $contact_person_number, $contact_person_email, $db_role, $alert_pref);

  if ($stmt->execute()) {
    $_SESSION['success'] = "✅ User successfully added.";
  } else {
    if ($stmt->errno == 1062) {
      $_SESSION['error'] = "⚠️ A user with this email already exists.";
    } else {
      $_SESSION['error'] = "Error adding user: " . $stmt->error;
    }
  }
  $stmt->close();
  header("Location: admin_dashboard.php");
  exit;
}

// ----------------- CREATE ALERT -----------------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_alert'])) {
  $alert_title = trim($_POST['alert_title']);
  $alert_type = trim($_POST['alert_type']);
  $alert_message = trim($_POST['alert_message']);

  if ($alert_title && $alert_type && $alert_message) {
    $stmt = $conn->prepare("INSERT INTO tblalerts (alert_title, alert_type, alert_message, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("sss", $alert_title, $alert_type, $alert_message);
    if ($stmt->execute()) {
      $_SESSION['success'] = "✅ Alert created successfully.";
    } else {
      $_SESSION['error'] = "Error creating alert: " . $stmt->error;
    }
    $stmt->close();
  } else {
    $_SESSION['error'] = "Please fill all alert fields.";
  }
  header("Location: admin_dashboard.php");
  exit;
}

// ----------------- DELETE ALERT -----------------
if (isset($_GET['delete_alert_id'])) {
  $alert_id = intval($_GET['delete_alert_id']);
  $stmt = $conn->prepare("DELETE FROM tblalerts WHERE alert_id = ?");
  $stmt->bind_param("i", $alert_id);
  $stmt->execute();
  $stmt->close();
  $_SESSION['success'] = "Alert deleted.";
  header("Location: admin_dashboard.php");
  exit;
}

// ----------------- FETCH ALERTS -----------------
$alerts = [];
$result = $conn->query("SELECT * FROM tblalerts ORDER BY created_at DESC");
if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $alerts[] = $row;
  }
}

// ----------------- FETCH USERS -----------------
$all_users = $conn->query("SELECT * FROM tblusers ORDER BY role, full_name");

// ----------------- FETCH ADMINS (if superadmin) -----------------
$admins = [];
if ($role === 'superadmin') {
  $res = $conn->query("SELECT * FROM tbladmin");
  while ($r = $res->fetch_assoc()) {
    $admins[] = $r;
  }
}

// ----------------- FETCH ALERT RESPONSES -----------------
$alertsWithResponses = [];
$result = $conn->query("SELECT * FROM tblalerts ORDER BY created_at DESC");
if ($result && $result->num_rows > 0) {
    while ($alert = $result->fetch_assoc()) {
        $alert_id = $alert['alert_id'];

        $safeCountStmt = $conn->prepare("SELECT COUNT(*) FROM tbl_alert_responses WHERE alert_id = ? AND response = 'SAFE'");
        $safeCountStmt->bind_param("i", $alert_id);
        $safeCountStmt->execute();
        $safeCountStmt->bind_result($safeCount);
        $safeCountStmt->fetch();
        $safeCountStmt->close();

        $unsafeCountStmt = $conn->prepare("SELECT COUNT(*) FROM tbl_alert_responses WHERE alert_id = ? AND response = 'UNSAFE'");
        $unsafeCountStmt->bind_param("i", $alert_id);
        $unsafeCountStmt->execute();
        $unsafeCountStmt->bind_result($unsafeCount);
        $unsafeCountStmt->fetch();
        $unsafeCountStmt->close();
        // Fetch pending approval count for this alert
        $pendingStmt = $conn->prepare("SELECT COUNT(*) FROM tblusers WHERE approved = 0 AND alert_preference = ?");
        $pendingAlertType = $alert['alert_type'];
        $pendingStmt->bind_param("s", $pendingAlertType);
        $pendingStmt->execute();
        $pendingStmt->bind_result($pendingCount);
        $pendingStmt->fetch();
        $pendingStmt->close();

        $alert['pending_approval'] = $pendingCount;
        $alertsWithResponses[] = [
            'alert' => $alert,
            'safe' => $safeCount,
            'unsafe' => $unsafeCount
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CEC Emergency Alert | Admin Dashboard</title>
<link href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
:root {
  --primary: #c62828;
  --primary-dark: #8e0000;
  --primary-light: #e53935;
  --secondary: #ff7043;
  --accent: #ffd600;
  --success: #43a047;
  --bg-light: #f5f5f5;
  --text-dark: #2c3e50;
  --text-light: #7f8c8d;
  --border-color: #ecf0f1;
  --radius: 12px;
  --card-bg: #ffffff;
  --shadow: 0 8px 24px rgba(0,0,0,0.09);
  --shadow-sm: 0 2px 8px rgba(0,0,0,0.05);
  --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
}

* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  background-color: var(--bg-light);
  color: var(--text-dark);
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

/* HEADER */
header {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: white;
  padding: 20px 30px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  box-shadow: var(--shadow);
  border-bottom: 5px solid var(--accent);
  z-index: 1000;
  width: 100vw;
  position: fixed;
}

header h1 {
  font-size: 1.8rem;
  font-weight: 700;
  letter-spacing: 0.5px;
  margin: 0;
  display: flex;
  align-items: center;
  gap: 12px;
}

header h1 i {
  font-size: 1.8rem;
  color: var(--accent);
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.7; }
}

a.logout {
  background: var(--accent);
  color: var(--primary-dark);
  text-decoration: none;
  padding: 10px 24px;
  border-radius: 50px;
  font-weight: 600;
  font-size: 0.95rem;
  box-shadow: var(--shadow-sm);
  transition: var(--transition);
  border: none;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 8px;
}

a.logout:hover {
  background: var(--primary-dark);
  color: #fff;
  transform: translateY(-2px);
}

/* MAIN WRAPPER */
.main-wrapper {
  display: flex;
  flex: 1;
  gap: 0;
}

/* SIDEBAR NAVIGATION */
.sidebar {
  width: 280px;
  background: linear-gradient(180deg, var(--primary) 0%, var(--primary-dark) 100%);
  padding: 0;
  color: white;
  box-shadow: 4px 0 12px rgba(0, 0, 0, 0.1);
  overflow-y: auto;
  position: fixed;
  height: calc(100vh - 79px);
  left: 0;
  top: 79px;
  z-index: 100;
}

.sidebar-brand {
  padding: 28px 24px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  text-align: center;
}

.sidebar-brand h3 {
  font-size: 1.2rem;
  font-weight: 700;
  margin: 0;
  letter-spacing: 0.5px;
  color: var(--accent);
}

.sidebar-menu {
  padding: 20px 0;
}

.sidebar-menu h5 {
  padding: 12px 24px;
  font-size: 0.85rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1.2px;
  color: rgba(255, 255, 255, 0.5);
  margin: 0;
}

.sidebar-menu ul {
  list-style: none;
  padding: 0;
  margin: 0;
}

.sidebar-menu ul li {
  margin: 0;
}

.sidebar-menu ul li a {
  color: rgba(255, 255, 255, 0.85);
  text-decoration: none;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 24px;
  transition: var(--transition);
  font-weight: 500;
  font-size: 1rem;
  border-left: 4px solid transparent;
}

.sidebar-menu ul li a i {
  font-size: 1.1rem;
  width: 24px;
  text-align: center;
}

.sidebar-menu ul li a:hover {
  background: rgba(255, 255, 255, 0.1);
  border-left-color: var(--accent);
  color: white;
  padding-left: 28px;
}

.sidebar-menu ul li a.active {
  background: rgba(255, 255, 255, 0.15);
  border-left-color: var(--accent);
  color: var(--accent);
  font-weight: 600;
}

/* CONTENT AREA */
.content-area {
  margin-left: 280px;
  flex: 1;
  display: flex;
  flex-direction: column;
  padding: 0;
  overflow-y: auto;
}

main {
  flex: 1;
  padding: 40px 30px;
}

/* SECTIONS */
.section-card {
  background: var(--card-bg);
  border-radius: var(--radius);
  padding: 32px;
  margin-bottom: 32px;
  box-shadow: var(--shadow);
  transition: var(--transition);
  border: 1px solid var(--border-color);
}

.section-card:hover {
  box-shadow: 0 12px 40px rgba(0, 0, 0, 0.12);
  transform: translateY(-2px);
}

/* HEADINGS */
h2 {
  color: var(--primary-dark);
  margin-top: 0;
  margin-bottom: 28px;
  font-size: 1.5rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  gap: 12px;
  padding-bottom: 12px;
  border-bottom: 3px solid var(--accent);
}

h2 i {
  color: var(--accent);
  font-size: 1.6rem;
}

/* FORMS */
.add-form {
  background: linear-gradient(to right, rgba(198, 40, 40, 0.03), rgba(255, 112, 67, 0.03));
  padding: 24px;
  border-radius: 12px;
  border: 1px solid var(--border-color);
  margin-bottom: 28px;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
}

.form-row.full {
  grid-template-columns: 1fr;
}

.form-group {
  position: relative;
  margin: 0;
}

.form-group label {
  display: block;
  margin-bottom: 8px;
  color: var(--text-dark);
  font-size: 0.95rem;
  font-weight: 600;
  letter-spacing: 0.3px;
}

.add-form input,
.add-form textarea,
.add-form select {
  width: 100%;
  padding: 12px 14px;
  border-radius: 8px;
  border: 1.5px solid var(--border-color);
  outline: none;
  font-size: 1rem;
  background: #fff;
  transition: var(--transition);
  font-family: 'Poppins', sans-serif;
  color: var(--text-dark);
}

.add-form input:focus,
.add-form textarea:focus,
.add-form select:focus {
  border-color: var(--primary);
  background: #fff;
  box-shadow: 0 0 0 3px rgba(198, 40, 40, 0.08);
}

.add-form textarea {
  resize: vertical;
  min-height: 100px;
}

.add-form button {
  width: 100%;
  padding: 13px 24px;
  border-radius: 8px;
  border: none;
  font-weight: 600;
  font-size: 1rem;
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: white;
  cursor: pointer;
  transition: var(--transition);
  box-shadow: var(--shadow-sm);
  margin-top: 12px;
  letter-spacing: 0.3px;
}

.add-form button:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 16px rgba(198, 40, 40, 0.2);
}

.add-form button:active {
  transform: translateY(0);
}

/* TABLES */
.table-container {
  overflow-x: auto;
  margin-top: 24px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
}

table {
  width: 100%;
  border-collapse: collapse;
  background: #fff;
}

table th {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: white;
  padding: 14px 16px;
  text-align: left;
  font-weight: 700;
  font-size: 0.95rem;
  letter-spacing: 0.3px;
  position: sticky;
  top: 0;
  z-index: 10;
}

table td {
  padding: 14px 16px;
  border-bottom: 1px solid var(--border-color);
  font-size: 0.95rem;
  color: var(--text-dark);
}

table tbody tr:hover {
  background-color: rgba(198, 40, 40, 0.02);
}

table tbody tr:nth-child(even) {
  background-color: #fafafa;
}

/* BUTTONS */
.delete-btn,
.send-btn {
  color: #fff;
  font-weight: 600;
  text-decoration: none;
  padding: 8px 16px;
  border-radius: 6px;
  transition: var(--transition);
  font-size: 0.9rem;
  display: inline-block;
  border: none;
  outline: none;
  cursor: pointer;
  box-shadow: var(--shadow-sm);
}

.delete-btn {
  background: linear-gradient(135deg, #c62828 0%, #8e0000 100%);
}

.delete-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(198, 40, 40, 0.2);
}

.send-btn {
  background: linear-gradient(135deg, #43a047 0%, #2e7d32 100%);
}

.send-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(67, 160, 71, 0.2);
}

/* BADGES */
.badge {
  display: inline-block;
  padding: 6px 14px;
  border-radius: 20px;
  font-size: 0.85rem;
  color: white;
  font-weight: 700;
  letter-spacing: 0.3px;
  box-shadow: var(--shadow-sm);
}

.badge.Earthquake {
  background: linear-gradient(135deg, #ff9800, #f57c00);
}

.badge.Fire {
  background: linear-gradient(135deg, #f44336, #d32f2f);
}

.badge.Typhoon {
  background: linear-gradient(135deg, #29b6f6, #0277bd);
}

.badge.SuspendedClass {
  background: linear-gradient(135deg, #43a047, #2e7d32);
}

.badge.User {
  background: linear-gradient(135deg, #757575, #424242);
}

.badge.Admin {
  background: linear-gradient(135deg, #c62828, #8e0000);
}

/* NOTIFICATIONS */
.success-popup,
.error-popup {
  position: fixed;
  top: 24px;
  right: 24px;
  min-width: 300px;
  z-index: 2000;
  padding: 18px 24px;
  border-radius: 8px;
  font-size: 1rem;
  font-weight: 600;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
  animation: slideIn 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
}

.success-popup {
  background: linear-gradient(135deg, #4caf50, #388e3c);
  color: white;
  border-left: 4px solid #2e7d32;
}

.error-popup {
  background: linear-gradient(135deg, #f44336, #d32f2f);
  color: white;
  border-left: 4px solid #b71c1c;
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateX(40px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

/* SCROLLBAR */
::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}

::-webkit-scrollbar-track {
  background: var(--bg-light);
}

::-webkit-scrollbar-thumb {
  background: var(--primary);
  border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
  background: var(--primary-dark);
}

/* RESPONSIVE */
@media (max-width: 1200px) {
  main {
    padding: 24px 20px;
  }
  
  .section-card {
    padding: 24px;
  }
  
  .form-row {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 768px) {
  .sidebar {
    width: 100%;
    position: static;
    height: auto;
    max-height: auto;
  }
  
  .content-area {
    margin-left: 0;
  }
  
  header {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }
  
  header h1 {
    font-size: 1.4rem;
  }
  
  header h1 i {
    font-size: 1.4rem;
  }
  
  a.logout {
    align-self: flex-end;
  }
  
  main {
    padding: 20px;
  }
  
  .section-card {
    padding: 16px;
    margin-bottom: 20px;
  }
  
  h2 {
    font-size: 1.2rem;
  }
  
  table th,
  table td {
    padding: 10px 8px;
    font-size: 0.85rem;
  }
  
  .add-form {
    padding: 16px;
  }
  
  .sidebar-menu ul li a {
    padding: 12px 20px;
  }
}

@media (max-width: 480px) {
  header h1 {
    font-size: 1.2rem;
  }
  
  h2 {
    font-size: 1.1rem;
    gap: 8px;
  }
  
  h2 i {
    font-size: 1.3rem;
  }
  
  .section-card {
    padding: 12px;
  }
  
  .add-form button,
  .delete-btn,
  .send-btn {
    padding: 10px 12px;
    font-size: 0.85rem;
  }
}
</style>
</head>
<body>

<header>
  <h1><i class="fa-solid fa-triangle-exclamation"></i> CEC Emergency Alert System</h1>
  <a href="admin_logout.php" class="logout"><i class="fa-solid fa-sign-out-alt"></i> Logout</a>
</header>

<?php if($successMsg): ?>
<div class="success-popup"><i class="fa-solid fa-check-circle"></i> <?= $successMsg ?></div>
<?php endif; ?>
<?php if($errorMsg): ?>
<div class="error-popup"><i class="fa-solid fa-exclamation-circle"></i> <?= $errorMsg ?></div>
<?php endif; ?>

<div class="main-wrapper">
  <aside class="sidebar">
    <div class="sidebar-brand">
      <h3><i class="fa-solid fa-gauge-high"></i> Dashboard</h3>
    </div>
    
    <div class="sidebar-menu">
      <h5>Main Navigation</h5>
      <ul>
        <li><a href="#alerts" class="nav-link"><i class="fa-solid fa-bell"></i> Alerts</a></li>
        <li><a href="#users" class="nav-link"><i class="fa-solid fa-users"></i> Users</a></li>
        <?php if($role === 'superadmin'): ?>
        <li><a href="#admins" class="nav-link"><i class="fa-solid fa-user-tie"></i> Admins</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </aside>

  <div class="content-area">
    <main>
  <!-- Alerts Section -->
  <div class="section-card" id="alerts" style="margin-y: 5%">
    <h2><i class="fa-solid fa-bell"></i> Alerts Management</h2>
    <form class="add-form" method="POST">
      <div class="form-row full">
        <div class="form-group">
          <label>Alert Title</label>
          <input type="text" name="alert_title" placeholder="Enter alert title" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Alert Type</label>
          <select name="alert_type" required>
            <option value="">Select alert type</option>
            <option value="Earthquake">Earthquake</option>
            <option value="Fire">Fire</option>
            <option value="Typhoon">Typhoon</option>
            <option value="SuspendedClass">Suspended Class</option>
          </select>
        </div>
      </div>
      <div class="form-row full">
        <div class="form-group">
          <label>Alert Message</label>
          <textarea name="alert_message" placeholder="Enter detailed alert message" required></textarea>
        </div>
      </div>
      <button type="submit" name="add_alert"><i class="fa-solid fa-plus"></i> Create Alert</button>
    </form>

    <div class="table-container">
      <table>
        <tr>
          <th><i class="fa-solid fa-heading"></i> Title</th>
          <th><i class="fa-solid fa-tag"></i> Type</th>
          <th><i class="fa-solid fa-message"></i> Message</th>
          <th><i class="fa-solid fa-check"></i> Safe</th>
          <th><i class="fa-solid fa-times"></i> Unsafe</th>
          <th><i class="fa-solid fa-cog"></i> Action</th>
        </tr>
        <?php foreach($alertsWithResponses as $item): ?>
          <tr>
            <td><?= htmlspecialchars($item['alert']['alert_title']) ?></td>
            <td><span class="badge <?= htmlspecialchars($item['alert']['alert_type']) ?>"><?= htmlspecialchars($item['alert']['alert_type']) ?></span></td>
            <td><?= htmlspecialchars(substr($item['alert']['alert_message'], 0, 50)) ?>...</td>
            <td><strong><?= $item['safe'] ?></strong></td>
            <td><strong><?= $item['unsafe'] ?></strong></td>
            <td><a href="?delete_alert_id=<?= $item['alert']['alert_id'] ?>" class="delete-btn"><i class="fa-solid fa-trash"></i> Delete</a></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>

  <!-- Users Section -->
  <div class="section-card" id="users">
    <h2><i class="fa-solid fa-users"></i> Users Management</h2>
    <form class="add-form" method="POST">
      <input type="hidden" name="add_user" value="1">
      
      <div class="form-row">
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="full_name" placeholder="Enter full name" required>
        </div>
        <div class="form-group">
          <label>Email Address</label>
          <input type="email" name="email_address" placeholder="Enter email address" required>
        </div>
      </div>
      
      <div class="form-row">
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" placeholder="Enter password" required>
        </div>
        <div class="form-group">
          <label>Role</label>
          <select name="role" required>
            <option value="">Select role</option>
            <option value="User">User</option>
            <?php if($role==='superadmin'){ ?><option value="Admin">Admin</option><?php } ?>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Contact Number</label>
          <input type="text" name="contact_number" placeholder="+1 (555) 000-0000">
        </div>
        <div class="form-group">
          <label>Alert Preference</label>
          <select name="alert_preference">
            <option value="ALL">All Alerts</option>
            <option value="Earthquake">Earthquake</option>
            <option value="Fire">Fire</option>
            <option value="Typhoon">Typhoon</option>
            <option value="SuspendedClass">Suspended Class</option>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Emergency Contact Person</label>
          <input type="text" name="contact_person" placeholder="Contact person name">
        </div>
        <div class="form-group">
          <label>Emergency Contact Number</label>
          <input type="text" name="contact_person_number" placeholder="Phone number">
        </div>
      </div>

      <div class="form-row full">
        <div class="form-group">
          <label>Emergency Contact Email</label>
          <input type="email" name="contact_person_email" placeholder="Email address">
        </div>
      </div>

      <button type="submit"><i class="fa-solid fa-user-plus"></i> Add User</button>
    </form>

    <div class="table-container">
      <table>
        <tr>
          <th><i class="fa-solid fa-user"></i> Name</th>
          <th><i class="fa-solid fa-envelope"></i> Email</th>
          <th><i class="fa-solid fa-user-tag"></i> Role</th>
          <th><i class="fa-solid fa-phone"></i> Contact</th>
          <th><i class="fa-solid fa-cog"></i> Action</th>
        </tr>
        <?php while($user = $all_users->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($user['full_name']) ?></td>
            <td><?= htmlspecialchars($user['email_address']) ?></td>
            <td><span class="badge <?= htmlspecialchars($user['role']) ?>"><?= htmlspecialchars($user['role']) ?></span></td>
            <td><?= htmlspecialchars($user['contact_number']) ?></td>
            <td><a href="?delete_user_id=<?= $user['id'] ?>" class="delete-btn" onclick="return confirm('Are you sure?')"><i class="fa-solid fa-trash"></i> Delete</a></td>
          </tr>
        <?php endwhile; ?>
      </table>
    </div>
  </div>

  <!-- Admins Section (only for superadmin) -->
  <?php if($role==='superadmin'): ?>
  <div class="section-card" id="admins">
    <h2><i class="fa-solid fa-user-tie"></i> Admins Management</h2>
    <div class="table-container">
      <table>
        <tr>
          <th><i class="fa-solid fa-user"></i> Name</th>
          <th><i class="fa-solid fa-envelope"></i> Email</th>
          <th><i class="fa-solid fa-user-tag"></i> Role</th>
          <th><i class="fa-solid fa-cog"></i> Action</th>
        </tr>
        <?php foreach($admins as $admin): ?>
          <tr>
            <td><?= htmlspecialchars($admin['full_name']) ?></td>
            <td><?= htmlspecialchars($admin['email']) ?></td>
            <td><span class="badge <?= htmlspecialchars($admin['role']) ?>"><?= htmlspecialchars($admin['role']) ?></span></td>
            <td><a href="?delete_admin_id=<?= $admin['admin_id'] ?>" class="delete-btn" onclick="return confirm('Are you sure?')"><i class="fa-solid fa-trash"></i> Delete</a></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
  <?php endif; ?>

    </main>
  </div>
</div>

<script>
// Auto-hide notifications after 5 seconds
setTimeout(() => {
  document.querySelectorAll('.success-popup, .error-popup').forEach(el => {
    el.style.animation = 'slideOut 0.4s cubic-bezier(0.25, 0.8, 0.25, 1) forwards';
    setTimeout(() => el.remove(), 400);
  });
}, 5000);

// Smooth scroll to sections
document.querySelectorAll('.nav-link').forEach(link => {
  link.addEventListener('click', function(e) {
    const href = this.getAttribute('href');
    if (href.startsWith('#')) {
      e.preventDefault();
      const target = document.querySelector(href);
      if (target) {
        target.scrollIntoView({ behavior: 'smooth' });
        // Update active state
        document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
        this.classList.add('active');
      }
    }
  });
});

// Add slideOut animation keyframes
const style = document.createElement('style');
style.textContent = `
  @keyframes slideOut {
    to {
      opacity: 0;
      transform: translateX(40px);
    }
  }
`;
document.head.appendChild(style);
</script>
</body>
</html>

