<?php
session_start();
if (isset($_SESSION['login']) && $_SESSION['login'] == true) {
    $login_username = $_SESSION['username'];
} else {
    echo "<script>location.href='../../login';</script>";
    exit;
}

include('header.php');
checkPageAccess($conn, 'renew_vendor_master', 'view');

$role     = $_SESSION['role'] ?? '';
$clinicId = intval($_SESSION['clinicId'] ?? 0);
$date     = date('Y-m-d');

/* =========================
   HANDLE DELETE REQUEST
========================= */
if (isset($_GET['delete'])) {
    if (!canPerformAction($conn, 'renew_vendor_master', 'delete')) {
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Access Denied',
                text: 'You do not have permission to delete Vendor.'
            });
        </script>";
        exit();
    }

    $delete_id    = intval($_GET['delete']);
    $performed_by = $_SESSION['userid'] ?? 0;

    $stmt = $renewals->prepare("UPDATE `renew_vendor_master` SET `status`='0' WHERE id = ? AND clinic_id = ?");
    $stmt->bind_param("ii", $delete_id, $clinicId);

    if ($stmt->execute()) {
        $action = "Delete Vendor";
        $desc   = "Deleted Vendor by {$login_username} (Vendor ID: {$delete_id}, User ID: {$performed_by})";
        if (function_exists('logActivity')) {
            logActivity($conn, $action, $desc);
        }

        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'Deleted!',
                text: 'Vendor deleted successfully.',
                confirmButtonColor: '#3085d6'
            }).then(() => {
                window.location = 'renew_vendor_master';
            });
        </script>";
        exit();
    } else {
        $error = addslashes($stmt->error);
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'Error deleting Vendor: {$error}',
                confirmButtonColor: '#d33'
            });
        </script>";
    }
    $stmt->close();
}
?>

<div class="content-wrapper">
    <div class="container-full">

        <div class="content-header">
            <div class="d-flex align-items-center">
                <div class="me-auto">
                    <a href="#" onclick="history.back()" aria-label="Go back">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                </div>
                <div>
                    <?php if (canPerformAction($conn, 'renew_vendor_master', 'add')): ?>
                        <a href="add_renew_vendor_master" class="btn btn-info btn-sm waves-effect waves-light">
                            <i class="fa-solid fa-circle-plus"></i> Add New Vendor
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="row">
                <div class="box">
                    <div class="card-header bg-primary text-white">
                        <i class="fa-solid fa-building me-1"></i> Renew Vendor Master
                    </div>
                    <div class="box-body">
                        <div class="table-responsive">
                            <table id="Vendor" class="table table-hover display nowrap margin-top-10 w-p100">
                                <thead>
                                    <tr>
                                        <th>SL. No</th>
                                        <th>Vendor Name</th>
                                        <th>Contact Person</th>
                                        <th>Mobile</th>
                                        <th>Email</th>
                                        <th>Website</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $sql = "SELECT id, vendor_name, contact_person, mobile, email, website, status
                                            FROM renew_vendor_master
                                            WHERE status = 1 AND clinic_id = $clinicId
                                            ORDER BY id DESC";

                                    $result = mysqli_query($renewals, $sql);

                                    if ($result === false) {
                                        die("Query Error: " . mysqli_error($renewals));
                                    }

                                    $sno = 0;
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        $sno++;
                                    ?>
                                        <tr>
                                            <td><?= $sno; ?></td>
                                            <td><?= htmlspecialchars($row['vendor_name']); ?></td>
                                            <td><?= htmlspecialchars($row['contact_person'] ?? ''); ?></td>
                                            <td><?= htmlspecialchars($row['mobile'] ?? ''); ?></td>
                                            <td><?= htmlspecialchars($row['email'] ?? ''); ?></td>
                                            <td><?= htmlspecialchars($row['website'] ?? ''); ?></td>
                                            <td>
                                                <?php if ((int)$row['status'] === 1): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <div class="d-flex gap-1 justify-content-center action-icons">
                                                    <?php if (canPerformAction($conn, 'renew_vendor_master', 'edit')): ?>
                                                        <a href="add_renew_vendor_master?id=<?= $row['id'] ?>" class="icon-btn icon-primary">
                                                            <i class="fa-solid fa-pen-to-square"></i>
                                                        </a>
                                                    <?php endif; ?>

                                                    <?php if (canPerformAction($conn, 'renew_vendor_master', 'delete')): ?>
                                                        <a href="javascript:void(0);"
                                                           data-id="<?= $row['id']; ?>"
                                                           data-name="<?= htmlspecialchars($row['vendor_name']); ?>"
                                                           class="icon-btn icon-primary delete-vendor">
                                                            <i class="fa fa-trash"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>


<script>
$(document).ready(function () {
    $('#Vendor').DataTable({
        responsive: true,
        scrollX: true,
        autoWidth: false
    });
});
</script>



<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.delete-vendor').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');

            Swal.fire({
                title: 'Delete Vendor?',
                text: "Are you sure you want to delete Vendor '" + name + "'?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '?delete=' + encodeURIComponent(id);
                }
            });
        });
    });
});
</script>





<?php include('footer.php'); ?>