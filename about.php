<?php
session_start();
include 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Get user info from session
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Fetch latest alert
$sql = "SELECT * FROM tblalerts ORDER BY created_at DESC LIMIT 1";
$result = $conn->query($sql);
$latest_alert = $result->fetch_assoc();
?>

<?php
// PROTECT PAGE
if (!isset($skip_redirect) && (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true)) {
    header("Location: login.php");
    exit();
}

// --- VARIABLES ---
$user_id = $_SESSION['user_id'] ?? 0;
$toast = null;

// --- TOAST MESSAGE HANDLER ---
if (isset($_SESSION['toast'])) {
    $toast = $_SESSION['toast'];
    unset($_SESSION['toast']); // show once only
}

// --- AUTO-MARK ALERTS AS READ (when user visits alerts.php) ---
$current_page = basename($_SERVER['PHP_SELF']);
if ($current_page === 'alerts.php' && $user_id > 0) {
    $markReadQuery = "
        INSERT INTO tblalerts_reads (alert_id, user_id)
        SELECT a.alert_id, ?
        FROM tblalerts a
        LEFT JOIN tblalerts_reads r 
            ON a.alert_id = r.alert_id AND r.user_id = ?
        WHERE r.alert_id IS NULL
    ";
    $stmt = $conn->prepare($markReadQuery);
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $stmt->close();
}

// --- FETCH UNREAD ALERT COUNT ---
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
<title>Cebu Eastern College | Emergency Alert - About</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://unpkg.com/aos@2.3.4/dist/aos.css" rel="stylesheet">

<style>
:root {
  --primary: #b71c1c;
  --accent: #ff4d4d;
  --bg: #0d1926;
  --card: rgba(255, 255, 255, 0.07);
  --text-light: #cfd8dc;
  --text-bright: #ffffff;
  --shadow: 0 8px 25px rgba(0,0,0,0.3);
  --transition: all 0.4s ease;
}

* { margin:0; padding:0; box-sizing:border-box; scroll-behavior:smooth; }

body {
  font-family: "Poppins", sans-serif;
  background: var(--bg);
  color: var(--text-light);
}
/* 🔥 Emergency Alert Popup Theme */
.popup-overlay {
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: rgba(0, 0, 0, 0.7);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  animation: fadeIn 0.3s ease-in-out;
}

/* Popup Box */
.popup-box {
  background: #fff;
  padding: 35px 25px;
  border-radius: 18px;
  box-shadow: 0 10px 40px rgba(255, 0, 0, 0.3);
  text-align: center;
  max-width: 420px;
  width: 90%;
  border-top: 6px solid #e53935;
  animation: popUp 0.4s ease-in-out;
}

/* Alert Title */
.popup-box h2 {
  font-size: 1.6rem;
  color: #e53935;
  margin-bottom: 12px;
  letter-spacing: 1px;
  font-weight: 700;
}

/* Alert Message */
.popup-box p {
  color: #333;
  font-size: 1rem;
  margin-bottom: 25px;
  line-height: 1.5;
}

/* Buttons */
.popup-buttons button {
  margin: 10px;
  padding: 12px 25px;
  font-size: 16px;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.2s ease-in-out;
  font-weight: 600;
}

/* Safe Button */
.popup-buttons .safe-btn {
  background-color: #43a047;
  color: white;
}

.popup-buttons .safe-btn:hover {
  background-color: #2e7d32;
}

/* Unsafe Button */
.popup-buttons .unsafe-btn {
  background-color: #e53935;
  color: white;
}

.popup-buttons .unsafe-btn:hover {
  background-color: #b71c1c;
}

