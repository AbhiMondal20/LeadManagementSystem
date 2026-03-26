<?php
    session_start();
    if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
        header("Location: ../../index");
        exit;
    }
    
    include('header.php');
    checkPageAccess($conn, 'crm_mail_parser_setup', 'add');
    
    $role      = $_SESSION['role'] ?? '';
    $clinicId  = intval($_SESSION['clinicId'] ?? 0);
    $id        = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    // Default empty data
    $data = [
        "id" => 0,
        "username" => "",
        "password" => "",
        "sender_mail" => "",
        "status" => 1
    ];
    
    $stmt = $cmrleads->prepare("
        SELECT id, username, password, sender_mail, status 
        FROM crm_mail_parser_setup 
        WHERE clinic_id = ?
        LIMIT 1
    ");
    
    $stmt->bind_param("i", $clinicId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
    }
?>

<!-- CONTENT -->
<div class="content-wrapper">
    <div class="container-full">
        <div class="content-header">
            <a href="#" onclick="history.back()"><i class="fa fa-arrow-left"></i> Back</a>
        </div>
        <section class="content">
            <div class="row">
                <div class="box">
                    <div class="card-header bg-primary text-white">
                        <?= $id > 0 ? "Edit CRM Mail Parser Setup" : "Add New CRM Mail Parser Setup" ?>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group mb-3">
                                <label>Username (Gmail) <span class="text-danger">*</span></label>
                                <input type="email" name="username" class="form-control"
                                       value="<?= htmlspecialchars($data['username']) ?>" required>
                            </div>

                            <div class="form-group mb-3">
                                <label>Password (App Password) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input 
                                        type="password" 
                                        name="password" 
                                        id="app_password"
                                        class="form-control"
                                        value="<?= htmlspecialchars($data['password']) ?>" 
                                        required
                                    >
                            
                                    <button 
                                        class="btn btn-outline-secondary" 
                                        type="button" 
                                        onclick="togglePassword()"
                                    >
                                        <i class="fa fa-eye" id="eyeIcon"></i>
                                    </button>
                                </div>
                            </div>


                            <div class="form-group mb-3">
                                <label>Sender Email (Filter)</label>
                                <input type="email" name="sender_mail" class="form-control"
                                       value="<?= htmlspecialchars($data['sender_mail']) ?>">
                            </div>

                            <!-- Hidden clinic id -->
                            <input type="hidden" name="clinic_id" value="<?= $clinicId ?>">

                            <div class="form-group mb-3">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="1" <?= $data['status'] == 1 ? "selected" : "" ?>>Active</option>
                                    <option value="0" <?= $data['status'] == 0 ? "selected" : "" ?>>Inactive</option>
                                </select>
                            </div>

                            <button type="submit" name="save" class="btn btn-success">
                                <i class="fa fa-save"></i> Save
                            </button>

                            <a href="crm_mail_parser_setup" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>

                </div>
            </div>
        </section>

    </div>
</div>


<script>
function togglePassword() {
    const pwd = document.getElementById('app_password');
    const icon = document.getElementById('eyeIcon');

    if (pwd.type === "password") {
        pwd.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
    } else {
        pwd.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
    }
}
</script>


<?php

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);
    $sender_mail = trim($_POST["sender_mail"]);
    $status = intval($_POST["status"]);

    // If no record exists → INSERT
    if ($data["id"] == 0) {

        $stmt = $cmrleads->prepare("
            INSERT INTO crm_mail_parser_setup
            (username, password, sender_mail, status, clinic_id)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("sssii", $username, $password, $sender_mail, $status, $clinicId);
        $stmt->execute();

        // Reload the new record
        $newId = $stmt->insert_id;

        $stmt = $cmrleads->prepare("
            SELECT * FROM crm_mail_parser_setup WHERE id = ?
        ");
        $stmt->bind_param("i", $newId);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();

    } else {
        // Record exists → UPDATE
        $stmt = $cmrleads->prepare("
            UPDATE crm_mail_parser_setup
            SET username=?, password=?, sender_mail=?, status=?
            WHERE id=? AND clinic_id=?
        ");
        $stmt->bind_param("sssiii",
            $username, $password, $sender_mail, $status, $data["id"], $clinicId
        );
        $stmt->execute();
        echo "<script>
        Swal.fire('Success', 'Mail Parser Added successfully!', 'success')
        .then(()=>{ window.location='crm_mail_parser_setup'; });
    </script>";
    }


}
?>

<?php include('footer.php'); ?>
