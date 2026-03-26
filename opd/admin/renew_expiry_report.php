<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../login';</script>";
    exit;
}

include('header.php');
checkPageAccess($conn, 'renew_expiry_report', 'view');

$clinicId = intval($_SESSION['clinicId'] ?? 0);

/* =========================
   FILTERS
========================= */
$from_date = trim($_GET['from_date'] ?? '');
$to_date   = trim($_GET['to_date'] ?? '');
$status_filter = trim($_GET['status_filter'] ?? '');

$where = " WHERE r.clinic_id = $clinicId ";

if ($from_date !== '') {
    $where .= " AND r.expiry_date >= '" . mysqli_real_escape_string($renewals, $from_date) . "' ";
}

if ($to_date !== '') {
    $where .= " AND r.expiry_date <= '" . mysqli_real_escape_string($renewals, $to_date) . "' ";
}


if ($status_filter === 'expired') {
    $where .= " AND r.expiry_date < CURDATE() ";
} elseif ($status_filter === 'today') {
    $where .= " AND r.expiry_date = CURDATE() ";
} elseif ($status_filter === '7days') {
    $where .= " AND r.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) ";
} elseif ($status_filter === '15days') {
    $where .= " AND r.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 15 DAY) ";
} elseif ($status_filter === '30days') {
    $where .= " AND r.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) ";
} elseif ($status_filter === 'active') {
    $where .= " AND r.expiry_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY) ";
}

$sql = "
    SELECT
        r.id,
        r.subscription_name,
        r.start_date,
        r.expiry_date,
        r.renewal_date,
        r.amount,
        r.renewal_amount,
        r.payment_status,
        r.subscription_status,
        r.billing_cycle,
        c.client_name,
        s.service_name,
        v.vendor_name,
        DATEDIFF(r.expiry_date, CURDATE()) AS days_left
    FROM renew_subscription_entry r
    LEFT JOIN renew_client_master c ON c.id = r.client_id
    LEFT JOIN renew_service_master s ON s.id = r.service_id
    LEFT JOIN renew_vendor_master v ON v.id = r.vendor_id
    $where
    ORDER BY r.expiry_date ASC, r.id DESC
";

$result = mysqli_query($renewals, $sql);

if (!$result) {
    die("Query Error: " . mysqli_error($renewals));
}
?>

<style>
.table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.table-responsive table {
    width: 100%;
    min-width: 1200px;
    white-space: nowrap;
}

@media (max-width: 768px) {
    .table-responsive table {
        min-width: 1000px;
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
                    <i class="fa-solid fa-calendar-xmark me-1"></i> Expiry Report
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
                                <label class="form-label">Status Filter</label>
                                <select name="status_filter" class="form-control">
                                    <option value="">All</option>
                                    <option value="expired" <?= $status_filter === 'expired' ? 'selected' : '' ?>>Expired</option>
                                    <option value="today" <?= $status_filter === 'today' ? 'selected' : '' ?>>Expiring Today</option>
                                    <option value="7days" <?= $status_filter === '7days' ? 'selected' : '' ?>>Next 7 Days</option>
                                    <option value="15days" <?= $status_filter === '15days' ? 'selected' : '' ?>>Next 15 Days</option>
                                    <option value="30days" <?= $status_filter === '30days' ? 'selected' : '' ?>>Next 30 Days</option>
                                    <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active (30+ Days Left)</option>
                                </select>
                            </div>

                            <div class="col-md-3 mb-2 d-flex align-items-end gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-search"></i> Filter
                                </button>
                                <a href="renew_expiry_report" class="btn btn-secondary">
                                    Reset
                                </a>
                            </div>

                        </div>
                    </form>

                    <div class="table-responsive">
                        <table id="expiry" class="table table-bordered table-hover display nowrap margin-top-10 w-p100">
                            <thead>
                                <tr>
                                    <th>SL</th>
                                    <th>Client</th>
                                    <th>Service</th>
                                    <th>Vendor</th>
                                    <th>Subscription</th>
                                    <th>Billing Cycle</th>
                                    <th>Start Date</th>
                                    <th>Expiry Date</th>
                                    <th>Renewal Date</th>
                                    <th>Amount</th>
                                    <th>Renewal Amount</th>
                                    <th>Payment Status</th>
                                    <th>Subscription Status</th>
                                    <th>Days Left</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $i = 1;
                                if (mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_assoc($result)) {

                                        $days_left = (int)($row['days_left'] ?? 0);

                                        if ($days_left < 0) {
                                            $days_label = '<span class="badge bg-danger">Expired</span>';
                                        } elseif ($days_left == 0) {
                                            $days_label = '<span class="badge bg-warning">Today</span>';
                                        } elseif ($days_left <= 7) {
                                            $days_label = '<span class="badge bg-warning text-dark">' . $days_left . ' Days Left</span>';
                                        } else {
                                            $days_label = '<span class="badge bg-success">' . $days_left . ' Days Left</span>';
                                        }
                                ?>
                                        <tr>
                                            <td><?= $i++ ?></td>
                                            <td><?= htmlspecialchars($row['client_name'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['service_name'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['vendor_name'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['subscription_name'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['billing_cycle'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['start_date'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['expiry_date'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['renewal_date'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['amount'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($row['renewal_amount'] ?? '') ?></td>
                                            <td>
                                                <?php
                                                $payment_status = $row['payment_status'] ?? '';
                                                if ($payment_status === 'Paid') {
                                                    echo '<span class="badge bg-success">Paid</span>';
                                                } elseif ($payment_status === 'Pending') {
                                                    echo '<span class="badge bg-warning text-dark">Pending</span>';
                                                } elseif ($payment_status === 'Unpaid') {
                                                    echo '<span class="badge bg-danger">Unpaid</span>';
                                                } elseif ($payment_status === 'Partial') {
                                                    echo '<span class="badge bg-info text-dark">Partial</span>';
                                                } else {
                                                    echo '<span class="badge bg-secondary">' . htmlspecialchars($payment_status) . '</span>';
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <?php
                                                $sub_status = $row['subscription_status'] ?? '';
                                                if ($sub_status === 'Active') {
                                                    echo '<span class="badge bg-success">Active</span>';
                                                } elseif ($sub_status === 'Expired') {
                                                    echo '<span class="badge bg-danger">Expired</span>';
                                                } elseif ($sub_status === 'Cancelled') {
                                                    echo '<span class="badge bg-dark">Cancelled</span>';
                                                } else {
                                                    echo '<span class="badge bg-secondary">' . htmlspecialchars($sub_status) . '</span>';
                                                }
                                                ?>
                                            </td>
                                            <td><?= $days_label ?></td>
                                        </tr>
                                <?php
                                    }
                                } else {
                                ?>
                                    <tr>
                                        <td colspan="14" class="text-center">No data found</td>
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
        $('#expiry').DataTable({
            responsive: true,
            scrollX: true,
            autoWidth: false
        });
    });
</script>

<?php include('footer.php'); ?>