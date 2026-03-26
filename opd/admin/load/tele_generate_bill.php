<?php
session_start();
include("../../../db_conn.php");

if ($_SESSION['role'] !== 'admin') {
    die("Access denied");
}

$centreId = $_SESSION['clinicId'];
$adminId  = $_SESSION['user_id'];

$from = $_GET['from'];
$to   = $_GET['to'];

/* Get cases */
$sql = "
SELECT pr.id, pr.test, tm.price, tm.test_name
FROM patient_reg pr
JOIN test_alias ta 
    ON LOWER(pr.test) = LOWER(ta.alias_name)
JOIN test_master tm
    ON tm.id = ta.test_id
WHERE pr.centre_id = ?
AND pr.upload_report = 1
AND pr.reg_date BETWEEN ? AND ?
AND pr.id NOT IN (
    SELECT patient_id FROM billing_log
)
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iss", $centreId, $from, $to);
$stmt->execute();
$res = $stmt->get_result();

$tests = [];
$totalAmount = 0;

while ($r = $res->fetch_assoc()) {
    $tests[$r['test_name']]['count'] =
        ($tests[$r['test_name']]['count'] ?? 0) + 1;

    $tests[$r['test_name']]['price'] = $r['price'];

    $totalAmount += $r['price'];
}

/* Insert bill */
$billNo = "BILL" . date("YmdHis");

$stmt = $conn->prepare("
INSERT INTO patient_bill
(bill_no, centre_id, admin_id, from_date, to_date, total_amount)
VALUES (?,?,?,?,?,?)
");

$stmt->bind_param(
    "siissd",
    $billNo,
    $centreId,
    $adminId,
    $from,
    $to,
    $totalAmount
);

$stmt->execute();
$billId = $stmt->insert_id;

/* Insert bill items */
foreach ($tests as $name => $t) {

    $total = $t['count'] * $t['price'];

    $stmtItem = $conn->prepare("
    INSERT INTO patient_bill_items
    (bill_id, test_name, case_count, price, total)
    VALUES (?,?,?,?,?)
    ");

    $stmtItem->bind_param(
        "isidd",
        $billId,
        $name,
        $t['count'],
        $t['price'],
        $total
    );

    $stmtItem->execute();
}

echo "<h2>Bill Generated Successfully</h2>";
echo "Bill No: $billNo<br>";
echo "Total Amount: ₹$totalAmount";
