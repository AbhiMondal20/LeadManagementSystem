<?php
session_start();
include('../../db_conn.php');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../index';</script>";
    exit;
}

$login_username = $_SESSION['username'];

// Fetch user info from DB
$stmt = $conn->prepare("SELECT `userid`, `dUSERNAME`, `dPASSWORD`, `img`, `DBYEAR`, `UNAME`, `phone`, `regmod`, `status` FROM `dba` WHERE dUSERNAME = ?");
$stmt->bind_param("s", $login_username);
$stmt->execute();
$stmt->bind_result($userid, $dUSERNAME, $dPASSWORD, $img, $DBYEAR, $UNAME, $phone, $regmod, $status);
$stmt->fetch();
$stmt->close();

date_default_timezone_set("Asia/Kolkata");
?>
<?php include("header.php"); ?>
<style>
    body.dark-mode .toggle-password i {
        color: #f0f0f0 !important;
    }

    body:not(.dark-mode) .toggle-password i {
        color: #333 !important;
    }
</style>
<div class="content-wrapper">
    <div class="container-full">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <a href="#" onclick="history.back()" aria-label="Go back"><i class="fa fa-arrow-left"></i> Back</a>
        </div>

        <?php

        // Fetch current user data
        $sql = "SELECT dUSERNAME, UNAME, phone, img, regmod as access, email FROM dba WHERE dUSERNAME = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $login_username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            echo "<script>alert('No user found.'); window.location.href='../../logout';</script>";
            exit;
        }
        $user = $result->fetch_assoc();
        $username = $user['dUSERNAME'];
        $fullname = $user['UNAME'];
        $phone = $user['phone'];
        $img = $user['img'] ?? 'avatar/avatar-1.png';
        $access = $user['access'];
        $email = $user['email'];
        ?>
        <section class="content">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <i class="fa-solid fa-clipboard-list me-1"></i>
                        Edit Profile
                </div>
                <div class="box-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label>Full Name</label>
                            <input type="text" name="name" class="form-control"
                                value="<?= $user['UNAME'] ?>" required>
                        </div>
                        <div class="mb-3">
                            <label>Username (Login Id)</label>
                            <input type="text" name="username" class="form-control"
                                value="<?= htmlspecialchars($user['dUSERNAME']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label>Phone Number</label>
                            <input type="text" name="phone" class="form-control"
                                value="<?= $user['phone'] ?>" required>
                        </div>
                        <div class="mb-3">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control"
                                value="<?=$user['email'] ?>" required>
                        </div>
                        <div class="mb-3">
                            <label>Access</label>
                            <input type="text" name="access" class="form-control"
                                value="<?= htmlspecialchars($access) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label>Current Password</label>
                            <div class="input-group">
                                <input type="password" name="current_password" id="currentPassword"
                                    class="form-control">

                                <span class="input-group-text bg-transparent toggle-password"
                                    onclick="togglePassword('currentPassword', this)">
                                    <i class="fa fa-eye text-dark dark-mode:text-light"></i>
                                </span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label>New Password (leave blank to keep current)</label>
                            <div class="input-group">
                                <input type="password" name="new_password" id="newPassword" class="form-control"
                                    minlength="6" maxlength="8" pattern=".{6,8}"
                                    title="Password must be between 6 to 8 characters">
                                <span class="input-group-text bg-transparent toggle-password"
                                    onclick="togglePassword('newPassword', this)">
                                    <i class="fa fa-eye text-dark dark-mode:text-light"></i>
                                </span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label>Upload Profile Image</label>
                            <input type="file" name="img" id="profileImgInput" accept="image/*" class="form-control"
                                onchange="previewImage()">
                        </div>

                        <div class="mb-3">
                            <img id="profilePreview"
                                src="upload/<?php echo (!empty($img)) ? htmlspecialchars($img) : 'avatar/avatar-1.png'; ?>"
                                alt="Profile Preview" class="rounded-circle"
                                style="height: 100px; width: 100px; object-fit: cover;">
                        </div>

                        <button type="submit" class="btn btn-success">Save Changes</button>
                        <a href="profile.php" class="btn btn-secondary">Cancel</a>
                    </form>
                </div>
            </div>
        </section>

    </div>
</div>

<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_name = $_POST['name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $new_password = $_POST['new_password'];

    // Get current image
    $sql = "SELECT img FROM dba WHERE dUSERNAME = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $_SESSION['username']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    $image_name = $user['img'];

    // Handle file upload
    if (isset($_FILES['img']) && $_FILES['img']['error'] === 0) {
        $ext = pathinfo($_FILES['img']['name'], PATHINFO_EXTENSION);
        $image_name = uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['img']['tmp_name'], 'upload/' . $image_name);
    }

    // Update profile info
    $update = $conn->prepare("UPDATE dba SET UNAME = ?, phone = ?, email = ?, img = ? WHERE dUSERNAME = ?");
    $update->bind_param("sssss", $new_name, $phone, $email, $image_name, $_SESSION['username']);
    $profileUpdated = $update->execute();
    $update->close();

    // 🔐 Update password if provided
    if (!empty($new_password)) {
        // DEBUG:
        // var_dump($entered_current_pass);
        // var_dump($user['dPASSWORD']);

        // Handle both plain text and hashed passwords
        $passwordMatches = password_verify($entered_current_pass, $user['dPASSWORD']) || $entered_current_pass === $user['dPASSWORD'];

        if (!$passwordMatches) {
            echo "<script>alert('Current password is incorrect.');</script>";
            exit;
        }

        // Hash new password
        $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $pass_stmt = $conn->prepare("UPDATE dba SET dPASSWORD = ? WHERE dUSERNAME = ?");
        $pass_stmt->bind_param("ss", $new_password_hash, $username);
        $pass_stmt->execute();
        $pass_stmt->close();
    }


    echo "<script>alert('Profile updated successfully'); window.location.href='profile';</script>";
}

?>

<script>
    function togglePassword(inputId, iconElement) {
        const input = document.getElementById(inputId);
        const icon = iconElement.querySelector('i');

        if (input.type === "password") {
            input.type = "text";
            icon.classList.remove("fa-eye");
            icon.classList.add("fa-eye-slash");
        } else {
            input.type = "password";
            icon.classList.remove("fa-eye-slash");
            icon.classList.add("fa-eye");
        }
    }

</script>

<script>
    function previewImage() {
        const input = document.getElementById('profileImgInput');
        const preview = document.getElementById('profilePreview');

        if (input.files && input.files[0]) {
            const reader = new FileReader();

            reader.onload = function (e) {
                preview.src = e.target.result;
            }

            reader.readAsDataURL(input.files[0]);
        }
    }
</script>



<?php include("footer.php"); ?>