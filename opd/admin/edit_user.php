<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../login';</script>";
    exit;
}

include('header.php');
checkPageAccess($conn, 'users', 'edit');

// Get user ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('Invalid user ID'); history.back();</script>";
    exit;
}

$userId = intval($_GET['id']);

// Fetch user info
$stmt = $conn->prepare("SELECT * FROM dba WHERE userid = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    echo "<script>alert('User not found'); history.back();</script>";
    exit;
}
?>

<!-- Content Wrapper -->
<div class="content-wrapper">
    <div class="container-full">
        <div class="content-header">
            <div class="d-flex align-items-center">
               <div class="me-auto">
                    <a href="#" onclick="history.back()" aria-label="Go back">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <section class="content">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <i class="fa-solid fa-clipboard-list me-1"></i> Edit User
                </div>

                <div class="box-body">
                    <form method="POST">

                        <div class="row">

                            <!-- Name -->
                            <div class="col-6">
                                <div class="form-group mb-3">
                                    <h5>Name <span class="text-danger">*</span></h5>
                                    <input type="text" name="name" class="form-control" required
                                        value="<?= htmlspecialchars($user['UNAME']) ?>">
                                </div>
                            </div>

                            <!-- Username -->
                            <div class="col-6">
                                <div class="form-group mb-3">
                                    <h5>Username/Email <span class="text-danger">*</span></h5>
                                    <input type="text" id="username_email" name="username"
                                        class="form-control" required
                                        value="<?= htmlspecialchars($user['dUSERNAME']) ?>">
                                    <small id="username_help"></small>
                                </div>
                            </div>

                            <!-- Password (optional) -->
                            <div class="col-6">
                                <div class="form-group mb-3">
                                    <h5>New Password (optional)</h5>
                                    <div class="input-group">
                                        <input type="password" id="password" name="password"
                                            class="form-control" placeholder="Leave empty to keep existing"
                                            onkeyup="checkPassword()">
                                        <button type="button" class="btn btn-outline-secondary"
                                            onclick="togglePassword(this)"><i class="fa fa-eye"></i></button>
                                    </div>
                                    <small id="password_help"></small>
                                </div>
                            </div>

                            <!-- Phone -->
                            <div class="col-6">
                                <div class="form-group mb-3">
                                    <h5>Phone</h5>
                                    <input type="text" name="phone" class="form-control" maxlength="10"
                                        value="<?= htmlspecialchars($user['phone']) ?>"
                                        oninput="this.value=this.value.replace(/\D/g,'').slice(0,10);">
                                </div>
                            </div>

                            <!-- Role -->
                            <div class="col-6">
                                <div class="form-group mb-3">
                                    <h5>Role <span class="text-danger">*</span></h5>
                                    <select class="form-select" name="role" id="roleSelect" required>
                                        <option disabled>Select Role</option>
                                        <option value="admin" <?= $user['regmod']=='admin'?'selected':'' ?>>Admin</option>
                                        <option value="centre" <?= $user['regmod']=='centre'?'selected':'' ?>>Centre</option>
                                        <option value="doctor" <?= $user['regmod']=='doctor'?'selected':'' ?>>Doctor</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Clinic Dropdown -->
                            <div class="col-6" id="clinicContainer"
                                style="<?= $user['regmod']=='centre'?'':'display:none;' ?>">
                                <div class="form-group mb-3">
                                    <h5>Select Clinic</h5>
                                    <select class="form-select" id="clinicSelect" name="clinicId">
                                        <option value="">Loading clinics...</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="text-xs-right">
                            <input type="submit" name="save" class="btn btn-primary" value="Update User">
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>
</div>

