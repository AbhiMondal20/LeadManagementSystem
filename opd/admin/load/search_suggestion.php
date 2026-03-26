<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../../index';</script>";
    exit;
}

include('../../../db_conn.php');

$q = $_GET['q'] ?? '';

if ($q != '') {
    $query = "
        SELECT id, rno, opid, rtitle, rfname, rmname, rlname, phone, rdate
        FROM registration 
        WHERE CONCAT(rtitle, ' ', rfname, ' ', rmname, ' ', rlname) LIKE '%$q%'
        OR phone LIKE '%$q%'
        LIMIT 10";

    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $fullName = trim($row['rtitle'] . ' ' . $row['rfname'] . ' ' . $row['rmname'] . ' ' . $row['rlname']);
            echo "<div class='list-group-item suggestion-item' 
                    data-id='{$row['id']}' 
                    style='cursor:pointer;'>
                    <strong>{$fullName}</strong> 
                    <br><small>Reg No: {$row['rno']} | Phone: {$row['phone']}</small>
                  </div>";
        }
    } else {
        echo "<div class='list-group-item text-muted'>No results found</div>";
    }
}
?>
