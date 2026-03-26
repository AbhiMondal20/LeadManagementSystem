<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../login';</script>";
    exit;
}

include('header.php');
checkPageAccess($conn, 'renewals_dashboard', 'view');

$clinicId = intval($_SESSION['clinicId'] ?? 0);

/* =========================
   SUMMARY CARDS
========================= */

// Total Subscriptions
$totalSubscriptions = 0;
$q1 = mysqli_query($renewals, "SELECT COUNT(*) AS total FROM renew_subscription_entry WHERE clinic_id = $clinicId");
if ($q1) {
    $totalSubscriptions = (int)(mysqli_fetch_assoc($q1)['total'] ?? 0);
}

// Active Subscriptions
$activeSubscriptions = 0;
$q2 = mysqli_query($renewals, "SELECT COUNT(*) AS total FROM renew_subscription_entry WHERE clinic_id = $clinicId AND subscription_status = 'Active'");
if ($q2) {
    $activeSubscriptions = (int)(mysqli_fetch_assoc($q2)['total'] ?? 0);
}

// Expired Subscriptions
$expiredSubscriptions = 0;
$q3 = mysqli_query($renewals, "SELECT COUNT(*) AS total FROM renew_subscription_entry WHERE clinic_id = $clinicId AND expiry_date < CURDATE()");
if ($q3) {
    $expiredSubscriptions = (int)(mysqli_fetch_assoc($q3)['total'] ?? 0);
}

