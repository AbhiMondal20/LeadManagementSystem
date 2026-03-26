<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../login';</script>";
    exit;
}

include('header.php');
checkPageAccess($conn, 'renew_subscription_entry', 'view');
$clinicId = intval($_SESSION['clinicId'] ?? 0);

$sql = "
    SELECT 
        r.id,
        r.subscription_name,
        c.client_name,
        s.service_name,
        v.vendor_name,
        r.expiry_date,
        r.amount,
        r.payment_status
    FROM renew_subscription_entry r
    LEFT JOIN renew_client_master c ON c.id = r.client_id
    LEFT JOIN renew_service_master s ON s.id = r.service_id
    LEFT JOIN renew_vendor_master v ON v.id = r.vendor_id
    WHERE r.clinic_id  = $clinicId
    ORDER BY r.id DESC";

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
                    <?php if (canPerformAction($conn, 'renew_subscription_entry', 'add')): ?>
                        <a href="add_renew_subscription_entry" class="btn btn-info btn-sm waves-effect waves-light">
                            <i class="fa-solid fa-circle-plus"></i> Add Subscription
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="box">

                <div class="card-header bg-primary text-white">
                    Subscription Entry
                </div>

                <div class="box-body">
                    <div class="table-responsive">
                        <table id="example" class="table table-hover display nowrap w-p100">
                            <thead>
                                <tr>
                                    <th>SL</th>
                                    <th>Client</th>
                                    <th>Service</th>
                                    <th>Vendor</th>
                                    <th>Subscription</th>
                                    <th>Expiry</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php
                                $i = 1;
                                if (mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_assoc($result)) {    
                                        $client_name = $row['client_name'] ?? '';
                                        $service_name = $row['service_name'] ?? '';
                                        $vendor_name = $row['vendor_name'] ?? '';
                                        $subscription_name = $row['subscription_name'] ?? '';
                                        $expiry_date = $row['expiry_date'] ?? '';
                                        $amount = $row['amount'] ?? '';
                                        $payment_status = $row['payment_status'] ?? '';
                                        ?>
                                        <tr>
                                            <td><?= $i++ ?></td>
                                            <td><?= htmlspecialchars($client_name) ?></td>
                                            <td><?= htmlspecialchars($service_name) ?></td>
                                            <td><?= htmlspecialchars($vendor_name) ?></td>
                                            <td><?= htmlspecialchars($subscription_name) ?></td>
                                            <td><?= htmlspecialchars($expiry_date) ?></td>
                                            <td><?= htmlspecialchars($amount) ?></td>
                                            <td><?= htmlspecialchars($payment_status) ?></td>
                                            <td>
                                                <a href="add_renew_subscription_entry?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-primary">
                                                    Edit
                                                </a>
                                            </td>
                                        </tr>
                                <?php
                                    }
                                } else {
                                ?>
                                    <tr>
                                        <td colspan="9" class="text-center">No data found</td>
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

<?php include('footer.php'); ?>