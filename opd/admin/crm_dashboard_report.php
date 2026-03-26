<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../../index");
    exit;
}

include("header.php");
checkPageAccess($conn, 'crm_dashboard', 'view');

$clinicId = intval($_SESSION['clinicId'] ?? 0);

/* =========================
   LEADS BY STATUS
========================= */
$statusData = [];
$q1 = mysqli_query($cmrleads, "
    SELECT cs.name AS stage_name, COUNT(cl.id) AS total
    FROM crm_leads cl
    INNER JOIN crm_stage cs ON cs.id = cl.status
    GROUP BY cl.status, cs.name
    ORDER BY cs.id ASC
");
while ($row = mysqli_fetch_assoc($q1)) {
    $statusData[] = $row;
}

/* =========================
   LEADS BY SOURCE
========================= */
$sourceData = [];
$q2 = mysqli_query($cmrleads, "
    SELECT src.source_name, COUNT(l.id) AS total
    FROM crm_leads l
    LEFT JOIN crm_source_master src ON l.source_id = src.id
    GROUP BY src.source_name
    ORDER BY total DESC
");
while ($row = mysqli_fetch_assoc($q2)) {
    $sourceData[] = $row;
}

/* =========================
   DATE WISE LEADS (LAST 7 DAYS)
========================= */
$dateData = [];
$q3 = mysqli_query($cmrleads, "
    SELECT DATE(received_at) AS lead_date, COUNT(*) AS total
    FROM crm_leads
    GROUP BY DATE(received_at)
    ORDER BY lead_date DESC
    LIMIT 7
");
while ($row = mysqli_fetch_assoc($q3)) {
    $dateData[] = $row;
}
$dateData = array_reverse($dateData);

/* =========================
   CITY WISE LEADS
========================= */
$cityData = [];
$q4 = mysqli_query($cmrleads, "
    SELECT city, COUNT(*) AS total
    FROM crm_leads
    WHERE city IS NOT NULL AND city != ''
    GROUP BY city
    ORDER BY total DESC
    LIMIT 10
");
while ($row = mysqli_fetch_assoc($q4)) {
    $cityData[] = $row;
}

/* =========================
   SALESPERSON WISE LEADS
========================= */
$salesData = [];
$q5 = mysqli_query($cmrleads, "
    SELECT salesperson, COUNT(*) AS total
    FROM crm_leads
    WHERE salesperson IS NOT NULL AND salesperson != ''
    GROUP BY salesperson
    ORDER BY total DESC
");
while ($row = mysqli_fetch_assoc($q5)) {
    $salesData[] = $row;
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
            </div>
        </div>
        <section class="content">
            <div class="row">
                <div class="box">
                    <div class="card-header bg-primary text-white">
                        <i class="fa-solid fa-clipboard-list me-1"></i> CRM Leads Dashboard
                    </div>
                    <div class="box-body">
                    <!-- FIRST ROW -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="card"><div class="card-body">
                                <h6>Leads by Status</h6>
                                <canvas id="statusChart"></canvas>
                            </div></div>
                        </div>
                        <div class="col-md-4">
                            <div class="card"><div class="card-body">
                                <h6>Leads by Source</h6>
                                <canvas id="sourceChart"></canvas>
                            </div></div>
                        </div>
                        <div class="col-md-4">
                            <div class="card"><div class="card-body">
                                <h6>Leads Trend (Last 7 Days)</h6>
                                <canvas id="dateChart"></canvas>
                            </div></div>
                        </div>
                    </div>
                    <!-- SECOND ROW -->
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="card"><div class="card-body">
                                <h6>Leads by City</h6>
                                <canvas id="cityChart"></canvas>
                            </div></div>
                        </div>
                        <div class="col-md-6">
                            <div class="card"><div class="card-body">
                                <h6>Leads by Salesperson</h6>
                                <canvas id="salesChart"></canvas>
                            </div></div>
                        </div>
                    </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
/* STATUS PIE */
new Chart(statusChart, {
    type: 'pie',
    data: {
        labels: <?= json_encode(array_column($statusData, 'stage_name')) ?>,
        datasets: [{
            data: <?= json_encode(array_column($statusData, 'total')) ?>
        }]
    }
});

/* SOURCE BAR */
new Chart(sourceChart, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($sourceData, 'source_name')) ?>,
        datasets: [{
            label: 'Total Leads',
            data: <?= json_encode(array_column($sourceData, 'total')) ?>
        }]
    },
    options: { scales: { y: { beginAtZero: true } } }
});

/* DATE LINE */
new Chart(dateChart, {
    type: 'line',
    data: {
        labels: <?= json_encode(array_column($dateData, 'lead_date')) ?>,
        datasets: [{
            label: 'Leads',
            data: <?= json_encode(array_column($dateData, 'total')) ?>,
            tension: 0.4
        }]
    }
});

/* CITY BAR */
new Chart(cityChart, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($cityData, 'city')) ?>,
        datasets: [{
            label: 'Leads',
            data: <?= json_encode(array_column($cityData, 'total')) ?>
        }]
    },
    options: { scales: { y: { beginAtZero: true } } }
});

/* SALESPERSON BAR */
new Chart(salesChart, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($salesData, 'salesperson')) ?>,
        datasets: [{
            label: 'Assigned Leads',
            data: <?= json_encode(array_column($salesData, 'total')) ?>
        }]
    },
    options: { scales: { y: { beginAtZero: true } } }
});
</script>

<?php include("footer.php"); ?>
