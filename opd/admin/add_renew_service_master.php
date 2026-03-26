<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../login';</script>";
    exit;
}

include('header.php');

$id = (int)($_GET['id'] ?? 0);
$clinicId = intval($_SESSION['clinicId'] ?? 0);
$login_username = $_SESSION['username'] ?? '';
$performed_by = $_SESSION['userid'] ?? 0;

/* =====================
   PAGE ACCESS
===================== */
if ($id > 0) {
    checkPageAccess($conn, 'renew_service_master', 'edit');
} else {
    checkPageAccess($conn, 'renew_service_master', 'add');
}

/* =====================
   FETCH DATA (EDIT MODE)
===================== */
$data = [];

if ($id > 0) {
    $stmt = $renewals->prepare("
        SELECT *
        FROM renew_service_master
        WHERE id = ? AND clinic_id = ?
        LIMIT 1
    ");
    $stmt->bind_param("ii", $id, $clinicId);
    $stmt->execute();
    $res = $stmt->get_result();
    $data = $res->fetch_assoc() ?? [];
    $stmt->close();

    if (!$data) {
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Not Found',
                text: 'Service not found.'
            }).then(() => {
                window.location = 'renew_service_master';
            });
        </script>";
        exit;
    }
}

/* =====================
   SAVE / UPDATE
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = (int)($_POST['id'] ?? 0);

    $service_name          = trim($_POST['service_name'] ?? '');
    $category              = trim($_POST['category'] ?? '');
    $description           = trim($_POST['description'] ?? '');
    $default_billing_cycle = trim($_POST['default_billing_cycle'] ?? 'Yearly');
    $status                = (int)($_POST['status'] ?? 1);

    if ($service_name === '') {
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Validation Error',
                text: 'Service Name is required.'
            });
        </script>";
    } else {

        /* ========= DUPLICATE CHECK ========= */
        if ($id > 0) {
            $check = $renewals->prepare("
                SELECT id
                FROM renew_service_master
                WHERE service_name = ?
                  AND clinic_id = ?
                  AND id != ?
                  AND status = 1
                LIMIT 1
            ");
            $check->bind_param("sii", $service_name, $clinicId, $id);
        } else {
            $check = $renewals->prepare("
                SELECT id
                FROM renew_service_master
                WHERE service_name = ?
                  AND clinic_id = ?
                  AND status = 1
                LIMIT 1
            ");
            $check->bind_param("si", $service_name, $clinicId);
        }

        $check->execute();
        $checkRes = $check->get_result();

        if ($checkRes->num_rows > 0) {
            echo "<script>
                Swal.fire({
                    icon: 'warning',
                    title: 'Duplicate Entry',
                    text: 'This service already exists.'
                });
            </script>";
        } else {

            /* ========= UPDATE ========= */
            if ($id > 0) {
                $stmt = $renewals->prepare("
                    UPDATE renew_service_master
                    SET
                        service_name = ?,
                        category = ?,
                        description = ?,
                        default_billing_cycle = ?,
                        status = ?
                    WHERE id = ? AND clinic_id = ?
                ");

                $stmt->bind_param(
                    "ssssiii",
                    $service_name,
                    $category,
                    $description,
                    $default_billing_cycle,
                    $status,
                    $id,
                    $clinicId
                );

                $msg = "Service updated successfully.";
                $action = "Update Renew Service";
                $desc = "Updated Renew Service '{$service_name}' (ID: {$id}) by {$login_username}";
            }

            /* ========= INSERT ========= */
            else {
                $stmt = $renewals->prepare("
                    INSERT INTO renew_service_master
                    (
                        clinic_id,
                        service_name,
                        category,
                        description,
                        default_billing_cycle,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "issssi",
                    $clinicId,
                    $service_name,
                    $category,
                    $description,
                    $default_billing_cycle,
                    $status
                );

                $msg = "Service added successfully.";
                $action = "Add Renew Service";
                $desc = "Added Renew Service '{$service_name}' by {$login_username}";
            }

            if ($stmt->execute()) {

                if (function_exists('logActivity')) {
                    logActivity($conn, $action, $desc);
                }

                $stmt->close();
                $check->close();

                echo "<script>
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: '$msg'
                    }).then(() => {
                        window.location = 'renew_service_master';
                    });
                </script>";
                exit;

            } else {
                $error = addslashes($stmt->error);
                echo "<script>
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Database error: {$error}'
                    });
                </script>";
            }

            $stmt->close();
        }

        $check->close();
    }

    /* form refill after validation */
    $data['service_name'] = $service_name;
    $data['category'] = $category;
    $data['description'] = $description;
    $data['default_billing_cycle'] = $default_billing_cycle;
    $data['status'] = $status;
}
?>

<div class="content-wrapper">
    <div class="container-full">

        <div class="content-header">
            <a href="renew_service_master"><i class="fa fa-arrow-left"></i> Back</a>
        </div>

        <section class="content">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <i class="fa-solid fa-rotate me-1"></i>
                    <?= $id > 0 ? 'Update Renew Service' : 'Add Renew Service' ?>
                </div>

                <div class="box-body">
                    <form method="POST">
                        <input type="hidden" name="id" value="<?= $id ?>">

                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Service Name <span class="text-danger">*</span></label>
                                <input type="text"
                                       name="service_name"
                                       class="form-control"
                                       placeholder="Enter Service Name"
                                       value="<?= htmlspecialchars($data['service_name'] ?? '') ?>"
                                       required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Category</label>
                                <input type="text"
                                       name="category"
                                       class="form-control"
                                       placeholder="Enter Category"
                                       value="<?= htmlspecialchars($data['category'] ?? '') ?>">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Default Billing Cycle</label>
                                <select name="default_billing_cycle" class="form-control">
                                    <option value="Monthly" <?= (($data['default_billing_cycle'] ?? '') === 'Monthly') ? 'selected' : '' ?>>Monthly</option>
                                    <option value="Quarterly" <?= (($data['default_billing_cycle'] ?? '') === 'Quarterly') ? 'selected' : '' ?>>Quarterly</option>
                                    <option value="Half-Yearly" <?= (($data['default_billing_cycle'] ?? '') === 'Half-Yearly') ? 'selected' : '' ?>>Half-Yearly</option>
                                    <option value="Yearly" <?= (($data['default_billing_cycle'] ?? 'Yearly') === 'Yearly') ? 'selected' : '' ?>>Yearly</option>
                                    <option value="Custom" <?= (($data['default_billing_cycle'] ?? '') === 'Custom') ? 'selected' : '' ?>>Custom</option>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control">
                                    <option value="1" <?= (($data['status'] ?? 1) == 1) ? 'selected' : '' ?>>Active</option>
                                    <option value="0" <?= (($data['status'] ?? '') == 0) ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>

                            <div class="col-md-12 mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description"
                                          class="form-control"
                                          rows="4"
                                          placeholder="Enter Description"><?= htmlspecialchars($data['description'] ?? '') ?></textarea>
                            </div>

                            <div class="col-md-12 text-center">
                                <button type="submit" class="btn btn-success px-4">
                                    <i class="fa-solid fa-floppy-disk"></i>
                                    <?= $id > 0 ? 'Update' : 'Save' ?>
                                </button>

                                <a href="renew_service_master" class="btn btn-secondary px-4">Cancel</a>
                            </div>

                        </div>
                    </form>
                </div>
            </div>
        </section>

    </div>
</div>

<?php include('footer.php'); ?>