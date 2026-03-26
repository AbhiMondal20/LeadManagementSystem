<?php
    session_start();
    if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
        header("Location: ../../index");
        exit;
    }
    include("header.php");
    checkPageAccess($conn, 'crm_team_master', 'add');
    $clinicId  = $_SESSION['clinicId'] ?? 0;
    $login_username = $_SESSION['username'];
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    $user = [
        "id" => "",
        "name" => "",
        "role" => "",
        "username" => ""
    ];
    
    if ($id > 0) {
        checkPageAccess($conn, 'crm_team_master', 'edit');
        $stmt = $cmrleads->prepare("SELECT `id`, `name`, `username`, `role`, `user_id` FROM `crm_team` WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
    }
?>

<div class="content-wrapper">
<div class="container-full">
    <div class="content-header d-flex justify-content-between align-items-center">
        <a href="crm_team_master"><i class="fa fa-arrow-left"></i> Back</a>
    </div>
    <section class="content">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="fa fa-user"></i><h4><?= $id > 0 ? "Edit Team" : "Add Team" ?></h4>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="id" value="<?= $user['id'] ?>">
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Name <span class="text-danger">*</span></h5>
                            <input type="text" name="name" placeholder="Team Name" required class="form-control" value="<?= htmlspecialchars($user['name']) ?>">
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

<?php

// SAVE USER
if (isset($_POST['save'])) {

    $id    = (int)($_POST['id'] ?? 0);
    $name  = trim($_POST['name']);
    $created_at = date('Y-m-d H:i:s');
    $btime = date("Y-m-d H:i:s");
    $bYEAR = date("Y");

    /* ---------- INSERT ---------- */
    if ($id == 0) {
        // res_users insert
        $stmt1 = $cmrleads->prepare("
            INSERT INTO `crm_team`(`name`, `clinic_id`, `user_id`, `added_by`, `date`) VALUES (?,?,?,?,?)
        ");
        $stmt1->bind_param("siiss", $name, $clinicId, $userId ,$login_username, $created_at);
        $stmt1->execute();
        $logAction = "Insert CRM Team";
        $logDesc   = "Inserted CRM Team (Name: {$name})";
    }
    /* ---------- UPDATE ---------- */
    else {
        // res_users update
        $stmt1 = $cmrleads->prepare("
            UPDATE `crm_team` SET `name`=?,`clinic_id`=?,`user_id`=?,`updated_by`=?,`update_date`=? WHERE id=?
        ");
        $stmt1->bind_param(
            "siissi",
            $name,
            $clinicId,
            $userId,
            $login_username,
            $created_at,
            $id
        );
        $stmt1->execute();
        $logAction = "Update CRM Team";
        $logDesc   = "Updated CRM Team (Name: {$name})";
    }

    /* ---------- RESULT ---------- */
    if ($result) {
        logActivity($conn, $logAction, $logDesc);

        echo "<script>
            Swal.fire('Success!', 'Team saved successfully', 'success');
            setTimeout(()=>{ window.location='crm_team_master'; },1200);
        </script>";
    } else {
        echo "<script>alert('DB ERROR: Could not save user');</script>";
    }
}

?>

<?php include("footer.php"); ?>
