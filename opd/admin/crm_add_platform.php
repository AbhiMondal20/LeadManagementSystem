<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../../index");
    exit;
}

include("header.php");
checkPageAccess($conn, 'crm_platform_master', 'add');

$clinicId        = $_SESSION['clinicId'] ?? 0;
$login_username  = $_SESSION['username'] ?? '';
$id              = isset($_GET['id']) ? intval($_GET['id']) : 0;

$platformData = [
    "tag" => ""
];

if ($id > 0) {
    checkPageAccess($conn, 'crm_platform_master', 'edit');
    $stmt = $cmrleads->prepare("SELECT platform FROM crm_platform WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $platformData = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

?>

<div class="content-wrapper">
<div class="container-full">
    <div class="content-header d-flex justify-content-between align-items-center">
        <a href="crm_platform_master"><i class="fa fa-arrow-left"></i> Back</a>
    </div>
    <section class="content">
        <div class="card">
            <div class="card-header bg-primary text-white d-flex align-items-center">
                <i class="fa fa-tag me-2"></i>
                <h4 class="mb-0"><?= $id > 0 ? "Edit Platform" : "Add Platform" ?></h4>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-12">
                            <label>Platform Name <span class="text-danger">*</span></label>
                            <input type="text" name="platform" required class="form-control"
                                   value="<?= htmlspecialchars($platformData['platform'] ?? '') ?>">
                        </div>
                    </div>

                    <br>
                    <button type="submit" name="save" class="btn btn-success">
                        <i class="fa fa-save"></i> Save
                    </button>
                </form>
            </div>
        </div>
    </section>
</div>
</div>

<?php
// --------------------
// SAVE TAG
// --------------------
if (isset($_POST['save'])) {

    $platform = trim($_POST['platform']);
    $created_at = date('Y-m-d H:i:s');

    if ($id == 0) {
        // INSERT TAG
        $stmt = $cmrleads->prepare("
            INSERT INTO crm_platform (platform, clinic_id, added_by, added_date)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("siss", $platform, $clinicId, $login_username, $created_at);
        $logAction = "Insert CRM Platform";
        $logDesc   = "Added new CRM Tag (Platform: {$platform}) by {$login_username}";
    } else {
        $stmt = $cmrleads->prepare("
            UPDATE crm_tag 
            SET platform = ?, clinic_id = ?, update_by = ?, updated_date = ?
            WHERE id = ?
        ");
        $stmt->bind_param("sissi", $platform, $clinicId, $login_username, $created_at, $id);
        $logAction = "Update CRM Platform";
        $logDesc   = "Updated CRM Platform (Platform: {$platform}) by {$login_username}";
    }

    if ($stmt->execute()) {
        logActivity($conn, $logAction, $logDesc);
        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: 'Platform saved successfully!',
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                window.location = 'crm_platform_master';
            });
        </script>";
    } else {
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Database Error',
                text: 'Failed to save tag. Please try again.'
            });
        </script>";
    }

    $stmt->close();
}
?>

<?php include("footer.php"); ?>
