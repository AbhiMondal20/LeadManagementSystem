<?php session_start();
if(isset($_SESSION['login'])&&$_SESSION['login']==true){
$login_username=$_SESSION['username'];
}else{
echo "<script>location.href='../../index';</script>";
    
}
include 'header.php'; 
checkPageAccess($conn, 'due_payment', 'add');
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <div class="container-full">
        <!-- Content Header (Page header) -->
        <div class="content-header">
             <a href="#" onclick="history.back()"><i class="fa fa-arrow-left"></i> Back</a>
        </div>
        <?php 
            $billno="";
            $rno="";
            $opid="";
            $phone="";
            $pname="";
            $clinic_id = "";
        
        $balance="";if(isset($_POST['search'])){
            $billno=$_POST['billno'];
            $sqlMain="SELECT rno, pname, phone, billno, billdate, balance, uname, opid, clinic_id FROM billingdetails WHERE billno = '$billno'";
            $stmt=mysqli_query($conn,$sqlMain);
            if($stmt===false){die(print_r(mysqli_errors(),true));}
            if(mysqli_num_rows($stmt)){
            $row=mysqli_fetch_array($stmt,MYSQLI_ASSOC);
            $balance=$row['balance'];
            if($balance=='0'){
                
                  echo "<script>
                Swal.fire('No Pending Bill','The patient does not have any outstanding balance. Please verify the billing details.','warning')
                .then(()=>{location='due_payment';});
              </script>";
                
            }else{
            $rno=$row['rno'];
            $opid=$row['opid'];
            $pname=$row['pname'];
            $phone=$row['phone'];
            $billdate1=$row['billdate'];
            $clinic_id = $row['clinic_id'];
                
            }
                
            }else{
            echo "<script>
                Swal.fire('ERROR','No records found for the specified bill number.','error')
                .then(()=>{location='due_payment';});
              </script>";
            
            }} ?>
        <!-- else {
            echo '<script>
                setTimeout(function(){
                    swal("ERROR!", "Bill No is not Availabe", "rror");
                }, 1000);
            </script>';
        } -->
        <!-- Main content -->
        <section class="content1 m-4">
            <!-- Basic Forms -->
            <div class="box">
                <div class="card-header bg-primary text-white">
                        <i class="fa-solid fa-clipboard-list me-1"></i> Due Payment
                    </div>
                <!-- /.box-header -->
                <div class="box-body">
                    <form action="" method="POST">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <h5>Bill No: <span class="text-danger">*</span></h5>
                                    <div class="controls">
                                        <input type="text" name="billno" placeholder="237495"
                                            value="<?php echo $billno; ?>" class="form-control" required
                                            data-validation-required-message="This field is required">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-4">
                                <div class="form-group mt-4">
                                    <h5> <span class="text-danger"></span></h5>
                                    <div class="controls ">
                                        <button type="submit" name="search" class="btn btn-primary">Search</button>
                                    </div>
                                </div>
                            </div>
                    </form>
                </div>
            </div>
        </section>
        <!-- Main content -->
        <section class="content">
            <!-- Basic Forms -->
            <div class="box">
                <!-- /.box-header -->
                <div class="box-body">
                    <div class="row">
                        <form novalidate method="POST" action="">
                            <input type="hidden" name="billno"  class="form-control" required value="<?php echo $billno; ?>">
                            <input type="hidden" name="clinic_id"  class="form-control" required value="<?php echo $clinic_id; ?>">
                            <div class="col-lg-12">
                                <div class="row">
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <h5>Reg. No. <span class="text-danger">*</span></h5>
                                            <div class="controls">
                                                <input type="text" name="rno" placeholder="Reg. No" class="form-control"
                                                    required value="<?php echo $rno; ?>"
                                                    data-validation-required-message="This field is required">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <h5>OP ID <span class="text-danger">*</span></h5>
                                            <div class="controls">
                                                <input type="text" name="opid" placeholder="OP Id" class="form-control"
                                                    required value="<?php echo $opid; ?>"
                                                    data-validation-required-message="This field is required">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <div class="controls">
                                                <h5>First Name <span class="text-danger">*</span></h5>
                                                <input type="text" class="form-control" required name="pname"
                                                    value="<?php echo $pname; ?>"
                                                    data-validation-required-message="This field is required">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <h5>Bill Date <span class="text-danger">*</span></h5>
                                            <div class="controls">
                                                <input type="date" class="form-control" required name="billdate"
                                                    value="<?php echo date('Y-m-d'); ?>"
                                                    data-validation-required-message="This field is required">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <div class="controls">
                                                <h5>Phone <span class="text-danger">*</span></h5>
                                                <input type="text" class="form-control" required name="phone"
                                                    value="<?php echo $phone; ?>"
                                                    data-validation-required-message="This field is required">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    </div>
                                </div>
                                
                                <!-- <form> -->
                                <div class="row">
                                    <div class="col-lg-4">
                                        <label for="Price">Balance</label>
                                        <input type="text" class="form-control" value="<?php echo $balance  ?>" required
                                            readonly>
                                    </div>
                                    
                                     <div class="col-lg-4">
                                        <label for="Price">Paid Amount</label>
                                        <input type="text" class="form-control" required name="paidAmount">
                                    </div>
                                </div>
                            </div>
                            <center>
                                <div class="text-xs-right">
                                    <button type="submit" class="btn btn-info" name="billSave">SAVE</button>
                                </div>
                            </center>
                        </form>
                    </div>
                    <!-- /.col -->
                </div>
                <!-- /.row -->
            </div>
            <!-- /.box-body -->
    </div>
    <!-- /.box -->
    </section>
    <!-- /.content -->
