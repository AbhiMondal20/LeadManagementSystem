<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../../index");
    exit;
}

include('header.php');

checkPageAccess($conn, 'crm_stage_master', 'add');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Default data
$stage = [
    "name" => "",
    "sequence" => 1
];

if ($id > 0) {
    checkPageAccess($conn, 'crm_stage_master', 'edit');
    $stmt = $cmrleads->prepare("SELECT * FROM crm_stage WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stage = $stmt->get_result()->fetch_assoc();
}

// SAVE
if (isset($_POST['save'])) {

    $name = trim($_POST['name']);
    $sequence = intval($_POST['sequence']);

    if ($id == 0) {
        // Insert
        $sql = "INSERT INTO crm_stage (name, sequence) VALUES (?, ?)";
        $stmt = $cmrleads->prepare($sql);
        $stmt->bind_param("si", $name, $sequence);

    } else {
        // Update
        $sql = "UPDATE crm_stage SET name=?, sequence=? WHERE id=?";
        $stmt = $cmrleads->prepare($sql);
        $stmt->bind_param("sii", $name, $sequence, $id);
    }

    if ($stmt->execute()) {
        echo "<script>
            Swal.fire('Success!', 'CRM Stage saved successfully!', 'success');
            setTimeout(()=>{ window.location='crm_stage_master'; }, 1500);
        </script>";
        exit;
    } else {
        echo "<script>alert('Error: " . $stmt->error . "');</script>";
    }
}
?>

<!-- CONTENT -->
<div class="content-wrapper">
    <div class="container-full">

        <div class="content-header">
            <a href="#" onclick="history.back()"><i class="fa fa-arrow-left"></i> Back</a>
        </div>

        <!-- FORM -->
        <section class="content">
            <div class="row">
                <div class="box">
                    <div class="card-header bg-primary text-white">
                        <i class="fa-solid fa-list me-1"></i>
                        <?= $id > 0 ? "Edit CRM Stage" : "Add New CRM Stage" ?>
                    </div>

                    <div class="card-body">

                        <form method="POST" action="">
                            <input type="hidden" name="id" value="<?= $id ?>">

                            <!-- Name -->
                            <div class="form-group mb-3">
                                <label>Stage Name <span class="text-danger">*</span></label>
                                <input type="text"
                                       name="name"
                                       class="form-control"
                                       value="<?= htmlspecialchars($stage['name']) ?>"
                                       required>
                            </div>

                            <!-- Sequence -->
                            <div class="form-group mb-3">
                                <label>Sequence <span class="text-danger">*</span></label>
                                <input type="number"
                                       name="sequence"
                                       class="form-control"
                                       min="1"
                                       value="<?= htmlspecialchars($stage['sequence']) ?>"
                                       required>
                            </div>

                            <!-- Buttons -->
                            <button type="submit" name="save" class="btn btn-success">
                                <i class="fa fa-save"></i> Save
                            </button>

                            <a href="crm_stage_master" class="btn btn-secondary">Cancel</a>

                        </form>

                    </div>
                </div>
            </div>
        </section>

    </div>
</div>

<?php include('footer.php'); ?>
