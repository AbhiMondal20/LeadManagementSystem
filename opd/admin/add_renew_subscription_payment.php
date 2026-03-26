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

if ($id > 0) {
    checkPageAccess($conn, 'renew_subscription_payment', 'edit');
} else {
    checkPageAccess($conn, 'renew_subscription_payment', 'add');
}

$subscriptions = [];

$subSql = "
    SELECT 
        s.id,
        s.subscription_name,
        c.client_name,
        sv.service_name
    FROM renew_subscription_entry s
    LEFT JOIN renew_client_master c ON c.id = s.client_id  
    LEFT JOIN renew_service_master sv ON sv.id = s.service_id
    WHERE s.clinic_id = $clinicId
    ORDER BY s.id DESC";

$subRes = mysqli_query($renewals, $subSql);
if ($subRes) {
    while ($r = mysqli_fetch_assoc($subRes)) {
        $subscriptions[] = $r;
    }
}

/* =====================
   FETCH DATA (EDIT MODE)
===================== */
$data = [];

if ($id > 0) {
    $stmt = $renewals->prepare("
        SELECT *
        FROM renew_subscription_payment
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
                text: 'Payment record not found.'
            }).then(() => {
                window.location = 'renew_subscription_payment';
            });
        </script>";
        exit();
    }
}

