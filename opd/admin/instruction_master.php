<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../index';</script>";
    exit;
}
include('header.php');
checkPageAccess($conn, 'instruction_master', 'view');

$role = $_SESSION['role'] ?? '';
$clinicId = intval($_SESSION['clinicId'] ?? 0);
$date = date('Y-m-d');

if (isset($_GET['delete'])) {
    $delete_instructions = intval($_GET['delete']);
    $userid = $_SESSION['user_id'] ?? 0;
    
    $title = "Unknown";
    $title_query = $conn->prepare("SELECT title FROM instructions WHERE id = ?");
    $title_query->bind_param("i", $delete_instructions);
    $title_query->execute();
    $result = $title_query->get_result();
    if ($row = $result->fetch_assoc()) {
        $title = $row['title'] ?? 'Unknown';
    }
    $title_query->close();

    // Delete the instruction
    $stmt = $conn->prepare("DELETE FROM instructions WHERE id = ?");
    $stmt->bind_param("i", $delete_instructions);

    if ($stmt->execute()) {
        // ✅ Log the deletion
        $desc = "Deleted instruction: \"{$title}\" (ID: {$delete_instructions})";
        logActivity($conn, 'Delete', $desc);

        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'Deleted!',
                text: 'Instruction deleted successfully.',
                confirmButtonColor: '#3085d6'
            }).then(() => {
                window.location = 'instruction_master';
            });
        </script>";
        exit();
    } else {
        $error = addslashes($stmt->error);
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'Error deleting instruction: {$error}',
                confirmButtonColor: '#d33'
            });
        </script>";
    }
    $stmt->close();
}

// Fetch all instructions
$sql = "SELECT id, title, description FROM instructions WHERE clinic_id = $clinicId ORDER BY id ASC";
$result = $conn->query($sql);
?>

<script>
new DataTable("#example", {
    columnDefs: [{
        orderable: !1,
        targets: 0
    }],
    order: [
        [1, "asc"]
    ]
})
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
                     <?php if (canPerformAction($conn, 'instruction_master', 'add')): ?>
                    <a href="add_instruction" class="btn btn-info btn-sm waves-effect waves-light">
                        <i class="fa-solid fa-circle-plus"></i> Add Instruction
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <section class="content">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <i class="fa-solid fa-clipboard-list me-1"></i> Instruction Master
                </div>
                <div class="box-body">
                    <div style="max-width:100%; overflow:auto;">
                        <table class="display margin-top-10 nowrap table table-hover w-p100" id="example"
                            style="min-width:900px;">
                            <thead>
                                <tr>
                                    <th>Sl. No.</th>
                                    <th>Title</th>
                                    <th style="white-space:normal; word-break:break-word; overflow-wrap:break-word; max-width:400px;">
                                        Description</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                            $sl_no = 1;
                            if ($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . $sl_no++ . "</td>";
                                    echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                                    echo "<td style='white-space:normal; word-break:break-word; overflow-wrap:break-word; max-width:400px;'>" . htmlspecialchars($row['description']) . "</td>";
                                    // echo "<td>" . $row['created_at'] . "</td>";
                                    // echo "<td>" . $row['updated_at'] . "</td>";
                                    
                                    ?>
                                     <td class="text-center">
                                        <div class="btn-group">
                                            <button class="btn btn-sm btn-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                <i class="fa fa-cog"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-end">
                                                <?php if (canPerformAction($conn, 'instruction_master', 'edit')): ?>
                                                    <a href="add_instruction?id=<?= $row['id']; ?>" class="dropdown-item">
                                                        <i class="fa fa-pencil"></i> Edit
                                                    </a>
                                                <?php endif; ?>
                                                <?php if (canPerformAction($conn, 'instruction_master', 'delete')): ?>
                                                    <a href="javascript:void(0);" 
                                                       class="dropdown-item text-danger delete-instruction" 
                                                       data-id="<?= $row['id']; ?>"
                                                        title='Delete'
                                                       data-username="<?= $row['title']; ?>">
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
                                echo "<tr><td colspan='6'>No instructions found</td></tr>";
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

<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.delete-instruction').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');

            Swal.fire({
                title: 'Are you sure?',
                text: "This instruction will be permanently deleted.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '?delete=' + encodeURIComponent(id);
                }
            });
        });
    });
});
</script>
<?php include('footer.php'); ?>


<!--//-->
<!-- Optional: DataTable script -->
<script>
$(document).ready(function() {
    $('#instruction_table').DataTable();
});
</script>