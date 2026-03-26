<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../../index");
    exit;
}

$login_username = $_SESSION['username'];
$role = $_SESSION['role'];
$clinicId = $_SESSION['clinicId'];

include('header.php');
checkPageAccess($conn, 'crm_stage_master', 'view');

if (isset($_GET['type']) && $_GET['type'] === 'delete' && !empty($_GET['id'])) {

    $id = intval($_GET['id']);
    $sql = "DELETE FROM crm_stage WHERE id = ?";
    $stmt = $cmrleads->prepare($sql);

    if (!$stmt) {
        die("Error preparing statement: " . $cmrleads->error);
    }

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo "<script>
                swal('Success!', 'Stage deleted successfully', 'success');
                setTimeout(function(){
                    window.location.href = 'crm_stage_master';
                }, 1500);
              </script>";
        exit;
    } else {
        die("Error executing: " . $stmt->error);
    }
}

?>

<!-- CONTENT WRAPPER -->
<div class="content-wrapper">
    <div class="container-full">
        <!-- Back & Add Buttons -->
        <div class="content-header">
            <div class="d-flex align-items-center">
                <div class="me-auto">
                    <a href="#" onclick="history.back()">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                </div>
                <div>
                    <?php if (canPerformAction($conn, 'crm_stage_master', 'add')): ?>
                        <a href="add_crm_stage_master" class="btn btn-info btn-sm">
                            <i class="fa-solid fa-circle-plus"></i> Add Stage
                        </a>
                    <?php endif; ?>
                </div>

            </div>
        </div>

        <!-- STAGE LIST -->
        <section class="content">
            <div class="row">
                <div class="box">

                    <div class="card-header bg-primary text-white">
                        <i class="fa-solid fa-list me-1"></i> CRM Stage Master
                    </div>

                    <div class="box-body">
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table id="example" class="table table-hover display nowrap w-p100">
                                <thead>
                                    <tr>
                                        <th>SL. No</th>
                                        <th>Stage Name</th>
                                        <th>Sequence</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php
                                    $sql = "SELECT id, name, sequence FROM crm_stage ORDER BY sequence ASC";
                                    $stmt = $cmrleads->query($sql);
                                    $sno = 1;

                                    while ($row = $stmt->fetch_assoc()):
                                    ?>
                                        <tr>
                                            <td><?= $sno++; ?></td>
                                            <td><?= htmlspecialchars($row['name']); ?></td>
                                            <td><?= htmlspecialchars($row['sequence']); ?></td>

                                            <td class="text-center">
                                                <div class="d-flex gap-1 justify-content-center action-icons">
                                                    <?php if (canPerformAction($conn, 'crm_stage_master', 'edit')): ?>
                                                        <a href="add_crm_stage_master?id=<?= $row['id'] ?>" class="icon-btn icon-primary">
                                                            <i class="fa-solid fa-pen-to-square"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if (canPerformAction($conn, 'crm_stage_master', 'delete')): ?>
                                                        <a href="javascript:void(0)"   data-id="<?= $row['id']; ?>" class="icon-btn icon-primary">
                                                           <i class="fa-solid fa-trash"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<!-- Delete Confirmation Script -->
<script>
$(document).on('click', '.delete-stage', function () {
    let id = $(this).data('id');

    swal({
        title: "Delete Stage?",
        text: "This action cannot be undone!",
        icon: "warning",
        buttons: true,
        dangerMode: true
    })
    .then((confirmDelete) => {
        if (confirmDelete) {
            window.location.href = "?type=delete&id=" + id;
        }
    });
});
</script>

<?php include('footer.php'); ?>
