<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../login';</script>";
    exit;
}

include('header.php');

$id             = (int)($_GET['id'] ?? 0);
$clinicId       = intval($_SESSION['clinicId'] ?? 0);
$login_username = $_SESSION['username'] ?? '';

if ($id > 0) {
    checkPageAccess($conn, 'renew_client_master', 'edit');
} else {
    checkPageAccess($conn, 'renew_client_master', 'add');
}

/* =====================
   FETCH DATA (EDIT MODE)
===================== */
$data = [];

if ($id > 0) {
    $stmt = $renewals->prepare("
        SELECT *
        FROM renew_client_master
        WHERE id = ? AND clinic_id = ?
        LIMIT 1
    ");
    $stmt->bind_param("ii", $id, $clinicId);
    $stmt->execute();
    $res  = $stmt->get_result();
    $data = $res->fetch_assoc() ?? [];
    $stmt->close();

    if (!$data) {
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Not Found',
                text: 'Client not found.'
            }).then(() => {
                window.location = 'renew_client_master';
            });
        </script>";
        exit();
    }
}

/* =====================
   SAVE / UPDATE
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id           = (int)($_POST['id'] ?? 0);
    $client_name  = trim($_POST['client_name'] ?? '');
    $company_name = trim($_POST['company_name'] ?? '');
    $mobile       = trim($_POST['mobile'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $gst_no       = trim($_POST['gst_no'] ?? '');
    $address      = trim($_POST['address'] ?? '');
    $city         = trim($_POST['city'] ?? '');
    $state        = trim($_POST['state'] ?? '');
    $pincode      = trim($_POST['pincode'] ?? '');
    $notes        = trim($_POST['notes'] ?? '');
    $status       = (int)($_POST['status'] ?? 1);

    if ($client_name === '') {
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Validation Error',
                text: 'Client Name is required.'
            });
        </script>";
    } else {

        if ($id > 0) {
            $check = $renewals->prepare("
                SELECT id
                FROM renew_client_master
                WHERE client_name = ?
                  AND clinic_id = ?
                  AND id != ?
                  AND status = 1
                LIMIT 1
            ");
            $check->bind_param("sii", $client_name, $clinicId, $id);
        } else {
            $check = $renewals->prepare("
                SELECT id
                FROM renew_client_master
                WHERE client_name = ?
                  AND clinic_id = ?
                  AND status = 1
                LIMIT 1
            ");
            $check->bind_param("si", $client_name, $clinicId);
        }

        $check->execute();
        $checkRes = $check->get_result();

        if ($checkRes->num_rows > 0) {
            echo "<script>
                Swal.fire({
                    icon: 'warning',
                    title: 'Duplicate Entry',
                    text: 'This client already exists.'
                });
            </script>";
        } else {

            if ($id > 0) {
                $stmt = $renewals->prepare("
                    UPDATE renew_client_master
                    SET
                        client_name = ?,
                        company_name = ?,
                        mobile = ?,
                        email = ?,
                        gst_no = ?,
                        address = ?,
                        city = ?,
                        state = ?,
                        pincode = ?,
                        notes = ?,
                        status = ?
                    WHERE id = ? AND clinic_id = ?
                ");

                $stmt->bind_param(
                    "sssssssssiiii",
                    $client_name,
                    $company_name,
                    $mobile,
                    $email,
                    $gst_no,
                    $address,
                    $city,
                    $state,
                    $pincode,
                    $notes,
                    $status,
                    $id,
                    $clinicId
                );

                $msg    = "Client updated successfully.";
                $action = "Update Renew Client";
                $desc   = "Updated Renew Client '{$client_name}' (ID: {$id}) by {$login_username}";
            } else {
                $stmt = $renewals->prepare("
                    INSERT INTO renew_client_master
                    (
                        clinic_id,
                        client_name,
                        company_name,
                        mobile,
                        email,
                        gst_no,
                        address,
                        city,
                        state,
                        pincode,
                        notes,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "issssssssssi",
                    $clinicId,
                    $client_name,
                    $company_name,
                    $mobile,
                    $email,
                    $gst_no,
                    $address,
                    $city,
                    $state,
                    $pincode,
                    $notes,
                    $status
                );

                $msg    = "Client added successfully.";
                $action = "Add Renew Client";
                $desc   = "Added Renew Client '{$client_name}' by {$login_username}";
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
                        window.location = 'renew_client_master';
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

    $data['client_name']  = $client_name;
    $data['company_name'] = $company_name;
    $data['mobile']       = $mobile;
    $data['email']        = $email;
    $data['gst_no']       = $gst_no;
    $data['address']      = $address;
    $data['city']         = $city;
    $data['state']        = $state;
    $data['pincode']      = $pincode;
    $data['notes']        = $notes;
    $data['status']       = $status;
}
?>

<div class="content-wrapper">
    <div class="container-full">

        <div class="content-header">
            <a href="renew_client_master"><i class="fa fa-arrow-left"></i> Back</a>
        </div>

        <section class="content">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <i class="fa-solid fa-users me-1"></i>
                    <?= $id > 0 ? 'Update Renew Client' : 'Add Renew Client' ?>
                </div>

                <div class="box-body">
                    <form method="POST">
                        <input type="hidden" name="id" value="<?= $id ?>">

                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Client Name <span class="text-danger">*</span></label>
                                <input type="text" name="client_name" class="form-control"
                                       placeholder="Enter Client Name"
                                       value="<?= htmlspecialchars($data['client_name'] ?? '') ?>" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Company Name</label>
                                <input type="text" name="company_name" class="form-control"
                                       placeholder="Enter Company Name"
                                       value="<?= htmlspecialchars($data['company_name'] ?? '') ?>">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Mobile</label>
                                <input type="text" name="mobile" class="form-control"
                                       placeholder="Enter Mobile"
                                       value="<?= htmlspecialchars($data['mobile'] ?? '') ?>">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control"
                                       placeholder="Enter Email"
                                       value="<?= htmlspecialchars($data['email'] ?? '') ?>">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">GST No</label>
                                <input type="text" name="gst_no" class="form-control"
                                       placeholder="Enter GST No"
                                       value="<?= htmlspecialchars($data['gst_no'] ?? '') ?>">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Pincode</label>
                                <input type="text" name="pincode" class="form-control"
                                       placeholder="Enter Pincode"
                                       value="<?= htmlspecialchars($data['pincode'] ?? '') ?>">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">City</label>
                                <input type="text" name="city" class="form-control"
                                       placeholder="Enter City"
                                       value="<?= htmlspecialchars($data['city'] ?? '') ?>">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">State</label>
                                <input type="text" name="state" class="form-control"
                                       placeholder="Enter State"
                                       value="<?= htmlspecialchars($data['state'] ?? '') ?>">
                            </div>

                            <div class="col-md-12 mb-3">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="3"
                                          placeholder="Enter Address"><?= htmlspecialchars($data['address'] ?? '') ?></textarea>
                            </div>

                            <div class="col-md-12 mb-3">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-control" rows="3"
                                          placeholder="Enter Notes"><?= htmlspecialchars($data['notes'] ?? '') ?></textarea>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control">
                                    <option value="1" <?= (($data['status'] ?? 1) == 1) ? 'selected' : '' ?>>Active</option>
                                    <option value="0" <?= (($data['status'] ?? '') == 0) ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>

                            <div class="col-md-12 text-center">
                                <button type="submit" class="btn btn-success px-4">
                                    <i class="fa-solid fa-floppy-disk"></i>
                                    <?= $id > 0 ? 'Update' : 'Save' ?>
                                </button>

                                <a href="renew_client_master" class="btn btn-secondary px-4">Cancel</a>
                            </div>

                        </div>
                    </form>
                </div>
            </div>
        </section>

    </div>
</div>

<?php include('footer.php'); ?>