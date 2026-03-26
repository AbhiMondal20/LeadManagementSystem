<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../../login");
    exit;
}

include('header.php');

$clinicId = intval($_SESSION['clinicId'] ?? 0);
$id       = (int)($_GET['id'] ?? 0);

/* =====================
   FETCH DATA (EDIT MODE)
===================== */
$data = [];

if ($id > 0) {
    $stmt = $cmrleads->prepare("
        SELECT *
        FROM crm_justdial_integration
        WHERE id = ? AND clinic_id = ?
        LIMIT 1
    ");
    $stmt->bind_param("ii", $id, $clinicId);
    $stmt->execute();
    $res  = $stmt->get_result();
    $data = $res->fetch_assoc() ?? [];
    $stmt->close();
}

/* =====================
   SAVE / UPDATE
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    function esc($v){
        global $cmrleads;
        return mysqli_real_escape_string($cmrleads, trim($v));
    }

    $id = (int)($_POST['id'] ?? 0);

    // BASIC
    $company_name = esc($_POST['company_name'] ?? '');
    $mobile       = esc($_POST['mobile'] ?? '');
    $email        = esc($_POST['email'] ?? '');
    $address      = esc($_POST['address'] ?? '');

    // JD API
    $jd_client_id   = esc($_POST['jd_client_id'] ?? '');
    $jd_api_key     = esc($_POST['jd_api_key'] ?? '');
    $jd_category_id = esc($_POST['jd_category_id'] ?? '');

    // FETCH
    $fetch_type     = esc($_POST['fetch_type'] ?? 'auto');
    $fetch_interval = (int)($_POST['fetch_interval'] ?? 30);
    $distance       = (int)($_POST['distance_filter'] ?? 0);
    $time_filter    = (int)($_POST['time_filter'] ?? 0);

    // ASSIGN
    $assign_to = (int)($_POST['assign_to'] ?? 0);
    $priority  = esc($_POST['priority'] ?? 'Medium');

    // NOTIFY
    $notify_sms      = (int)($_POST['notify_sms'] ?? 0);
    $notify_whatsapp = (int)($_POST['notify_whatsapp'] ?? 0);
    $notify_email    = (int)($_POST['notify_email'] ?? 0);

    // DUPLICATE
    $duplicate_check = esc($_POST['duplicate_check'] ?? 'mobile');
    $status          = (int)($_POST['status'] ?? 1);

    /* ========= UPDATE ========= */
    if ($id > 0) {

        $stmt = $cmrleads->prepare("
            UPDATE crm_justdial_integration SET
                company_name=?,
                mobile=?,
                email=?,
                address=?,
                jd_client_id=?,
                jd_api_key=?,
                jd_category_id=?,
                fetch_type=?,
                fetch_interval=?,
                distance_filter=?,
                time_filter=?,
                assign_to=?,
                priority=?,
                notify_sms=?,
                notify_whatsapp=?,
                notify_email=?,
                duplicate_check=?,
                status=?
            WHERE id=? AND clinic_id=?
        ");

        $stmt->bind_param(
            "ssssssssiiiisiiisiii",
            $company_name,
            $mobile,
            $email,
            $address,
            $jd_client_id,
            $jd_api_key,
            $jd_category_id,
            $fetch_type,
            $fetch_interval,
            $distance,
            $time_filter,
            $assign_to,
            $priority,
            $notify_sms,
            $notify_whatsapp,
            $notify_email,
            $duplicate_check,
            $status,
            $id,
            $clinicId
        );

        $msg = "Justdial Integration Updated Successfully";

    } 
    /* ========= INSERT ========= */
    else {

        $stmt = $cmrleads->prepare("
            INSERT INTO crm_justdial_integration
            (
                clinic_id, company_name, mobile, email, address,
                jd_client_id, jd_api_key, jd_category_id,
                fetch_type, fetch_interval, distance_filter, time_filter,
                assign_to, priority,
                notify_sms, notify_whatsapp, notify_email,
                duplicate_check, status
            )
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");

        $stmt->bind_param(
            "issssssssiiiisiiisi",
            $clinicId,
            $company_name,
            $mobile,
            $email,
            $address,
            $jd_client_id,
            $jd_api_key,
            $jd_category_id,
            $fetch_type,
            $fetch_interval,
            $distance,
            $time_filter,
            $assign_to,
            $priority,
            $notify_sms,
            $notify_whatsapp,
            $notify_email,
            $duplicate_check,
            $status
        );

        $msg = "Justdial Integration Added Successfully";
    }

    $stmt->execute();
    $stmt->close();

    echo "<script>
        Swal.fire('Success','$msg','success').then(()=>{
            window.location.href='crm_justdial_integration';
        });
    </script>";
    exit;
}
?>

<style>
.tab-btn.active{color:#fff;}
.jd-section{animation:fade .2s;}
@keyframes fade{from{opacity:0}to{opacity:1}}
</style>

<div class="content-wrapper">
<div class="container-full">

<div class="content-header">
    <a href="crm_justdial_integration"><i class="fa fa-arrow-left"></i> Back</a>
</div>

<section class="content">
<div class="box">
<div class="card-header bg-primary text-white">
    <i class="fa fa-plug"></i> Justdial Integration
</div>

<div class="box-body">

<div class="mb-3 d-flex gap-2 flex-wrap">
    <button type="button" class="btn btn-primary tab-btn active" data-target="companyInfo">Company Info</button>
    <button type="button" class="btn btn-outline-primary tab-btn" data-target="apiDetails">Justdial API</button>
    <button type="button" class="btn btn-outline-primary tab-btn" data-target="leadFetch">Lead Fetch</button>
    <button type="button" class="btn btn-outline-primary tab-btn" data-target="autoAssign">Auto Assignment</button>
    <button type="button" class="btn btn-outline-primary tab-btn" data-target="notification">Notification</button>
    <button type="button" class="btn btn-outline-primary tab-btn" data-target="duplicate">Duplicate Control</button>
</div>

<form method="POST">
<input type="hidden" name="id" value="<?= $id ?>">

<div class="jd-section" id="companyInfo">
    <input class="form-control mb-2" name="company_name" placeholder="Company Name" value="<?= $data['company_name'] ?? '' ?>" required>
    <input class="form-control mb-2" name="mobile" placeholder="Mobile" value="<?= $data['mobile'] ?? '' ?>" required>
    <input class="form-control mb-2" name="email" placeholder="Email" value="<?= $data['email'] ?? '' ?>">
    <textarea class="form-control" name="address" placeholder="Address"><?= $data['address'] ?? '' ?></textarea>
</div>

<!-- API -->
<div class="jd-section d-none" id="apiDetails">
    <input class="form-control mb-2" name="jd_client_id" placeholder="Client ID" value="<?= $data['jd_client_id'] ?? '' ?>">
    <input class="form-control mb-2" name="jd_api_key" placeholder="API Key" value="<?= $data['jd_api_key'] ?? '' ?>">
    <input class="form-control" name="jd_category_id" placeholder="Category ID" value="<?= $data['jd_category_id'] ?? '' ?>">
</div>

<!-- FETCH -->
<div class="jd-section d-none" id="leadFetch">
    <input class="form-control mb-2" name="fetch_interval" type="number" placeholder="Fetch Interval" value="<?= $data['fetch_interval'] ?? 30 ?>">
    <input class="form-control mb-2" name="distance_filter" type="number" placeholder="Distance KM" value="<?= $data['distance_filter'] ?? 0 ?>">
    <input class="form-control" name="time_filter" type="number" placeholder="Time Filter" value="<?= $data['time_filter'] ?? 0 ?>">
</div>

<!-- ASSIGN -->
<div class="jd-section d-none" id="autoAssign">
    <select class="form-control mb-2" name="priority">
        <option <?= (($data['priority'] ?? '')=='High')?'selected':'' ?>>High</option>
        <option <?= (($data['priority'] ?? '')=='Medium')?'selected':'' ?>>Medium</option>
        <option <?= (($data['priority'] ?? '')=='Low')?'selected':'' ?>>Low</option>
    </select>
</div>

<!-- NOTIFY -->
<div class="jd-section d-none" id="notification">
    <label><input type="checkbox" name="notify_sms" value="1" <?= !empty($data['notify_sms'])?'checked':'' ?>> SMS</label><br>
    <label><input type="checkbox" name="notify_whatsapp" value="1" <?= !empty($data['notify_whatsapp'])?'checked':'' ?>> WhatsApp</label><br>
    <label><input type="checkbox" name="notify_email" value="1" <?= !empty($data['notify_email'])?'checked':'' ?>> Email</label>
</div>

<!-- DUPLICATE -->
<div class="jd-section d-none" id="duplicate">
    <select class="form-control mb-2" name="duplicate_check">
        <option value="mobile" <?= (($data['duplicate_check'] ?? '')=='mobile')?'selected':'' ?>>Mobile</option>
        <option value="email" <?= (($data['duplicate_check'] ?? '')=='email')?'selected':'' ?>>Email</option>
        <option value="jd_id" <?= (($data['duplicate_check'] ?? '')=='jd_id')?'selected':'' ?>>JD ID</option>
    </select>

    <select class="form-control" name="status">
        <option value="1" <?= (($data['status'] ?? 1)==1)?'selected':'' ?>>Active</option>
        <option value="0" <?= (($data['status'] ?? '')==0)?'selected':'' ?>>Inactive</option>
    </select>
</div>

<div class="text-center mt-4">
    <button class="btn btn-success px-5"><?= $id ? 'UPDATE' : 'SAVE' ?></button>
</div>

</form>

</div>
</div>
</section>

</div>
</div>

<script>
$('.tab-btn').click(function(){
    $('.tab-btn').removeClass('btn-primary active').addClass('btn-outline-primary');
    $(this).addClass('btn-primary active');
    $('.jd-section').addClass('d-none');
    $('#'+$(this).data('target')).removeClass('d-none');
});
</script>

<?php include('footer.php'); ?>
