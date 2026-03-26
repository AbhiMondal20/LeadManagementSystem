<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../../index");
    exit;
}

include("header.php");
checkPageAccess($conn, 'crm_user_master', 'add');

$clinicId       = (int)($_SESSION['clinicId'] ?? 0);
$userId = (int)($_SESSION['user_id'] ?? 0);
$login_username = $_SESSION['username'] ?? '';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$user = [
    "id"       => 0,
    "name"     => "",
    "team_name"=> "",
    "email"    => "",
    "role"     => "",
    "username" => "",
    "password" => "",
    "phone"    => ""
];

if ($id > 0) {
    checkPageAccess($conn, 'crm_user_master', 'edit');
    $stmt = $cmrleads->prepare("
        SELECT id, name, team_name, username, password, email, phone, role, clinic_id, created_at
        FROM res_users
        WHERE id=?
        LIMIT 1
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) $user = $row;
    $stmt->close();
}

/* -------------------------
   MULTI TEAM (load selected)
-------------------------- */
$current_team_ids = [];
if (!empty($user['team_name'])) {
    $decoded = json_decode($user['team_name'], true);
    if (is_array($decoded)) {
        $current_team_ids = array_map('intval', $decoded);
    }
}

/* -------------------------
   SAVE USER
-------------------------- */
if (isset($_POST['save'])) {

    $post_id  = (int)($_POST['id'] ?? 0);
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $role     = trim($_POST['role'] ?? '');

    // MULTI TEAM (array) -> store JSON in res_users.team_name
    $team_ids  = $_POST['team_id'] ?? [];
    $team_ids  = array_map('intval', (array)$team_ids);
    $team_json = json_encode($team_ids, JSON_UNESCAPED_UNICODE);

    $created_at = date('Y-m-d H:i:s');
    $btime      = date('Y-m-d H:i:s');
    $bYEAR      = date('Y');
    $regmod     = "centre";

    if ($name === '' || $email === '' || $phone === '' || $username === '' || $role === '' || (int)$clinicId <= 0) {
        echo "<script>alert('Invalid data. Please fill all required fields.');</script>";
        exit;
    }

    $password_raw   = $_POST['password'] ?? '';
    $hasNewPassword = ($password_raw !== '');

    if ($post_id == 0 && !$hasNewPassword) {
        echo "<script>alert('Password is required for new user.');</script>";
        exit;
    }

    $cmrleads->begin_transaction();

    try {

        /* ---------- INSERT ---------- */
        if ($post_id == 0) {
            $hashedPass = password_hash($password_raw, PASSWORD_DEFAULT);
            // res_users insert
            $stmt1 = $cmrleads->prepare("
                INSERT INTO res_users
                    (name, team_name, username, password, email, phone, role, clinic_id, created_at)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt1->bind_param(
                "sssssssis",
                $name,
                $team_json,
                $username,
                $hashedPass,
                $email,
                $phone,
                $role,
                $clinicId,
                $created_at
            );

            if (!$stmt1->execute()) {
                throw new Exception("res_users insert failed: " . $stmt1->error);
            }

            $newUserId = $cmrleads->insert_id;
            $stmt1->close();

            // dba insert (different connection: $conn)
            $stmt2 = $conn->prepare("
                INSERT INTO dba
                    (dUSERNAME, dPASSWORD, btime, DBYEAR, UNAME, regmod, phone, clinicId)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt2->bind_param(
                "sssssssi",
                $username,
                $hashedPass,
                $btime,
                $bYEAR,
                $name,
                $regmod,
                $phone,
                $clinicId
            );

            if (!$stmt2->execute()) {
                throw new Exception("dba insert failed: " . $stmt2->error);
            }
            $stmt3 = $cmrleads->prepare("UPDATE crm_team SET username = ?, role = ? WHERE id = ?");

            foreach ($team_ids as $teamId) {
                $stmt3->bind_param("ssi", $username, $role, $teamId);
                if (!$stmt3->execute()) {
                    throw new Exception("crm_team update failed: " . $stmt3->error);
                }
            }
            $stmt3->close();

            logActivity($conn, 'Insert CRM User', "Inserted CRM User (ID: $newUserId, Name: $name, Role: $role) by $login_username");

        /* ---------- UPDATE ---------- */
        } else {

            if ($hasNewPassword) {
                $hashedPass = password_hash($password_raw, PASSWORD_DEFAULT);

                $stmt1 = $cmrleads->prepare("
                    UPDATE res_users
                    SET name=?, team_name=?, email=?, phone=?, role=?, clinic_id=?, username=?, password=?, updated_at=?
                    WHERE id=?
                ");
                $stmt1->bind_param(
                    "sssssisssi",
                    $name,
                    $team_json,
                    $email,
                    $phone,
                    $role,
                    $clinicId,
                    $username,
                    $hashedPass,
                    $created_at,
                    $post_id
                );
            } else {
                $stmt1 = $cmrleads->prepare("
                    UPDATE res_users
                    SET name=?, team_name=?, email=?, phone=?, role=?, clinic_id=?, username=?, updated_at=?
                    WHERE id=?
                ");
                $stmt1->bind_param(
                    "sssssissi",
                    $name,
                    $team_json,
                    $email,
                    $phone,
                    $role,
                    $clinicId,
                    $username,
                    $created_at,
                    $post_id
                );
            }

            if (!$stmt1->execute()) {
                throw new Exception("res_users update failed: " . $stmt1->error);
            }
           
            // dba update (match by username)
            if ($hasNewPassword) {
                $stmt2 = $conn->prepare("
                    UPDATE dba
                    SET UNAME=?, phone=?, clinicId=?, dPASSWORD=?
                    WHERE dUSERNAME=?
                ");
                $stmt2->bind_param(
                    "ssiss",
                    $name,
                    $phone,
                    $clinicId,
                    $hashedPass,
                    $username
                );
            } else {
                $stmt2 = $conn->prepare("
                    UPDATE dba
                    SET UNAME=?, phone=?, clinicId=?
                    WHERE dUSERNAME=?
                ");
                $stmt2->bind_param(
                    "ssis",
                    $name,
                    $phone,
                    $clinicId,
                    $username
                );
            }
            if (!$stmt2->execute()) {
                throw new Exception("dba update failed: " . $stmt2->error);
            }
            $stmt3 = $cmrleads->prepare("UPDATE crm_team SET username = ?, role = ? WHERE id = ?");
            foreach ($team_ids as $teamId) {
                $stmt3->bind_param("ssi", $username, $role, $teamId);
                if (!$stmt3->execute()) {
                    throw new Exception("crm_team update failed: " . $stmt3->error);
                }
            }
            $stmt3->close();
            logActivity($conn, 'Update CRM User', "Updated CRM User (ID: $post_id, Name: $name, Role: $role) by $login_username");
        }
        $cmrleads->commit();

        echo "<script>
            Swal.fire('Success!', 'User saved successfully', 'success');
            setTimeout(()=>{ window.location='crm_user_master'; },1200);
        </script>";
        exit;

    } catch (Exception $e) {
        $cmrleads->rollback();
        echo "<script>alert(" . json_encode("DB ERROR: " . $e->getMessage()) . ");</script>";
    }
}

?>

<div class="content-wrapper">
<div class="container-full">
    <div class="content-header d-flex justify-content-between align-items-center">
        <a href="crm_user_master"><i class="fa fa-arrow-left"></i> Back</a>
    </div>

    <section class="content">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="fa fa-user"></i>
                <h4 style="display:inline-block;margin-left:10px;"><?= $id > 0 ? "Edit User" : "Add User" ?></h4>
            </div>

            <div class="card-body">
                <form method="POST">
                    <!-- IMPORTANT: hidden id to make UPDATE work -->
                    <input type="hidden" name="id" value="<?= (int)$id ?>">

                    <div class="row">
                        <div class="col-md-6">
                            <h5>Name <span class="text-danger">*</span></h5>
                            <input type="text" name="name" required class="form-control" value="<?= htmlspecialchars($user['name'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <h5>Email <span class="text-danger">*</span></h5>
                            <input type="email" name="email" required class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <h5>Phone <span class="text-danger">*</span></h5>
                            <input type="text" name="phone" required class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                        </div>

                        <div class="col-6">
                            <div class="form-group mb-3">
                                <h5>Username/Email <span class="text-danger">*</span></h5>
                                <input type="text" id="username_email" name="username"
                                    value="<?= htmlspecialchars($user['username'] ?? '') ?>"
                                    class="form-control" required placeholder="Username or email">
                                <small id="username_help" class="form-text"></small>
                            </div>
                        </div>

                        <div class="col-md-6 mt-3">
                            <label>Team Name (Multiple)</label>
                            <select name="team_id[]" class="form-control" multiple size="6">
                                <?php
                                $res = $cmrleads->query("SELECT id, name FROM crm_team ORDER BY name");
                                while ($t = $res->fetch_assoc()) {
                                    $tid = (int)$t['id'];
                                    $sel = in_array($tid, $current_team_ids, true) ? "selected" : "";
                                    echo "<option value='{$tid}' {$sel}>" . htmlspecialchars($t['name']) . "</option>";
                                }
                                ?>
                            </select>
                            <small class="text-muted">Hold Ctrl (Windows) / Cmd (Mac) to select multiple.</small>
                        </div>

                        <div class="col-6">
                            <div class="form-group mb-3">
                                <h5>Password <?= $id > 0 ? "" : "<span class='text-danger'>*</span>" ?></h5>
                                <div class="input-group">
                                    <input type="password" id="password" name="password"
                                        class="form-control"
                                        <?= $id > 0 ? "" : "required" ?>
                                        minlength="6"
                                        placeholder="<?= $id > 0 ? "Leave blank to keep current password" : "Enter Password" ?>">
                                    <button type="button" class="btn btn-outline-secondary"
                                        onclick="togglePassword(this)"><i class="fa fa-eye"></i></button>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 mt-3">
                            <label>Role</label>
                            <select name="role" class="form-control" required>
                                <option value="">Select Role</option>
                                <option <?= ($user['role'] ?? '')=="staff" ? "selected":"" ?> value="staff">Staff</option>
                                <option <?= ($user['role'] ?? '')=="sales" ? "selected":"" ?> value="sales">Sales</option>
                                <option <?= ($user['role'] ?? '')=="manager" ? "selected":"" ?> value="manager">Manager</option>
                            </select>
                        </div>
                    </div>

                    <br>
                    <button type="submit" name="save" class="btn btn-success">Save</button>
                </form>
            </div>
        </div>
    </section>
</div>
</div>

<script>
    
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
                help.innerHTML =
                    "<span style='color:red;font-weight:600;'>Username already exists ❌</span>";
                help.style.color = "red";
            } else {
                help.innerHTML = "<span style='color:green;font-weight:600;'>Username available ✔</span>";
                help.style.color = "green";
            }
        });
});



// Auto-generate username & password
async function generateCredentials() {
    let fullName = document.querySelector("input[name='name']").value.trim();
    
    // Remove Dr, Dr., DR., DR, dr etc
    fullName = fullName.replace(/^dr\.?\s*/i, "").trim();

    let cleanName = fullName.split(" ")[0].toLowerCase(); // first name only

    if (cleanName.length === 0) return;

    // Generate random number (3 digit)
    let randomNum = Math.floor(100 + Math.random() * 900);

    // Username example: akash142
    let username = cleanName + randomNum;

    // Password example: Akash142@123
    let password =
        cleanName.charAt(0).toUpperCase() +
        cleanName.slice(1) +
        randomNum +
        "@123";

    // Auto-fill fields
    document.getElementById("username_email").value = username;
    document.getElementById("password").value = password;

    // Check if username already exists → regenerate
    let exists = await checkUsernameExists(username);

    if (exists) {
        // try another random number
        randomNum = Math.floor(100 + Math.random() * 900);
        username = cleanName + randomNum;
        password =
            cleanName.charAt(0).toUpperCase() +
            cleanName.slice(1) +
            randomNum +
            "@123";

        document.getElementById("username_email").value = username;
        document.getElementById("password").value = password;
    }

    checkPassword();
}

// AJAX check username exists
async function checkUsernameExists(username) {
    let response = await fetch("load/check_user.php?username=" + username);
    let data = await response.json();
    return data.exists; // true or false
}

// Trigger when typing name
document.querySelector("input[name='name']").addEventListener("keyup", generateCredentials);


</script>
<?php include("footer.php"); ?>
