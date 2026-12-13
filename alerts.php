<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';

$user_id = $_SESSION['user_id'] ?? 0;

// ✅ Mark all unread alerts as read when the user visits this page
$stmt = $conn->prepare("
    INSERT INTO tblalerts_reads (alert_id, user_id)
    SELECT alert_id, ? FROM tblalerts a
    WHERE NOT EXISTS (
        SELECT 1 FROM tblalerts_reads r
        WHERE r.alert_id = a.alert_id AND r.user_id = ?
    )
");
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$stmt->close();

// ✅ Count unread alerts
$stmt = $conn->prepare("
    SELECT COUNT(*) AS unread_count 
    FROM tblalerts a
    LEFT JOIN tblalerts_reads r 
      ON a.alert_id = r.alert_id 
      AND r.user_id = ?
    WHERE r.alert_id IS NULL
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$unread_count = $result->fetch_assoc()['unread_count'] ?? 0;
$stmt->close();

// ✅ Fetch latest emergency alert (Earthquake, Fire, Typhoon)
$stmt = $conn->prepare("
    SELECT alert_id, alert_title, alert_message 
    FROM tblalerts 
    WHERE alert_type IN ('Earthquake', 'Fire', 'Typhoon') 
    ORDER BY created_at DESC 
    LIMIT 1
");
$stmt->execute();
$latest_alert = $stmt->get_result()->fetch_assoc();
$stmt->close();

// ✅ Check if user already responded
$hasResponded = false;
if ($latest_alert) {
    $stmt = $conn->prepare("
        SELECT 1 FROM tbl_alert_responses 
        WHERE alert_id = ? AND user_id = ?
    ");
    $stmt->bind_param("ii", $latest_alert['alert_id'], $user_id);
    $stmt->execute();
    $hasResponded = $stmt->get_result()->num_rows > 0;
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cebu Eastern College | Alerts</title>

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<!-- AOS Animation -->
<link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

<style>
:root {
    --primary: #b71c1c;
    --primary-dark: #8e0000;
    --accent: #fdd835;
    --bg-gradient: linear-gradient(135deg, #fff5f5, #ffe3e3, #ffcccc);
    --card-bg: #fff7f7;
    --white: #ffffff;
    --text-dark: #2c2c2c;
    --text-muted: #5f5f5f;
    --radius: 16px;
    --transition: all 0.3s ease;
    --shadow: 0 8px 25px rgba(0,0,0,0.12);
}

/* ---- Body ---- */
body {
    font-family: "Poppins", "Segoe UI", sans-serif;
    background: var(--bg-gradient);
    margin: 0;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    color: var(--text-dark);
    overflow-x: hidden;
}

/* ---- Header ---- */
header {
    background: linear-gradient(90deg, var(--primary-dark), var(--primary));
    color: white;
    width: 100%;
    text-align: center;
    padding: 20px 0;
    font-size: 22px;
    font-weight: 700;
    letter-spacing: 1px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    position: sticky;
    top: 0;
    z-index: 10;
}

.header-content {
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}

.notification-wrapper {
    position: absolute;
    right: 20px;
    display: flex;
    align-items: center;
}

.notification-icon {
    font-size: 22px;
    cursor: pointer;
    color: var(--accent);
    transition: transform 0.3s ease;
}

.notification-icon:hover {
    transform: rotate(-10deg) scale(1.1);
}

/* ---- Notification Badge ---- */
.notification-badge {
    position: absolute;
    top: -8px;
    right: -10px;
    background-color: var(--accent);
    color: var(--primary-dark);
    border-radius: 50%;
    padding: 3px 7px;
    font-size: 12px;
    font-weight: 700;
    box-shadow: 0 0 8px rgba(0,0,0,0.3);
    animation: pulseBadge 1.5s infinite;
}

@keyframes pulseBadge {
    0% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.2); opacity: 0.8; }
    100% { transform: scale(1); opacity: 1; }
}

/* ---- Container ---- */
.container {
    background: var(--white);
    margin-top: 45px;
    padding: 40px;
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    width: 470px;
    max-width: 92%;
    transition: var(--transition);
}

/* ---- Alert Card ---- */
.alert-card {
    border-left: 6px solid var(--primary);
    background: var(--card-bg);
    padding: 20px 22px;
    border-radius: 12px;
    margin-bottom: 20px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.06);
    transition: var(--transition);
}
.alert-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.1);
}

/* ---- Alert Title ---- */
.alert-title {
    font-weight: 700;
    color: var(--primary-dark);
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    font-size: 17px;
}
.alert-title i {
    margin-right: 10px;
    color: var(--primary);
    font-size: 18px;
}

/* ---- Alert Message ---- */
.alert-message {
    font-size: 15px;
    color: var(--text-muted);
    margin-bottom: 8px;
    line-height: 1.5;
}

/* ---- Alert Time ---- */
.alert-time {
    font-size: 13px;
    color: #999;
}

/* ---- Button ---- */
button {
    width: 100%;
    padding: 12px;
    background: linear-gradient(90deg, var(--primary), var(--primary-dark));
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    margin-top: 25px;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.15);
}
button:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 15px rgba(0,0,0,0.2);
}

/* ---- Responsive ---- */
@media(max-width:480px){
    .container{padding:25px; width:90%;}
    header{font-size:18px; padding:15px 0;}
}
</style>
</head>
<body>

<header data-aos="fade-down">
  <div class="header-content">
      <div class="header-title">
          <i class="fa-solid fa-bell"></i> CEC Alerts & Notifications
      </div>
      <div class="notification-wrapper">
          <i class="fa-solid fa-bell notification-icon"></i>
          <?php if ($unread_count > 0): ?>
            <span class="notification-badge" id="notifCount"><?= $unread_count ?></span>
          <?php endif; ?>
      </div>
  </div>
</header>

<div class="container" data-aos="zoom-in">

<?php
$sql = "SELECT alert_title, alert_message, alert_type, created_at 
        FROM tblalerts 
        ORDER BY created_at DESC";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $title = htmlspecialchars($row['alert_title']);
        $message = htmlspecialchars($row['alert_message']);
        $type = htmlspecialchars($row['alert_type']);
        $time = date("F d, Y - g:i A", strtotime($row['created_at']));

        echo "
        <div class='alert-card' data-aos='fade-up'>
            <div class='alert-title'><i class='fa-solid fa-triangle-exclamation'></i> $title ($type)</div>
            <div class='alert-message'>$message</div>
            <div class='alert-time'>Posted: $time</div>
        </div>
        ";
    }
} else {
    echo "<div class='alert-card' data-aos='fade-up'><i class='fa-solid fa-circle-info'></i> No alerts available.</div>";
}
?>

<!-- Go Back Button -->
<button onclick="window.location.href='about.php'" data-aos="fade-up">
  <i class="fa-solid fa-arrow-left"></i> Go Back to About Page
</button>

</div>

<!-- AOS Script -->
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
AOS.init({
    duration: 900,
    once: true
});
</script>

<!--     Response Submission Script -->
<script>
function submitResponse(status) {
  fetch('submit_response.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({
      alert_id: <?= $latest_alert['alert_id'] ?>,
      response: status
    })
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      document.getElementById('calamityPopup').style.display = 'none';
      alert('Response submitted. Thank you!');
    } else {
      alert('Failed to submit response.');
    }
  });
}
</script>
</body>
</html>
