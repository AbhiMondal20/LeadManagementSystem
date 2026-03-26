<?php 
session_start();
if(!isset($_SESSION["username"])){
    header("Location: ../index");
    exit();
}
include('header.php'); 
checkPageAccess($conn, 'users', 'view');

$login_username = $_SESSION['username'];
$role = $_SESSION['role'];
$clinicId = $_SESSION['clinicId'];
// Handle delete request
if (isset($_GET['delete'])) {

    if (!canPerformAction($conn, 'users', 'delete')) {
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Access Denied',
                text: 'You do not have permission to delete users.'
            });
        </script>";
        exit();
    }

    $delete_id = intval($_GET['delete']);
    $performed_by = $_SESSION['userid'] ?? 0;

    // Fetch user info for logging
    $stmt_info = $conn->prepare("SELECT dUSERNAME, email FROM dba WHERE userid = ?");
    $stmt_info->bind_param("i", $delete_id);
    $stmt_info->execute();
    $result = $stmt_info->get_result();

    $username = "Unknown";
    $email = "";

    if ($row = $result->fetch_assoc()) {
        $username = $row['dUSERNAME'] ?? 'Unknown';
        $email = $row['email'] ?? '';
    }
    $stmt_info->close();

    // Delete user
    $stmt = $conn->prepare("UPDATE `dba` SET `status`='0' WHERE userid = ?");
    $stmt->bind_param("i", $delete_id);

    if ($stmt->execute()) {

        // ⭐ Log the deletion
        $action = "Delete User";
        $desc = "Deleted user \"{$username}\" (ID: {$delete_id}, Email: {$email}) by User #{$performed_by}";
        logActivity($conn, $action, $desc);

        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'Deleted!',
                text: 'User deleted successfully.',
                confirmButtonColor: '#3085d6'
            }).then(() => {
                window.location = 'users';
            });
        </script>";
        exit();

    } else {

        $error = addslashes($stmt->error);
        echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'Error deleting user: {$error}',
                confirmButtonColor: '#d33'
            });
        </script>";
    }

    $stmt->close();
}
?>

<script>
    new DataTable("#example", { columnDefs: [{ orderable: false, targets: 0 }], order: [[1, "asc"]] });
</script>

<div class="content-wrapper">
    <div class="container-full">
         <!-- Back & Add Buttons -->
        <div class="content-header">
            <div class="d-flex align-items-center">
                <div class="me-auto">
                    <a href="#" onclick="history.back()" aria-label="Go back">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                </div>

                <div>
                     <?php if (canPerformAction($conn, 'users', 'add')): ?>
                    <a href="add_user" class="btn btn-info btn-sm waves-effect waves-light">
                        <i class="fa-solid fa-circle-plus"></i> Add User
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <section class="content">
            <div class="row">
                <div class="box">
                      <div class="card-header bg-primary text-white">
                        <i class="fa-solid fa-clipboard-list me-1"></i> User Master
                        </div>

                    <div class="box-body">
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table class="table table-hover display nowrap margin-top-10 w-p100" id="example">
                                <thead>
                                    <tr>
                                        <th>Sl. No.</th>
                                        <th>Name</th>
                                        <th>Username</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Role</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php  
                                    if ($role == "superadmin") {
                                        $sql = "SELECT userid, UNAME, dUSERNAME, email, phone, regmod, status 
                                                FROM dba 
                                                WHERE  regmod != 'doctor' AND status = 1
                                                ORDER BY userid ASC";
                                        $stmt = $conn->prepare($sql);
                                    } else {
                                        $sql = "SELECT userid, UNAME, dUSERNAME, email, phone, regmod, status 
                                                FROM dba  WHERE status = 1 AND clinicId = $clinicId
                                                ORDER BY userid ASC";
                                        $stmt = $conn->prepare($sql);
                                    }

                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                        $sl_no = 1;
                                        if ($result->num_rows > 0) {
                                            while($row = $result->fetch_assoc()) {
                                                echo "<tr>";
                                                echo "<td>" . $sl_no++ . "</td>";
                                                echo "<td>" . htmlspecialchars($row['UNAME']) . "</td>";
                                                echo "<td>" . htmlspecialchars($row['dUSERNAME']) . "</td>";
                                                echo "<td>" . $row['email'] . "</td>";
                                                echo "<td>" . $row['phone'] . "</td>";
                                                 echo "<td>" . $row['regmod'] . "</td>";
                                                ?>
                                            <td class="text-center">
                                                <div class="d-flex gap-1 justify-content-center">

                                                <?php if (canPerformAction($conn, 'users', 'edit')): ?>
                                                    <a href="edit_user?id=<?= $row['userid']; ?>"
                                                       class="btn btn-sm btn-secondary"
                                                       title="Edit">
                                                        <i class="fa fa-pencil"></i>
                                                    </a>
                                                <?php endif; ?>
                                            
                                                <?php if (canPerformAction($conn, 'users', 'delete')): ?>
                                                    <button type="button"
                                                        class="btn btn-sm btn-danger delete-user"
                                                        data-id="<?= $row['userid']; ?>"
                                                        data-username="<?= htmlspecialchars($row['dUSERNAME']); ?>"
                                                        title="Delete">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            
                                            </div>

                                            </td>
                                            <?php
                                                echo "</tr>";
                                            }
                                        } else {
                                            echo "<tr><td colspan='7'>No users found</td></tr>";
                                        }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.delete-user').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const username = this.getAttribute('data-username');

            Swal.fire({
                title: 'Delete User?',
                text: "Are you sure you want to delete user '" + username + "'?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete!',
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


