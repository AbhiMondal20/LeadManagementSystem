<?php session_start();
if (isset($_SESSION["login"]) && $_SESSION["login"] == true) {
    $login_username = $_SESSION["username"];
} else {
    echo "<script>location.href='../../index';</script>";
}
include "header.php";
checkPageAccess($conn, 'bill_return', 'add');
?><div class="content-wrapper">
    <div class="container-full">
        <div class="content-header">
            <a href="#" onclick="history.back()"><i class="fa fa-arrow-left"></i> Back</a>
        </div>
        <?php
$billno = "";
$rno = "";
$opid = "";
$phone = "";
$rdocname = "";
$pname = "";
$totalAdj = "";
$clinic_id = "";


if (isset($_POST["search"])) {
    $billno = $_POST["billno"];
    $sqlMain = "SELECT rno, pname, phone, rdocname, billno, billdate, totalPrice, totalAdj, discount, billAmount, paidAmount, balance, status, uname, opid, returnStatus, clinic_id 
                FROM billingdetails 
                WHERE billno = '$billno'";
    $stmt = mysqli_query($conn, $sqlMain);
    if ($stmt === false) {
        die(print_r(mysqli_error($conn), true));
    }
    if (mysqli_num_rows($stmt)) {
        $row = mysqli_fetch_array($stmt, MYSQLI_ASSOC);
        $rno = $row["rno"];
        $opid = $row["opid"];
        $pname = $row["pname"];
        $phone = $row["phone"];
        $rdocname = $row["rdocname"];
        $billdate1 = $row["billdate"];
        $totalPrice = $row["totalPrice"];
        $totalAdj = $row["totalAdj"];
        $discount = $row["discount"];
        $billAmount = $row["billAmount"];
        $paidAmount = $row["paidAmount"];
        $balance = $row["balance"];
        $returnStatus = $row["returnStatus"];
        $clinic_id = !empty($row['clinic_id']) ? $row['clinic_id'] : "8";
        if ($returnStatus == 1) {
                   echo "<script>
                Swal.fire('WARNING','This bill has already been returned.','warning')
                .then(()=>{location='bill_return';});
              </script>";
        }
        if ($balance != null && $balance != 0) {
              echo "<script>
                Swal.fire('WARNING','Balance is pending. Please clear the bill.','warning')
                .then(()=>{location='bill_return';});
              </script>";
        }
    } else {
        echo "<script>
                Swal.fire('ERROR','No records found for the specified bill number.','error')
                .then(()=>{location='bill_return';});
              </script>";
    }
}
?>

        <section class="content1 m-4">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <i class="fa-solid fa-clipboard-list me-1"></i> Bill Return
                </div>

                <div class="box-body">
                    <form action="" method="POST">
                        
                        <div class="row">
                            
                            <div class="col-md-3">
                                <div class="form-group">
                                    <h5>Bill No: <span class="text-danger">*</span></h5>
                                    <div class="controls"><input class="form-control" name="billno"
                                            value="<?php echo $billno; ?>"
                                            data-validation-required-message="This field is required" required></div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-4">
                                <div class="form-group mt-4">
                                    <h5><span class="text-danger"></span></h5>
                                    <div class="controls"><button class="btn btn-primary" type="submit"
                                            name="search">Search</button></div>
                                </div>
                            </div>
                    </form>
                </div>
            </div>
        </section>
        <section class="content">
            <div class="box">
                <div class="box-body">
                    <div class="row">
                        <form action="" method="POST" novalidate>
                            <div class="col-lg-12">
                                <input type="hidden" class="form-control" name="clinic_id" value="<?php echo $clinic_id; ?>">
                                <input type="hidden" class="form-control" name="rdocname" value="<?php echo $rdocname; ?>">
                                <div class="row">
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <h5>Reg. No. <span class="text-danger">*</span></h5>
                                            <div class="controls"><input class="form-control" name="rno"
                                                    placeholder="Reg. No" value="<?php echo $rno; ?>"
                                                    data-validation-required-message="This field is required" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <h5>OP ID <span class="text-danger">*</span></h5>
                                            <div class="controls"><input class="form-control" name="opid"
                                                    placeholder="OP Id" value="<?php echo $opid; ?>"
                                                    data-validation-required-message="This field is required" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <div class="controls">
                                                <h5>First Name <span class="text-danger">*</span></h5><input
                                                    class="form-control" name="pname" value="<?php echo $pname; ?>"
                                                    data-validation-required-message="This field is required" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <h5>Bill Date <span class="text-danger">*</span></h5>
                                            <div class="controls"><input class="form-control" name="billdate" value="<?php echo date(
    "Y-m-d"
); ?>" data-validation-required-message="This field is required" required type="date"></div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <div class="controls">
                                                <h5>Phone <span class="text-danger">*</span></h5><input
                                                    class="form-control" name="phone" value="<?php echo $phone; ?>"
                                                    data-validation-required-message="This field is required" required>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-lg-4">
                                        <div class="form-group premium-select-group">
                                            <label class="mt-2">Services <span class="text-danger">*</span></label>
                                            <div class="premium-select-box">
                                                <!-- ID unified to servname -->
                                                <input type="text" id="servname" name="servname"
                                                    class="form-control premium-select-input"
                                                    placeholder="Search or Select Service" autocomplete="off">

                                                <div class="premium-select-dropdown" id="serviceDropdown"
                                                    style="display:none; position: absolute; z-index: 1000; background: #fff; width: 100%; max-height: 240px; overflow-y:auto; border: 1px solid #ddd;">
                                                    <?php
                    $sql = "SELECT b.servname FROM billing AS b
                    LEFT JOIN returnbilling AS rb ON b.billno = rb.billno AND b.servname = rb.servname
                    WHERE b.billno = '$billno'
                    AND rb.billno IS NULL";
                    $res = mysqli_query($conn, $sql);
                    if ($res) {
                        while ($r = mysqli_fetch_assoc($res)) {
                            echo "<div class='premium-option' style='padding:6px; cursor:pointer;'>".htmlspecialchars($r['servname'])."</div>";
                        }
                    }
                    ?>
                                                </div>
                                            </div>
                                        </div>
                                        </datalist>
                                    </div>
                                    <div class="col-lg-4">
                                        <label for="Price">Price</label>
                                        <input class="form-control servrate" required id="servrate" readonly>

                                    </div>
                                    <div class="col-lg-4"><label for="add"></label> <button
                                            class="btn btn-primary addBtn btn-md mt-4" type="button" id="addBtn"
                                            tabindex="2">Add</button></div>
                                </div>
                                <table
                                    class="dataTable display margin-top-10 nowrap table table-bordered table-hover w-p100">
                                    <thead>
                                        <tr>
                                            <th>Services</th>
                                            <th>Price</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="2">Total Amount:</td>
                                            <td><input class="form-control" name="totalPrice" placeholder="TOTAL Amount"
                                                    id="totalPrice" required></td>
                                        </tr>
                                        <tr>
                                            <td colspan="2">Total Adjusted:</td>
                                            <td><input class="form-control" name="totalAdj" placeholder="Total Adjusted"
                                                    id="totalAdj" value="<?php echo $totalAdj; ?>"></td>
                                        </tr>
                                        <tr style="display:none">
                                            <td colspan="2">GST %:</td>
                                            <td><input class="form-control" name="gst" placeholder="GST %" id="gst">
                                            </td>
                                        </tr>
                                        <tr style="display:none">
                                            <td colspan="2">Bill No:</td>
                                            <td><input class="form-control" name="billno" placeholder="Bill No"
                                                    value="<?php echo $billno; ?>"></td>
                                        </tr>
                                        <tr>
                                            <td colspan="2">Bill Amount:</td>
                                            <td><input class="form-control" name="billAmount" placeholder="Bill Amount"
                                                    id="billAmount"></td>
                                        </tr>
                                        <tr>
                                            <td colspan="2">Return Amount:</td>
                                            <td><input class="form-control" name="paidAmount"
                                                    placeholder="Return Amount" id="paidAmount"></td>
                                        </tr>
                                        <tr>
                                            <td colspan="2">Balance:</td>
                                            <td><input class="form-control" name="balance" placeholder="Balance"
                                                    id="balance"></td>
                                        </tr>
                                        <tr>
                                            <td colspan="2">Remark:</td>
                                            <td><input class="form-control" name="status" list="statuslist"><datalist
                                                    id="statuslist">
                                                    <option value="Refunds">Refunds</option>
                                                </datalist></td>
                                        </tr>
                                        <tr style="display:none">
                                            <td><input  class="form-control" name="username" placeholder="Balance"
                                                    value="<?php echo $login_username; ?>"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <center>
                                <div class="text-xs-right"><button class="btn btn-info" type="submit"
                                        name="billSave">SAVE</button></div>
                            </center>
                        </form>
                    </div>
                </div>
            </div>
    </div>