</div>
</div>
<!-- /.content-wrapper -->

<?php 
if(isset($_POST['billSave'])){

    $rno         = $conn->real_escape_string($_POST['rno']);
    $opid        = $conn->real_escape_string($_POST['opid']);
    $pname       = $conn->real_escape_string($_POST['pname']);
    $phone       = $conn->real_escape_string($_POST['phone']);
    $billno      = $conn->real_escape_string($_POST['billno']);
    $billdate    = $conn->real_escape_string($_POST['billdate']);
    $paidAmount  = $conn->real_escape_string($_POST['paidAmount']);
    $clinic_id   = $conn->real_escape_string($_POST['clinic_id']);
    $username    = $conn->real_escape_string($login_username);
    $addedDate = date('Y-m-d: H:i:s');

    // Validate paid amount
    if (empty($paidAmount) || !is_numeric($paidAmount)) {
        echo "<script>Swal.fire('Error','Invalid paid amount!','error');</script>";
        return;
    }

    // Insert Due Payment
    $sql = "INSERT INTO due_payment 
            (rno, opid, pname, phone, billno, billdate, duePay, username, clinic_id, addedDate) 
            VALUES 
            ('$rno', '$opid', '$pname', '$phone', '$billno', '$billdate', '$paidAmount', '$username', '$clinic_id', '$addedDate')";
    
    $res = mysqli_query($conn, $sql);

    if($res){

        // ✔ Log due payment
        $logAction = "Due Payment Added";
        $logDesc = "Due Payment of ₹{$paidAmount} added for Bill No: {$billno}, RNO: {$rno}, OPID: {$opid}, Clinic: {$clinic_id}";
        logActivity($conn, $logAction, $logDesc);

        // Update Bill
        $sql2 = "UPDATE billingdetails 
                SET 
                    paidAmount = paidAmount + '$paidAmount', 
                    balance = balance - '$paidAmount'
                WHERE 
                    rno = '$rno' AND billno = '$billno'";

        $res2 = mysqli_query($conn, $sql2);

        if($res2){

            // ✔ Log billing update
            $logAction = "Billing Updated";
            $logDesc   = "Billing updated for Bill No: {$billno}. Paid: ₹{$paidAmount}, Balance Reduced.";
            logActivity($conn, $logAction, $logDesc);

            echo '<script>
                    window.location.href= "bill_cum_receipt?rno='.$rno.'&billno='.$billno.'&billdate='.$billdate.'";
                  </script>';
        } 
        else {
            echo "<script>Swal.fire('Error','Failed to update balance!','error');</script>";
        }

    } 
    else {
        echo "<script>Swal.fire('Error','Failed to save due payment!','error');</script>";
    }

}
include 'footer.php';
?>
