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
$performed_by   = $_SESSION['userid'] ?? 0;

/* =====================
   PAGE ACCESS
===================== */
if ($id > 0) {
    checkPageAccess($conn, 'renew_vendor_master', 'edit');
} else {
    checkPageAccess($conn, 'renew_vendor_master', 'add');
}

/* =====================
   FETCH DATA (EDIT MODE)
===================== */
$data = [];

if ($id > 0) {
    $stmt = $renewals->prepare("
        SELECT *
        FROM renew_vendor_master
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
                text: 'Vendor not found.'
            }).then(() => {
                window.location = 'renew_vendor_master';
            });
        </script>";
        exit();
    }
}

/* =====================
   SAVE / UPDATE
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id             = (int)($_POST['id'] ?? 0);
    $vendor_name    = trim($_POST['vendor_name'] ?? '');
    $contact_person = trim($_POST['contact_person'] ?? '');
    $mobile         = trim($_POST['mobile'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $website        = trim($_POST['website'] ?? '');
    $address        = trim($_POST['address'] ?? '');
    $notes          = trim($_POST['notes'] ?? '');
    $status         = (int)($_POST['status'] ?? 1);

    if ($vendor_name === '') {
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Validation Error',
                text: 'Vendor Name is required.'
            });
        </script>";
    } else {

        /* ========= DUPLICATE CHECK ========= */
        if ($id > 0) {
            $check = $renewals->prepare("
                SELECT id
                FROM renew_vendor_master
                WHERE vendor_name = ?
                  AND clinic_id = ?
                  AND id != ?
                  AND status = 1
                LIMIT 1
            ");
            $check->bind_param("sii", $vendor_name, $clinicId, $id);
        } else {
            $check = $renewals->prepare("
                SELECT id
                FROM renew_vendor_master
                WHERE vendor_name = ?
                  AND clinic_id = ?
                  AND status = 1
                LIMIT 1
            ");
            $check->bind_param("si", $vendor_name, $clinicId);
        }

        $check->execute();
        $checkRes = $check->get_result();

        if ($checkRes->num_rows > 0) {
            echo "<script>
                Swal.fire({
                    icon: 'warning',
                    title: 'Duplicate Entry',
                    text: 'This vendor already exists.'
                });
            </script>";
        } else {

            /* ========= UPDATE ========= */
            if ($id > 0) {
                $stmt = $renewals->prepare("
                    UPDATE renew_vendor_master
                    SET
                        vendor_name = ?,
                        contact_person = ?,
                        mobile = ?,
                        email = ?,
                        website = ?,
                        address = ?,
                        notes = ?,
                        status = ?
                    WHERE id = ? AND clinic_id = ?
                ");

                $stmt->bind_param(
                    "sssssssiii",
                    $vendor_name,
                    $contact_person,
                    $mobile,
                    $email,
                    $website,
                    $address,
                    $notes,
                    $status,
                    $id,
                    $clinicId
                );

                $msg    = "Vendor updated successfully.";
                $action = "Update Renew Vendor";
                $desc   = "Updated Renew Vendor '{$vendor_name}' (ID: {$id}) by {$login_username}";
            }

            /* ========= INSERT ========= */
            else {
                $stmt = $renewals->prepare("
                    INSERT INTO renew_vendor_master
                    (
                        clinic_id,
                        vendor_name,
                        contact_person,
                        mobile,
                        email,
                        website,
                        address,
                        notes,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "isssssssi",
                    $clinicId,
                    $vendor_name,
                    $contact_person,
                    $mobile,
                    $email,
                    $website,
                    $address,
                    $notes,
                    $status
                );

                $msg    = "Vendor added successfully.";
                $action = "Add Renew Vendor";
                $desc   = "Added Renew Vendor '{$vendor_name}' by {$login_username}";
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
                        window.location = 'renew_vendor_master';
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

    /* refill form */
    $data['vendor_name']    = $vendor_name;
    $data['contact_person'] = $contact_person;
    $data['mobile']         = $mobile;
    $data['email']          = $email;
    $data['website']        = $website;
    $data['address']        = $address;
    $data['notes']          = $notes;
    $data['status']         = $status;
}
?>

<div class="content-wrapper">
    <div class="container-full">

        <div class="content-header">
            <a href="renew_vendor_master"><i class="fa fa-arrow-left"></i> Back</a>
        </div>

        <section class="content">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <i class="fa-solid fa-building me-1"></i>
                    <?= $id > 0 ? 'Update Renew Vendor' : 'Add Renew Vendor' ?>
                </div>

                <div class="box-body">
                    <form method="POST">
                        <input type="hidden" name="id" value="<?= $id ?>">

                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Vendor Name <span class="text-danger">*</span></label>
                                <input type="text"
                                       name="vendor_name"
                                       class="form-control"
                                       placeholder="Enter Vendor Name"
                                       value="<?= htmlspecialchars($data['vendor_name'] ?? '') ?>"
                                       required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Contact Person</label>
                                <input type="text"
                                       name="contact_person"
                                       class="form-control"
                                       placeholder="Enter Contact Person"
                                       value="<?= htmlspecialchars($data['contact_person'] ?? '') ?>">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Mobile</label>
                                <input type="text"
                                       name="mobile"
                                       class="form-control"
                                       placeholder="Enter Mobile Number"
                                       value="<?= htmlspecialchars($data['mobile'] ?? '') ?>">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email"
                                       name="email"
                                       class="form-control"
                                       placeholder="Enter Email"
                                       value="<?= htmlspecialchars($data['email'] ?? '') ?>">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Website</label>
                                <input type="text"
                                       name="website"
                                       class="form-control"
                                       placeholder="Enter Website URL"
                                       value="<?= htmlspecialchars($data['website'] ?? '') ?>">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control">
                                    <option value="1" <?= (($data['status'] ?? 1) == 1) ? 'selected' : '' ?>>Active</option>
                                    <option value="0" <?= (($data['status'] ?? '') == 0) ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>

                            <div class="col-md-12 mb-3">
                                <label class="form-label">Address</label>
                                <textarea name="address"
                                          class="form-control"
                                          rows="3"
                                          placeholder="Enter Address"><?= htmlspecialchars($data['address'] ?? '') ?></textarea>
                            </div>

                            <div class="col-md-12 mb-3">
                                <label class="form-label">Notes</label>
                                <textarea name="notes"
                                          class="form-control"
                                          rows="3"
                                          placeholder="Enter Notes"><?= htmlspecialchars($data['notes'] ?? '') ?></textarea>
                            </div>

                            <div class="col-md-12 text-center">
                                <button type="submit" class="btn btn-success px-4">
                                    <i class="fa-solid fa-floppy-disk"></i>
                                    <?= $id > 0 ? 'Update' : 'Save' ?>
                                </button>

                                <a href="renew_vendor_master" class="btn btn-secondary px-4">Cancel</a>
                            </div>

                        </div>
                    </form>
                </div>
            </div>
        </section>

    </div>
</div>

<?php include('footer.php'); ?>