</div>



<script>
/* Service dropdown / selection handling (uses unified id 'servname') */
const serviceInput = document.getElementById("servname");
const serviceDropdown = document.getElementById("serviceDropdown");

// Show dropdown on click
serviceInput.addEventListener("click", (e) => {
    serviceDropdown.style.display = "block";
});

// Filter dropdown on typing
serviceInput.addEventListener("input", () => {
    serviceDropdown.style.display = "block";
    let filter = serviceInput.value.toLowerCase();

    for (let opt of serviceDropdown.getElementsByClassName("premium-option")) {
        opt.style.display = opt.textContent.toLowerCase().includes(filter) ? "" : "none";
    }
});

// Hide dropdown if clicked outside
document.addEventListener("click", e => {
    if (!serviceInput.contains(e.target) && !serviceDropdown.contains(e.target)) {
        serviceDropdown.style.display = "none";
    }
});

// Attach click handlers to dropdown options
for (let opt of serviceDropdown.getElementsByClassName("premium-option")) {
    opt.onclick = function() {
        serviceInput.value = this.textContent.trim();
        serviceDropdown.style.display = "none";

        // Auto Fetch Price
        getServname(this.textContent.trim());
    }
}
</script>



<script>
$(document).on("keydown", ".service-entry input", function(e) {
    if (9 === (e.keyCode || e.which)) {
        var n = $(this).closest(".service-entry").find("input");
        n.index(this) === n.length - 1 && (e.preventDefault(), $(this).closest(".service-entry").find(".addBtn")
            .focus())
    }
}), $(document).on("click", ".addBtn", function() {
    var e = $(this).closest(".service-entry").clone();
    console.log("Before clearing:", e.find(".servname").val()), e.find(".servname").val(""), e.find(".servrate")
        .val(""), console.log("After clearing:", e.find(".servname").val()), $("#servname").append(e), e.find(
            ".servname").focus()
})
</script>
<script>
const tbodyEl = document.querySelector("tbody");
const tableEl = document.querySelector("table");
const addBtn = document.getElementById("addBtn");
const totalPriceEl = document.getElementById("totalPrice");
const totalAdjEl = document.getElementById("totalAdj");
const gstEl = document.getElementById("gst");
const billAmountEl = document.getElementById("billAmount");
const paidAmountEl = document.getElementById("paidAmount");
const balanceEl = document.getElementById("balance");
let prices = [];


