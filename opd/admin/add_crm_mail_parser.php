<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../../index");
    exit;
}
include("header.php");
checkPageAccess($conn, 'crm_mail_parser', 'add');

$edit_id = $_GET['id'] ?? '';
$source = [
    'source_name'=>'',
    'platform'=>'gmail',
    'api_key'=>'',
    'endpoint_url'=>'',
    'status'=>1
];

if($edit_id){
    $stmt = $cmrleads->prepare("SELECT * FROM crm_mail_parser WHERE id=?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $source = $stmt->get_result()->fetch_assoc();
}

if($_SERVER['REQUEST_METHOD']=='POST'){
    $source_name = $_POST['source_name'];
    $platform    = $_POST['platform'];
    $api_key     = $_POST['api_key'];
    $endpoint    = $_POST['endpoint_url'];
    $status      = $_POST['status'];
    
    if($edit_id){
        $stmt = $cmrleads->prepare("UPDATE crm_mail_parser SET source_name=?, platform=?, api_key=?, endpoint_url=?, status=? WHERE id=?");
        $stmt->bind_param("ssssii", $source_name, $platform, $api_key, $endpoint, $status, $edit_id);
    }else{
        $stmt = $cmrleads->prepare("INSERT INTO crm_mail_parser (clinic_id, source_name, platform, api_key, endpoint_url, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssi", $_SESSION['clinicId'], $source_name, $platform, $api_key, $endpoint, $status);
    }
    if($stmt->execute()){
        echo "<script>alert('Saved Successfully'); window.location.href='crm_mail_parser';</script>";
        exit;
    }else{
        echo "Error: ".$stmt->error;
    }
}
?>

<!-- CONTENT WRAPPER -->
<div class="content-wrapper">
    <div class="container-full">

        <!-- PAGE HEADER -->
        <div class="content-header">
            <div class="content-header">
                <a href="#" onclick="history.back()"><i class="fa fa-arrow-left"></i> Back</a>
            </div>
        </div>

        <!-- FORM -->
        <section class="content">
            <div class="row">
                <div class="box">
                    <div class="card-header bg-primary text-white">
                        <i class="fa-solid fa-clipboard-list me-1"></i>
                       <?= $id > 0 ? "Edit CRM Source" : "Add New CRM Source" ?>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <!-- Source Name -->
                            <div class="form-group mb-3">
                                <label>Source Name <span class="text-danger">*</span></label>
                                <input type="text" 
                                       name="source_name" 
                                       class="form-control" 
                                       value="<?= htmlspecialchars($source['source_name']) ?>" 
                                       required>
                            </div>

                            <!-- Platform -->
                            <div class="form-group mb-3">
                                <label>Platform <span class="text-danger">*</span></label>
                                <select name="platform" class="form-control" required>
                                    <option value="">-- Select Platform --</option>
                                    <option value="facebook"  <?= $source['platform']=='facebook'?'selected':'' ?>>Facebook</option>
                                    <option value="instagram" <?= $source['platform']=='instagram'?'selected':'' ?>>Instagram</option>
                                    <option value="whatsapp"  <?= $source['platform']=='whatsapp'?'selected':'' ?>>WhatsApp</option>
                                    <option value="google"    <?= $source['platform']=='google'?'selected':'' ?>>Google Leads</option>
                                    <option value="website"   <?= $source['platform']=='website'?'selected':'' ?>>Website Form</option>
                                </select>
                            </div>

                            <!-- API Key -->
                            <div class="form-group mb-3">
                                <label>API Key / Access Token <span class="text-danger">*</span></label>
                                <textarea name="api_key" class="form-control" rows="3" required><?= htmlspecialchars($source['api_key']) ?></textarea>
                            </div>

                            <!-- Endpoint URL -->
                            <div class="form-group mb-3">
                                <label>Endpoint URL <span class="text-danger">*</span></label>
                                <textarea name="endpoint_url" class="form-control" rows="3" required><?= htmlspecialchars($source['endpoint_url']) ?></textarea>
                            </div>

                            <!-- Status -->
                            <div class="form-group mb-3">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="1" <?= $source['status']==1?'selected':'' ?>>Active</option>
                                    <option value="0" <?= $source['status']==0?'selected':'' ?>>Inactive</option>
                                </select>
                            </div>

                            <!-- Buttons -->
                            <button type="submit" name="save" class="btn btn-success">
                                <i class="fa fa-save"></i> Save
                            </button>

                            <a href="crm_source_master" class="btn btn-secondary">Cancel</a>

                        </form>

                    </div>
                </div>
            </div>
        </section>

    </div>
</div>

<?php include('footer.php'); ?>

