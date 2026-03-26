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
checkPageAccess($conn, 'crm_leads', 'view');

// ---------------------------------------
// DELETE LEAD
// ---------------------------------------
if (isset($_GET['type']) && $_GET['type'] === 'delete' && !empty($_GET['id'])) {
    $id = intval($_GET['id']);

    $sql = "DELETE FROM crm_leads WHERE id=?";
    $stmt = $cmrleads->prepare($sql);
    if (!$stmt) {
        die("Error preparing statement: " . $cmrleads->error);
    }
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo "<script>
                swal('Success!', 'Lead deleted successfully!', 'success');
                setTimeout(()=>{ window.location='crm_leads'; },1500);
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
        <!-- HEADER -->
        <div class="content-header">
            <div class="d-flex align-items-center">

                <div class="me-auto">
                    <a href="#" onclick="history.back()">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                </div>

                <div>
                    <?php if (canPerformAction($conn, 'crm_leads', 'add')): ?>
                        <a href="add_crm_lead" class="btn btn-info btn-sm">
                            <i class="fa fa-plus-circle"></i> Add Lead
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <!-- LEADS TABLE -->
        <section class="content">
            <div class="row">
                <div class="box">
                    <div class="card-header bg-primary text-white">
                        <i class="fa-solid fa-address-book me-1"></i> CRM Leads
                    </div>
                    <div class="box-body">
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table id="example" class="table table-hover display nowrap margin-top-10 w-p100">
                                <thead>
                                    <tr>
                                        <th>SL</th>
                                        <th>Full Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Source</th>
                                        <th>Status</th>
                                        <th>Imported At</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php
                                    $sql = "SELECT l.*, s.source_name 
                                            FROM crm_leads l 
                                            LEFT JOIN crm_source_master s ON s.id = l.source_id 
                                            ORDER BY l.id DESC";

                                    $stmt = $cmrleads->query($sql);
                                    $sno = 1;
                                    while ($row = $stmt->fetch_assoc()):
                                ?>
                                    <tr>
                                        <td><?= $sno++ ?></td>

                                        <td><?= htmlspecialchars($row['full_name']) ?></td>

                                        <td><?= htmlspecialchars($row['email']) ?></td>

                                        <td><?= htmlspecialchars($row['phone']) ?></td>

                                        <td><?= htmlspecialchars($row['source_name']) ?></td>

                                        <td>
                                            <?php 
                                                if ($row['status'] == "new") 
                                                    echo "<span class='badge bg-info'>New</span>";
                                                elseif ($row['status'] == "in_progress")
                                                    echo "<span class='badge bg-warning'>In Progress</span>";
                                                elseif ($row['status'] == "converted")
                                                    echo "<span class='badge bg-success'>Converted</span>";
                                                else
                                                    echo "<span class='badge bg-secondary'>Closed</span>";
                                            ?>
                                        </td>

                                        <td><?= $row['imported_at'] ?></td>
                                        <td class="text-center">
                                            <div class="btn-group">
                                                <button class="btn btn-sm btn-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                    <i class="fa fa-cog"></i>
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-end">

                                                    <?php if (canPerformAction($conn, 'crm_leads', 'edit')): ?>
                                                        <a href="add_crm_lead?id=<?= $row['id'] ?>" class="dropdown-item">
                                                            <i class="fa fa-pencil"></i> Edit
                                                        </a>
                                                    <?php endif; ?>

                                                    <?php if (canPerformAction($conn, 'crm_leads', 'delete')): ?>
                                                        <a href="javascript:void(0);" 
                                                           class="dropdown-item text-danger delete-lead"
                                                           data-id="<?= $row['id'] ?>">
                                                           <i class="fa fa-trash"></i> Delete
                                                        </a>
                                                    <?php endif; ?>

                                                </div>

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

<!-- DELETE SCRIPT -->
<script>
$(document).on('click', '.delete-lead', function() {
    let id = $(this).data('id');
    swal({
        title: "Delete this lead?",
        text: "This cannot be undone.",
        icon: "warning",
        buttons: true,
        dangerMode: true,
    }).then((yes) => {
        if (yes) {
            window.location.href = "?type=delete&id=" + id;
        }
    });

});
</script>

<?php include('footer.php'); ?>