function calculateTotalPrice() {
    let totalPrice = 0;
    prices.forEach(price => {
        totalPrice += parseFloat(price) || 0;
    });

    const totalAdj = parseFloat(totalAdjEl.value) || 0;
    const gst = parseFloat(gstEl.value) || 0;


    const adjustedTotalPrice = totalPrice - totalAdj;
    const billAmount = adjustedTotalPrice + (adjustedTotalPrice * gst / 100);
    const balance = billAmount - (parseFloat(paidAmountEl.value) || 0);

    totalPriceEl.value = totalPrice.toFixed(2);
    billAmountEl.value = billAmount.toFixed(2);
    balanceEl.value = balance.toFixed(2);

}
const inputs = document.querySelectorAll("#totalPrice, #totalAdj, #gst, #paidAmount");
inputs.forEach(input => {
    input.addEventListener("input", calculateTotalPrice);
});
calculateTotalPrice();

function onAddRow() {
    const servrate = document.getElementById("servrate").value.replace(/,/g, '');
    const servname = document.getElementById("servname").value;

    // Input validation: Check if servname or servrate is invalid
    if (!servname || !servrate || servrate === "0" || servrate === "Price not available") {
        swal({
            title: 'Invalid service name or price!',
            icon: 'warning',
            button: 'OK',
        });
        return;
    }

    const tbody = document.querySelector("tbody");
    if (!tbody) {
        console.error("Table body not found!");
        return;
    }

    const rows = tbody.querySelectorAll("tr");
    if (rows.length === 0) {
        console.log("No rows found in table body!");
    }

    // Get all existing services in the table
    const existingServices = Array.from(rows).map(row => {
        const input = row.querySelector("td:first-child input");
        return input ? input.value.toLowerCase() : null; // Convert to lowercase
    });

    // Check if service already exists (also convert new servname to lowercase)
    if (existingServices.includes(servname.toLowerCase())) {
        swal({
            title: 'Service already added!',
            icon: 'warning',
            button: 'OK',
        }).then(() => {
            // Clear the input fields for service name and service rate
            document.getElementById("servname").value = '';
            document.getElementById("servrate").value = '';
        });
        return;
    }

    // Add the new row to the table if validation passes
    const newRow = `
    <tr>
        <td><input class="form-control" type="text" value="${servname}" readonly name="servnames[]"></td>
        <td><input class="form-control" type="text" value="${servrate}" readonly name="servrates[]"></td>
        <td><button class="deleteBtn btn-primary btn-md">Delete</button></td>
    </tr>
    `;
    tbodyEl.innerHTML += newRow;
    prices.push(parseFloat(servrate));
    calculateTotalPrice();

    // Clear the input fields for the next entry
    document.getElementById("servname").value = '';
    document.getElementById("servrate").value = '';
}

