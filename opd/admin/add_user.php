<?php

session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../login';</script>";
    exit;
}
include('header.php');
checkPageAccess($conn, 'users', 'view');

$login_username = $_SESSION['username'];
$role = $_SESSION['role'];
$clinicId = $_SESSION['clinicId'];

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
                    <i class="fa-solid fa-clipboard-list me-1"></i> User Master
                </div>

                <div class="box-body">
                    <div class="row">
                        <div class="col">
                            
                            <form method="POST" action="">
                                <div class="row">
                                    <!-- Name -->
                                    <div class="col-6">
                                        <div class="form-group mb-3">
                                            <h5>Name <span class="text-danger">*</span></h5>
                                            <input type="text" name="name" class="form-control" required
                                                placeholder="Name">
                                        </div>
                                    </div>

                                    <!-- Surname -->
                                    <div class="col-6">
                                        <div class="form-group mb-3">
                                            <h5>Surname <span class="text-danger">*</span></h5>
                                            <input type="text" name="surname" class="form-control" required
                                                placeholder="Surname">
                                        </div>
                                    </div>

                                    <!-- Username -->
                                    <div class="col-6">
                                        <div class="form-group mb-3">
                                            <h5>Username/Email <span class="text-danger">*</span></h5>
                                            <input type="text" id="username_email" name="username" class="form-control"
                                                required placeholder="Username or email">
                                            <small id="username_help" class="form-text"></small>
                                        </div>
                                    </div>

                                    <!-- Password -->
                                    <div class="col-6">
                                        <div class="form-group mb-3">
                                            <h5>Password <span class="text-danger">*</span></h5>
                                            <div class="input-group">
                                                <input type="password" id="password" name="password"
                                                    class="form-control" required minlength="6"
                                                    placeholder="Enter Password" onkeyup="checkPassword()">
                                                <button type="button" class="btn btn-outline-secondary"
                                                    onclick="togglePassword(this)"><i class="fa fa-eye"></i></button>
                                            </div>
                                            <small id="password_help" class="form-text"></small>
                                        </div>
                                    </div>
                                    
                                    <!-- Phone -->
                                    <div class="col-6">
                                        <div class="form-group mb-3">
                                            <h5>Phone <span class="text-danger">*</span></h5>
                                            <input type="text" name="phone" class="form-control" required maxlength="10"
                                                inputmode="numeric"
                                                oninput="this.value = this.value.replace(/\\D/g,'').slice(0,10);"
                                                placeholder="10-digit phone number">
                                        </div>
                                    </div>

                                    <!-- Role -->
                                    <div class="col-6">
                                        <div class="form-group mb-3">
                                            <h5>Role <span class="text-danger">*</span></h5>
                                            <select class="form-select" name="role" id="roleSelect" required>
                                                <option selected disabled>Select Role</option>
                                                <option value="admin">Admin</option>
                                                <option value="centre">Centre</option>
                                                <option value="doctor">Doctor</option>
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Clinic Dropdown -->
                                    <div class="col-6" id="clinicContainer" style="display:none;">
                                        <div class="form-group mb-3">
                                            <h5>Select Clinic <span class="text-danger">*</span></h5>
                                            <select class="form-select" id="clinicSelect" name="clinicId">
                                                <option value="">Loading clinics...</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-xs-right">
                                    <input type="submit" name="save" class="btn btn-info" value="Submit">
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = password_hash(trim($_POST['password']), PASSWORD_BCRYPT);

    $btime = date('Y-m-d H:i:s');
    $DBYEAR = date('Y');

    $name = trim($_POST['name']);
    $surname = trim($_POST['surname']);
    $uname = $name . ' ' . $surname;

    $role = trim($_POST['role']);
    $phone = trim($_POST['phone']);
    $clinicId = !empty($_POST['clinicId']) ? $_POST['clinicId'] : null;

    $img = "";            // default
    $status = "1";   // default

    // Check duplicate
    $check = $conn->prepare("SELECT userid FROM dba WHERE dUSERNAME = ?");
    $check->bind_param("s", $username);
    $check->execute();
    $check->store_result();
    $count = $check->num_rows;
    $check->close();

    if ($count > 0) {
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Username Already Exists!',
                text: 'Please choose a different username.'
            });
        </script>";
    } else {

        $stmt = $conn->prepare("
            INSERT INTO dba 
            (`dUSERNAME`, `email`, `dPASSWORD`, `btime`, `DBYEAR`, `UNAME`, `regmod`, `img`, `phone`, `status`, `clinicId`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        if ($stmt === false) {
            echo "<script>
                Swal.fire({
                    icon: 'error',
                    title: 'Prepare Error',
                    text: '" . addslashes($conn->error) . "'
                });
            </script>";
            exit;
        }

        $stmt->bind_param(
            "ssssssssssi",
            $username,
            $email,
            $password,
            $btime,
            $DBYEAR,
            $uname,
            $role,
            $img,
            $phone,
            $status,
            $clinicId
        );

        if ($stmt->execute()) {
            echo "<script>
                Swal.fire({
                    icon: 'success',
                    title: 'User Added Successfully!',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    window.location.href='users';
                });
            </script>";
        } else {
            echo "<script>
                Swal.fire({
                    icon: 'error',
                    title: 'Insert Error!',
                    text: '" . addslashes($stmt->error) . "'
                });
            </script>";
        }

        $stmt->close();
    }

    $conn->close();
}
?>

<!-- JS -->
<script>
// 👁️ Password toggle
function togglePassword(btn) {
    const input = btn.parentElement.querySelector('input');
    if (input.type === 'password') {
        input.type = 'text';
        btn.innerHTML = '<i class="fa fa-eye-slash"></i>';
    } else {
        input.type = 'password';
        btn.innerHTML = '<i class="fa fa-eye"></i>';
    }
}


function checkPassword() {
    const pass = document.getElementById("password").value;
    const help = document.getElementById("password_help");

    const rules = [{
            regex: /.{6,}/,
            msg: "At least 6 characters"
        },
        {
            regex: /[A-Z]/,
            msg: "At least 1 uppercase letter (A-Z)"
        },
        {
            regex: /[a-z]/,
            msg: "At least 1 lowercase letter (a-z)"
        },
        {
            regex: /[0-9]/,
            msg: "At least 1 number (0-9)"
        },
        {
            regex: /[^A-Za-z0-9]/,
            msg: "At least 1 special character (!@#$%^&*)"
        }
    ];

    let failed = rules.filter(r => !r.regex.test(pass));

    if (pass.length === 0) {
        help.innerHTML = "";
        return;
    }

    if (failed.length === 0) {
        help.innerHTML = "<span style='color:green;font-weight:600;'>Strong password ✔</span>";
    } else {
        help.innerHTML = "<span style='color:red;font-weight:600;'>Weak password:</span><br>" +
            failed.map(f => "• " + f.msg).join("<br>");
    }
}



// Load clinic list dynamically
document.addEventListener("DOMContentLoaded", () => {
    const roleSelect = document.getElementById("roleSelect");
    const clinicContainer = document.getElementById("clinicContainer");
    const clinicSelect = document.getElementById("clinicSelect");

    roleSelect.addEventListener("change", function() {
         if (this.value === "admin" || this.value === "centre" || this.value === "doctor" ) {
            clinicContainer.style.display = "block";
            loadClinics();
        } else {
            clinicContainer.style.display = "none";
            clinicSelect.innerHTML = "";
        }
    });

    async function loadClinics() {
        clinicSelect.innerHTML = "<option>Loading...</option>";
        try {
            const response = await fetch("load/get_clinics.php");
            const data = await response.json();
            if (data.success && data.data.length > 0) {
                clinicSelect.innerHTML = "<option value='' disabled selected>Select Clinic</option>";
                data.data.forEach(clinic => {
                    clinicSelect.innerHTML +=
                        `<option value="${clinic.id}">${clinic.clinic_name} (${clinic.id})</option>`;
                });
            } else {
                clinicSelect.innerHTML = "<option>No clinics found</option>";
            }
        } catch (error) {
            clinicSelect.innerHTML = "<option>Error loading clinics</option>";
        }
    }
});



// username availability check
document.getElementById("username_email").addEventListener("keyup", function() {
    let username = this.value.trim();

    if (username.length === 0) {
        document.getElementById("username_help").innerHTML = "";
        return;
    }

    // AJAX request
    fetch("load/check_user.php?username=" + encodeURIComponent(username))
        .then(res => res.json())
        .then(data => {
            let help = document.getElementById("username_help");

            if (data.exists) {
                help.innerHTML = "<span style='color:red;font-weight:600;' class='text-danger'>Username already exists ❌</span>";
                help.style.color = "red";
            } else {
                help.innerHTML = "<span style='color:green;font-weight:600;' class='text-success'>Username available ✔</span>";
                help.style.color = "green";
            }
        });
});
</script>

<?php include('footer.php'); ?>