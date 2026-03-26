<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../login';</script>";
    exit;
}

include('header.php');
checkPageAccess($conn, 'renew_subscription_payment', 'view');

$clinicId = intval($_SESSION['clinicId'] ?? 0);
$login_username = $_SESSION['username'] ?? '';
$performed_by = $_SESSION['userid'] ?? 0;

/* =========================
   HANDLE DELETE REQUEST
========================= */
if (isset($_GET['delete'])) {
    if (!canPerformAction($conn, 'renew_subscription_payment', 'delete')) {
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Access Denied',
                text: 'You do not have permission to delete Payment.'
            });
        </script>";
        exit();
    }

    $delete_id = intval($_GET['delete']);

    $stmt = $renewals->prepare("DELETE FROM renew_subscription_payment WHERE id = ? AND clinic_id = ?");
    $stmt->bind_param("ii", $delete_id, $clinicId);

    if ($stmt->execute()) {
        if (function_exists('logActivity')) {
            $action = "Delete Subscription Payment";
            $desc = "Deleted subscription payment (Payment ID: {$delete_id}) by {$login_username}";
            logActivity($conn, $action, $desc);
        }

        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'Deleted!',
                text: 'Payment deleted successfully.'
            }).then(() => {
                window.location = 'renew_subscription_payment';
            });
        </script>";
        exit();
    } else {
        $error = addslashes($stmt->error);
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'Delete failed: {$error}'
            });
        </script>";
    }
    $stmt->close();
}

$sql = "
    SELECT
        p.id,
        p.subscription_id,
        p.payment_date,
        p.amount,
        p.payment_method,
        p.transaction_id,
        p.invoice_no,
        p.payment_status,
        p.client_id,
        s.subscription_name,
        c.client_name,
        sv.service_name
    FROM renew_subscription_payment p
    LEFT JOIN renew_subscription_entry s ON s.id = p.subscription_id
    LEFT JOIN renew_client_master c ON c.id = s.client_id
    LEFT JOIN renew_service_master sv ON sv.id = s.service_id
    WHERE p.clinic_id = $clinicId
    ORDER BY p.id DESC";

$result = mysqli_query($renewals, $sql);

if (!$result) {
    die("Query Error: " . mysqli_error($renewals));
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
                    <?php if (canPerformAction($conn, 'renew_subscription_payment', 'add')): ?>
                        <a href="add_renew_subscription_payment" class="btn btn-info btn-sm waves-effect waves-light">
                            <i class="fa-solid fa-circle-plus"></i> Add Payment
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <i class="fa-solid fa-money-check-dollar me-1"></i> Subscription Payment
                </div>

                <div class="box-body">
                    <div class="table-responsive">
                        <table id="subscription" class="table table-hover display w-p100">
                            <thead>
                                <tr>
                                    <th>SL</th>
                                    <th>Client</th>
                                    <th>Service</th>
                                    <th>Subscription</th>
                                    <th>Payment Date</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Transaction ID</th>
                                    <th>Invoice No</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $i = 1;
                                if (mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_assoc($result)) {
                                ?>
                                        <tr>
                                            <td><?= $i++ ?></td>
                                            <td><?= htmlspecialchars($row['client_name'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['service_name'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['subscription_name'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['payment_date'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['amount'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['payment_method'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['transaction_id'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['invoice_no'] ?? '') ?></td>
                                            <td>
                                                <?php
                                                $status = $row['payment_status'] ?? '';
                                                if ($status === 'Paid') {
                                                    echo '<span class="badge bg-success">Paid</span>';
                                                } elseif ($status === 'Pending') {
                                                    echo '<span class="badge bg-warning">Pending</span>';
                                                } else {
                                                    echo '<span class="badge bg-danger">Failed</span>';
                                                }
                                                ?>
                                            </td>
                                            <td class="text-center">
                                                <div class="d-flex gap-1 justify-content-center action-icons">
                                                    <?php if (canPerformAction($conn, 'renew_subscription_payment', 'edit')): ?>
                                                        <a href="add_renew_subscription_payment?id=<?= (int)$row['id'] ?>" class="icon-btn icon-primary">
                                                            <i class="fa-solid fa-pen-to-square"></i>
                                                        </a>
                                                    <?php endif; ?>

                                                    <?php if (canPerformAction($conn, 'renew_subscription_payment', 'delete')): ?>
                                                        <a href="javascript:void(0);"
                                                           data-id="<?= (int)$row['id'] ?>"
                                                           data-name="<?= htmlspecialchars($row['subscription_name'] ?? 'Payment') ?>"
                                                           class="icon-btn icon-primary delete-payment">
                                                            <i class="fa fa-trash"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                <?php
                                    }
                                } else {
                                ?>
                                    <tr>
                                        <td colspan="11" class="text-center">No data found</td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>


<script>
$(document).ready(function () {
    $('#subscription').DataTable({
        responsive: true,
        scrollX: true,
        autoWidth: false
    });
});
</script>



<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.delete-payment').forEach(button => {
        button.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');

            Swal.fire({
                title: 'Delete Payment?',
                text: "Are you sure you want to delete payment for '" + name + "'?",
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