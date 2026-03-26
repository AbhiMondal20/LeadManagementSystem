<?php 

session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../../index';</script>";
    exit;
}

include('../../../db_conn.php');

if(isset($_SESSION['reserved_billno'])){$next_billno=$_SESSION['reserved_billno'];echo json_encode(['next_billno'=>$next_billno]);exit;}if(!mysqli_begin_transaction($conn)){die(json_encode(['error'=>'Failed to start transaction: '.mysqli_error($conn)]));}$sql="SELECT last_billno FROM billno_sequence FOR UPDATE";$stmt=mysqli_query($conn,$sql);if($stmt===false){mysqli_rollback($conn);die(json_encode(['error'=>'Query failed: '.mysqli_error($conn)]));}$row=mysqli_fetch_array($stmt,MYSQLI_ASSOC);if($row){$last_billno=$row['last_billno'];$next_billno=$last_billno+1;$update_sql="UPDATE billno_sequence SET last_billno = '$next_billno'";if(!mysqli_query($conn,$update_sql)){mysqli_rollback($conn);die(json_encode(['error'=>'Failed to update bill number: '.mysqli_error($conn)]));}}else{mysqli_rollback($conn);die(json_encode(['error'=>'No bill number found. Please initialize the billno_sequence table.']));}if(!mysqli_commit($conn)){mysqli_rollback($conn);die(json_encode(['error'=>'Failed to commit transaction: '.mysqli_error($conn)]));}$_SESSION['reserved_billno']=$next_billno;$reserve_sql="INSERT INTO billing_temp (billno, created_at) VALUES ('$next_billno', NOW())";if(!mysqli_query($conn,$reserve_sql)){die(json_encode(['error'=>'Failed to reserve bill number: '.mysqli_error($conn)]));}echo json_encode(['next_billno'=>$next_billno]);mysqli_close($conn); 

?>