<?php
session_start();
if (!isset($_SESSION["username"])) {
    header("Location: ../index");
    exit();
}

include('header.php');
checkPageAccess($conn, 'dosage_master', 'view');
$role = $_SESSION['role'] ?? '';
$clinicId = intval($_SESSION['clinicId'] ?? 0);
$date = date('Y-m-d');


// Handle delete request
if (isset($_GET['delete'])) {
    $delete_dosage = intval($_GET['delete']);
    $userid = $_SESSION['user_id'] ?? 0;

    // Perform the delete
    $stmt = $conn->prepare("DELETE FROM dosage_master WHERE id = ?");
    $stmt->bind_param("i", $delete_dosage);

    if ($stmt->execute()) {
        // ✅ Log the deletion
        $desc = "Deleted dosage record (ID: {$delete_dosage}) for medicine: {$med_name}";
        logActivity($conn, 'Delete', $desc);

        echo "<script>
            Swal.fire('Deleted','Dosage deleted successfully!','success')
            .then(()=>{ window.location='dosage_master'; });
        </script>";
        exit();
    } else {
        $msg = addslashes($stmt->error);
        echo "<script>Swal.fire('Error','Error deleting dosage: {$msg}','error');</script>";
    }
    $stmt->close();
}

$sql = "SELECT 
            d.id,
            m.item_name AS medicine_name,
            d.dosage_form,
            d.strength,
            d.route_of_administration,
            d.frequency,
            d.duration,
            d.instructions,
            d.clinic_id
        FROM dosage_master AS d
        INNER JOIN ph_mad_details AS m ON d.medicine_id = m.id
        WHERE clinic_id = $clinicId
        ORDER BY d.id ASC";
$result = $conn->query($sql);

?>

<!-- DataTable Initialization -->
<script>
new DataTable("#example", {
    columnDefs: [{
        orderable: false,
        targets: 0
    }],
    order: [
        [1, "asc"]
    ]
});
</script>

<div class="content-wrapper">
    <div class="container-full">
        <div class="content-header">
            <div class="d-flex align-items-center">
                <div class="me-auto">
                    <a href="#" onclick="history.back()" aria-label="Go back">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                </div>
                <div>
                     <?php if (canPerformAction($conn, 'dosage_master', 'add')): ?>
                    <a href="add_dosage" class="btn btn-info btn-sm waves-effect waves-light">
                        <i class="fa-solid fa-circle-plus"></i> Add Dosage
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <section class="content">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <i class="fa-solid fa-clipboard-list me-1"></i>
                   Dosage Master
                </div>
                <div class="box-body">
                    <div class="table-responsive">
                        <table class="display margin-top-10 nowrap table table-hover w-p100" id="example">
                            <thead>
                                <tr>
                                    <th>Sl. No.</th>
                                    <th>Medicine Name</th>
                                    <th>Dosage Form</th>
                                    <th>Strength</th>
                                    <th>Route</th>
                                    <th>Frequency</th>
                                    <th>Duration</th>
                                    <th>Instruction</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sl_no = 1;
                                if ($result && $result->num_rows > 0) {
                                    while ($row = $result->fetch_assoc()) {
                                        echo "<tr>";
                                        echo "<td>" . $sl_no++ . "</td>";
                                        echo "<td style='white-space:normal; word-break:break-word; overflow-wrap:break-word; max-width:100px;'>" . htmlspecialchars($row['medicine_name']) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['dosage_form']) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['strength']) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['route_of_administration']) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['frequency']) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['duration']) . "</td>";
                                        echo "<td style='white-space:normal; word-break:break-word; overflow-wrap:break-word; max-width:400px;'>" . htmlspecialchars($row['instructions']) . "</td>";
                                        ?>
                                           <td class="text-center">
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                        <i class="fa fa-cog"></i>
                                                    </button>
                                                    <div class="dropdown-menu dropdown-menu-end">
                                                        <?php if (canPerformAction($conn, 'dosage_master', 'edit')): ?>
                                                            <a href="add_dosage?id=<?= $row['id']; ?>" class="dropdown-item">
                                                                <i class="fa fa-pencil"></i> Edit
                                                            </a>
                                                        <?php endif; ?>
                                                        <?php if (canPerformAction($conn, 'dosage_master', 'delete')): ?>
                                                            <a href="javascript:void(0);" 
                                                               class="dropdown-item text-danger delete-dosage" 
                                                               data-id="<?= $row['id']; ?>"
                                                                title='Delete'
                                                               data-username="<?= $row['medicine_name']; ?>">
                                                                <i class="fa fa-trash"></i> Delete
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                              
                                              <?php
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='9' class='text-center'>No Dosage found</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<?php include('footer.php'); ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Attach SweetAlert delete confirmation
    document.querySelectorAll('.delete-dosage').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');

            Swal.fire({
                title: 'Are you sure?',
                text: "You won’t be able to revert this action!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Redirect to PHP delete link
                    window.location.href = '?delete=' + encodeURIComponent(id);
                }
            });
        });
    });
});
</script>

<!-- Optional: Initialize DataTable -->
<script>
$(document).ready(function() {
    $('#example').DataTable();
});
</script>