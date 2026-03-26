<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    // not logged in
    header("Location: ../../index");
    exit;
}

include("header.php");
checkPageAccess($conn, 'crm_user_master', 'view');
$clinicId = intval($_SESSION['clinicId'] ?? 0);

if (isset($_GET['type']) && $_GET['type'] === 'delete' && !empty($_GET['id'])) {
    $id = intval($_GET['id']);
    $clinicId = intval($_SESSION['clinicId'] ?? 0);
    $sql = "DELETE FROM res_users WHERE id = ? AND clinic_id = ?";
    $stmt = $cmrleads->prepare($sql);
    if (!$stmt) {
        die("Error preparing statement: " . $cmrleads->error);
    }
    $stmt->bind_param("ii", $id, $clinicId);
    if ($stmt->execute()) {
        echo "<script>
                Swal.fire('Success!', 'User deleted successfully', 'success').then(function(){
                    window.location.href = 'crm_user_master';
                });
              </script>";
        exit;
    } else {
        die("Error executing: " . $stmt->error);
    }
}


?>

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
                    <?php if (canPerformAction($conn, 'crm_user_master', 'add')): ?>
                        <a href="crm_add_edit_user" class="btn btn-info btn-sm">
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
                        <i class="fa-solid fa-list me-1"></i> CRM User Master
                    </div>

                    <div class="box-body">
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table id="example" class="table table-hover display nowrap w-p100">
                            <thead class="bg-primary text-white">
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Username</th>
                                    <th>Team</th>
                                    <th>Phone</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th width="100">Action</th>
                                </tr>
                            </thead>
        
                            <tbody>
                            <?php
                           $sql = "SELECT
                                      u.id,
                                      u.name,
                                      u.username,
                                      u.phone,
                                      u.email,
                                      u.role,
                                      u.created_at,
                                      GROUP_CONCAT(t.name ORDER BY t.id SEPARATOR ', ') AS team_names
                                    FROM res_users u
                                    LEFT JOIN crm_team t
                                      ON JSON_SEARCH(u.team_name, 'one', CAST(t.id AS CHAR), NULL, '$[*]') IS NOT NULL
                                    WHERE u.clinic_id = $clinicId
                                    GROUP BY u.id
                                    ORDER BY u.id DESC";

                            $result = $cmrleads->query($sql);
                            $i = 1;
                            while ($row = $result->fetch_assoc()):
                            ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><?= htmlspecialchars($row['name']) ?></td>
                                    <td><?= $row['username'] ?></td>
                                    <td><?= $row['team_names'] ?></td>
                                    <td><?= $row['phone'] ?></td>
                                    <td><?= htmlspecialchars($row['email']) ?></td>
                                    <td>
                                        <span class="badge bg-info"><?= htmlspecialchars($row['role']) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex gap-1 justify-content-center action-icons">
                                            <?php if (canPerformAction($conn, 'crm_user_master', 'edit')): ?>
                                                <a href="crm_add_edit_user?id=<?= $row['id'] ?>" class="icon-btn icon-primary">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if (canPerformAction($conn, 'crm_user_master', 'delete')): ?>
                                                <a href="javascript:void(0)" onclick="deleteUser(<?= $row['id'] ?>)" class="icon-btn">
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

<script>
function deleteUser(id){
    Swal.fire({
        title: "Are you sure?",
        text: "You cannot undo this!",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Yes, Delete"
    }).then((res)=>{
        if(res.isConfirmed){
            window.location = "?type=delete&id=" + encodeURIComponent(id);
        }
    });
}
</script>


<?php include("footer.php"); ?>
