<?php
session_start();

if (!isset($_SESSION['login'])) {
echo "<script>location.href='../../login';</script>";
exit;
}

include('header.php');
checkPageAccess($conn, 'renew_subscription_entry', 'add');
$clinicId = intval($_SESSION['clinicId'] ?? 0);

$id = intval($_GET['id'] ?? 0);

/* ================= FETCH ================= */

$data=[];

if($id>0){

$stmt=$renewals->prepare("SELECT * FROM renew_subscription_entry WHERE id=? AND clinic_id=?");

$stmt->bind_param("ii",$id,$clinicId);

$stmt->execute();

$res=$stmt->get_result();

$data=$res->fetch_assoc();

}

/* ================= SAVE ================= */

if($_SERVER['REQUEST_METHOD']=="POST"){

$id=$_POST['id'];

$client_id=$_POST['client_id'];
$service_id=$_POST['service_id'];
$vendor_id=$_POST['vendor_id'];

$subscription_name=$_POST['subscription_name'];
$login_email=$_POST['login_email'];

$start_date=$_POST['start_date'];
$expiry_date=$_POST['expiry_date'];
$amount=$_POST['amount'];

if($id>0){

$stmt=$renewals->prepare("
UPDATE renew_subscription_entry SET
client_id=?,
clinic_id=?,
service_id=?,
vendor_id=?,
subscription_name=?,
login_email=?,
start_date=?,
expiry_date=?,
amount=?
WHERE id=? AND clinic_id=?
");

$stmt->bind_param("iiiissssdii",
$client_id,
$clinicId,
$service_id,
$vendor_id,
$subscription_name,
$login_email,
$start_date,
$expiry_date,
$amount,
$id,
$clinicId
);

$msg="Updated Successfully";

}else{

$stmt=$renewals->prepare("
INSERT INTO renew_subscription_entry
(
client_id,
clinic_id,
service_id,
vendor_id,
subscription_name,
login_email,
start_date,
expiry_date,
amount
)
VALUES (?,?,?,?,?,?,?,?,?)
");

$stmt->bind_param("iiiissssd",
$client_id,
$clinicId,
$service_id,
$vendor_id,
$subscription_name,
$login_email,
$start_date,
$expiry_date,
$amount
);

$msg="Added Successfully";

}

$stmt->execute();

echo "<script>
Swal.fire('Success','$msg','success').then(()=>{
window.location='renew_subscription_entry';
});
</script>";

}

/* ================= DROPDOWNS ================= */

$clients=mysqli_query($renewals,"SELECT id,client_name FROM renew_client_master WHERE status=1 AND clinic_id=$clinicId");

$services=mysqli_query($renewals,"SELECT id,service_name FROM renew_service_master WHERE status=1 AND clinic_id=$clinicId");

$vendors=mysqli_query($renewals,"SELECT id,vendor_name FROM renew_vendor_master WHERE status=1 AND clinic_id=$clinicId");

?>

<div class="content-wrapper">
<div class="container-full">

<div class="content-header">
<a href="renew_subscription_entry">
<i class="fa fa-arrow-left"></i> Back
</a>
</div>

<section class="content">

<div class="box">

<div class="card-header bg-primary text-white">
<?= $id>0 ? "Update Subscription" : "Add Subscription" ?>
</div>

<div class="box-body">

<form method="POST">

<input type="hidden" name="id" value="<?= $id ?>">

<div class="row">

<div class="col-md-6">
<label>Client</label>
<select name="client_id" class="form-control">

<?php while($c=mysqli_fetch_assoc($clients)){ ?>

<option value="<?= $c['id'] ?>"

<?= ($data['client_id']??'')==$c['id']?'selected':'' ?>

>

<?= $c['client_name'] ?>

</option>

<?php } ?>

</select>
</div>


<div class="col-md-6">
<label>Service</label>
<select name="service_id" class="form-control">

<?php while($s=mysqli_fetch_assoc($services)){ ?>

<option value="<?= $s['id'] ?>"

<?= ($data['service_id']??'')==$s['id']?'selected':'' ?>

>

<?= $s['service_name'] ?>

</option>

<?php } ?>

</select>
</div>


<div class="col-md-6">
<label>Vendor</label>

<select name="vendor_id" class="form-control">

<?php while($v=mysqli_fetch_assoc($vendors)){ ?>

<option value="<?= $v['id'] ?>"

<?= ($data['vendor_id']??'')==$v['id']?'selected':'' ?>

>

<?= $v['vendor_name'] ?>

</option>

<?php } ?>

</select>

</div>


<div class="col-md-6">
<label>Subscription Name</label>
<input type="text" name="subscription_name" class="form-control"
value="<?= $data['subscription_name']??'' ?>">
</div>

<div class="col-md-6">
<label>Login Email</label>
<input type="text" name="login_email" class="form-control"
value="<?= $data['login_email']??'' ?>">
</div>


<div class="col-md-6">
<label>Start Date</label>
<input type="date" name="start_date" class="form-control"
value="<?= $data['start_date']??'' ?>">
</div>

<div class="col-md-6">
<label>Expiry Date</label>
<input type="date" name="expiry_date" class="form-control"
value="<?= $data['expiry_date']??'' ?>">
</div>

<div class="col-md-6">
<label>Amount</label>
<input type="text" name="amount" class="form-control"
value="<?= $data['amount']??'' ?>">
</div>

</div>

<br>

<div class="text-center">

    <button class="btn btn-success">
    <?= $id>0 ? "Update" : "Save" ?>
    </button>

</div>

</form>

</div>
</div>

</section>

</div>
</div>

<?php include('footer.php'); ?>