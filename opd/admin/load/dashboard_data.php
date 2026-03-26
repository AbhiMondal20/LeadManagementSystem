<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../../index';</script>";
    exit;
}

include('../../../db_conn.php');
header('Content-Type: application/json');


$role = $_SESSION['role'] ?? '';
$clinicId = intval($_SESSION['clinicId'] ?? 0);
$date = date('Y-m-d');

/* --------------------------------------------------------
   ✅ Apply Clinic Filter (EXCEPT Admin)
----------------------------------------------------------*/
$clinicFilter = "";
$clinicFilterParam = null;

if ($role !== 'administrator' && $clinicId > 0) {
    $clinicFilter = " AND clinic_id = ? ";
    $clinicFilterParam = $clinicId;
}

try {
    /* --------------------------------------------------------
       ✅ NEW OPD (registrations today)
    ----------------------------------------------------------*/
    if ($clinicFilter) {
        $stmt = $conn->prepare("
            SELECT COUNT(*) AS total 
            FROM registration 
            WHERE rdate = ? $clinicFilter
        ");
        $stmt->bind_param("si", $date, $clinicFilterParam);
    } else {
        $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM registration WHERE rdate = ?");
        $stmt->bind_param("s", $date);
    }

    $stmt->execute();
    $newOPD = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $stmt->close();


    /* --------------------------------------------------------
       ✅ OLD OPD (all registrations)
    ----------------------------------------------------------*/
    if ($clinicFilter) {
        $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM registration WHERE 1=1 $clinicFilter");
        $stmt->bind_param("i", $clinicFilterParam);
        $stmt->execute();
        $oldOPD = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
        $stmt->close();
    } else {
        $sqlOldOPD = "SELECT COUNT(*) AS total FROM registration";
        $oldOPD = mysqli_fetch_assoc(mysqli_query($conn, $sqlOldOPD))['total'] ?? 0;
    }


    /* --------------------------------------------------------
       ✅ TODAY'S COLLECTION
    ----------------------------------------------------------*/
    if ($clinicFilter) {
        $stmt = $conn->prepare("
            SELECT SUM(CAST(bd.paidAmount AS DECIMAL(18, 2))) AS total 
            FROM billingdetails bd 
            WHERE DATE(bd.billdate) = ? $clinicFilter
        ");
        $stmt->bind_param("si", $date, $clinicFilterParam);
    } else {
        $stmt = $conn->prepare("
            SELECT SUM(CAST(bd.paidAmount AS DECIMAL(18, 2))) AS total 
            FROM billingdetails bd 
            WHERE DATE(bd.billdate) = ?
        ");
        $stmt->bind_param("s", $date);
    }

    $stmt->execute();
    $collection = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $stmt->close();


    /* --------------------------------------------------------
       ✅ TODAY'S RETURN AMOUNT
    ----------------------------------------------------------*/
    if ($clinicFilter) {
        $stmt = $conn->prepare("
            SELECT SUM(CAST(rd.paidAmount AS DECIMAL(18, 2))) AS total 
            FROM returnbillingdetails rd 
            WHERE DATE(rd.billdate) = ? $clinicFilter
        ");
        $stmt->bind_param("si", $date, $clinicFilterParam);
    } else {
        $stmt = $conn->prepare("
            SELECT SUM(CAST(rd.paidAmount AS DECIMAL(18, 2))) AS total 
            FROM returnbillingdetails rd 
            WHERE DATE(rd.billdate) = ?
        ");
        $stmt->bind_param("s", $date);
    }

    $stmt->execute();
    $returnAmount = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $stmt->close();


    /* --------------------------------------------------------
       ✅ TODAY NET COLLECTION
    ----------------------------------------------------------*/
    $todayCollection = $collection - $returnAmount;


    /* --------------------------------------------------------
       ✅ MONTHLY COLLECTION (WITH clinic filter)
    ----------------------------------------------------------*/
    $monthlySQL = "
        SELECT 
            COALESCE(SUM(b.paidamount), 0) AS total_paid,
            COALESCE(SUM(rb.total_returned), 0) AS total_returned,
            (COALESCE(SUM(b.paidamount), 0) - COALESCE(SUM(rb.total_returned), 0)) AS balance
        FROM 
            (SELECT billno, SUM(paidamount) AS paidamount, clinic_id
             FROM billingdetails
             WHERE billdate BETWEEN DATE_FORMAT(CURRENT_DATE,'%Y-%m-01') 
                                AND LAST_DAY(CURRENT_DATE)
             GROUP BY billno, clinic_id
            ) AS b
        LEFT JOIN 
            (SELECT billno, SUM(paidamount) AS total_returned, clinic_id
             FROM returnbillingdetails
             WHERE billdate BETWEEN DATE_FORMAT(CURRENT_DATE,'%Y-%m-01') 
                                AND LAST_DAY(CURRENT_DATE)
             GROUP BY billno, clinic_id
            ) AS rb 
        ON b.billno = rb.billno
        WHERE 1=1
    ";

    if ($clinicFilter) {
        $monthlySQL .= " AND b.clinic_id = $clinicId ";
    }

    $monthlyCollection = mysqli_fetch_assoc(mysqli_query($conn, $monthlySQL))['balance'] ?? 0;


    /* --------------------------------------------------------
       ✅ TOTAL COLLECTION
    ----------------------------------------------------------*/

    $totalSQL = "
        SELECT (SUM(b.paidamount) - COALESCE(SUM(rb.paidamount), 0)) AS balance
        FROM billingdetails b 
        LEFT JOIN returnbillingdetails rb ON b.billno = rb.billno
        WHERE 1=1
    ";

    if ($clinicFilter) {
        $totalSQL .= " AND b.clinic_id = $clinicId ";
    }

    $totalCollection = mysqli_fetch_assoc(mysqli_query($conn, $totalSQL))['balance'] ?? 0;


    /* --------------------------------------------------------
       ✅ ONLINE BOOKINGS
    ----------------------------------------------------------*/
    if ($clinicFilter) {
        $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM online_patient WHERE clinic_id = ?");
        $stmt->bind_param("i", $clinicFilterParam);
        $stmt->execute();
        $onlineBookings = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
        $stmt->close();
    } else {
        $onlineBookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM online_patient"))['total'] ?? 0;
    }


    /* --------------------------------------------------------
       ✅ RECENT PATIENTS LIST
    ----------------------------------------------------------*/
    $patientsSQL = "
        SELECT 
            CONCAT(r.rfname,' ',r.rmname,' ',r.rlname) AS fullname,
            r.phone, r.radd1, r.opid, r.rno, r.id, r.rdate
        FROM registration r
        WHERE 1=1
    ";

    if ($clinicFilter) {
        $patientsSQL .= " AND r.clinic_id = $clinicId ";
    }

    $patientsSQL .= " ORDER BY r.rdate DESC LIMIT 50";

    $paymentsResult = mysqli_query($conn, $patientsSQL);
    $payments = [];

    while ($row = mysqli_fetch_assoc($paymentsResult)) {
        $payments[] = [
            'name' => $row['fullname'],
            'phone' => $row['phone'],
            'address' => $row['radd1'],
            'opid' => $row['opid'],
            'rno' => $row['rno'],
            'date' => $row['rdate'],
            'id' => $row['id']
        ];
    }

$doctorQuery = "
    SELECT 
        d.srno, 
        d.docName, 
        d.img, 
        d.sp, 
        d.dept,
        COUNT(r.id) AS total_patients
    FROM docmaster d
    LEFT JOIN registration r 
           ON r.rdocname = d.docName
";

if ($clinicFilter) {
    $doctorQuery .= " WHERE d.clinic_id = $clinicId ";
}

$doctorQuery .= "
    GROUP BY d.srno, d.docName, d.img, d.sp, d.dept
    ORDER BY total_patients DESC
";

$doctorsResult = mysqli_query($conn, $doctorQuery);

$doctors = [];
while ($row = mysqli_fetch_assoc($doctorsResult)) {
    $doctors[] = [
        'name' => $row['docName'],
        'img' => $row['img'],
        'sp' => $row['sp'],
        'dept' => $row['dept'],
        'total_patients' => $row['total_patients'],
        'srno' => $row['srno']
    ];
}



    /* --------------------------------------------------------
       ✅ SEND JSON OUTPUT
    ----------------------------------------------------------*/
    echo json_encode([
        'newOPD' => $newOPD,
        'oldOPD' => $oldOPD,
        'collection' => $collection,
        'returnAmount' => $returnAmount,
        'todayCollection' => $todayCollection,
        'totalCollection' => $totalCollection,
        'monthlyCollection' => $monthlyCollection,
        'onlineBookings' => $onlineBookings,
        'payments' => $payments,
        'doctors' => $doctors
    ]);

} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