function onDeleteRow(e) {
    if (!e.target.classList.contains("deleteBtn")) {
        return;
    }
    const btn = e.target;
    const row = btn.closest("tr");
    const rowIndex = Array.from(row.parentNode.children).indexOf(row);
    prices.splice(rowIndex, 1);
    row.remove();
    calculateTotalPrice();
}

addBtn.addEventListener("click", onAddRow);
tableEl.addEventListener("click", onDeleteRow);
</script>
<script>
let debounceTimeout;

function delayedGetServname(servname) {
    clearTimeout(debounceTimeout);
    debounceTimeout = setTimeout(function() {
        getServname(servname);
    }, 100);
}

function getServname(servname) {
    if (servname === "") {
        $("#servrate").val("");
        return;
    }

    $.ajax({
        url: "load/fetch_price.php",
        type: "POST",
        data: {
            servname: servname
        },
        dataType: "json",
        success: function(data) {
            if (data.length > 0) {
                $("#servrate").val(data[0].servrate);
            } else {
                $("#servrate").val("");
            }
        },
        error: function(xhr, status, error) {
            console.error(xhr.responseText);
        }
    });
}
</script>
<script>
document.getElementById("addBtn").addEventListener("click", function() {
    document.getElementById("servname").value = "", document.getElementById("servname").focus()
})
</script>




<?php
    if (isset($_POST["billSave"])) {
        $rno = $conn->real_escape_string($_POST["rno"]);
        $opid = $conn->real_escape_string($_POST["opid"]);
        $pname = $conn->real_escape_string($_POST["pname"]);
        $phone = $conn->real_escape_string($_POST["phone"]);
        $rdocname = $conn->real_escape_string($_POST["rdocname"]);
        $billno = $conn->real_escape_string($_POST["billno"]);
        $billdate = $conn->real_escape_string($_POST["billdate"]);
        $totalPrice = $conn->real_escape_string($_POST["totalPrice"]);
        $totalAdj = $conn->real_escape_string($_POST["totalAdj"]);
        $billAmount = $conn->real_escape_string($_POST["billAmount"]);
        $balance = $conn->real_escape_string($_POST["balance"]);
        $ptCategory = $conn->real_escape_string($_POST["catemaster"] ?? "");
        $status = $conn->real_escape_string($_POST["status"]);
        $username = $conn->real_escape_string($_POST["username"]);
        $clinic_id = $conn->real_escape_string($_POST['clinic_id']);
        $addedDate = date('Y-m-d: H:i:s');
        if (empty($_POST["paidAmount"])) {
            
         echo "<script>Swal.fire('Error','Paid amount is required!','error');</script>";
            return;
        }
        $paidAmount = $conn->real_escape_string($_POST["paidAmount"]);
        $sql = "INSERT INTO returnbillingdetails (rno, opid, pname, phone, rdocname, billno, billdate, totalPrice, totalAdj, billAmount, paidAmount, balance, clinic_id, status, addedBy, addedDate)
            VALUES ('$rno', '$opid', '$pname', '$phone', '$rdocname', '$billno', '$billdate', '$totalPrice', '$totalAdj', '$billAmount', '$paidAmount', '$balance', '$clinic_id', '$status', '$username', '$addedDate')";
        $res = mysqli_query($conn, $sql);
        if ($res) {
            $processedServnames = [];
            foreach ($_POST["servnames"] as $i => $servnames) {
                if (isset($processedServnames[$servnames])) {
                    continue;
                }
                $processedServnames[$servnames] = true;
                $servnames = $conn->real_escape_string($servnames);
                $servrates = $conn->real_escape_string($_POST["servrates"][$i]);
                $sql = "INSERT INTO returnbilling (rno, opid, pname, billno, billdate, rdocname, servname, servrate, clinic_id, addedBy, addedDate)
                    VALUES ('$rno', '$opid', '$pname', '$billno', '$billdate', '$rdocname', '$servnames', '$servrates', '$clinic_id', '$username', '$addedDate')";
                $res = mysqli_query($conn, $sql);
                if ($res) {
                    $logAction = "Return Billing Details Added";
                    $logDesc = "Return billing details added for Bill No: {$billno}, OPID: {$opid}, RNO: {$rno}, by user {$username}";
                    logActivity($conn, $logAction, $logDesc);
                    $returnStatus = "1";
                    $sql = "UPDATE `billingdetails` SET `returnStatus`='$returnStatus' WHERE opid = '$opid' AND rno = '$rno' AND billno = '$billno'";
                    $res = mysqli_query($conn, $sql);
                    if ($res) {

                     echo "<script>
                Swal.fire('Success','Saved Successfully','success')
                .then(()=>{location='bill_return';});
              </script>";
                    }
                } else {
                    echo "Error: " . mysqli_error($conn);
                }
            }
        } else {
            echo "Error: " . mysqli_error($conn);
        }
    }
    include "footer.php";
     ?>