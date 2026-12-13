<?php
session_start();
if (isset($_SESSION['user_logged_in'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cebu Eastern College | Campus Emergency Alert System</title>
<style>
/* === Global Layout === */
body {
    font-family: 'Poppins', 'Segoe UI', sans-serif;
    margin: 0;
    height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    background: linear-gradient(135deg, #ffebee, #ffcdd2);
    overflow: hidden;
}

/* === Animated background circles (soft red/orange glow) === */
.bg-shape {
    position: absolute;
    border-radius: 50%;
    filter: blur(100px);
    opacity: 0.4;
    animation: float 8s ease-in-out infinite alternate;
}
.bg-shape:nth-child(1) {
    width: 250px; height: 250px;
    background: #ef5350;
    top: 10%; left: 10%;
    animation-delay: 0s;
}
.bg-shape:nth-child(2) {
    width: 300px; height: 300px;
    background: #ff7043;
    bottom: 15%; right: 10%;
    animation-delay: 3s;
}
@keyframes float {
    from { transform: translateY(0); }
    to { transform: translateY(-25px); }
}

/* === Main Card === */
.container {
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(239, 83, 80, 0.3);
    padding: 40px 50px;
    text-align: center;
    max-width: 420px;
    width: 90%;
    z-index: 5;
    animation: fadeIn 1s ease-in-out;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

/* === Typography === */
h1 {
    color: #c62828;
    font-size: 28px;
    margin-bottom: 5px;
}
h2 {
    color: #d32f2f;
    font-size: 20px;
    margin-bottom: 20px;
}
p {
    color: #444;
    font-size: 15px;
    margin-bottom: 35px;
    line-height: 1.5;
}

/* === Buttons === */
button {
    background: linear-gradient(135deg, #d32f2f, #b71c1c);
    color: white;
    border: none;
    border-radius: 10px;
    padding: 12px 30px;
    margin: 8px;
    font-size: 16px;
    font-weight: 500;
    cursor: pointer;
    box-shadow: 0 4px 10px rgba(183, 28, 28, 0.3);
    transition: all 0.3s ease;
}
button:hover {
    background: linear-gradient(135deg, #b71c1c, #d32f2f);
    transform: translateY(-2px);
}

/* === Footer === */
footer {
    position: absolute;
    bottom: 15px;
    font-size: 13px;
    color: #333;
    text-align: center;
}

/* === Responsive Design === */
@media (max-width: 480px) {
    .container {
        padding: 30px 25px;
        max-width: 90%;
    }
    h1 { font-size: 22px; }
    h2 { font-size: 18px; }
    p { font-size: 14px; }
    button {
        width: 100%;
        margin: 10px 0;
        font-size: 15px;
    }
}
</style>
</head>
<body>

    <!-- Background shapes -->
    <div class="bg-shape"></div>
    <div class="bg-shape"></div>

    <div class="container">
        <h1>Cebu Eastern College</h1>
        <h2>Campus Emergency Alert System</h2>
        <p>Be informed, stay safe. Receive timely alerts and notifications during campus emergencies.</p>
        <div>
            <button onclick="window.location.href='Sign_Up.php'">Sign Up</button>
            <button onclick="window.location.href='login.php'">Login</button>
        </div>
    </div>

    <footer>© 2025 Cebu Eastern College | Campus Emergency Alert System</footer>

</body>
</html>
