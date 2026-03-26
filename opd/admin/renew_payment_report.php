<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../login';</script>";
    exit;
}

include('header.php');
checkPageAccess($conn, 'renew_payment_report', 'view');
$clinicId = intval($_SESSION['clinicId'] ?? 0);

/* =========================
   FILTERS
========================= */
$from_date       = trim($_GET['from_date'] ?? '');
$to_date         = trim($_GET['to_date'] ?? '');
$status_filter   = trim($_GET['payment_status'] ?? '');
$method_filter   = trim($_GET['payment_method'] ?? '');

$where = " WHERE p.clinic_id = $clinicId ";

if ($from_date !== '') {
    $where .= " AND p.payment_date >= '" . mysqli_real_escape_string($renewals, $from_date) . "' ";
}

if ($to_date !== '') {
    $where .= " AND p.payment_date <= '" . mysqli_real_escape_string($renewals, $to_date) . "' ";
}

if ($status_filter !== '') {
    $where .= " AND p.payment_status = '" . mysqli_real_escape_string($renewals, $status_filter) . "' ";
}

if ($method_filter !== '') {
    $where .= " AND p.payment_method = '" . mysqli_real_escape_string($renewals, $method_filter) . "' ";
}

$sql = "
    SELECT
        p.id,
        p.payment_date,
        p.amount,
        p.payment_method,
        p.transaction_id,
        p.invoice_no,
        p.payment_status,
        p.remarks,
        s.subscription_name,
        s.renewal_amount,
        c.client_name,
        sv.service_name,
        v.vendor_name
    FROM renew_subscription_payment p
    LEFT JOIN renew_subscription_entry s ON s.id = p.subscription_id
    LEFT JOIN renew_client_master c ON c.id = s.client_id
    LEFT JOIN renew_service_master sv ON sv.id = s.service_id
    LEFT JOIN renew_vendor_master v ON v.id = s.vendor_id
    $where
    ORDER BY p.payment_date DESC, p.id DESC
";

$result = mysqli_query($renewals, $sql);

if (!$result) {
    die("Query Error: " . mysqli_error($renewals));
}

/* =========================
   SUMMARY
========================= */
$sum_sql = "
    SELECT 
        COUNT(*) AS total_payments,
        COALESCE(SUM(p.amount), 0) AS total_amount
    FROM renew_subscription_payment p
    $where
";
$sum_result = mysqli_query($renewals, $sum_sql);
$summary = mysqli_fetch_assoc($sum_result) ?: ['total_payments' => 0, 'total_amount' => 0];
?>

