<?php
session_start();
session_unset();
session_destroy();
session_regenerate_id(true); // Optional but adds security
header("Location: admin_login.php");
exit;
?>
