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
        FROM crm_product_master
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

    $id = (int)($_POST['id'] ?? 0);

    $product_name = trim($_POST['product_name'] ?? '');
    $product_code = trim($_POST['product_code'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $version      = trim($_POST['version'] ?? '');
    $product_type = trim($_POST['product_type'] ?? 'SaaS');
    $status       = (int)($_POST['status'] ?? 1);

    $allow_trial  = (int)($_POST['allow_trial'] ?? 0);
    $trial_days   = (int)($_POST['trial_days'] ?? 0);

    if ($product_name === '') {
        echo "<script>
            Swal.fire('Error','Product Name is required','error');
        </script>";
    } else {

        if ($id > 0) {
            $stmt = $cmrleads->prepare("
                UPDATE crm_product_master SET
                    product_name = ?,
                    product_code = ?,
                    description = ?,
                    version = ?,
                    product_type = ?,
                    allow_trial = ?,
                    trial_days = ?,
                    status = ?
                WHERE id = ? AND clinic_id = ?
            ");

            $stmt->bind_param(
                "sssssiiiii",
                $product_name,
                $product_code,
                $description,
                $version,
                $product_type,
                $allow_trial,
                $trial_days,
                $status,
                $id,
                $clinicId
            );

            $msg = "Product Updated Successfully";

        } else {
            $stmt = $cmrleads->prepare("
                INSERT INTO crm_product_master
                (
                    clinic_id, product_name, product_code, description,
                    version, product_type, allow_trial, trial_days, status
                )
                VALUES (?,?,?,?,?,?,?,?,?)
            ");

            $stmt->bind_param(
                "isssssiii",
                $clinicId,
                $product_name,
                $product_code,
                $description,
                $version,
                $product_type,
                $allow_trial,
                $trial_days,
                $status
            );

            $msg = "Product Added Successfully";
        }

        $stmt->execute();
        $stmt->close();

        echo "<script>
            Swal.fire('Success','$msg','success').then(()=>{
                window.location.href='crm_product_master';
            });
        </script>";
        exit;
    }
}
?>

<style>
.tab-btn.active { color:#fff; }
.jd-section { animation: fade .2s; }
@keyframes fade { from { opacity:0 } to { opacity:1 } }
</style>

<div class="content-wrapper">
    <div class="container-full">

        <div class="content-header">
            <a href="crm_product_master"><i class="fa fa-arrow-left"></i> Back</a>
        </div>

        <section class="content">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <i class="fa fa-box"></i> Product Master
                </div>

                <div class="box-body">

                    <div class="mb-3 d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-primary tab-btn active" data-target="basicInfo">Basic Info</button>
                        <button type="button" class="btn btn-outline-primary tab-btn" data-target="productDetails">Product Details</button>
                        <button type="button" class="btn btn-outline-primary tab-btn" data-target="trialSettings">Trial Settings</button>
                    </div>

                    <form method="POST">
                        <input type="hidden" name="id" value="<?= $id ?>">

                        <!-- BASIC INFO -->
                        <div class="jd-section" id="basicInfo">
                            <input class="form-control mb-2" name="product_name" placeholder="Product Name"
                                   value="<?= htmlspecialchars($data['product_name'] ?? '') ?>" required>

                            <input class="form-control mb-2" name="product_code" placeholder="Product Code"
                                   value="<?= htmlspecialchars($data['product_code'] ?? '') ?>">

                            <textarea class="form-control" name="description" placeholder="Description"><?= htmlspecialchars($data['description'] ?? '') ?></textarea>
                        </div>

                        <!-- PRODUCT DETAILS -->
                        <div class="jd-section d-none" id="productDetails">
                            <input class="form-control mb-2" name="version" placeholder="Version"
                                   value="<?= htmlspecialchars($data['version'] ?? '') ?>">

                            <select class="form-control mb-2" name="product_type">
                                <option value="SaaS" <?= (($data['product_type'] ?? '') == 'SaaS') ? 'selected' : '' ?>>SaaS</option>
                                <option value="Desktop" <?= (($data['product_type'] ?? '') == 'Desktop') ? 'selected' : '' ?>>Desktop</option>
                                <option value="Web Application" <?= (($data['product_type'] ?? '') == 'Web Application') ? 'selected' : '' ?>>Web Application</option>
                                <option value="Mobile App" <?= (($data['product_type'] ?? '') == 'Mobile App') ? 'selected' : '' ?>>Mobile App</option>
                            </select>

                            <select class="form-control" name="status">
                                <option value="1" <?= (($data['status'] ?? 1) == 1) ? 'selected' : '' ?>>Active</option>
                                <option value="0" <?= (($data['status'] ?? '') == 0) ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>

                        <!-- TRIAL SETTINGS -->
                        <div class="jd-section d-none" id="trialSettings">
                            <label class="mb-2 d-block">
                                <input type="checkbox" name="allow_trial" value="1" <?= !empty($data['allow_trial']) ? 'checked' : '' ?>>
                                Allow Trial
                            </label>

                            <input class="form-control" type="number" name="trial_days" placeholder="Trial Days"
                                   value="<?= htmlspecialchars($data['trial_days'] ?? 0) ?>">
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
$('.tab-btn').click(function () {
    $('.tab-btn').removeClass('btn-primary active').addClass('btn-outline-primary');
    $(this).addClass('btn-primary active');
    $('.jd-section').addClass('d-none');
    $('#' + $(this).data('target')).removeClass('d-none');
});
</script>

<?php include('footer.php'); ?>