<style>
    .table-responsive {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .table-responsive table {
        width: 100%;
        min-width: 1400px;
        white-space: nowrap;
    }
    @media (max-width: 768px) {
        .table-responsive table {
            min-width: 1100px;
        }
    }
</style>

<div class="content-wrapper">
    <div class="container-full">

        <div class="content-header">
            <div class="d-flex align-items-center">
                <div class="me-auto">
                    <a href="#" onclick="history.back()" aria-label="Go back">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="box">

                <div class="card-header bg-primary text-white">
                    <i class="fa-solid fa-file-invoice-dollar me-1"></i> Payment Report
                </div>

                <div class="box-body">

                    <form method="GET" class="mb-4">
                        <div class="row">

                            <div class="col-md-3 custom-date">
                                <label class="form-label">From Date</label>
                                <div class="gmail-input">
                                    <input type="text" id="from" name="from_date" placeholder="" value="<?= htmlspecialchars($from_date) ?>" readonly>
                                    <label>From date</label>
                                </div>
                            </div>
                            
                            <div class="col-md-3 custom-date">
                                <label class="form-label">To Date</label>
                                <div class="gmail-input">
                                    <input type="text" id="to" name="to_date" placeholder="" value="<?= htmlspecialchars($to_date) ?>" readonly>
                                    <label>To date</label>
                                </div>
                            </div>

                            <div class="col-md-3 mb-2">
                                <label class="form-label">Payment Status</label>
                                <select name="payment_status" class="form-control">
                                    <option value="">All</option>
                                    <option value="Paid" <?= $status_filter === 'Paid' ? 'selected' : '' ?>>Paid</option>
                                    <option value="Pending" <?= $status_filter === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="Failed" <?= $status_filter === 'Failed' ? 'selected' : '' ?>>Failed</option>
                                </select>
                            </div>

                            <div class="col-md-3 mb-2">
                                <label class="form-label">Payment Method</label>
                                <select name="payment_method" class="form-control">
                                    <option value="">All</option>
                                    <option value="Cash" <?= $method_filter === 'Cash' ? 'selected' : '' ?>>Cash</option>
                                    <option value="UPI" <?= $method_filter === 'UPI' ? 'selected' : '' ?>>UPI</option>
                                    <option value="Bank Transfer" <?= $method_filter === 'Bank Transfer' ? 'selected' : '' ?>>Bank Transfer</option>
                                    <option value="Card" <?= $method_filter === 'Card' ? 'selected' : '' ?>>Card</option>
                                    <option value="Cheque" <?= $method_filter === 'Cheque' ? 'selected' : '' ?>>Cheque</option>
                                    <option value="Other" <?= $method_filter === 'Other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>

                            <div class="col-md-12 mt-2 d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-search"></i> Filter
                                </button>
                                <a href="renew_payment_report" class="btn btn-secondary">Reset</a>
                            </div>

                        </div>
                    </form>

                    <div class="row mb-3">
                        <div class="col-md-3 col-sm-6">
                            <div class="small-box bg-info">
                                <div class="inner">
                                    <h3><?= (int)$summary['total_payments'] ?></h3>
                                    <p>Total Payments</p>
                                </div>
                                <div class="icon">
                                    <i class="fa-solid fa-receipt"></i>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3 col-sm-6">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3><?= number_format((float)$summary['total_amount'], 2) ?></h3>
                                    <p>Total Amount</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table id="payment" class="table table-bordered table-hover display nowrap margin-top-10 w-p100">
                            <thead>
                                <tr>
                                    <th>SL</th>
                                    <th>Client</th>
                                    <th>Service</th>
                                    <th>Vendor</th>
                                    <th>Subscription</th>
                                    <th>Payment Date</th>
                                    <th>Amount</th>
                                    <th>Renewal Amount</th>
                                    <th>Method</th>
                                    <th>Transaction ID</th>
                                    <th>Invoice No</th>
                                    <th>Status</th>
                                    <th>Remarks</th>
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
                                            <td><?= htmlspecialchars($row['vendor_name'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['subscription_name'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['payment_date'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['amount'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['renewal_amount'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['payment_method'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['transaction_id'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['invoice_no'] ?? '') ?></td>
                                            <td>
                                                <?php
                                                $status = $row['payment_status'] ?? '';
                                                if ($status === 'Paid') {
                                                    echo '<span class="badge bg-success">Paid</span>';
                                                } elseif ($status === 'Pending') {
                                                    echo '<span class="badge bg-warning text-dark">Pending</span>';
                                                } elseif ($status === 'Failed') {
                                                    echo '<span class="badge bg-danger">Failed</span>';
                                                } else {
                                                    echo '<span class="badge bg-secondary">' . htmlspecialchars($status) . '</span>';
                                                }
                                                ?>
                                            </td>
                                            <td><?= htmlspecialchars($row['remarks'] ?? '') ?></td>
                                        </tr>
                                <?php
                                    }
                                } else {
                                ?>
                                    <tr>
                                        <td colspan="13" class="text-center">No payment records found</td>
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
    $('#payment').DataTable({
        responsive: true,
        scrollX: true,
        autoWidth: false
    });
});
</script>

<?php include('footer.php'); ?>