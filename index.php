<?php

session_start();
require_once 'db_conn.php';
require_once('auth.php');

// =====================
// COMMON FUNCTIONS
// =====================
function showErrorAndRedirect(string $msg): void
{
    $_SESSION['error'] = $msg;
    header("Location: index");
    exit;
}

function hasAccess(string $key): bool
{
    return in_array(strtolower($key), $_SESSION['user_access'] ?? []);
}

function getRedirectPage(): string
{
    if (hasAccess('telerad_dashboard')) {
        return 'opd/admin/telerad_dashboard';
    }

    if (hasAccess('crm_dashboard')) {
        return 'opd/admin/crm_dashboard';
    }

    if (hasAccess('dashboard')) {
        return 'opd/admin/index';
    }

    $access = $_SESSION['user_access'] ?? [];
    return !empty($access)
        ? 'opd/admin/' . $access[0]
        : 'opd/admin/index';
}

// =====================
// LOGIN PROCESS
// =====================
if (isset($_POST['login'])) {

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '') showErrorAndRedirect('Please enter username');
    if ($password === '') showErrorAndRedirect('Please enter password');

    // ---- USER QUERY
    $stmt = $conn->prepare("
        SELECT 
            d.userid,
            d.dUSERNAME,
            d.dPASSWORD,
            d.UNAME,
            d.regmod,
            c.id AS clinicId,
            c.clinic_name
        FROM dba d
        LEFT JOIN clinic_info c ON d.clinicId = c.id
        WHERE d.dUSERNAME = ?
        LIMIT 1
    ");

    if (!$stmt) showErrorAndRedirect('Database error');

    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

        
    if (!$user) {
        if (function_exists('logActivity')) {
            logActivity($conn, 'Login-Failed', "User not found: {$username}", 'failed', 'login');
        }
        showErrorAndRedirect('User not found');
    }
    
  
    if (!password_verify($password, $user['dPASSWORD'])) {
          if (function_exists('logActivity')) {
        logActivity($conn, 'Login-Failed', "Incorrect password for {$username}", 'failed', 'login');
    }
        showErrorAndRedirect('Wrong password');
    }

    // =====================
    // SET SESSION
    // =====================
    $_SESSION['login'] = true;
    $_SESSION['user_id'] = $user['userid'];
    $_SESSION['username'] = $user['dUSERNAME'];
    $_SESSION['UNAME'] = $user['UNAME'];
    $_SESSION['role'] = $user['regmod'];
    $_SESSION['clinicId'] = $user['clinicId'];
    $_SESSION['clinic_name'] = $user['clinic_name'];

    // =====================
    // LOAD USER ACCESS
    // =====================
    $accStmt = $conn->prepare("
        SELECT page_name
        FROM user_access
        WHERE user_id = ?
        AND (can_view=1 OR can_add=1 OR can_edit=1 OR can_delete=1)
    ");
    $accStmt->bind_param("i", $_SESSION['user_id']);
    $accStmt->execute();

    $accResult = $accStmt->get_result();
    $user_access = [];

    while ($row = $accResult->fetch_assoc()) {
        $user_access[] = strtolower($row['page_name']);
    }

    $accStmt->close();

    $_SESSION['user_access'] = $user_access;

    // =====================
    // REDIRECT
    // =====================
    
    if (function_exists('logActivity')) {
        logActivity($conn, 'Login', "User logged in: {$username}", 'success', 'login');
    }
    $_SESSION['redirect_url'] = getRedirectPage();
    $_SESSION['success'] = "Login successful! Welcome, {$user['dUSERNAME']}";

    header("Location: " . $_SESSION['redirect_url']);
exit;

}
?>




<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta content="IE=edge" http-equiv="X-UA-Compatible">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ramkrishna IVF CRM - Login</title>
<link href="opd/admin/css/vendors_css.css" rel="stylesheet">
<link href="opd/admin/css/style.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.1/css/all.min.css">
<link href="opd/images/favicon.ico" rel="icon">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/particles.js@2.0.0/particles.min.js"></script>
<style>

/* ---------------- PARTICLE BACKGROUND ---------------- */
#particles-js {
    position: fixed;
    width: 100%;
    height: 100%;
    background: #0f172a;
    z-index: -1;
}

/* ---------------- CENTER ALIGN ---------------- */
body {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    font-family: "Poppins", sans-serif;
    margin: 0;
}

/* ---------------- LOGO ---------------- */
.login-logo {
    width: 140px;
    display: block;
    margin: 0 auto 15px;
    animation: float 3s ease-in-out infinite;
}
@keyframes float {
    0% {transform: translateY(0);}
    50% {transform: translateY(-12px);}
    100% {transform: translateY(0);}
}

/* ---------------- GLASS LOGIN CARD ---------------- */
.login-card {
    width: 95%;
    max-width: 420px;
    padding: 40px 35px;
    background: rgba(255,255,255,0.12);
    border-radius: 20px;
    backdrop-filter: blur(14px);
    box-shadow: 0 10px 40px rgba(0,0,0,0.35);
    animation: slideUp .8s ease-out;
}

@keyframes slideUp {
    from {opacity: 0; transform: translateY(50px);}
    to {opacity: 1; transform: translateY(0);}
}

