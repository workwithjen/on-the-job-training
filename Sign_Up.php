<?php
session_start();
require_once 'db_connect.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$errorMsg = "";

/* CSRF TOKEN */
if(empty($_SESSION['csrf_token'])){
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if($_SERVER["REQUEST_METHOD"] === "POST"){

    if(!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])){
        die("Invalid request.");
    }

    function clean($data){
        return trim($data ?? '');
    }

    $full_name = clean($_POST['full_name']);
    $email_raw = clean($_POST['email']);
    $password_raw = $_POST['password'] ?? '';
    $contact = clean($_POST['contact_number']);
    $contact_person = clean($_POST['contact_person']);
    $contact_person_number = clean($_POST['contact_person_number']);
    $contact_person_email = clean($_POST['contact_person_email']);
    $role = clean($_POST['role']);
    $preference = clean($_POST['preference']);

    /* VALIDATIONS */
    if(empty($full_name) || empty($email_raw) || empty($password_raw) || empty($contact) ||
       empty($contact_person) || empty($contact_person_number) || empty($contact_person_email) || empty($role)){
        $errorMsg = "All fields are required.";
    } elseif(!preg_match("/^[a-zA-Z\s]+$/", $full_name)){
        $errorMsg = "Full name must contain letters and spaces only.";
    } elseif(!preg_match("/^[a-zA-Z\s]+$/", $contact_person)){
        $errorMsg = "Contact person must contain letters only.";
    } elseif(!preg_match("/^[0-9]+$/", $contact)){
        $errorMsg = "Contact number must contain numbers only.";
    } elseif(!preg_match("/^[0-9]+$/", $contact_person_number)){
        $errorMsg = "Contact person number must contain numbers only.";
    } elseif(!filter_var($email_raw, FILTER_VALIDATE_EMAIL)){
        $errorMsg = "Invalid email address.";
    } elseif(!filter_var($contact_person_email, FILTER_VALIDATE_EMAIL)){
        $errorMsg = "Invalid contact person email.";
    } elseif(strlen($password_raw) < 6){
        $errorMsg = "Password must be at least 6 characters.";
    } else {

        $email = strtolower($email_raw);
        $allowed_roles = ['student','teacher','staff'];
        if(!in_array($role, $allowed_roles)){
            $errorMsg = "Invalid role selected.";
        }

        if(!$errorMsg){
            /* CHECK EMAIL */
            $stmt = $conn->prepare("SELECT id FROM tblusers WHERE email_address = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            if($stmt->num_rows > 0){
                $errorMsg = 'Email already registered. <a href="login.php">Login here</a>';
            } else {
                /* HASH PASSWORD */
                $hashed = password_hash($password_raw, PASSWORD_DEFAULT);

                /* INSERT USER - approved=0 by default */
                $stmt = $conn->prepare("
                    INSERT INTO tblusers
                    (full_name,email_address,password,contact_number,contact_person,contact_person_number,contact_person_email,role,alert_preference,approved,created_at)
                    VALUES (?,?,?,?,?,?,?,?,?,0,NOW())
                ");
                $stmt->bind_param(
                    "sssssssss",
                    $full_name,
                    $email,
                    $hashed,
                    $contact,
                    $contact_person,
                    $contact_person_number,
                    $contact_person_email,
                    $role,
                    $preference
                );

                if($stmt->execute()){
                    $_SESSION['registered_success'] = "✅ Registration submitted. Please wait for admin approval.";
                    header("Location: login.php");
                    exit();
                } else {
                    $errorMsg = "Database error.";
                }
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cebu Eastern College | Campus Sign Up</title>

<style>

body{
font-family:'Poppins','Segoe UI',sans-serif;
background:linear-gradient(135deg,#ffebee,#ffcdd2);
height:100vh;
margin:0;
display:flex;
justify-content:center;
align-items:center;
flex-direction:column;
}

form{
background:white;
padding:35px;
border-radius:10px;
box-shadow:0 5px 20px rgba(0,0,0,0.2);
width:380px;
text-align:center;
}

h2{
color:#c62828;
}

input,select{
width:100%;
padding:12px;
margin:10px 0;
border-radius:6px;
border:1px solid #ccc;
}

button{
width:100%;
padding:12px;
background:#c62828;
color:white;
border:none;
border-radius:6px;
font-weight:bold;
cursor:pointer;
}

button:hover{
background:#b71c1c;
}

.msg{
background:#fdecea;
color:#e74c3c;
padding:10px;
border-radius:5px;
margin-bottom:10px;
}

a{
display:block;
margin-top:10px;
text-decoration:none;
}

</style>

</head>
<body>

<form method="POST">

<h2>Campus Registration</h2>

<?php if($errorMsg): ?>
<div class="msg"><?= $errorMsg ?></div>
<?php endif; ?>

<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

<input type="text" name="full_name" placeholder="Full Name"
pattern="[A-Za-z\s]+" required
value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">

<input type="email" name="email" placeholder="Email"
required
value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

<input type="password" name="password" placeholder="Password" required>

<input type="text" name="contact_number"
placeholder="Contact Number"
pattern="[0-9]+" required
value="<?= htmlspecialchars($_POST['contact_number'] ?? '') ?>">

<input type="text" name="contact_person"
placeholder="Contact Person"
pattern="[A-Za-z\s]+" required
value="<?= htmlspecialchars($_POST['contact_person'] ?? '') ?>">

<input type="text" name="contact_person_number"
placeholder="Contact Person Number"
pattern="[0-9]+" required
value="<?= htmlspecialchars($_POST['contact_person_number'] ?? '') ?>">

<input type="email" name="contact_person_email"
placeholder="Contact Person Email"
required
value="<?= htmlspecialchars($_POST['contact_person_email'] ?? '') ?>">

<select name="role" required>

<option value="">Select Role</option>

<option value="student"
<?= (($_POST['role'] ?? '')==='student')?'selected':'' ?>>Student</option>

<option value="teacher"
<?= (($_POST['role'] ?? '')==='teacher')?'selected':'' ?>>Teacher</option>

<option value="staff"
<?= (($_POST['role'] ?? '')==='staff')?'selected':'' ?>>Staff</option>

</select>

<select name="preference">

<option value="">Alert Preference</option>
<!-- No additional options needed here -->

<option value="email"
<?= (($_POST['preference'] ?? '')==='email')?'selected':'' ?>>Email</option>

<option value="sms"
<?= (($_POST['preference'] ?? '')==='sms')?'selected':'' ?>>SMS</option>

<option value="both"
<?= (($_POST['preference'] ?? '')==='both')?'selected':'' ?>>Both</option>
<!-- Show approval message if registration is pending -->
<?php if(isset($_SESSION['registered_success'])): ?>
    <div class="msg"><?= $_SESSION['registered_success'] ?> Wait for admin approval. You will be notified once your account is approved or rejected.</div>
    <?php unset($_SESSION['registered_success']); ?>
<?php endif; ?>
</select>

<button type="submit">Register</button>

<a href="login.php">Already have an account? Login</a>

</form>

</body>
</html>