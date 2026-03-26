<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../index';</script>";
    exit;
}

$username = $_SESSION["username"] ?? "";
$role = $_SESSION["role"] ?? "";
$clinicId  = (int)($_SESSION['clinicId'] ?? 0);
$type = "";
include("header.php");
checkPageAccess($conn, 'clinic_information_master', 'view');
if (isset($_GET['delete'])) {

    if (!canPerformAction($conn, 'clinic_information_master', 'delete')) {
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Access Denied',
                text: 'You do not have permission to delete Clinic.'
            });
        </script>";
        exit();
    }

    $delete_id = intval($_GET['delete']);
    $performed_by = $_SESSION['userid'] ?? 0;

    // Fetch for logs
    $stmt_info = $conn->prepare("
        SELECT clinic_id, clinic_name, email, type 
        FROM clinic_info 
        WHERE id = ?
    ");
    $stmt_info->bind_param("i", $delete_id);
    $stmt_info->execute();
    $result = $stmt_info->get_result();

    $clinicName = "Unknown Clinic";
    $email = "";

    if ($row = $result->fetch_assoc()) {
        $clinicName = $row['clinic_name'] ?? 'Unknown Clinic';
        $email      = $row['email'] ?? '';
        $type = $row['type'];
    }
    $stmt_info->close();

    // Soft Delete
    $stmt = $conn->prepare("UPDATE clinic_info SET status = '0' WHERE id = ?");
    $stmt->bind_param("i", $delete_id);

    if ($stmt->execute()) {
        $action = "Delete Clinic";
        $desc = "Deleted clinic \"{$clinicName}\" (ID: {$delete_id}, Email: {$email}) by User #{$performed_by}";
        logActivity($conn, $action, $desc);

        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'Deleted!',
                text: 'Clinic deleted successfully.',
                confirmButtonColor: '#3085d6'
            }).then(() => {
                window.location = 'clinic_information_master';
            });
        </script>";
        exit();

    } else {

        $error = addslashes($stmt->error);
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'Error deleting clinic: {$error}',
                confirmButtonColor: '#d33'
            });
        </script>";
    }

    $stmt->close();
}

?>
<style>
    /* Allow table content to wrap normally */
    #example td, 
    #example th {
        white-space: normal !important;
        word-break: break-word !important;
        vertical-align: top;
    }

    /* Optional: prevent extremely long text from expanding table */
    #example td {
        max-width: 250px;
    }

    /* Make logo column centered */
    .logo-col img {
        max-height: 40px;
        object-fit: contain;
    }
</style>

<div class="content-wrapper">
    <div class="container-full">
        <!-- Header -->
        <div class="content-header">
            <div class="d-flex align-items-center">
                <div class="me-auto">
                    <a href="#" onclick="history.back()">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                </div>
                <div>
                    <?php if (canPerformAction($conn, 'clinic_information_master', 'add')): ?>
                        <a href="add_clinic_information" class="btn btn-info btn-sm">
                            <i class="fa-solid fa-circle-plus"></i> Add Clinic Information
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <!-- Table Section -->
        <section class="content">
            <div class="row">
                <div class="box">
                    <div class="card-header bg-primary text-white">
                        <i class="fa-solid fa-clipboard-list me-1"></i> Clinic Information
                    </div>
                    <!-- Responsive Table Wrapper -->
                    <div class="card-body table-responsive">
                        <table id="example" class="table table-hover display nowrap margin-top-10 w-p100">
                            <thead class="table-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Clinic ID</th>
                                    <th>Type</th>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Email</th>
                                    <th>Website</th>
                                    <th>Logo</th>
                                    <th>Updated At</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($role == 'superadmin'){
                                    $sql = "SELECT id, clinic_id, clinic_name, address, phone, email, website, logo, type, updated_at 
                                            FROM clinic_info 
                                            WHERE status = 1
                                            ORDER BY id ASC";
                                }else{
                                    
                                    $sql = "SELECT id, clinic_id, clinic_name, address, phone, email, website, logo, type, updated_at 
                                            FROM clinic_info 
                                            WHERE status = 1 AND id = $clinicId
                                            ORDER BY id ASC";
                                }
                                    $result = $conn->query($sql);
                                    if (!$result) {
                                        echo '<div class="alert alert-danger">Database error: ' . htmlspecialchars($conn->error) . '</div>';
                                    } else {
                                    $count = 1;
                                    while ($row = $result->fetch_assoc()):
                                ?>
                                <tr>
                                    <td><?= $count++; ?></td>
                                    <td><?= htmlspecialchars($row['clinic_id']); ?></td>
                                    <td style="text-transform: uppercase;"><?= htmlspecialchars($row['type']); ?></td>
                                    <td><?= htmlspecialchars($row['clinic_name']); ?></td>
                                    <td><?= htmlspecialchars($row['phone']); ?></td>
                                    <td><?= htmlspecialchars($row['email']); ?></td>
                                    <td><?= htmlspecialchars($row['website']); ?></td>
                                    <td>
                                        <?php if (!empty($row['logo'])): ?>
                                            <img src="<?= htmlspecialchars($row['logo']); ?>" height="40" style="object-fit:contain;">
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['updated_at']); ?></td>
                                    <td class="text-center">
                                        <div class="d-flex gap-1 justify-content-center">
                                            <?php if (canPerformAction($conn, 'clinic_information_master', 'edit')): ?>
                                                <a href="add_clinic_information?id=<?= $row['id']; ?>"
                                                   class="btn btn-sm btn-primary"
                                                   title="Edit">
                                                    <i class="fa fa-pencil"></i>
                                                </a>
                                            <?php endif; ?>
                                        
                                            <?php if (canPerformAction($conn, 'clinic_information_master', 'delete')): ?>
                                                <button type="button"
                                                    class="btn btn-sm btn-danger delete-clinic"
                                                    data-id="<?= $row['id']; ?>"
                                                    data-clinicname="<?= htmlspecialchars($row['clinic_name']); ?>"
                                                    title="Delete">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>

                                    </td>
                                </tr>
                                    <?php endwhile; ?>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<!-- Delete Script -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.delete-clinic').forEach(btn => {

        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const name = this.dataset.clinicname;

            Swal.fire({
                title: 'Delete Clinic?',
                text: `Are you sure you want to delete Clinic '${name}'?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete!',
                cancelButtonText: 'Cancel'
            }).then(result => {
                if (result.isConfirmed) {
                    window.location.href = '?delete=' + id;
                }
            });
        });

    });
});
</script>

<?php include("footer.php"); ?>