/* =====================
   SAVE / UPDATE
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = (int)($_POST['id'] ?? 0);
    $subscription_id = (int)($_POST['subscription_id'] ?? 0);
    $payment_date = trim($_POST['payment_date'] ?? '');
    $amount = trim($_POST['amount'] ?? '');
    $payment_method = trim($_POST['payment_method'] ?? '');
    $transaction_id = trim($_POST['transaction_id'] ?? '');
    $invoice_no = trim($_POST['invoice_no'] ?? '');
    $payment_status = trim($_POST['payment_status'] ?? 'Paid');
    $remarks = trim($_POST['remarks'] ?? '');

    if ($subscription_id <= 0 || $payment_date === '' || $amount === '') {
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Validation Error',
                text: 'Subscription, Payment Date and Amount are required.'
            });
        </script>";
    } else {

        if ($id > 0) {
            $stmt = $renewals->prepare("
                UPDATE renew_subscription_payment
                SET
                    subscription_id = ?,
                    payment_date = ?,
                    amount = ?,
                    payment_method = ?,
                    transaction_id = ?,
                    invoice_no = ?,
                    payment_status = ?,
                    remarks = ?
                WHERE id = ? AND clinic_id = ?
            ");

            $stmt->bind_param(
                "isdsssssii",
                $subscription_id,
                $payment_date,
                $amount,
                $payment_method,
                $transaction_id,
                $invoice_no,
                $payment_status,
                $remarks,
                $id,
                $clinicId
            );

            $msg = "Payment updated successfully.";
            $action = "Update Subscription Payment";
            $desc = "Updated subscription payment (ID: {$id}) by {$login_username}";
        } else {
            $stmt = $renewals->prepare("
                INSERT INTO renew_subscription_payment
                (
                    clinic_id,
                    subscription_id,
                    payment_date,
                    amount,
                    payment_method,
                    transaction_id,
                    invoice_no,
                    payment_status,
                    remarks
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "iisdsssss",
                $clinicId,
                $subscription_id,
                $payment_date,
                $amount,
                $payment_method,
                $transaction_id,
                $invoice_no,
                $payment_status,
                $remarks
            );

            $msg = "Payment added successfully.";
            $action = "Add Subscription Payment";
            $desc = "Added subscription payment by {$login_username}";
        }

        if ($stmt->execute()) {

            if (function_exists('logActivity')) {
                logActivity($conn, $action, $desc);
            }

            $stmt->close();

            echo "<script>
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: '$msg'
                }).then(() => {
                    window.location = 'renew_subscription_payment';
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

    $data['subscription_id'] = $subscription_id;
    $data['payment_date'] = $payment_date;
    $data['amount'] = $amount;
    $data['payment_method'] = $payment_method;
    $data['transaction_id'] = $transaction_id;
    $data['invoice_no'] = $invoice_no;
    $data['payment_status'] = $payment_status;
    $data['remarks'] = $remarks;
}
?>

<div class="content-wrapper">
    <div class="container-full">
        <div class="content-header">
            <a href="renew_subscription_payment"><i class="fa fa-arrow-left"></i> Back</a>
        </div>
        <section class="content">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <i class="fa-solid fa-money-check-dollar me-1"></i>
                    <?= $id > 0 ? 'Update Subscription Payment' : 'Add Subscription Payment' ?>
                </div>
                <div class="box-body">
                    <form method="POST">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Subscription <span class="text-danger">*</span></label>
                                <select name="subscription_id" class="form-control" required>
                                    <option value="">Select Subscription</option>
                                    <?php foreach ($subscriptions as $sub): ?>
                                        <option value="<?= (int)$sub['id'] ?>"
                                            <?= (($data['subscription_id'] ?? 0) == $sub['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars(($sub['client_name'] ?? '') . ' - ' . ($sub['service_name'] ?? '') . ' - ' . ($sub['subscription_name'] ?? '')) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" class="form-control"
                                       value="<?= htmlspecialchars($data['payment_date'] ?? date('Y-m-d')) ?>" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Amount <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="amount" class="form-control"
                                       placeholder="Enter Amount"
                                       value="<?= htmlspecialchars($data['amount'] ?? '') ?>" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Payment Method</label>
                                <select name="payment_method" class="form-control">
                                    <option value="">Select Method</option>
                                    <option value="Cash" <?= (($data['payment_method'] ?? '') === 'Cash') ? 'selected' : '' ?>>Cash</option>
                                    <option value="UPI" <?= (($data['payment_method'] ?? '') === 'UPI') ? 'selected' : '' ?>>UPI</option>
                                    <option value="Bank Transfer" <?= (($data['payment_method'] ?? '') === 'Bank Transfer') ? 'selected' : '' ?>>Bank Transfer</option>
                                    <option value="Card" <?= (($data['payment_method'] ?? '') === 'Card') ? 'selected' : '' ?>>Card</option>
                                    <option value="Cheque" <?= (($data['payment_method'] ?? '') === 'Cheque') ? 'selected' : '' ?>>Cheque</option>
                                    <option value="Other" <?= (($data['payment_method'] ?? '') === 'Other') ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Transaction ID</label>
                                <input type="text" name="transaction_id" class="form-control"
                                       placeholder="Enter Transaction ID"
                                       value="<?= htmlspecialchars($data['transaction_id'] ?? '') ?>">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Invoice No</label>
                                <input type="text" name="invoice_no" class="form-control"
                                       placeholder="Enter Invoice No"
                                       value="<?= htmlspecialchars($data['invoice_no'] ?? '') ?>">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Payment Status</label>
                                <select name="payment_status" class="form-control">
                                    <option value="Paid" <?= (($data['payment_status'] ?? 'Paid') === 'Paid') ? 'selected' : '' ?>>Paid</option>
                                    <option value="Pending" <?= (($data['payment_status'] ?? '') === 'Pending') ? 'selected' : '' ?>>Pending</option>
                                    <option value="Failed" <?= (($data['payment_status'] ?? '') === 'Failed') ? 'selected' : '' ?>>Failed</option>
                                </select>
                            </div>

                            <div class="col-md-12 mb-3">
                                <label class="form-label">Remarks</label>
                                <textarea name="remarks" class="form-control" rows="3"
                                          placeholder="Enter Remarks"><?= htmlspecialchars($data['remarks'] ?? '') ?></textarea>
                            </div>

                            <div class="col-md-12 text-center">
                                <button type="submit" class="btn btn-success px-4">
                                    <i class="fa-solid fa-floppy-disk"></i>
                                    <?= $id > 0 ? 'Update' : 'Save' ?>
                                </button>

                                <a href="renew_subscription_payment" class="btn btn-secondary px-4">Cancel</a>
                            </div>

                        </div>
                    </form>
                </div>
            </div>
        </section>

    </div>
</div>

<?php include('footer.php'); ?>