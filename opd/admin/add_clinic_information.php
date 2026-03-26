<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../index';</script>";
    exit;
}

include("header.php");
checkPageAccess($conn, 'clinic_information_master', 'add');

// Initialize variables
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$clinic_id = $clinic_name = $phone = $email = $website = "";
$address = $logo = $letter_head_type = $latter_head = "";
$type = "";

// Load Existing Data for Edit
if ($id > 0) {
    $stmt = $conn->prepare("
        SELECT clinic_id, type, clinic_name, address, phone, email, website, logo, 
               latter_head_type, latter_head 
        FROM clinic_info WHERE id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $clinic_id = $row['clinic_id'];
        $clinic_name = $row['clinic_name'];
        $phone = $row['phone'];
        $email = $row['email'];
        $website = $row['website'];
        $address = $row['address'];
        $logo = $row['logo'];
        $type = $row['type'];
        $letter_head_type = $row['latter_head_type'];
        $latter_head = $row['latter_head'];
    }
    $stmt->close();
}
?>

<style>
.preview-img {
    height: 80px;
    border: 1px solid #ddd;
    padding: 3px;
    border-radius: 6px;
}
</style>

<div class="content-wrapper">
    <div class="container-full">
        <div class="content-header">
            <a href="clinic_information_master"><i class="fa fa-arrow-left"></i> Back</a>
        </div>

        <section class="content">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <?= $id ? "Edit Clinic Information" : "Add Clinic Information" ?>
                </div>

                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">

                        <div class="row">

                            <!-- Clinic ID -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Clinic ID *</label>
                                <input type="text" class="form-control" name="clinic_id" required 
                                       value="<?= htmlspecialchars($clinic_id) ?>">
                            </div>

                            <!-- Type -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Clinic Type *</label>
                                <select class="form-control" name="type" required>
                                    <option value="">Select</option>
                                    <option value="clinic" <?= ($type == "clinic") ? "selected" : "" ?>>Clinic</option>
                                    <option value="hospital" <?= ($type == "hospital") ? "selected" : "" ?>>Hospital</option>
                                    <option value="lab" <?= ($type == "lab") ? "selected" : "" ?>>Lab</option>
                                </select>
                            </div>

                            <!-- Clinic Name -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Clinic Name *</label>
                                <input type="text" class="form-control" name="clinic_name" required
                                       value="<?= htmlspecialchars($clinic_name) ?>">
                            </div>

                            <!-- Phone -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone *</label>
                                <input type="text" class="form-control" maxlength="10" name="phone"
                                       value="<?= htmlspecialchars($phone) ?>" required>
                            </div>

                            <!-- Email -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email"
                                       value="<?= htmlspecialchars($email) ?>">
                            </div>

                            <!-- Website -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Website</label>
                                <input type="text" class="form-control" name="website"
                                       value="<?= htmlspecialchars($website) ?>">
                            </div>

                            <!-- Logo -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Clinic Logo</label>
                                <input type="file" class="form-control" name="logo" accept="image/*">
                                <?php if (!empty($logo)) : ?>
                                    <img src="<?= $logo ?>" class="preview-img mt-2">
                                <?php endif; ?>
                            </div>

                            <!-- Letter Head Type -->
                             <div class="col-md-6 mb-3">
                                 <label class="form-label">Letter Head Type</label>
                                 <select name="letter_head_type" class="form-select select2">
                                     <option value="">Select Letter Head</option>
                                     <optgroup label="A-Series Sizes"> <option value="A0-Portrait" <?= $letter_head_type=='A0-Portrait'?'selected':'' ?>> A0 Portrait – 841 × 1189 mm </option> <option value="A0-Landscape" <?= $letter_head_type=='A0-Landscape'?'selected':'' ?>> A0 Landscape – 1189 × 841 mm </option> <option value="A1-Portrait" <?= $letter_head_type=='A1-Portrait'?'selected':'' ?>> A1 Portrait – 594 × 841 mm </option> <option value="A1-Landscape" <?= $letter_head_type=='A1-Landscape'?'selected':'' ?>> A1 Landscape – 841 × 594 mm </option> <option value="A2-Portrait" <?= $letter_head_type=='A2-Portrait'?'selected':'' ?>> A2 Portrait – 420 × 594 mm </option> <option value="A2-Landscape" <?= $letter_head_type=='A2-Landscape'?'selected':'' ?>> A2 Landscape – 594 × 420 mm </option> <option value="A3-Portrait" <?= $letter_head_type=='A3-Portrait'?'selected':'' ?>> A3 Portrait – 297 × 420 mm </option> <option value="A3-Landscape" <?= $letter_head_type=='A3-Landscape'?'selected':'' ?>> A3 Landscape – 420 × 297 mm </option> <option value="A4-Portrait" <?= $letter_head_type=='A4-Portrait'?'selected':'' ?>> A4 Portrait – 210 × 297 mm </option> <option value="A4-Landscape" <?= $letter_head_type=='A4-Landscape'?'selected':'' ?>> A4 Landscape – 297 × 210 mm </option> <option value="A5-Portrait" <?= $letter_head_type=='A5-Portrait'?'selected':'' ?>> A5 Portrait – 148 × 210 mm </option> <option value="A5-Landscape" <?= $letter_head_type=='A5-Landscape'?'selected':'' ?>> A5 Landscape – 210 × 148 mm </option> <option value="A6-Portrait" <?= $letter_head_type=='A6-Portrait'?'selected':'' ?>> A6 Portrait – 105 × 148 mm </option> <option value="A6-Landscape" <?= $letter_head_type=='A6-Landscape'?'selected':'' ?>> A6 Landscape – 148 × 105 mm </option> <option value="A7-Portrait" <?= $letter_head_type=='A7-Portrait'?'selected':'' ?>> A7 Portrait – 74 × 105 mm </option> <option value="A7-Landscape" <?= $letter_head_type=='A7-Landscape'?'selected':'' ?>> A7 Landscape – 105 × 74 mm </option> </optgroup> <!-- US SIZES --> <optgroup label="US Standard Sizes"> <option value="Letter-Portrait" <?= $letter_head_type=='Letter-Portrait'?'selected':'' ?>> US Letter Portrait – 216 × 279 mm </option> <option value="Letter-Landscape" <?= $letter_head_type=='Letter-Landscape'?'selected':'' ?>> US Letter Landscape – 279 × 216 mm </option> <option value="Legal-Portrait" <?= $letter_head_type=='Legal-Portrait'?'selected':'' ?>> US Legal Portrait – 216 × 356 mm </option> <option value="Legal-Landscape" <?= $letter_head_type=='Legal-Landscape'?'selected':'' ?>> US Legal Landscape – 356 × 216 mm </option> <option value="Executive-Portrait" <?= $letter_head_type=='Executive-Portrait'?'selected':'' ?>> Executive Portrait – 184 × 267 mm </option> <option value="Executive-Landscape" <?= $letter_head_type=='Executive-Landscape'?'selected':'' ?>> Executive Landscape – 267 × 184 mm </option> </optgroup> <!-- CUSTOM SIZES --> <optgroup label="Custom Sizes"> <option value="Custom-1" <?= $letter_head_type=='Custom-1'?'selected':'' ?>>Custom Size 1</option> <option value="Custom-2" <?= $letter_head_type=='Custom-2'?'selected':'' ?>>Custom Size 2</option></optgroup>
                                     </select>
                                     </div>
                            
                            <!-- Letter Head Image -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Letter Head Image</label>
                                <input type="file" class="form-control" name="latter_head" accept="image/*">
                                <?php if (!empty($latter_head)) : ?>
                                    <img src="<?= $latter_head ?>" class="preview-img mt-2">
                                <?php endif; ?>
                            </div>
                            <!-- Address -->
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Address *</label>
                                <textarea class="form-control" name="address" rows="3"
                                          required><?= htmlspecialchars($address) ?></textarea>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm" name="save">
                            <i class="fa fa-save"></i> <?= $id ? "Update" : "Save" ?>
                        </button>

                    </form>
                </div>
            </div>
        </section>
    </div>