.login-title {
    text-align: center;
    font-size: 28px;
    font-weight: 800;
    background: linear-gradient(135deg, #1dbfc2, #3246d3);
    -webkit-background-clip: text;
    color: white;
}

.login-subtitle {
    text-align: center;
    margin-bottom: 25px;
    color: #dbeafe;
}

/* ---------------- INPUT BOX ---------------- */
.premium-input {
    position: relative;
    margin-bottom: 18px;
}

.premium-input input {
    width: 100%;
    padding: 15px 50px 15px 18px;
    font-size: 15px;
    border-radius: 12px;
    border: none;
    background: rgba(255,255,255,0.25);
    color: #fff;
    outline: none;
    backdrop-filter: blur(4px);
}

.premium-input input::placeholder {
    color: #e0e7ff;
}

.premium-input i {
    position: absolute;
    right: 18px;
    top: 14px;
    font-size: 18px;
    /*color: white;*/
    cursor: pointer;
}

/* ---------------- LOGIN BUTTON ---------------- */
.premium-btn {
    width: 100%;
    padding: 14px;
    font-size: 16px;
    font-weight: 700;
    background: linear-gradient(135deg, #3246d3, #1dbfc2);
    border: none;
    color: white;
    border-radius: 12px;
    margin-top: 10px;
    cursor: pointer;
    box-shadow: 0 6px 20px rgba(50,70,211,0.4);
    transition: .3s;
}

.premium-btn:hover {
    transform: translateY(-3px);
    background: linear-gradient(135deg, #1dbfc2, #3246d3);
    box-shadow: 0 10px 25px rgba(29,191,194,.45);
}

/* ---------------- FORGOT LINK ---------------- */
.forgot-link {
    text-align: center;
    display: block;
    margin-top: 18px;
    color: #e0e7ff;
}
.forgot-link:hover {text-decoration: underline;}

.login-footer{
    /*margin-top:15px;*/
    font-size:13px;
    color:#aaa;
    text-align:center;
}

.footer-link{
    color:#8ab4f8;
    text-decoration:none;
}

.footer-link:hover{
    text-decoration:underline;
}
/* Heartbeat Line */
.text-logo{
    font-size:32px;
    font-weight:700;
    letter-spacing:1px;
    color:#ffffff;
    text-align:center;
    margin-bottom:10px;
}

/* Optional heartbeat accent */
.text-logo::after{
    content:"";
    display:block;
    width:60px;
    height:3px;
    margin:6px auto 0;
   background: linear-gradient(135deg, #3246d3, #1dbfc2);
    border-radius:10px;
}


@keyframes heartbeat{
    0%{ width:40px; opacity:0.4; }
    30%{ width:90px; opacity:1; }
    60%{ width:50px; opacity:0.6; }
    100%{ width:40px; opacity:0.4; }
}


/* Spinner */
.spinner{
    display:none;
    width:18px;
    height:18px;
    border:3px solid rgba(255,255,255,0.4);
    border-top:3px solid #fff;
    border-radius:50%;
    animation:spin 0.8s linear infinite;
    margin:auto;
}

@keyframes spin{
    0%{ transform:rotate(0deg); }
    100%{ transform:rotate(360deg); }
}

/* Button loading state */
.premium-btn.loading{
    pointer-events:none;
    opacity:0.85;
}

.premium-btn.loading .btn-text{
    display:none;
}

.premium-btn.loading .spinner{
    display:block;
}

</style>
</head>

<body>
<div id="particles-js"></div>

<div class="login-card">

    <img src="https://www.ramkrishnaivfcentre.com/images/favicon.png" class="login-logo" alt="Logo">
    <div class="text-logo">Ramkrishna IVF</div>

    <!--<p class="login-subtitle">Login to continue to Rhythm E-Clinic Solutions</p>-->

    <form method="POST">

        <div class="premium-input">
            <input type="text" name="username" placeholder="Username" required>
            <i class="fa fa-user"></i>
        </div>

        <div class="premium-input">
            <input type="password" name="password" id="password" placeholder="Password" required>
            <i class="fa fa-eye" id="togglePassword"></i>
        </div>
        <button name="login" class="premium-btn" id="loginBtn">
            <span class="btn-text">Login</span>
            <span class="spinner"></span>
        </button>
    </form>
    <!--<a href="forgot_password" class="forgot-link">Forgot Password?</a>-->
    <!-- Footer -->
</div>

<script>
document.querySelector("form").addEventListener("submit", () => {
    const btn = document.getElementById("loginBtn");
    btn.classList.add("loading");
});
</script>

<script>
/* Password Toggle */
const togglePassword = document.getElementById("togglePassword");
const passwordInput = document.getElementById("password");

togglePassword.addEventListener("click", () => {
    const isPassword = passwordInput.type === "password";

    passwordInput.type = isPassword ? "text" : "password";

    togglePassword.classList.toggle("fa-eye");
    togglePassword.classList.toggle("fa-eye-slash");
});
</script>


<script>
/* Particle Background */
particlesJS("particles-js", {
    "particles": {
        "number": { "value": 65 },
        "size": { "value": 3 },
        "move": { "speed": 1.2 },
        "color": { "value": "#1dbfc2" },
        "line_linked": {
            "enable": true,
            "color": "#1dbfc2",
            "opacity": 0.4
        }
    }
});
</script>

<?php
if (isset($_SESSION['error'])) {
    echo "<script>Swal.fire('Error','{$_SESSION['error']}','error');</script>";
    unset($_SESSION['error']);
}

if (isset($_SESSION['success'])) {
    $url = $_SESSION['redirect_url'] ?? 'opd/admin/index';
    echo "<script>
        Swal.fire({icon:'success',title:'Success',text:'{$_SESSION['success']}',timer:2000,showConfirmButton:false});
        setTimeout(()=>location.href='$url',2200);
    </script>";
    unset($_SESSION['success'], $_SESSION['redirect_url']);
}
?>

<script src="opd/admin/js/vendors.min.js"></script>
<script src="opd/admin/js/netCheck.js"></script>

</body>
</html>
