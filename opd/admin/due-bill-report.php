<?php
session_start();
if (isset($_SESSION['login']) && $_SESSION['login'] == true) {
    $login_username = $_SESSION['username'];
} else {
    echo "<script>location.href='../../login';</script>";
}
include ('header.php');
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <div class="container-full">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="d-flex align-items-center">
                <div class="me-auto">
                    <div class="d-inline-bdock align-items-center">
                        <nav>
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="/"><i class="fa-solid fa-house"></i></a></li>
                                <li class="breadcrumb-item" aria-current="page">OPD</li>
                                <li class="breadcrumb-item active" aria-current="page">Report</li>
                                <li class="breadcrumb-item active"><a class="btn btn-sm btn-info text-white"
                                        onclick="goBack()"><i class="fa-solid fa-backward"></i> Back</a></li>
                            </ol>
                        </nav>
                    </div>
                </div>

            </div>
        </div>

        <section class="content1 m-4">
            <div class="box">
                <div class="box-body">
                    <div class="row">
                        <div class="col-lg-12">
                            <form novalidate method="POST" action="">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <h5>Username <span class="text-danger">*</span></h5>
                                            <select class="form-select" name="username">
                                                <?php
                                                // Retrieve selected username from the form submission
                                                $selectedUsername = isset($_POST['username']) ? $_POST['username'] : '';

                                                $sql = "SELECT dUSERNAME FROM dba";
                                                $res = mysqli_query($conn, $sql);

                                                if ($res === false) {
                                                    die("Query failed: " . mysqli_error($conn));
                                                }

                                                while ($row = mysqli_fetch_array($res, MYSQLI_ASSOC)) {
                                                    $username = $row['dUSERNAME'];
                                                    // Check if the current username is the selected one
                                                    $isSelected = ($username === $selectedUsername) ? 'selected' : '';
                                                    echo "<option value='$username' $isSelected>$username</option>";
                                                }
                                                ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <div class="controls">
                                                <h5>From Date <span class="text-danger">*</span></h5>
                                                <input type="date" name="from" placeholder="DD-MM-YYYY"
                                                    class="form-control" required
                                                    value="<?php echo isset($_POST['from']) ? $_POST['from'] : date('Y-m-d'); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <div class="controls">
                                                <h5>To Date <span class="text-danger">*</span></h5>
                                                <input type="date" name="to" placeholder="DD-MM-YYYY"
                                                    class="form-control" required
                                                    value="<?php echo isset($_POST['to']) ? $_POST['to'] : date('Y-m-d'); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <div class="controls mt-4">
                                                <h5><span class="text-danger"></span></h5>
                                                <button type="submit" name="search"
                                                    class="btn btn-primary btn-md">Search</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </form>
                        </div>
                    </div>
                </div>
        </section>


        <section class="content">
            <div class="row">
                <div class="box">
                    <div class="box-body">
                        <div class="tabde-responsive">
                            <?php
                            
                            if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['search'])) {
                                // Retrieve and sanitize input
                                $username = isset($_POST['username']) ? mysqli_real_escape_string($conn, $_POST['username']) : '';
                                $fromDate = isset($_POST['from']) ? mysqli_real_escape_string($conn, $_POST['from']) : '';
                                $toDate = isset($_POST['to']) ? mysqli_real_escape_string($conn, $_POST['to']) : '';
                            
                                // Build the query
                                $sql = "SELECT bd.id, bd.rno, bd.pname, bd.phone, bd.rdocname, bd.billno, bd.billdate, bd.totalPrice, bd.totalAdj, bd.billAmount, bd.paidAmount, bd.balance, bd.status, bd.uname
                                        FROM billingdetails AS bd
                                        WHERE bd.billdate BETWEEN '$fromDate' AND '$toDate' 
                                        AND bd.uname = '$username' 
                                        AND bd.balance != 0.00";
                            } else {
                                // Default query if no filter is applied
                                $sql = "SELECT bd.id, bd.rno, bd.pname, bd.phone, bd.rdocname, bd.billno, bd.billdate, bd.totalPrice, bd.totalAdj, bd.billAmount, bd.paidAmount, bd.balance, bd.status 
                                        FROM billingdetails AS bd 
                                        WHERE bd.balance != 0.00";
                            }
                            
                            // Execute the query
                            $res = mysqli_query($conn, $sql);
                            if ($res === false) {
                                die("Statement execution failed: " . mysqli_error($conn));
                            }
                            

                            ?>
                            <table id="example" class="table table-hover display nowrap margin-top-10 w-p100">
                                <thead>
                                    <tr>
                                        <th>Reg. No.</th>
                                        <th>Bill No</th>
                                        <th>Date</th>
                                        <th>Name</th>
                                        <th>Due Amt.</th>
                                        <th>Remark</th>
                                        <th>Doctor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $totalAmount = 0;

                                   
                                    while ($rows = mysqli_fetch_assoc($res)) {
                                        
                                        $rno = $rows['rno'];
                                        $billno = $rows['billno'];
                                        $billdate = $rows['billdate'];
                                        $pname = $rows['pname']; 
                                        $balance = $rows['balance'];
                                        $status = $rows['status'];
                                        $rdocname = $rows['rdocname'];
                                        $totalAmount += $balance;
                                        ?>
                                        <tr>
                                            <td><?php echo $rno; ?></td>
                                            <td><?php echo $billno; ?></td>
                                            <td><?php echo $billdate; ?></td>
                                            <td><?php echo $pname; ?></td>
                                            <td><?php echo "₹" . $balance; ?></td>
                                            <td><?php echo $status; ?></td>
                                            <td><?php echo $rdocname; ?></td>
                                        </tr>
                                        <?php
                                    }
                                    ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="4">Total: </td>
                                        <td><?php echo "₹" . $totalAmount; ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                    </div>
                    <!-- /.box-body -->
                </div>

            </div>
            <!-- /.col -->
    </div>
    <!-- /.row -->
    </section>
    <!-- /.content -->
</div>
</div>

<?php
include ('footer.php');
?>