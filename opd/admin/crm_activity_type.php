<?php
session_start();
if (isset($_SESSION['login']) && $_SESSION['login'] == true) {
    $login_username = $_SESSION['username'];
} else {
    echo "<script>location.href='../../index';</script>";
}
include('header.php');
checkPageAccess($conn, 'crm_activity_type', 'view');

// DELETE handler
if (isset($_GET['type']) && $_GET['type'] === 'delete' && isset($_GET['id']) && $_GET['id'] > 0) {

    $id = intval($_GET['id']);

    $sql2 = "DELETE FROM activity_type WHERE id = ?";
    $stmt = $cmrleads->prepare($sql2);
    if ($stmt === false) {
        die("Error preparing the statement: " . htmlspecialchars($cmrleads->error));
    }
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo "<script>
                Swal.fire({
                    title: 'Deleted!',
                    text: 'Activity Type deleted successfully.',
                    icon: 'success'
                });
                setTimeout(function(){
                    window.location.href = 'crm_activity_type';
                }, 0);
              </script>";
        exit;
    } else {
        die("Error executing: " . htmlspecialchars($stmt->error));
    }
}
?>

<!-- Content Wrapper -->
<div class="content-wrapper">
    <div class="container-full">
        <div class="content-header">
            <div class="d-flex align-items-center">
                <div class="me-auto">
                    <a href="#" onclick="history.back()">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                </div>
                <div>
                    <?php if (canPerformAction($conn, 'crm_activity_type', 'add')): ?>
                    <a href="crm_add_activity_type" class="btn btn-info btn-sm">
                        <i class="fa-solid fa-circle-plus"></i> New Activity Type
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <section class="content ">
            <div class="row">
                <div class="box">
                    <div class="card-header bg-primary text-white">
                        <i class="fa-solid fa-clipboard-list me-1"></i> Activity Type
                    </div>

                    <div class="box-body">
                        <div class="table-responsive">
                            <table id="example" class="table table-hover display nowrap margin-top-10 w-p100">
                                <thead>
                                    <tr>
                                        <th>SL. No</th>
                                        <th>Name</th>
                                        <th>Default Summary</th>
                                        <th>Planned In</th>
                                        <th>Type</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php
                                    $sql = "SELECT `id`, `name`, `default_summary`, `planned_in`, `type` FROM `activity_type`";
                                    $stmt = mysqli_query($cmrleads, $sql);
                                    $sno = 0;

                                    while ($row = mysqli_fetch_assoc($stmt)) {
                                        $sno++;
                                        ?>
                                        <tr>
                                            <td><?= $sno ?></td>
                                            <td><?= htmlspecialchars($row['name']) ?></td>
                                            <td><?= htmlspecialchars($row['default_summary']) ?></td>
                                            <td><?= htmlspecialchars($row['planned_in']) ?></td>
                                            <td><?= htmlspecialchars($row['type']) ?></td>

                                            <td class="text-center">
                                                
                                                <div class="d-flex gap-1 justify-content-center action-icons">
                                                    <?php if (canPerformAction($conn, 'crm_activity_type', 'edit')): ?>
                                                        <a href="crm_add_activity_type?id=<?= $row['id'] ?>" class="icon-btn icon-primary">
                                                            <i class="fa-solid fa-pen-to-square"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if (canPerformAction($conn, 'crm_activity_type', 'delete')): ?>
                                                        <a href="javascript:void(0)"  data-id="<?= $row['id'] ?>"
                                                           data-username="<?= htmlspecialchars($row['name']) ?>" class="icon-btn delete-crm_activity_type">
                                                           <i class="fa-solid fa-trash"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php } ?>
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
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.delete-crm_activity_type').forEach(button => {
        button.addEventListener('click', function() {

            const id = this.getAttribute('data-id');
            const username = this.getAttribute('data-username');

            Swal.fire({
                title: 'Delete Activity Type?',
                text: "Are you sure you want to delete '" + username + "'?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '?type=delete&id=' + encodeURIComponent(id);
                }
            });

        });
    });
});
</script>

<?php include('footer.php'); ?>