<?php
// UPDATE USER
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST['username']);
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $role = trim($_POST['role']);
    $clinicId = $_POST['clinicId'];

    // Password update only if new password provided
    $newPassword = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_BCRYPT) : null;

    // Updated by user (you should define this variable)
    $updatedBy = $_SESSION['userid'];   // <-- adjust if needed
    $updatedAt = date("Y-m-d H:i:s");

    // Check duplicate username excluding current user
    $check = $conn->prepare("SELECT userid FROM dba WHERE dUSERNAME = ? AND userid != ?");
    $check->bind_param("si", $username, $userId);
    $check->execute();
    $check->store_result();
    $exists = $check->num_rows;
    $check->close();

    if ($exists > 0) {
        echo "<script>
            Swal.fire({ icon:'error', title:'Username already exists!' });
        </script>";
    } else {

        if ($newPassword) {
            $sql = "UPDATE dba 
                    SET dUSERNAME=?, UNAME=?, phone=?, regmod=?, clinicId=?, dPASSWORD=?, updated_by=?, updated_at=?
                    WHERE userid=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssisi", 
                $username, 
                $name, 
                $phone, 
                $role, 
                $clinicId, 
                $newPassword,
                $updatedBy,
                $updatedAt,
                $userId
            );
        } else {
            $sql = "UPDATE dba 
                    SET dUSERNAME=?, UNAME=?, phone=?, regmod=?, clinicId=?, updated_by=?, updated_at=?
                    WHERE userid=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssssi", 
                $username, 
                $name, 
                $phone, 
                $role, 
                $clinicId,
                $updatedBy,
                $updatedAt,
                $userId
            );
        }

        if ($stmt->execute()) {

            // ⭐ Activity Log
            $action = "Update User";
            $desc = "User #$userId updated by User #$updatedBy";
            logActivity($conn, $action, $desc);

            echo "<script>
                Swal.fire({
                    icon:'success',
                    title:'User updated successfully!',
                    timer:1500,
                    showConfirmButton:false
                }).then(()=>{ window.location='users'; });
            </script>";
        } else {
            echo "<script>
                Swal.fire({ icon:'error', title:'Update Failed', text:'{$stmt->error}' });
            </script>";
        }

        $stmt->close();
    }
}

?>

<script>
function togglePassword(btn) {
    const input = btn.parentElement.querySelector("input");
    input.type = input.type === "password" ? "text" : "password";
}

function checkPassword() {
    const pass = document.getElementById("password").value;
    const help = document.getElementById("password_help");

    if (pass.length === 0) { help.innerHTML = ""; return; }

    help.innerHTML = pass.length < 6 ?
        "<span style='color:red'>Weak password</span>" :
        "<span style='color:green'>Strong password ✔</span>";
}

// Dynamic clinic dropdown
document.addEventListener("DOMContentLoaded", () => {
    const roleSelect = document.getElementById("roleSelect");
    const clinicContainer = document.getElementById("clinicContainer");
    const clinicSelect = document.getElementById("clinicSelect");

    roleSelect.addEventListener("change", () => {
        if (roleSelect.value === "admin" || roleSelect.value === "centre" || roleSelect.value === "doctor") {
            clinicContainer.style.display = "block";
            loadClinics();
        } else {
            clinicContainer.style.display = "none";
            clinicSelect.innerHTML = "";
        }
    });

    // Load clinics on initial load if role = centre
    if (roleSelect.value === "admin" || roleSelect.value === "centre" || roleSelect.value === "doctor") loadClinics();

    function loadClinics() {
        fetch("load/get_clinics.php")
            .then(res => res.json())
            .then(data => {
                clinicSelect.innerHTML = "<option value='' disabled>Select Clinic</option>";
                data.data.forEach(c => {
                    clinicSelect.innerHTML +=
                        `<option value="${c.id}" <?= ($user['clinicId'] == '${c.id}') ? 'selected' : '' ?>>${c.clinic_name}</option>`;
                });
            });
    }
});

// Username check
document.getElementById("username_email").addEventListener("keyup", function () {
    let username = this.value.trim();
    let help = document.getElementById("username_help");

    // If same as original → do not show any warning
    if (username === originalUsername) {
        help.innerHTML = "<span style='color:green'>Current username ✔</span>";
        return;
    }

    if (username.length === 0) {
        help.innerHTML = "";
        return;
    }

    fetch("load/check_user.php?username=" + encodeURIComponent(username))
        .then(res => res.json())
        .then(data => {
            if (data.exists) {
                help.innerHTML = "<span style='color:red;font-weight:600;'>Username already taken ❌</span>";
            } else {
                help.innerHTML = "<span style='color:green;font-weight:600;'>Username available ✔</span>";
            }
        });
});

</script>

<?php include('footer.php'); ?>
