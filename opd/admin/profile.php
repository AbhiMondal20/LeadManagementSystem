<?php
session_start();
include('../../db_conn.php');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../index';</script>";
    exit;
}

$login_username = $_SESSION['username'];
// Fetch user info from DB
$stmt = $conn->prepare("SELECT `userid`, `dUSERNAME`, `dPASSWORD`, `img`, `DBYEAR`, `UNAME`, `phone`, `email`, `regmod`, `status` FROM `dba` WHERE dUSERNAME = ?");
$stmt->bind_param("s", $login_username);
$stmt->execute();
$stmt->bind_result($userid, $dUSERNAME, $dPASSWORD, $img, $DBYEAR, $UNAME, $phone, $email, $regmod, $status);
$stmt->fetch();
$stmt->close();
date_default_timezone_set("Asia/Kolkata");
?>


<?php include("header.php"); ?>
<style>
    .profile-card {
        background: var(--bs-card-bg, #fff);
        border-radius: 15px;
        padding: 30px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .profile-avatar {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 50%;
        margin-bottom: 15px;
    }

    body.dark-mode .profile-card {
        background-color: #1e1e2f;
        color: #f1f1f1;
    }
</style>
<div class="content-wrapper">
    <div class="container-full">
        <!-- Content Header (Page header) -->
         <div class="content-header">
            <a href="#" onclick="history.back()" aria-label="Go back"><i class="fa fa-arrow-left"></i> Back</a>
        </div>



        <div class="content-wrapper">
            <section class="content">
                <div class="container-full">
                    <div class="row justify-content-center mt-5">
                        <div class="col-md-6">
                            <div class="profile-card text-center">
                                <img src="upload/<?php echo (!empty($img)) ? htmlspecialchars($img) : 'avatar/avatar-1.png'; ?>"
                                    class="profile-avatar" alt="Profile Picture">
                                <h4 class="mb-2"><?php echo htmlspecialchars($UNAME); ?></h4>
                                <p class="text-muted mb-1"><?php echo htmlspecialchars($dUSERNAME); ?></p>
                                <p class="text-muted"><?php echo $phone; ?></p>
                                <hr>
                                <p class="text-muted"><?php echo $email; ?></p>
                                <hr>
                                <a href="edit_profile" class="btn btn-primary mt-3">
                                    <i class="fa-solid fa-pen"></i> Edit Profile
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
<?php include("footer.php"); ?>