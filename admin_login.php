<?php
session_start();
include 'db_connect.php';

$error = "";

// --- AUTO CREATE MAIN ADMIN IF NOT EXISTS ---
$adminEmail = 'admin@EmergencyAlert.com';
$adminPlainPassword = 'admin123';
$adminFullName = 'Main Admin';
$adminRole = 'superadmin';

$sqlCheck = "SELECT admin_id FROM tbladmin WHERE email = ?";
if ($stmtCheck = $conn->prepare($sqlCheck)) {
    $stmtCheck->bind_param("s", $adminEmail);
    $stmtCheck->execute();
    $stmtCheck->store_result();

    if ($stmtCheck->num_rows == 0) {
        $hashedPassword = password_hash($adminPlainPassword, PASSWORD_DEFAULT);
        $sqlInsert = "INSERT INTO tbladmin (full_name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())";
        if ($stmtInsert = $conn->prepare($sqlInsert)) {
            $stmtInsert->bind_param("ssss", $adminFullName, $adminEmail, $hashedPassword, $adminRole);
            $stmtInsert->execute();
            $stmtInsert->close();
        }
    }
    $stmtCheck->close();
}

// --- HANDLE LOGIN ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $sql = "SELECT admin_id, full_name, password, role FROM tbladmin WHERE email = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_role'] = $admin['role'];
                $_SESSION['login_success'] = "You have successfully logged in!"; // SUCCESS MESSAGE
                header("Location: admin_dashboard.php");
                exit;
            } else {
                $error = "Invalid password.";
            }
        } else {
            $error = "No admin account found with this email.";
        }
        $stmt->close();
    } else {
        $error = "Database error: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cebu Eastern College | Admin Login</title>
<style>
:root {
    --primary: #c62828;
    --primary-dark: #8e0000;
    --radius: 14px;
    --transition: all 0.4s ease;
}

body {
    font-family: "Segoe UI", Roboto, Arial, sans-serif;
    background: linear-gradient(135deg, #ffe3e3, #ffcdd2);
    height: 100vh;
    margin: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
}

/* Floating shapes */
.bg-shape {
    position: absolute;
    border-radius: 50%;
    filter: blur(100px);
    opacity: 0.4;
    animation: float 8s ease-in-out infinite alternate;
}
.bg-shape:nth-child(1) { width: 250px; height: 250px; background: #ef5350; top: 10%; left: 8%; }
.bg-shape:nth-child(2) { width: 300px; height: 300px; background: #ff7043; bottom: 10%; right: 8%; }
@keyframes float { from { transform: translateY(0);} to { transform: translateY(-25px); } }

/* Form */
form {
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(15px);
    padding: 40px 45px;
    border-radius: var(--radius);
    box-shadow: 0 8px 30px rgba(0,0,0,0.1);
    width: 380px;
    text-align: center;
    animation: fadeInUp 0.7s ease;
    position: relative;
    z-index: 1;
}
@keyframes fadeInUp { from {opacity:0; transform:translateY(20px);} to {opacity:1; transform:translateY(0);} }
form:hover { transform: translateY(-4px); }

form img { width: 85px; margin-bottom: 10px; }
h2 { color: var(--primary-dark); margin-bottom: 25px; font-size: 22px; }

.error-msg {
    background: #fdecea;
    color: #b71c1c;
    border: 1px solid #f5c2c7;
    border-radius: 8px;
    padding: 12px;
    text-align: center;
    font-size: 14px;
    margin-bottom: 20px;
    animation: fadeInUp 0.5s ease;
}

/* Input */
.input-group { position: relative; margin: 18px 0; }
.input-group input {
    width: 100%; padding: 12px 10px;
    border: 1px solid #ccc; border-radius: 8px;
    font-size: 14px; outline: none; background: none;
    transition: var(--transition);
}
.input-group input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 8px rgba(198, 40, 40, 0.3);
}
.input-group label {
    position: absolute; left: 12px; top: 12px;
    color: #777; font-size: 14px; pointer-events: none;
    transition: var(--transition); background: white; padding: 0 5px;
}
.input-group input:focus + label,
.input-group input:not(:placeholder-shown) + label {
    top: -8px; left: 8px; font-size: 12px; color: var(--primary-dark);
}

/* Button */
button {
    width: 100%; padding: 12px; background: var(--primary);
    border: none; border-radius: 8px; color: white;
    font-size: 15px; font-weight: 600; cursor: pointer; margin-top: 10px;
    transition: var(--transition);
}
button:hover { background: var(--primary-dark); transform: translateY(-2px); }

.footer-text {
    margin-top: 15px; font-size: 12px; color: #666;
}

@media (max-width: 420px) { form { width: 90%; padding: 30px; } }
</style>
</head>
<body>

<div class="bg-shape"></div>
<div class="bg-shape"></div>

<form method="POST">
    <img src="photos/LOGO SCHOOL.jpg" alt="CEC Logo">
    <h2>Admin Login</h2>

    <?php if(!empty($error)): ?>
        <div class="error-msg"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="input-group">
        <input type="email" name="email" placeholder=" " required>
        <label>Email</label>
    </div>

    <div class="input-group">
        <input type="password" name="password" placeholder=" " required>
        <label>Password</label>
    </div>

    <button type="submit">Login</button>
    <div class="footer-text">
        &copy; <?= date("Y"); ?> Cebu Eastern College | Admin Access
    </div>
</form>

</body>
</html>
