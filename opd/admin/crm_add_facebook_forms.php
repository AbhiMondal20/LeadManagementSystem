<?php
session_start();
date_default_timezone_set("Asia/Kolkata");

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../login';</script>";
    exit;
}
include 'header.php';
checkPageAccess($conn, 'crm_facebook_forms', 'add');
$clinicId = intval($_SESSION['clinicId'] ?? 0);
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$editData = [];
$fieldMappings = [];

if ($id > 0) {
    $q = mysqli_query($cmrleads,"
        SELECT * FROM crm_facebook_forms
        WHERE id='$id' AND clinic_id='$clinicId'
    ");
    $editData = mysqli_fetch_assoc($q);

    $f = mysqli_query($cmrleads,"
        SELECT * FROM crm_facebook_form_fields
        WHERE form_master_id='$id'
    ");
    while ($r = mysqli_fetch_assoc($f)) {
        $fieldMappings[] = $r;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    if (
        empty($_POST['lead_name']) ||
        empty($_POST['facebook_page_id']) ||
        empty($_POST['facebook_form_id']) ||
        empty($_POST['fetch_leads_after']) ||
        empty($_POST['campaign']) ||
        empty($_POST['medium']) ||
        empty($_POST['source_name']) ||
        empty($_POST['crm_field'])
    ) {
        echo "<script>
            Swal.fire('Error','All required fields are mandatory','error');
        </script>";
    } else {

        $lead_name        = mysqli_real_escape_string($cmrleads, $_POST['lead_name']);
        $facebook_page_id = mysqli_real_escape_string($cmrleads, $_POST['facebook_page_id']);
        $facebook_form_id = mysqli_real_escape_string($cmrleads, $_POST['facebook_form_id']);
        $fetch_leads_after = mysqli_real_escape_string($cmrleads, $_POST['fetch_leads_after']);
        $campaign         = mysqli_real_escape_string($cmrleads, $_POST['campaign']);
        $medium           = mysqli_real_escape_string($cmrleads, $_POST['medium']);
        $source_name      = mysqli_real_escape_string($cmrleads, $_POST['source_name']);
        $salesperson      = json_encode($_POST['salesperson'] ?? []);
        $created_by       = mysqli_real_escape_string($cmrleads, $_SESSION['username']);
        if ($id > 0) {
            mysqli_query($cmrleads,"
                UPDATE crm_facebook_forms SET
                    lead_name='$lead_name',
                    facebook_page_id='$facebook_page_id',
                    facebook_form_id='$facebook_form_id',
                    fetch_leads_after='$fetch_leads_after',
                    campaign='$campaign',
                    medium='$medium',
                    source_name='$source_name',
                    salesperson='$salesperson'
                WHERE id='$id' AND clinic_id='$clinicId'
            ");
            mysqli_query($cmrleads,"
                DELETE FROM crm_facebook_form_fields
                WHERE form_master_id='$id'
            ");

            $formMasterId = $id;
            $successMsg = "Facebook Form Mapping updated successfully";

        } else {
            mysqli_query($cmrleads,"
                INSERT INTO crm_facebook_forms
                (clinic_id, lead_name, facebook_page_id, facebook_form_id, fetch_leads_after,
                 campaign, medium, source_name, salesperson, created_by)
                VALUES (
                    '$clinicId','$lead_name','$facebook_page_id','$facebook_form_id', '$fetch_leads_after',
                    '$campaign','$medium','$source_name','$salesperson','$created_by'
                )
            ");
            
            $formMasterId = mysqli_insert_id($cmrleads);
            $successMsg = "Facebook Form Mapping saved successfully";
        }

        foreach ($_POST['crm_field'] as $i => $crmField) {

            $form_field = mysqli_real_escape_string($cmrleads, $_POST['form_field_name'][$i]);
            $fb_field   = mysqli_real_escape_string($cmrleads, $_POST['facebook_field'][$i]);
            $crm_field  = mysqli_real_escape_string($cmrleads, $crmField);

            mysqli_query($cmrleads,"
                INSERT INTO crm_facebook_form_fields
                (form_master_id, form_field_name, facebook_field, crm_field)
                VALUES ('$formMasterId','$form_field','$fb_field','$crm_field')
            ");
        }

        echo "<script>
            Swal.fire(
                'Success!',
                '$successMsg',
                'success'
            ).then(function(){
                window.location.href = 'crm_facebook_forms';
            });
        </script>";
        exit;
    }
}
?>

<div class="content-wrapper">
    <div class="container-full">
        <div class="content-header">
            <a href="#" onclick="history.back()"><i class="fa fa-arrow-left"></i> Back</a>
        </div>

        <section class="content">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <i class="fa-solid fa-list me-1"></i> Facebook Forms – Field Mapping
                </div>

                <div class="box-body">
                    <form method="POST">

                        <div class="row">
                            <div class="col-md-3">
                                <label>Name *</label>
                                <input type="text" name="lead_name" class="form-control"
                                    value="<?= $editData['lead_name'] ?? '' ?>" required>
                            </div>

                            <div class="col-md-3">
                                <label>Facebook Page *</label>
                                <select name="facebook_page_id" class="form-control" required>
                                    <option value="">Select Page</option>
                                    <?php
                                        $res = mysqli_query($cmrleads,"
                                        SELECT page_label, page_id FROM crm_source_master
                                        WHERE clinic_id='$clinicId' AND platform='Facebook'");
                                        while ($row = mysqli_fetch_assoc($res)) {
                                        $sel = (($editData['facebook_page_id'] ?? '') == $row['page_id']) ? 'selected' : '';
                                        echo "<option value='{$row['page_id']}' $sel>
                                        {$row['page_label']} ({$row['page_id']})
                                        </option>";
                                        }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label>Form ID *</label>
                                <input type="text" name="facebook_form_id" class="form-control"
                                    value="<?= $editData['facebook_form_id'] ?? '' ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label>Fetch Leads After *</label>
                                <input type="datetime-local" name="fetch_leads_after" class="form-control"
                                    value="<?= $editData['fetch_leads_after'] ?? '' ?>" required>
                            </div>

                            <div class="col-md-3">
                                <label>Salesperson</label>
                                <select class="form-control select2" multiple name="salesperson[]">
                                    <?php
                                        $salesArr = json_decode($editData['salesperson'] ?? '[]', true);
                                        $q = mysqli_query($cmrleads,"
                                        SELECT name FROM res_users
                                        WHERE clinic_id='$clinicId' AND role='sales'");
                                        while ($r = mysqli_fetch_assoc($q)) {
                                        $sel = in_array($r['name'], $salesArr) ? 'selected' : '';
                                        echo "<option value='{$r['name']}' $sel>{$r['name']}</option>";
                                        }
                                    ?>
                                </select>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-4">
                                <label>Campaign</label>
                                <input type="text" name="campaign" class="form-control"
                                    value="<?= $editData['campaign'] ?? '' ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label>Medium</label>
                                <input type="text" name="medium" class="form-control"
                                    value="<?= $editData['medium'] ?? '' ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label>Source</label>
                                <select name="source_name" class="form-control" required>
                                    <option value="">Select Source</option>
                                    <?php
                                        $res = mysqli_query($cmrleads,"
                                        SELECT source_name FROM crm_source_master WHERE clinic_id='$clinicId'");
                                        while ($row = mysqli_fetch_assoc($res)) {
                                        $sel = (($editData['source_name'] ?? '') == $row['source_name']) ? 'selected' : '';
                                        echo "<option value='{$row['source_name']}' $sel>{$row['source_name']}</option>";
                                        }
                                    ?>
                                </select>
                            </div>
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-md-3"><input type="text" id="form_field_name" class="form-control"
                                    placeholder="Form Field"></div>
                            <div class="col-md-3"><input type="text" id="fb_field" class="form-control"
                                    placeholder="Facebook Field"></div>
                            <div class="col-md-3">
                                <select id="crm_field" class="form-control">
                                    <option value="">Select CRM Field</option>
                                    <option value="contact_name">Contact Name</option>
                                    <option value="mobile">Mobile</option>
                                    <option value="email_from">Email</option>
                                    <option value="city">City</option>
                                    <option value="state_id">State</option>
                                    <option value="zip">Pincode</option>
                                    <option value="street">Address</option>
                                    <option value="facebook_lead_id">Facebook Lead ID</option>
                                    <option value="facebook_ad_id">Facebook Ad ID</option>
                                    <option value="facebook_campaign_id">Facebook Campaign ID</option>
                                    <option value="description">Description</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="button" id="addMapping" class="btn btn-primary">Add</button>
                            </div>
                        </div>

                        <table class="table table-bordered mt-3">
                            <thead>
                                <tr>
                                    <th>Form Field</th>
                                    <th>Facebook Field</th>
                                    <th>CRM Field</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="mappingTable"></tbody>
                        </table>

                        <div class="text-center">
                            <button type="submit" name="save" class="btn btn-success px-5">
                                <?= $id > 0 ? 'UPDATE MAPPING' : 'SAVE MAPPING' ?>
                            </button>
                        </div>

                    </form>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
$('#addMapping').click(function() {
    let f = $('#form_field_name').val().trim();
    let fb = $('#fb_field').val().trim();
    let c = $('#crm_field').val();
    let ct = $('#crm_field option:selected').text();
    if (!f || !fb || !c) {
        alert('All fields required');
        return;
    }
    $('#mappingTable').append(`
<tr>
<td>${f}<input type="hidden" name="form_field_name[]" value="${f}"></td>
<td>${fb}<input type="hidden" name="facebook_field[]" value="${fb}"></td>
<td>${ct}<input type="hidden" name="crm_field[]" value="${c}"></td>
<td><button type="button" class="btn btn-danger btn-sm removeRow">Delete</button></td>
</tr>`);
    $('#form_field_name,#fb_field').val('');
    $('#crm_field').val('');
});
$(document).on('click', '.removeRow', function() {
    $(this).closest('tr').remove();
});
</script>

<?php if (!empty($fieldMappings)) { ?>
<script>
<?php foreach ($fieldMappings as $m) { ?>
$('#mappingTable').append(`
<tr>
<td><?= $m['form_field_name'] ?><input type="hidden" name="form_field_name[]" value="<?= $m['form_field_name'] ?>"></td>
<td><?= $m['facebook_field'] ?><input type="hidden" name="facebook_field[]" value="<?= $m['facebook_field'] ?>"></td>
<td><?= $m['crm_field'] ?><input type="hidden" name="crm_field[]" value="<?= $m['crm_field'] ?>"></td>
<td><button type="button" class="btn btn-danger btn-sm removeRow">Delete</button></td>
</tr>`);
<?php } ?>
</script>
<?php } ?>

<?php include 'footer.php'; ?>