// Due Renewals
$dueRenewals = 0;
$q4 = mysqli_query($renewals, "
    SELECT COUNT(*) AS total 
    FROM renew_subscription_entry 
    WHERE clinic_id = $clinicId
      AND payment_status IN ('Unpaid','Partial','Pending')
      AND renewal_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
");
if ($q4) {
    $dueRenewals = (int)(mysqli_fetch_assoc($q4)['total'] ?? 0);
}

// Total Payment Received
$totalPaymentReceived = 0;
$q5 = mysqli_query($renewals, "
    SELECT COALESCE(SUM(amount),0) AS total 
    FROM renew_subscription_payment 
    WHERE clinic_id = $clinicId AND payment_status = 'Paid'
");
if ($q5) {
    $totalPaymentReceived = (float)(mysqli_fetch_assoc($q5)['total'] ?? 0);
}

// Upcoming Expiry in 7 Days
$upcomingExpiry7 = 0;
$q6 = mysqli_query($renewals, "
    SELECT COUNT(*) AS total
    FROM renew_subscription_entry
    WHERE clinic_id = $clinicId
      AND expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
");
if ($q6) {
    $upcomingExpiry7 = (int)(mysqli_fetch_assoc($q6)['total'] ?? 0);
}

// Upcoming Renewal Due in 7 Days
$upcomingDue7 = 0;
$q7 = mysqli_query($renewals, "
    SELECT COUNT(*) AS total
    FROM renew_subscription_entry
    WHERE clinic_id = $clinicId
      AND renewal_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
");
if ($q7) {
    $upcomingDue7 = (int)(mysqli_fetch_assoc($q7)['total'] ?? 0);
}

/* =========================
   UPCOMING EXPIRY TABLE
========================= */
$expirySql = "
    SELECT
        r.id,
        r.subscription_name,
        r.expiry_date,
        r.renewal_amount,
        c.client_name,
        s.service_name,
        DATEDIFF(r.expiry_date, CURDATE()) AS days_left
    FROM renew_subscription_entry r
    LEFT JOIN renew_client_master c ON c.id = r.client_id
    LEFT JOIN renew_service_master s ON s.id = r.service_id
    WHERE r.clinic_id = $clinicId
      AND r.expiry_date IS NOT NULL
      AND r.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 15 DAY)
    ORDER BY r.expiry_date ASC
    LIMIT 10
";
$expiryResult = mysqli_query($renewals, $expirySql);

/* =========================
   RECENT PAYMENTS TABLE
========================= */
$paymentSql = "
    SELECT
        p.id,
        p.payment_date,
        p.amount,
        p.payment_status,
        s.subscription_name,
        c.client_name,
        sv.service_name
    FROM renew_subscription_payment p
    LEFT JOIN renew_subscription_entry s ON s.id = p.subscription_id
    LEFT JOIN renew_client_master c ON c.id = s.client_id
    LEFT JOIN renew_service_master sv ON sv.id = s.service_id
    WHERE p.clinic_id = $clinicId
    ORDER BY p.id DESC
    LIMIT 10
";
$paymentResult = mysqli_query($renewals, $paymentSql);

/* =========================
   DUE RENEWALS TABLE
========================= */

$dueSql = "
    SELECT
        r.id,
        r.subscription_name,
        r.renewal_date,
        r.renewal_amount,
        r.payment_status,
        c.client_name,
        s.service_name,
        DATEDIFF(r.renewal_date, CURDATE()) AS days_left
    FROM renew_subscription_entry r
    LEFT JOIN renew_client_master c ON c.id = r.client_id
    LEFT JOIN renew_service_master s ON s.id = r.service_id
    WHERE r.clinic_id = $clinicId
      AND r.payment_status IN ('Unpaid','Partial','Pending')
    ORDER BY r.renewal_date ASC
    LIMIT 10";
    
$dueResult = mysqli_query($renewals, $dueSql);
?>

<style>
.page-title {
    font-size: 24px;
    font-weight: 600;
    margin-bottom: 0;
}

.box {
    margin-bottom: 20px;
}

.small-box {
    border-radius: 12px;
    overflow: hidden;
    position: relative;
    margin-bottom: 20px;
}

.small-box .inner {
    padding: 16px;
}

.dashboard-card .inner h3 {
    font-size: 28px;
    font-weight: 700;
    line-height: 1.2;
    margin-bottom: 6px;
}

.dashboard-card .inner p {
    margin-bottom: 0;
    font-size: 14px;
}

.small-box .icon {
    position: absolute;
    top: 12px;
    right: 12px;
    opacity: 0.20;
}

.dashboard-card .icon i {
    font-size: 42px;
}

.card-header {
    font-weight: 600;
    padding: 12px 15px;
}

.dashboard-table-wrap {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    overflow-y: hidden;
    -webkit-overflow-scrolling: touch;
    display: block;
}

.dashboard-table-wrap table {
    width: max-content;
    min-width: 100%;
    white-space: nowrap;
    margin-bottom: 0;
}

.content-header .d-flex {
    flex-wrap: wrap;
    gap: 10px;
}

.box-body {
    overflow: hidden;
}

@media (max-width: 991px) {
    .dashboard-card .inner h3 {
        font-size: 24px;
    }

    .dashboard-card .icon i {
        font-size: 34px;
    }
}

@media (max-width: 767px) {
    .page-title {
        font-size: 20px;
    }

    .dashboard-card .inner h3 {
        font-size: 22px;
    }

    .dashboard-card .inner p {
        font-size: 13px;
    }

    .dashboard-card .icon i {
        font-size: 28px;
    }

    .small-box .inner {
        padding: 14px;
    }

    .dashboard-table-wrap table {
        min-width: 700px;
    }

    .card-header {
        font-size: 14px;
        padding: 10px 12px;
    }

    .box-body {
        padding: 12px;
    }
}

@media (max-width: 575px) {
    .dashboard-card .inner h3 {
        font-size: 20px;
    }

    .dashboard-card .inner p {
        font-size: 12px;
    }

    .dashboard-card .icon i {
        font-size: 24px;
    }

    .dashboard-table-wrap table {
        min-width: 650px;
    }
}
</style>

<div class="content-wrapper">
    <div class="container-full">

        <div class="content-header">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="me-auto">
                    <h4 class="page-title mb-0">Dashboard</h4>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="row">
                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6 col-12">
                    <div class="small-box bg-primary dashboard-card">
                        <div class="inner">
                            <h3><?= $totalSubscriptions ?></h3>
                            <p>Total Subscriptions</p>
                        </div>
                        <div class="icon">
                            <i class="fa-solid fa-layer-group"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6 col-12">
                    <div class="small-box bg-success dashboard-card">
                        <div class="inner">
                            <h3><?= $activeSubscriptions ?></h3>
                            <p>Active Subscriptions</p>
                        </div>
                        <div class="icon">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6 col-12">
                    <div class="small-box bg-danger dashboard-card">
                        <div class="inner">
                            <h3><?= $expiredSubscriptions ?></h3>
                            <p>Expired Subscriptions</p>
                        </div>
                        <div class="icon">
                            <i class="fa-solid fa-calendar-xmark"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6 col-12">
                    <div class="small-box bg-warning dashboard-card">
                        <div class="inner">
                            <h3><?= $dueRenewals ?></h3>
                            <p>Due Renewals</p>
                        </div>
                        <div class="icon">
                            <i class="fa-solid fa-bell"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 col-lg-4 col-md-6 col-sm-6 col-12">
                    <div class="small-box bg-info dashboard-card">
                        <div class="inner">
                            <h3><?= number_format($totalPaymentReceived, 2) ?></h3>
                            <p>Total Payment Received</p>
                        </div>
                        <div class="icon">
                            <i class="fa-solid fa-indian-rupee-sign"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 col-lg-4 col-md-6 col-sm-6 col-12">
                    <div class="small-box bg-secondary dashboard-card">
                        <div class="inner">
                            <h3><?= $upcomingExpiry7 ?></h3>
                            <p>Expiry in Next 7 Days</p>
                        </div>
                        <div class="icon">
                            <i class="fa-solid fa-hourglass-half"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 col-lg-4 col-md-12 col-sm-12 col-12">
                    <div class="small-box bg-dark dashboard-card">
                        <div class="inner">
                            <h3><?= $upcomingDue7 ?></h3>
                            <p>Renewal Due in 7 Days</p>
                        </div>
                        <div class="icon">
                            <i class="fa-solid fa-rotate"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">

                <div class="col-lg-6 col-12">
                    <div class="box">
                        <div class="card-header bg-primary text-white">
                            <i class="fa-solid fa-calendar-days me-1"></i> Upcoming Expiry
                        </div>
                        <div class="box-body">
                            <div class="dashboard-table-wrap">
                                <table class="table table-bordered table-hover">
                                    <thead>
                                        <tr>
                                            <th>Client</th>
                                            <th>Service</th>
                                            <th>Subscription</th>
                                            <th>Expiry</th>
                                            <th>Days Left</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($expiryResult && mysqli_num_rows($expiryResult) > 0): ?>
                                            <?php while ($row = mysqli_fetch_assoc($expiryResult)): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($row['client_name'] ?? '') ?></td>
                                                    <td><?= htmlspecialchars($row['service_name'] ?? '') ?></td>
                                                    <td><?= htmlspecialchars($row['subscription_name'] ?? '') ?></td>
                                                    <td><?= htmlspecialchars($row['expiry_date'] ?? '') ?></td>
                                                    <td>
                                                        <?php
                                                        $days = (int)($row['days_left'] ?? 0);
                                                        if ($days <= 3) {
                                                            echo '<span class="badge bg-danger">' . $days . ' Days</span>';
                                                        } else {
                                                            echo '<span class="badge bg-warning text-dark">' . $days . ' Days</span>';
                                                        }
                                                        ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center">No upcoming expiry found</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 col-12">
                    <div class="box">
                        <div class="card-header bg-success text-white">
                            <i class="fa-solid fa-money-check-dollar me-1"></i> Recent Payments
                        </div>
                        <div class="box-body">
                            <div class="dashboard-table-wrap">
                                <table class="table table-bordered table-hover">
                                    <thead>
                                        <tr>
                                            <th>Client</th>
                                            <th>Service</th>
                                            <th>Subscription</th>
                                            <th>Date</th>
                                            <th>Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($paymentResult && mysqli_num_rows($paymentResult) > 0): ?>
                                            <?php while ($row = mysqli_fetch_assoc($paymentResult)): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($row['client_name'] ?? '') ?></td>
                                                    <td><?= htmlspecialchars($row['service_name'] ?? '') ?></td>
                                                    <td><?= htmlspecialchars($row['subscription_name'] ?? '') ?></td>
                                                    <td><?= htmlspecialchars($row['payment_date'] ?? '') ?></td>
                                                    <td><?= htmlspecialchars($row['amount'] ?? '') ?></td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center">No payment records found</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="box">
                        <div class="card-header bg-warning text-white">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i> Due Renewals
                        </div>
                        <div class="box-body">
                            <div class="dashboard-table-wrap">
                                <table class="table table-bordered table-hover">
                                    <thead>
                                        <tr>
                                            <th>Client</th>
                                            <th>Service</th>
                                            <th>Subscription</th>
                                            <th>Renewal Date</th>
                                            <th>Renewal Amount</th>
                                            <th>Payment Status</th>
                                            <th>Due In</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($dueResult && mysqli_num_rows($dueResult) > 0): ?>
                                            <?php while ($row = mysqli_fetch_assoc($dueResult)): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($row['client_name'] ?? '') ?></td>
                                                    <td><?= htmlspecialchars($row['service_name'] ?? '') ?></td>
                                                    <td><?= htmlspecialchars($row['subscription_name'] ?? '') ?></td>
                                                    <td><?= htmlspecialchars($row['renewal_date'] ?? '') ?></td>
                                                    <td><?= htmlspecialchars($row['renewal_amount'] ?? '') ?></td>
                                                    <td>
                                                        <?php
                                                            $ps = $row['payment_status'] ?? '';
                                                            if ($ps === 'Unpaid') {
                                                                echo '<span class="badge bg-danger">Unpaid</span>';
                                                            } elseif ($ps === 'Partial') {
                                                                echo '<span class="badge bg-info text-dark">Partial</span>';
                                                            } else {
                                                                echo '<span class="badge bg-warning text-dark">' . htmlspecialchars($ps) . '</span>';
                                                            }
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $days = (int)($row['days_left'] ?? 0);
                                                        if ($days < 0) {
                                                            echo '<span class="badge bg-danger">Overdue</span>';
                                                        } elseif ($days == 0) {
                                                            echo '<span class="badge bg-warning text-dark">Today</span>';
                                                        } else {
                                                            echo '<span class="badge bg-success">' . $days . ' Days</span>';
                                                        }
                                                        ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center">No due renewals found</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        </section>
    </div>
</div>

<?php include('footer.php'); ?>