/* Animations */
@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes popUp {
  from { transform: scale(0.9); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}

/* SUCCESS TOAST */
.toast-success {
    position: fixed;
    top: 20px;
    left: 50%;
    transform: translateX(-50%) translateY(-50px);
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
    border-radius: 10px;
    padding: 15px 25px;
    font-size: 14px;
    font-weight: 600;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    opacity: 0;
    z-index: 9999;
    transition: all 0.5s ease;
}
.toast-success.show {
    opacity: 1;
    transform: translateX(-50%) translateY(0);
}

/* HEADER */
header {
  position: sticky;
  top: 0;
  background: rgba(183, 28, 28, 0.35);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  color: #fff;
  padding: 15px 40px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  z-index: 200;
  box-shadow: 0 3px 20px rgba(255, 255, 255, 0.25);
  transition: background 0.4s ease;
}

.logo {
  display:flex; align-items:center; gap:10px;
  font-weight:700; letter-spacing:1px;
}
.logo img {
  width:45px; height:45px; border-radius:50%;
  object-fit:cover;
  box-shadow:0 0 12px rgba(255, 0, 0, 0.6);
}
nav { display:flex; gap:15px; align-items:center; }
nav a {
  color:#fff; text-decoration:none;
  font-weight:600;
  padding:8px 12px;
  border-radius:8px;
  transition:var(--transition);
}
nav a:hover { background:rgba(255,255,255,0.15); transform:translateY(-2px); }

.alert-bell { position:relative; }
.alert-bell .badge {
  position:absolute;
  top:-6px; right:-10px;
  background:#ff5252; color:#fff;
  font-size:12px;
  padding:3px 7px;
  border-radius:50px;
  font-weight:bold;
}

/* HERO */
.hero {
  text-align:center;
  max-width:1000px;
  margin:80px auto;
  padding:60px 30px;
  background:var(--card);
  border-radius:20px;
  box-shadow:var(--shadow);
  backdrop-filter:blur(10px);
  border:1px solid rgba(255,255,255,0.1);
}
.hero img {
  width:100%;
  max-width:650px;
  border-radius:16px;
  margin-bottom:25px;
  box-shadow:0 8px 25px rgba(0,0,0,0.3);
}
.hero h1 {
  color:var(--text-bright);
  font-size:2.5rem;
  margin-bottom:10px;
}
.hero p {
  color:var(--text-light);
  font-size:1.05rem;
  margin-bottom:25px;
}
.btn {
  background:#e63946;
  color:#fff;
  padding:12px 30px;
  border-radius:12px;
  font-weight:700;
  text-decoration:none;
  box-shadow:0 0 15px rgba(230,57,70,0.4);
  transition:var(--transition);
}
.btn:hover {
  background:#c71f2a;
  transform:translateY(-3px);
  box-shadow:0 0 25px rgba(230,57,70,0.6);
}

/* INFO SECTION */
.info-section {
  max-width:1200px; margin:60px auto;
  display:grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap:25px; padding:0 20px;
}
.info-card {
  background:var(--card);
  padding:30px;
  border-radius:16px;
  box-shadow:var(--shadow);
  backdrop-filter: blur(10px);
  border:1px solid rgba(255,255,255,0.1);
  transition:transform 0.4s ease, box-shadow 0.4s ease;
}
.info-card:hover {
  transform:translateY(-8px);
  box-shadow:0 0 20px rgba(255,0,0,0.4);
}
.info-card .meta {
  display:flex; align-items:center; gap:12px;
  margin-bottom:8px;
}
.info-card .meta i {
  background:rgba(183,28,28,0.15);
  padding:10px;
  border-radius:10px;
  color:#ff4d4d;
  font-size:18px;
  box-shadow:0 0 10px rgba(255, 0, 0, 0.4);
  transition:transform 0.3s ease, box-shadow 0.3s ease;
}
.info-card:hover .meta i {
  transform: scale(1.2);
  box-shadow: 0 0 15px rgba(255, 0, 0, 0.7);
}
.info-card h3 { color:#ffffff; font-size:1.15rem; font-weight:700; }
.info-card p { margin-top:10px; color:var(--text-light); font-size:0.95rem; line-height:1.5; }

/* HOW IT WORKS */
.how-it-works {
  text-align:center;
  margin:80px auto;
  max-width:1200px;
  padding:50px 20px;
  background: radial-gradient(circle at center, rgba(183,28,28,0.08), transparent 80%);
  border-radius:20px;
}
.how-it-works h2 {
  color:#ffffff;
  margin-bottom:35px;
  font-size:1.8rem;
  font-weight:800;
}
.steps {
  display:grid;
  grid-template-columns: repeat(5, 1fr);
  gap:30px;
}
@media (max-width: 1200px) {
  .steps {
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  }
}
.step {
  background:var(--card);
  border-radius:16px;
  padding:28px;
  text-align:left;
  box-shadow:var(--shadow);
  backdrop-filter: blur(10px);
  border:1px solid rgba(255,255,255,0.1);
  transition:transform 0.4s ease, box-shadow 0.4s ease;
}
.step:hover {
  transform:translateY(-6px);
  box-shadow:0 0 25px rgba(255,0,0,0.4);
}
.icon-wrap {
  width:55px; height:55px;
  background:rgba(183,28,28,0.15);
  color:#ff4d4d;
  display:flex; align-items:center; justify-content:center;
  border-radius:12px;
  font-size:22px;
  margin-bottom:12px;
  box-shadow:0 0 12px rgba(255, 0, 0, 0.4);
  transition:transform 0.3s ease, box-shadow 0.3s ease;
}
.step:hover .icon-wrap {
  transform:scale(1.15);
  box-shadow:0 0 18px rgba(255, 0, 0, 0.8);
}
.step h3 { font-size:1.05rem; font-weight:700; color:#ffffff; }
.step p { font-size:0.95rem; color:var(--text-light); line-height:1.5; }

/* TEAM & TESTIMONIALS */
.team-section, .testimonial-section { max-width:1200px; margin:40px auto; padding:0 20px; }
  .team-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:20px; }
  .team-member { background:var(--card); padding:18px; border-radius:14px; box-shadow:var(--shadow); text-align:center; color:var(--text-light); transition:transform 0.25s ease, box-shadow 0.25s ease; }
.team-member:hover { transform:translateY(-6px); box-shadow:0 14px 40px rgba(0,0,0,0.25); }
.team-member .photo { width:110px; height:110px; border-radius:50%; margin:0 auto 12px; overflow:hidden; display:flex; align-items:center; justify-content:center; background:linear-gradient(180deg, rgba(255,255,255,0.06), rgba(255,255,255,0.02)); }
  .team-member .photo img { width:100%; height:100%; object-fit:cover; display:block; aspect-ratio:1/1; }
.team-member h4, .team-member .member-name { margin:6px 0 4px; color:var(--text-bright); font-size:1.05rem; }
.team-member p.role, .team-member .member-role { margin:0; font-size:0.9rem; color:var(--text-light); font-weight:700; }

.testimonial-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:18px; margin-top:18px; }
.testimonial-card { background:var(--card); padding:18px; border-radius:12px; box-shadow:var(--shadow); color:var(--text-light); display:flex; flex-direction:column; justify-content:space-between; }
.testimonial-card p { margin:0 0 12px; font-style:italic; }
.testimonial-card .author { font-weight:700; color:var(--text-bright); font-size:0.95rem; text-align:right; }

.section-heading { text-align:center; color:var(--text-bright); margin-bottom:18px; font-size:1.4rem; }


@media (max-width: 600px) {
  .hero { margin:30px 12px; padding:18px; }
  .team-member .photo { width:90px; height:90px; }
}

/* LIGHTBOX / IMAGE ZOOM */
.lightbox-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.75);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  opacity: 0;
  visibility: hidden;
  transition: opacity 0.28s ease, visibility 0.28s ease;
}
.lightbox-overlay.open { opacity: 1; visibility: visible; }
.lightbox-content { max-width: 92%; max-height: 92%; transform: scale(0.9); transition: transform 0.28s ease; }
.lightbox-overlay.open .lightbox-content { transform: scale(1); }
.lightbox-content img { width: auto; height: auto; max-width: 100%; max-height: 100%; border-radius: 8px; display:block; }
.lightbox-caption { margin-top:10px; color:#fff; text-align:center; font-weight:600; }
.lightbox-close { position: absolute; top:20px; right:20px; background: rgba(255,255,255,0.12); border-radius:8px; padding:8px; color:#fff; cursor:pointer; border:none; }

/* GALLERY */
  .gallery-section { max-width:1200px; margin:30px auto; padding:0 20px 30px; }
  /* mobile-first: 2 columns on small screens */
  .gallery-grid { display:grid; grid-template-columns: repeat(2, 1fr); gap:12px; }
  .gallery-item { overflow:hidden; border-radius:10px; cursor:pointer; box-shadow: 0 8px 30px rgba(0,0,0,0.12); }
  .gallery-item img { width:100%; height:180px; object-fit:cover; display:block; transition: transform 0.35s ease; aspect-ratio: 16/9; }
  .gallery-item:hover img { transform: scale(1.06); }
  @media (min-width: 768px) {
    .gallery-grid { grid-template-columns: repeat(4, 1fr); gap:14px; }
    .gallery-item img { height:220px; }
  }
  @media (min-width: 1200px) {
    .gallery-item img { height:280px; }
  }

/* FOOTER */
footer {
  background:rgba(255, 255, 255, 0.08);
  color:#fff;
  text-align:center;
  padding:30px 10px;
  margin-top:80px;
  font-size:14px;
  letter-spacing:0.5px;
  border-top:1px solid rgba(255,255,255,0.1);
  box-shadow:0 -3px 10px rgba(0,0,0,0.3);
}
</style>
</head>


<body>

<!-- SUCCESS LOGIN TOAST -->
<?php if (isset($_SESSION['login_success'])): ?>
    <div id="login-toast" class="toast-success"><?= htmlspecialchars($_SESSION['login_success']); ?></div>
    <?php unset($_SESSION['login_success']); ?>
<?php endif; ?>

<!-- ✅ INSERT POPUP HERE -->
<?php if ($latest_alert && !$hasResponded): ?>
<div id="calamityPopup" class="popup-overlay" role="dialog" aria-modal="true">
  <div class="popup-box" data-aos="zoom-in">
    <h3 style="color: red;">Are you safe during the <?= htmlspecialchars($latest_alert['alert_title']) ?>?</h3>
    <p><?= htmlspecialchars($latest_alert['alert_message']) ?></p>
    <div class="popup-buttons">
      <!-- use type="button" so it doesn't submit any parent form -->
      <button id="btnSafe" type="button">✅ SAFE</button>
      <button id="btnUnsafe" type="button">❌ UNSAFE</button>
    </div>
  </div>
</div>
<?php endif; ?>

<header data-aos="fade-down">
  <div class="logo">
    <img src="photos/LOGO.png" alt="CEC Logo">
    <div>EMERGENCY ALERT SYSTEM</div>
  </div>
  <nav>
    <a href="about.php">About</a>
    <a href="alerts.php" class="alert-bell">
      <i class="fa-solid fa-bell"></i>
      <?php if ($unread_count > 0): ?>
        <span class="badge"><?= $unread_count ?></span>
      <?php endif; ?>
    </a>
    <?php if (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true): ?>
      <a href="logout.php">Logout</a>
    <?php endif; ?>
  </nav>
</header>

<section class="hero" data-aos="fade-up">
  <img src="photos/School.jpg" alt="School Campus">
  <h1 data-aos="zoom-in" data-aos-delay="100">About the Emergency Alert System</h1>
  <p data-aos="fade-up" data-aos-delay="200">Protecting the Cebu Eastern College community through fast, secure, and reliable emergency communication.</p>
  <a href="alerts.php" class="btn" data-aos="fade-up" data-aos-delay="300">View Alerts</a>
</section>

<!-- TEAM SECTION -->
<section class="team-section" data-aos="fade-up">
  <h2 class="section-heading">Meet the Team</h2>
  <div class="team-grid">
    <div class="team-member">
      <div class="photo" aria-hidden="true"><img src="photos/Project Manager.png" alt="ROJEN A. DELA CRUZ" class="lightbox-trigger" data-caption="ROJEN A. DELA CRUZ"></div>
      <div class="member-name">ROJEN A. DELA CRUZ</div>
      <p class="member-role">Project Manager</p>
      <p class="member-desc" style="font-size:0.9rem; margin-top:8px;">Leads the project and coordinates the team.</p>
    </div>
    <div class="team-member">
      <div class="photo" aria-hidden="true"><img src="photos/Balobo.jpg" alt="CHRISTIAN DAVE BALOBO" class="lightbox-trigger" data-caption="CHRISTIAN DAVE BALOBO"></div>
      <div class="member-name">CHRISTIAN DAVE BALOBO</div>
      <p class="member-role">Full Stack Developer</p>
      <p class="member-desc" style="font-size:0.9rem; margin-top:8px;">Implements UI and server-side functionality.</p>
    </div>
    <div class="team-member">
      <div class="photo" aria-hidden="true"><img src="photos/Carl.jpeg" alt="CARL DENNIS CABARRUBIAS" class="lightbox-trigger" data-caption="CARL DENNIS CABARRUBIAS"></div>
      <div class="member-name">CARL DENNIS CABARRUBIAS</div>
      <p class="member-role">UI &amp; UX Designer</p>
      <p class="member-desc" style="font-size:0.9rem; margin-top:8px;">Designs interfaces and improves user experience.</p>
    </div>
    <div class="team-member">
      <div class="photo" aria-hidden="true"><img src="photos/Ravina.png" alt="RAVI LAN L. RAVINA" class="lightbox-trigger" data-caption="RAVI LAN L. RAVINA"></div>
      <div class="member-name">RAVI LAN L. RAVINA</div>
      <p class="member-role">A/B Testing</p>
      <p class="member-desc" style="font-size:0.9rem; margin-top:8px;">Runs experiments to optimize the product and UX.</p>
    </div>
  </div>
</section>

<!-- GALLERY SECTION -->
<section class="gallery-section" data-aos="fade-up">
  <style>
    /* Ensure 4 items fit on wider screens, responsive down to 2 on small screens */
    .gallery-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 12px;
      align-items: stretch;
    }

    .gallery-item img {
      width: 100%;
      height: 180px; /* mobile default */
      object-fit: cover;
      border-radius: 10px;
      transition: transform 0.35s ease;
      display: block;
    }
    .gallery-item:hover img { transform: scale(1.06); }

    /* Medium and up: place 4 items in a row */
    @media (min-width: 768px) {
      .gallery-grid { grid-template-columns: repeat(4, 1fr); gap: 14px; }
      .gallery-item img { height: 220px; }
    }

    /* Larger screens: slightly taller images */
    @media (min-width: 1200px) {
      .gallery-item img { height: 280px; }
    }
  </style>

  <h2 class="section-heading">Gallery</h2>
  <div class="gallery-grid">
    <div class="gallery-item"><img src="photos/Gallery 1.jpg" alt="Gallery 1" class="lightbox-trigger" data-caption="Campus - 1"></div>
    <div class="gallery-item"><img src="photos/Gallery 2.jpeg" alt="Gallery 2" class="lightbox-trigger" data-caption="Campus - 2"></div>
    <div class="gallery-item"><img src="photos/Gallery 3.jpg" alt="Gallery 3" class="lightbox-trigger" data-caption="Campus - 3"></div>
    <div class="gallery-item"><img src="photos/Gallery 4.jpeg" alt="Gallery 4" class="lightbox-trigger" data-caption="Campus - 4"></div>
  </div>
</section>

<!-- LIGHTBOX OVERLAY -->
<div class="lightbox-overlay" id="lightbox">
  <button class="lightbox-close" id="lightbox-close" aria-label="Close">✕</button>
  <div class="lightbox-content">
    <img src="" alt="" id="lightbox-img">
    <div class="lightbox-caption" id="lightbox-caption"></div>
  </div>
</div>

<section class="info-section">
  <div class="info-card" data-aos="fade-up">
    <div class="meta"><i class="fa-solid fa-circle-info"></i><h3>About the System</h3></div>
    <p>The Cebu Eastern College Emergency Alert System ensures the safety of students, teachers, and staff during emergencies such as earthquakes, typhoons, or fires through instant alerts.</p>
  </div>
  <div class="info-card" data-aos="fade-up" data-aos-delay="100">
    <div class="meta"><i class="fa-solid fa-lightbulb"></i><h3>Why We Developed It</h3></div>
    <p>We saw the need for a faster, more reliable communication channel during crises. This system helps ensure everyone receives timely updates.</p>
  </div>
  <div class="info-card" data-aos="fade-up" data-aos-delay="200">
    <div class="meta"><i class="fa-solid fa-gears"></i><h3>How It Works</h3></div>
    <p>Once an authorized admin sends an alert, the system immediately notifies all users via Email and SMS — ensuring full reach even with limited internet.</p>
  </div>
  <div class="info-card" data-aos="fade-up" data-aos-delay="300">
    <div class="meta"><i class="fa-solid fa-bullseye"></i><h3>Our Mission</h3></div>
    <p>To protect lives by building a proactive, tech-driven communication platform for the Cebu Eastern College community.</p>
  </div>
  <div class="info-card" data-aos="fade-up" data-aos-delay="400">
    <div class="meta"><i class="fa-solid fa-eye"></i><h3>Our Vision</h3></div>
    <p>To lead as a model of digital readiness and disaster resilience across educational institutions.</p>
  </div>
  <div class="info-card" data-aos="fade-up" data-aos-delay="500">
    <div class="meta"><i class="fa-solid fa-flag-checkered"></i><h3>Our Goal</h3></div>
    <p>To reach 100% of users within 10 seconds during emergencies — guaranteeing that no one is left uninformed when seconds matter most.</p>
  </div>
</section>

<section class="how-it-works">
  <h2 data-aos="fade-up">Here's How It Works:</h2>
  <div class="steps">
    <div class="step" data-aos="fade-up">
      <div class="icon-wrap"><i class="fa-solid fa-lightbulb"></i></div>
      <h3>We understand your safety needs.</h3>
      <p>Your safety and awareness are our top priorities in every alert we send.</p>
    </div>
    <div class="step" data-aos="fade-up" data-aos-delay="100">
      <div class="icon-wrap"><i class="fa-solid fa-user-shield"></i></div>
      <h3>We verify each alert.</h3>
      <p>All alerts are confirmed by the admin team before being broadcast to ensure accuracy.</p>
    </div>
    <div class="step" data-aos="fade-up" data-aos-delay="200">
      <div class="icon-wrap"><i class="fa-solid fa-bullhorn"></i></div>
      <h3>We send notifications instantly.</h3>
      <p>Through both Email and SMS, we make sure you receive important updates instantly.</p>
    </div>
    <div class="step" data-aos="fade-up" data-aos-delay="300">
      <div class="icon-wrap"><i class="fa-solid fa-gears"></i></div>
      <h3>We streamline communication.</h3>
      <p>Admins, students, and teachers stay connected with reliable coordination tools.</p>
    </div>
    <div class="step" data-aos="fade-up" data-aos-delay="400">
      <div class="icon-wrap"><i class="fa-solid fa-handshake-angle"></i></div>
      <h3>We stay connected.</h3>
      <p>We constantly improve the system to maintain peak performance and reliability.</p>
    </div>
  </div>
</section>

<!-- FEATURED / PARTNERSHIP SECTION -->
<section class="partners-section" aria-label="Featured partners" data-aos="fade-up">
  <div class="partners-inner">
    <div class="partners-header">
      <h2 class="section-heading" style="margin:0;">Featured Partners</h2>
      <span class="sponsored-badge" aria-hidden="true">Sponsored</span>
    </div>

    <div class="marquee" role="region" aria-live="polite" aria-label="Partner logos">
      <div class="marquee-track">
        <!-- group 1 -->
        <div class="partner-item" title="Microsoft">
          <i class="fa-brands fa-microsoft" style="color: #F25022;" aria-hidden="true"></i>
          <span class="sr-only">Microsoft</span>
        </div>
        <div class="partner-item" title="Google">
          <i class="fa-brands fa-google" style="color: #4285F4;" aria-hidden="true"></i>
          <span class="sr-only">Google</span>
        </div>
        <div class="partner-item" title="HubSpot">
          <i class="fa-brands fa-hubspot" style="color: #FF7A59;" aria-hidden="true"></i>
          <span class="sr-only">HubSpot</span>
        </div>
        <div class="partner-item" title="Airbnb">
          <i class="fa-brands fa-airbnb" style="color: #FF5A5F;" aria-hidden="true"></i>
          <span class="sr-only">Airbnb</span>
        </div>
        <div class="partner-item" title="Shopify">
          <i class="fa-brands fa-shopify" style="color: #96BF48;" aria-hidden="true"></i>
          <span class="sr-only">Shopify</span>
        </div>

        <!-- duplicate group for seamless loop -->
        <div class="partner-item" title="Microsoft">
          <i class="fa-brands fa-microsoft" style="color: #F25022;" aria-hidden="true"></i>
          <span class="sr-only">Microsoft</span>
        </div>
        <div class="partner-item" title="Google">
          <i class="fa-brands fa-google" style="color: #4285F4;" aria-hidden="true"></i>
          <span class="sr-only">Google</span>
        </div>
        <div class="partner-item" title="HubSpot">
          <i class="fa-brands fa-hubspot" style="color: #FF7A59;" aria-hidden="true"></i>
          <span class="sr-only">HubSpot</span>
        </div>
        <div class="partner-item" title="Airbnb">
          <i class="fa-brands fa-airbnb" style="color: #FF5A5F;" aria-hidden="true"></i>
          <span class="sr-only">Airbnb</span>
        </div>
        <div class="partner-item" title="Shopify">
          <i class="fa-brands fa-shopify" style="color: #96BF48;" aria-hidden="true"></i>
          <span class="sr-only">Shopify</span>
        </div>
      </div>
    </div>
  </div>
</section>

<style>
/* Partners / Marquee */
.partners-section { max-width:1200px; margin:48px auto; padding: 0 20px; }
.partners-inner { background: rgba(255,255,255,0.03); border-radius:14px; padding:18px 22px; display:block; box-shadow:0 8px 30px rgba(0,0,0,0.25); border:1px solid rgba(255,255,255,0.04); }
.partners-header { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:12px; }
.sponsored-badge { background: linear-gradient(90deg,#ffd966,#ff9e00); color:#111; font-weight:700; padding:6px 12px; border-radius:999px; font-size:0.85rem; box-shadow:0 6px 18px rgba(255,158,0,0.12); }

/* marquee container */
.marquee { overflow:hidden; position:relative; padding:12px 6px; border-radius:10px; background: linear-gradient(90deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01)); }

/* track */
.marquee-track { display:flex; gap:28px; align-items:center; width: max-content; will-change: transform; }

/* partner item */
.partner-item { display:flex; align-items:center; justify-content:center; gap:8px; min-width:120px; padding:12px 18px; background: rgba(255,255,255,0.03); border-radius:12px; color:#fff; font-weight:700; box-shadow:0 6px 20px rgba(0,0,0,0.3); transition: transform 0.25s ease, filter 0.25s ease; }
.partner-item i { font-size:32px; color:#ffffff; filter:grayscale(20%) brightness(1.05); transition: transform 0.25s ease, filter 0.25s ease; }
.partner-item:hover { transform: translateY(-6px) scale(1.02); filter: none; }
.partner-item:hover i { transform: scale(1.08); filter: none; }

/* accessible helper */
.sr-only { position:absolute !important; height:1px; width:1px; overflow:hidden; clip:rect(1px, 1px, 1px, 1px); white-space:nowrap; }

/* marquee animation (move from left to right) */
/* The track contains two identical groups so moving it from -50% -> 0 creates a continuous rightward scroll */
@keyframes marquee-right {
  0%   { transform: translateX(-50%); }
  100% { transform: translateX(0%); }
}

/* control duration and speed here */
.marquee-track {
  animation: marquee-right 18s linear infinite;
}

/* Pause on hover for usability */
.marquee:hover .marquee-track { animation-play-state: paused; }

/* responsive tweaks */
@media (max-width: 768px) {
  .partner-item { min-width:100px; padding:10px 12px; }
  .partner-item i { font-size:26px; }
}

/* respect reduced motion */
@media (prefers-reduced-motion: reduce) {
  .marquee-track { animation: none; transform: none !important; }
}
</style>

<!-- FEEDBACK / TESTIMONIALS -->
<section class="testimonial-section" data-aos="fade-up" aria-label="Customer feedback">
  <h2 class="section-heading">Feedback from Customers</h2>
  <div class="testimonial-grid">
    <div class="testimonial-card">
      <p>"Excellent system — fast and reliable alerts. Helped us stay informed during a recent typhoon."</p>
      <div class="author">— Customer A</div>
    </div>
    <div class="testimonial-card">
      <p>"Timely notifications and clear instructions. Highly recommended for institutions."</p>
      <div class="author">— Customer B</div>
    </div>
    <div class="testimonial-card">
      <p>"User-friendly interface and dependable delivery — great work from the team."</p>
      <div class="author">— Customer C</div>
    </div>
  </div>
</section>
<!-- Contact -->
<section id="contact" data-aos="fade-up" aria-labelledby="contact-heading">
  <h2 id="contact-heading" class="section-heading" style="margin-bottom:12px;">Contact Us</h2>
  <p class="muted" style="max-width:820px; margin:0 auto 18px; text-align:center;">
    Have a question, feedback, or need help with the Emergency Alert System? Send us a secure message and our team will respond as soon as possible.
  </p>

  <div class="contact-wrap spaced" style="max-width:1100px; margin:18px auto; display:flex; gap:20px; align-items:flex-start; flex-wrap:wrap;">
    <div class="contact-left" style="flex:1 1 520px; min-width:280px;">
      <div class="contact-card" style="padding:20px; border-radius:12px;">

        <form class="contact-form" id="contact-form" aria-describedby="contact-help" novalidate>
  <div id="contact-help" class="muted-small" style="margin-bottom:10px;">We respect your privacy. Your details are used only to respond to this inquiry.</div>

  <label for="name" class="sr-only">Your name</label>
  <input type="text" id="name" name="from_name" placeholder="Your full name" autocomplete="name" required style="width:100%; padding:10px; margin-bottom:10px; border-radius:8px; border:1px solid rgba(255,255,255,0.06); background:transparent; color:inherit;">

  <label for="email" class="sr-only">Your email</label>
  <input type="email" id="email" name="email" placeholder="Your email address" autocomplete="email" required style="width:100%; padding:10px; margin-bottom:10px; border-radius:8px; border:1px solid rgba(255,255,255,0.06); background:transparent; color:inherit;">

  <!-- Hidden title field to match your EmailJS variable -->
  <input type="hidden" name="title" value="Website Contact Request">

  <label for="message" class="sr-only">Message</label>
  <textarea id="message" name="message" rows="6" placeholder="Describe your request or message" required style="width:100%; padding:10px; margin-bottom:12px; border-radius:8px; border:1px solid rgba(255,255,255,0.06); background:transparent; color:inherit;"></textarea>

  <div style="display:flex; gap:10px; align-items:center;">
    <button type="submit" class="btn" aria-live="polite" style="padding:10px 18px; border-radius:10px;">Send Message</button>
  </div>
</form>
        <noscript>
          <p class="muted-small" style="margin-top:10px;">JavaScript is required to send messages directly from the site. Alternatively, email us at <strong style="color:var(--text-bright)">support@example.com</strong>.</p>
        </noscript>
      </div>
    </div>

    <div class="contact-right" style="flex-basis:320px; min-width:260px;">
      <div class="contact-card" data-aos="fade-left" style="padding:18px;">
        <h4 style="margin-bottom:.25rem">Quick Info</h4>
        <p class="muted-small">Emergency Alert System support • Office hours: Mon–Fri • Secure communications</p>
        <div style="margin-top:.6rem" class="muted-small">Email: <strong style="color:var(--text-bright)">rojendcruz10@gmail.com</strong></div>
        <div style="margin-top:.4rem" class="muted-small">Phone: <strong style="color:var(--text-bright)">+63 9064250427</strong></div>
      </div>
    </div>
  </div>
</section>

<footer data-aos="fade-up">
  &copy; <?= date("Y"); ?> Cebu Eastern College Emergency Alert System<br>
  Developed by <strong>Rojen A. Dela Cruz</strong> and Team
</footer>

<!-- ✅ EmailJS Integration -->
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/@emailjs/browser@4/dist/email.min.js"></script>
<script>
  (function() {
    // ✅ Initialize with your EmailJS Public Key
    emailjs.init({
      publicKey: "9Ca4WLfNeIcvr_19I"
    });

    const form = document.getElementById("contact-form");
    if (!form) {
      console.error("❌ Contact form not found!");
      return;
    }

    // ✅ Optional: simple success message
    function showToast(message, timeout = 3500) {
      const toast = document.createElement("div");
      toast.textContent = message;
      toast.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: #4caf50;
        color: white;
        padding: 12px 18px;
        border-radius: 10px;
        font-size: 15px;
        z-index: 9999;
        opacity: 0;
        transition: opacity 0.3s;
      `;
      document.body.appendChild(toast);
      setTimeout(() => toast.style.opacity = 1, 50);
      setTimeout(() => {
        toast.style.opacity = 0;
        setTimeout(() => toast.remove(), 300);
      }, timeout);
    }

    // ✅ Form submit event
    form.addEventListener("submit", function(e) {
      e.preventDefault();

      const submitBtn = form.querySelector("button[type='submit']");
      if (!submitBtn) return;
      submitBtn.disabled = true;
      const originalText = submitBtn.textContent;
      submitBtn.textContent = "Sending...";

      // ✅ Send form via EmailJS
      emailjs.sendForm("service_mmvd28i", "template_vm1910j", form)
        .then(() => {
          showToast("✅ Message sent successfully! We'll reply shortly.");
          form.reset();
        })
        .catch((error) => {
          console.error("EmailJS error:", error);
          alert("❌ Unable to send message. Please try again later or email rojendcruz10@gmail.com.");
        })
        .finally(() => {
          submitBtn.disabled = false;
          submitBtn.textContent = originalText;
        });
    });
  })();
</script>

<!-- CALAMITY RESPONSE POPUP SCRIPT -->

<script>
function submitResponse(responseChoice) {
  fetch('submit_response.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    credentials: 'include', // important: sends session cookie
    body: JSON.stringify({
      alert_id: <?= json_encode($latest_alert['alert_id'] ?? 0); ?>,
      response_choice: responseChoice
    })
  })
  .then(res => res.json())
  .then(data => {
    console.log('submit_response result:', data);
    if (data.success) {
      const popup = document.getElementById('calamityPopup');
      popup.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
      popup.style.opacity = '0';
      popup.style.transform = 'translateY(-10px)';
      setTimeout(() => popup.style.display = 'none', 600);

      Swal.fire({
        title: "Response Submitted!",
        text: "Thank you for confirming your status.",
        icon: "success",
        timer: 1800,
        showConfirmButton: false
      });
    } else {
      // Show the error + helpful debug in console
      console.warn('Submission failed:', data.error);
      console.log('Server debug:', data.debug);
      Swal.fire({
        title: "Submission Failed",
        html: (data.error || 'Unknown error') + '<br><small>Check console for debug</small>',
        icon: "error"
      });
    }
  })
  .catch(err => {
    console.error('Fetch error:', err);
    Swal.fire({
      title: "Network Error",
      text: "Could not reach server. Check connection.",
      icon: "error"
    });
  });
}
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
  // quick guards
  const popup = document.getElementById('calamityPopup');
  if (!popup) return;

  // get alert_id from PHP safely
  const ALERT_ID = <?= json_encode($latest_alert['alert_id'] ?? 0); ?>;

  // helper to send response
  async function sendResponse(choice) {
    try {
      const res = await fetch('submit_response.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({
          alert_id: ALERT_ID,
          response_choice: choice
        })
      });
      const data = await res.json();
      console.log('submit_response:', data);
      if (data.success) {
        // fade+slide out
        popup.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        popup.style.opacity = '0';
        popup.style.transform = 'translateY(-10px)';
        setTimeout(() => {
          popup.style.display = 'none';
        }, 500);

        // sweet alert if you use it, otherwise native alert
        if (window.Swal) {
          Swal.fire({ title: 'Response Submitted', icon: 'success', timer: 1500, showConfirmButton:false });
        } else {
          alert('Response submitted. Thank you!');
        }

      } else {
        // show error and console debug
        console.warn('submit_response failed:', data.error);
        console.log('server debug:', data.debug);
        if (window.Swal) {
          Swal.fire({ title: 'Submission Failed', text: data.error || 'Unknown error', icon: 'error' });
        } else {
          alert('Failed to submit response: ' + (data.error || 'Unknown error'));
        }
      }
    } catch (err) {
      console.error('Fetch error:', err);
      if (window.Swal) {
        Swal.fire({ title: 'Network Error', text: 'Could not reach server.', icon: 'error' });
      } else {
        alert('Network error. Check console.');
      }
    }
  }

  // attach event listeners (preferred to inline onclick)
  document.getElementById('btnSafe').addEventListener('click', function() {
    sendResponse(1);
  });
  document.getElementById('btnUnsafe').addEventListener('click', function() {
    sendResponse(2);
  });

  // Optional: close popup if user presses Escape
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape') popup.style.display = 'none';
  });
});
</script>

<!-- SWEET ALERT LIBRARY -->
<script>
setInterval(() => {
  fetch('check_new_alert.php', { credentials: 'include' })
    .then(res => res.json())
    .then(data => {
      if (data.has_new && data.alert) {
        // Show the popup automatically
        const popup = document.getElementById('calamityPopup');
        popup.querySelector('.alert-title').textContent = data.alert.alert_title;
        popup.querySelector('.alert-message').textContent = data.alert.alert_message;
        popup.style.display = 'flex';
      }
    });
}, 5000); // every 5 seconds
</script>

<!-- AOS ANIMATION LIBRARY -->
<script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
<script>
AOS.init({
  duration: 900,
  offset: 120,
  once: false, // replay when scrolling up
  mirror: true // animate out on scroll up
});

// SHOW LOGIN TOAST
const loginToast = document.getElementById('login-toast');
if (loginToast) {
    loginToast.classList.add('show');
    setTimeout(() => { loginToast.classList.remove('show'); }, 2500);
}
</script>

<!-- Lightbox script -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  const lightbox = document.getElementById('lightbox');
  const lightboxImg = document.getElementById('lightbox-img');
  const lightboxCaption = document.getElementById('lightbox-caption');
  const closeBtn = document.getElementById('lightbox-close');

  function openLightbox(src, alt, caption) {
    lightboxImg.src = src;
    lightboxImg.alt = alt || '';
    lightboxCaption.textContent = caption || '';
    lightbox.classList.add('open');
  }

  function closeLightbox() {
    lightbox.classList.remove('open');
    // small timeout to allow CSS animation before clearing
    setTimeout(() => { lightboxImg.src = ''; lightboxCaption.textContent = ''; }, 300);
  }

  document.querySelectorAll('.lightbox-trigger').forEach(item => {
    item.addEventListener('click', e => {
      const src = item.getAttribute('src') || item.getAttribute('data-src');
      const alt = item.getAttribute('alt');
      const caption = item.getAttribute('data-caption');
      openLightbox(src, alt, caption);
    });
  });

  // Close handlers
  closeBtn.addEventListener('click', closeLightbox);
  lightbox.addEventListener('click', e => { if (e.target === lightbox) closeLightbox(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLightbox(); });
});

</script>
</body>
</html>