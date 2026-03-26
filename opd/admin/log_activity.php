<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../index");
    exit;
}

include("header.php");
checkPageAccess($conn, 'log_activity', 'view');
?>

<div class="content-wrapper">
    <div class="container-full">
            <a href="javascript:history.back()" aria-label="Go back">
                <i class="fa fa-arrow-left"></i> Back
            </a>
        </div>
        <div class="me-auto">
        <section class="content">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <i class="fa fa-clipboard-list"></i> Activity Logs
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="logsTable" class="table table-bordered table-striped nowrap" style="width:100%">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>User</th>
                                    <th>Role</th>
                                    <th>Action</th>
                                    <th>Description</th>
                                    <th>IP</th>
                                    <th>Browser</th>
                                    <th>Device</th>
                                    <th>Page</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
<?php include("footer.php"); ?>

<script>
$(document).ready(function () {
    $('#logsTable').DataTable({
        responsive: true,
        autoWidth: false,
        scrollX: true,
        pageLength: 10,
        ordering: true,

        columnDefs: [{
            targets: 0,
            searchable: false,
            orderable: false,
            render: function (data, type, row, meta) {
                return meta.row + 1;
            }
        }], // ✅ comma here

        language: {
            emptyTable: "No activity logs found"
        },

        processing: true,
        serverSide: false,

        ajax: {
            url: "load/fetch_activity_logs.php",
            type: "POST"
        }
    });
});
</script>