</div>

<?php
// ===================== SAVE DATA ===================== //
if (isset($_POST['save'])) {

    $clinic_id = $_POST['clinic_id'];
    $type = $_POST['type'];
    $clinic_name = $_POST['clinic_name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $website = $_POST['website'];
    $address = $_POST['address'];
    $letter_head_type = $_POST['letter_head_type'];

    // Upload Logo
    if (!empty($_FILES['logo']['name'])) {
        $logo = "upload/logo_" . time() . ".png";
        move_uploaded_file($_FILES['logo']['tmp_name'], $logo);
    }

    // Upload Letter Head
    if (!empty($_FILES['latter_head']['name'])) {
        $latter_head = "upload/lh_" . time() . ".png";
        move_uploaded_file($_FILES['latter_head']['tmp_name'], $latter_head);
    }

    $now = date("Y-m-d H:i:s");

    // UPDATE
    if ($id > 0) {

        $sql = "
            UPDATE clinic_info SET 
                clinic_id='$clinic_id',
                type='$type',
                clinic_name='$clinic_name',
                phone='$phone',
                email='$email',
                website='$website',
                address='$address',
                logo='$logo',
                latter_head_type='$letter_head_type',
                latter_head='$latter_head',
                updated_at='$now'
            WHERE id=$id
        ";

        if ($conn->query($sql)) {
            echo "<script>
                Swal.fire('Updated!', 'Clinic information updated.', 'success')
                .then(() => location.href='clinic_information_master');
            </script>";
        }

    } 
    else {

        $sql = "
            INSERT INTO clinic_info 
            (clinic_id, type, clinic_name, address, phone, email, website, logo, 
             latter_head_type, latter_head, created_at)
            VALUES 
            ('$clinic_id', '$type', '$clinic_name', '$address', '$phone', '$email', 
             '$website', '$logo', '$letter_head_type', '$latter_head', '$now')
        ";

        if ($conn->query($sql)) {
            echo "<script>
                Swal.fire('Saved!', 'Clinic information added.', 'success')
                .then(() => location.href='clinic_information_master');
            </script>";
        }
    }
}
?>

<?php include("footer.php"); ?>
