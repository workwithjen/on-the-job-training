<?php
session_start();
include 'db_connect.php';

if (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true) {
    header("Location: about.php");
    exit();
}

$errorMsg = '';
$successMsg = $_SESSION['registered_success'] ?? '';
unset($_SESSION['registered_success']);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (!empty($email) && !empty($password)) {
        $sql = "SELECT * FROM tblusers WHERE email_address = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user) {
            if (password_verify($password, $user['password'])) {
                if ($user['approved'] != 1) {
                    $errorMsg = "⏳ Your account is waiting for admin approval.";
                } else {
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['user_logged_in'] = true;
                    $_SESSION['login_success'] = "✅ Welcome, {$user['full_name']}!";
                    header("Location: about.php");
                    exit();
                }
            } else {
                $errorMsg = "❌ Invalid password.";
            }
        } else {
            $errorMsg = "❌ No user account found with this email.";
        }

        $stmt->close();
    } else {
        $errorMsg = "⚠️ Please enter both email and password.";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cebu Eastern College | Campus Login</title>
<style>
:root {
    --primary: #c62828;
    --primary-dark: #8e0000;
    --bg: #fff5f5;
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
    flex-direction: column;
    padding: 20px;
    border-radius: var(--radius);
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
    background-color: rgba(255, 255, 255, 0.8);
    align-items: center;
    position: relative;
}

/* Floating background shapes */
.bg-shape {
    position: absolute;
    border-radius: 50%;
    filter: blur(100px);
    opacity: 0.4;
    animation: float 8s ease-in-out infinite alternate;
}
.bg-shape:nth-child(1) { width: 250px; height: 250px; background: #ef5350; top: 10%; left: 8%; }
.bg-shape:nth-child(2) { width: 300px; height: 300px; background: #ff7043; bottom: 10%; right: 8%; }
@keyframes float { from { transform: translateY(0); } to { transform: translateY(-25px); } }

/* Login Form */
form {
    background: rgba(255, 255, 255, 0.95);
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
.input-group input { width: 100%; padding: 12px 10px; border: 1px solid #ccc; border-radius: 8px; font-size: 14px; outline: none; background: none; transition: var(--transition); }
.input-group input:focus { border-color: var(--primary); box-shadow: 0 0 8px rgba(198, 40, 40, 0.3); }
.input-group label { position: absolute; left: 12px; top: 12px; color: #777; font-size: 14px; pointer-events: none; transition: var(--transition); background: white; padding: 0 5px; }
.input-group input:focus + label,
.input-group input:not(:placeholder-shown) + label { top: -8px; left: 8px; font-size: 12px; color: var(--primary-dark); }

/* Button */
button { width: 100%; padding: 12px; background: var(--primary); border: none; border-radius: 8px; color: white; font-size: 15px; font-weight: 600; cursor: pointer; margin-top: 10px; transition: var(--transition); }
button:hover { background: var(--primary-dark); transform: translateY(-2px); }

/* Sign-up link */
.signup-text { margin-top: 18px; font-size: 14px; color: #555; }
.signup-text a { color: var(--primary); font-weight: 600; text-decoration: none; transition: var(--transition); }
.signup-text a:hover { color: var(--primary-dark); text-decoration: underline; }

/* (removed top toast styles - using inline .error-msg inside the form to match admin_login.php) */

@keyframes fadeInUp { from { opacity: 0; transform: translateY(20px);} to { opacity: 1; transform: translateY(0);} }
@media (max-width: 480px) { form { width: 90%; padding: 25px; } h2 { font-size: 20px; } }
</style>
</head>
<body>

<div class="bg-shape"></div>
<div class="bg-shape"></div>

<form method="POST">
    <img src="photos/LOGO SCHOOL.jpg" alt="CEC Logo">
    <h2>Campus Login</h2>

    <div class="input-group">
        <input type="email" name="email" placeholder=" " required>
        <label>Email</label>
    </div>

    <div class="input-group">
        <input type="password" name="password" placeholder=" " required>
        <label>Password</label>
    </div>

    <button type="submit">Login</button>
    <p class="signup-text">
        Don’t have an account? <a href="sign_up.php">Sign Up</a>
    </p>

    <?php if (!empty($errorMsg)): ?>
        <div class="error-msg"><?= htmlspecialchars($errorMsg) ?></div>
    <?php elseif (!empty($successMsg)): ?>
        <div class="error-msg" style="background:#eafaf1;color:#1b5e20;border-color:#a5d6a7;">
            <?= htmlspecialchars($successMsg) ?>
        </div>
    <?php endif; ?>

</form>

</body>
</html>
