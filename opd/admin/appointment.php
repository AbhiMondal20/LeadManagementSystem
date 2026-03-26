<?php
session_start();
if (isset($_SESSION['login']) && $_SESSION['login'] == true) {
    $login_username = $_SESSION['username'];
} else {
    echo "<script>location.href='../../login';</script>";
}
include ('header.php');
checkPageAccess($conn, 'Appointments', 'add');
?>
<script>
    new DataTable('#example', {
        columnDefs: [{ orderable: false, targets: 0 }],
        order: [[1, 'asc']]
    });
</script>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <div class="container-full">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="d-flex align-items-center">
                <div class="me-auto">
                    <div class="d-inline-block align-items-center">
                        <nav>
                            <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="/"><i class="fa-solid fa-house"></i></a></li>
                                <li class="breadcrumb-item" aria-current="page">Appointment</li>
                                <li class="breadcrumb-item active" aria-current="page">Patient</li>
                                <li class="breadcrumb-item active" ><a class="btn btn-sm btn-info text-white" onclick="goBack()"><i class="fa-solid fa-backward"></i> Back</a></li>
                                
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
        
          <section class="content1 m-3">
            <div class="box">
                <div class="box-body">
                    <div class="row">
                        <div class="col-lg-12">
                            <form novalidate method="POST" action="">
                                <div class="row">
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
                        <div class="table-responsive">
                            <table id="example" class="table table-hover display nowrap margin-top-10 w-p100">
                                <thead>
                                    <tr>
                                        <th>Sl. No.</th>
                                        <th>Reg. Date</th>
                                        <th>Name</th>
                                        <th>Ph. No</th>
                                        <th>Email</th>
                                        <th>Message</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
    <?php
    if (isset($_POST['search'])) {

        $to = $_POST['to'];
        $from = $_POST['from'];

        // Sanitize inputs
        $from = mysqli_real_escape_string($conn, $from);
        $to = mysqli_real_escape_string($conn, $to);

        // Prepare SQL for the search condition
        $sql = "SELECT `name`, `email`, `phone`, `services`, `doctor`, `note`, `appt_date` 
                FROM `online_patient` 
                WHERE DATE(appt_date) BETWEEN '$from' AND '$to' ORDER BY id DESC";
    } else {
        // Prepare SQL for default view
        $sql = "SELECT `name`, `email`, `phone`, `services`, `doctor`, `note`, `appt_date` 
                FROM `online_patient` ORDER BY id DESC";
    }

    // Execute the query
    $stmt = mysqli_query($conn, $sql);

    if ($stmt === false) {
        die("Error executing query: " . mysqli_error($conn));
    }

    // Initialize serial number
    $sno = 0;

    // Loop through the result set
    while ($row = mysqli_fetch_array($stmt)) {
        $sno++;
        // Fetch data from the current row
       $appt_date = date('d-M-Y', strtotime($row['appt_date']));

        $phone = $row['phone'];
        $services = $row['services'];
        $note = $row['note'];
        $name = $row['name'];
        $email = $row['email'];
        ?>
        <tr>
            <td><?php echo $sno; ?></td>
            <td><?php echo $appt_date; ?></td>
            <td><?php echo $name; ?></td>
            <td><?php echo $phone; ?></td>
            <td><?php echo $email; ?></td>
            <td><?php echo $note; ?></td>
            <td class="text-center">
                <div class="list-icons d-inline-flex">
                    <div class="list-icons-item dropdown">
                        <a href="#" class="list-icons-item dropdown-toggle"
                           data-bs-toggle="dropdown" aria-expanded="false"><i class="fa fa-file-text"></i></a>
                       </div>
                </div>
            </td>
        </tr>
        <?php
    }
    ?>
</tbody>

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