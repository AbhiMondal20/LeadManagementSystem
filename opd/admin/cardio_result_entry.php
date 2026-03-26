<?php 
    session_start();
    if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
        echo "<script>location.href='../../index';</script>";
        exit;
    }
    $login_username = $_SESSION['username'];
    include('header.php');
    checkPageAccess($conn, 'cardio_result_entry', 'view');
    $username = $_SESSION['username'] ?? '';
    $login_username = $_SESSION['username'] ?? '';
    $clinicId  = $_SESSION['clinicId'] ?? 0;
?>
<style>
    .row-uploaded {
        background-color: #d4edda !important;
    }
    
    /* 🟧 Report Pending */
    .row-pending {
        background-color: #ffff80 !important;
    }
    
    /* 🟥 Cancel / Return Bill */
    .row-cancel {
        background-color: #b50000 !important;
        position: relative;
    }
    
    .row-cancel::after {
        content: "RETURN BILL";
        color: #ffffff;
        font-weight: bold;
        font-size: 14px;
        position: absolute;
        top: 40%;
        left: 50%;
        transform: translate(-50%, -50%);
    }
    
    /* ===================== STATUS CUBES ===================== */
    
    .status-cube {
        display: inline-block;
        width: 14px;
        height: 14px;
        border-radius: 3px;
        margin-right: 6px;
        vertical-align: middle;
    }
    
    .status-normal { background-color: #28a745; }   /* Green */
    .status-due { background-color: #ffc107; }      /* Orange */
    .status-highlight { background-color: #dc3545; } /* Red */
    
    
    .report-uploaded {
        background-color: #d4edda !important;
    }
    .highlight {
        background-color: #c0c0c0 !important;
        position: relative;
    }
    .highlight::after {
        content: "Return Bill";  
        color: red;
        font-weight: bold;
        position: absolute;
        top: 50%; 
        left: 50%; 
        transform: translate(-50%, -50%);
    }
    
</style>

<div class="content-wrapper">
  <div class="container-full">
    <div class="content-header">
        <a href="#" onclick="history.back()"><i class="fa fa-arrow-left"></i> Back</a>
    </div>
    <section class="content1 m-3">
      <div class="box">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <div class="status-boxes">
                <span class="status-cube status-normal"></span> Report Uploaded &nbsp;&nbsp;
                <span class="status-cube status-due"></span> Report Pending &nbsp;&nbsp;
                <span class="status-cube status-highlight"></span> Cancel
            </div>
            <div class="fw-bold" style="font-size: 18px;">
                <i class="fa-solid fa-clipboard-list me-1"></i> Cardiology Report
            </div>
        </div>
        <div class="box-body">
          <form id="searchForm" method="POST">
            <div class="row">
              <div class="col-md-3 custom-date">
                    <div class="gmail-input">
                        <input type="text" id="from" placeholder="" readonly>
                        <label>From date</label>
                    </div>
                </div>
                <div class="col-md-3 custom-date">
                    <div class="gmail-input">
                        <input type="text" id="to" placeholder="" readonly>
                        <label>To date</label>
                    </div>
                </div>
              <div class="col-md-3 mt-4">
                <button type="submit" class="btn btn-md btn-primary" id="searchBtn">Search</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </section>
    <section class="content">
      <div class="box">
        <div class="box-body">
          <div class="table-responsive">
            <table id="example" class="table table-hover display nowrap margin-top-10 w-p100">
              <thead>
                <tr>
                    <th>Reg. No.</th>
                    <th>Bill No</th>
                    <th>Bill Date</th>
                    <th>Name</th>
                    <th>Gender</th>
                    <th>Test</th>
                    <th>Doctor</th>
                    <th>Action</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
        </div>
      </div>
    </section>
  </div>
</div>
<?php include('footer.php'); ?>


<script>
flatpickr("#from", {
    dateFormat: "Y-m-d",
    maxDate: "today",
    allowInput: false
});

flatpickr("#to", {
    dateFormat: "Y-m-d",
    maxDate: "today",
    allowInput: false
});
</script>


<script>
$(document).ready(function () {

    if ($.fn.dataTable.isDataTable('#example')) {
        $('#example').DataTable().clear().destroy();
    }

    var table = $('#example').DataTable({
        ajax: {
            url: "load/ajax_fetch_cardiology.php",
            type: "POST",
             data: function (d) {
                let today = new Date().toISOString().split('T')[0];
            
                d.from = $('#from').val() || today;
                d.to   = $('#to').val()   || today;
            }
        },
        processing: true,
        serverSide: false,    
        responsive: false,  
        scrollX: true,
        scrollY: "60vh",      
        scrollCollapse: true,
        paging: true,
        pageLength: 25,
        order: [[1, "desc"]],
        columns: [
            { data: "rno" },
            { data: "billno" },
            { data: "billdate" },
            { data: "pname" },
            { data: "rsex" },
            { data: "servname" },
            { data: "rdocname" },
            { data: "action", orderable: false, searchable: false }
        ],
        rowCallback: function(row, data) {
            if (data.DT_RowClass) {
                $(row).addClass(data.DT_RowClass);
            }
        },
        language: {
            emptyTable: "No data found for selected date range."
        },
        drawCallback: function() {
            $('[data-bs-toggle="dropdown"]').dropdown();
        }
    });

    $('#searchForm').on('submit', function (e) {
        e.preventDefault();
        table.ajax.reload(null, true);
    });

});


</script>
