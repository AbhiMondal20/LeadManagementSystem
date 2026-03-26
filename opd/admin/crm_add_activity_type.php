<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../index';</script>";
    exit;
}

include("header.php");

// Permission check
checkPageAccess($conn, 'crm_activity_type', 'add');

$clinicId = $_SESSION['clinicId'];
$login_username = $_SESSION['username'];

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Default values
$source = [
    "name" => "",
    "default_summary" => "",
    "planned_in" => "",
    "type" => ""
];

if ($id > 0) {
    checkPageAccess($conn, 'crm_activity_type', 'edit');

    $stmt = $cmrleads->prepare("SELECT * FROM activity_type WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $source = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
?>

<div class="content-wrapper">
    <div class="container-full">

        <div class="content-header">
            <a href="#" onclick="history.back()">
                <i class="fa fa-arrow-left"></i> Back
            </a>
        </div>

        <section class="content">
            <div class="box">

                <div class="card-header bg-primary text-white">
                    <i class="fa-solid fa-clipboard-list me-1"></i>
                    <?= $id > 0 ? "Edit Activity Type" : "Add Activity Type" ?>
                </div>

                <div class="box-body">
                    <form method="POST">

                        <div class="row">

                            <div class="col-md-6">
                                <label>Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" required
                                    value="<?= htmlspecialchars($source['name']) ?>">
                            </div>

                            <div class="col-md-6">
                                <label>Default Summary</label>
                                <input type="text" name="default_summary" class="form-control"
                                    value="<?= htmlspecialchars($source['default_summary']) ?>">
                            </div>

                            <div class="col-md-6 mt-3">
                                <label>Planned In </label>
                                <input type="text" name="planned_in" class="form-control" 
                                    value="<?= htmlspecialchars($source['planned_in']) ?>">
                            </div>

                            <div class="col-md-6 mt-3">
                                <label>Type </label>
                                <input type="text" name="type" class="form-control"
                                    value="<?= htmlspecialchars($source['type']) ?>">
                            </div>

                        </div>

                        <br>
                        <button type="submit" name="save" class="btn btn-info">SAVE</button>

                    </form>
                </div>

            </div>
        </section>

    </div>
</div>

<?php

// SAVE DATA
if (isset($_POST['save'])) {

    $name = trim($_POST['name']);
    $default_summary = trim($_POST['default_summary']);
    $planned_in = trim($_POST['planned_in']);
    $type = trim($_POST['type']);

    // Check duplicate
    $check = $cmrleads->prepare("SELECT COUNT(*) FROM activity_type WHERE name=? AND id!=?");
    $check->bind_param("si", $name, $id);
    $check->execute();
    $check->bind_result($exists);
    $check->fetch();
    $check->close();

    if ($exists > 0) {
        echo "<script>
            Swal.fire('Alert!', 'Name already exists!', 'warning');
            setTimeout(() => { window.location='crm_activity_type'; }, 1500);
        </script>";
        exit;
    }

    // INSERT
    if ($id == 0) {

        $insert = $cmrleads->prepare("
            INSERT INTO activity_type
            (name, default_summary, planned_in, type, added_by, date)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $insert->bind_param("sssss", $name, $default_summary, $planned_in, $type, $login_username);

        if ($insert->execute()) {
            echo "<script>
                Swal.fire('Success!', 'Activity Type Added Successfully!', 'success');
                setTimeout(() => { window.location='crm_activity_type'; }, 1500);
            </script>";
        } else {
            echo "<script>Swal.fire('Error!', 'Something went wrong!', 'error');</script>";
        }

        $insert->close();

    } else {  // UPDATE

        $update = $cmrleads->prepare("
            UPDATE activity_type
            SET name=?, default_summary=?, planned_in=?, type=?, updated_by=?, updated_date=NOW()
            WHERE id=?
        ");

        $update->bind_param("sssssi", $name, $default_summary, $planned_in, $type, $login_username, $id);

        if ($update->execute()) {
            echo "<script>
                Swal.fire('Success!', 'Activity Type Updated Successfully!', 'success');
                setTimeout(() => { window.location='crm_activity_type'; }, 1500);
            </script>";
        } else {
            echo "<script>Swal.fire('Error!', 'Something went wrong!', 'error');</script>";
        }

        $update->close();
    }
}

include("footer.php");
?>
