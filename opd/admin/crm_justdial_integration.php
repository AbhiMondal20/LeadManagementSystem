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
    checkPageAccess($conn, 'crm_justdial_integration', 'view');
    
    if (isset($_GET['type']) && $_GET['type'] === 'delete' && intval($_GET['id']) > 0) {
        checkPageAccess($conn, 'crm_justdial_integration', 'delete');
        $id = intval($_GET['id']);
        $stmt = $cmrleads->prepare("DELETE FROM crm_justdial_integration WHERE id=? AND clinic_id=?");
        $stmt->bind_param("ii", $id, $clinicId);
        if ($stmt->execute()) {
            echo "<script>
                    Swal.fire('Deleted!', 'CRM Source deleted successfully.', 'success');
                    setTimeout(() => {
                        window.location.href='crm_justdial_integration';
                    }, 1500);
                  </script>";
            exit;
        } else {
            echo "<script>alert('Delete Error: " . $stmt->error . "');</script>";
        }
    }

?>

<!-- Content Wrapper -->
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
                    <?php if (canPerformAction($conn, 'crm_justdial_integration', 'add')): ?>
                    <a href="add_crm_justdial_integration" class="btn btn-info btn-sm waves-effect waves-light">
                        <i class="fa-solid fa-circle-plus"></i> Add New
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="row">
                <div class="box">
                    <div class="card-header bg-primary text-white">
                        <i class="fa-solid fa-clipboard-list me-1"></i> CRM Justdial Integration
                    </div>
                    <div class="box-body">
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table id="example" class="table table-hover display nowrap margin-top-10 w-p100">
                                <thead>
                                    <tr>
                                        <th>SL. No</th>
                                        <th>Source</th>
                                        <th>Company Name</th>
                                        <th>Mobile</th>
                                        <th>Address</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php
                                   
                                    $sql = "SELECT `id`, `clinic_id`, `company_name`, `logo`, `address`, `phone`, `mobile`, `email`, `website`, `distance_filter`, `time_filter`, `tax_id`, `company_id`, `currency`, `backend_tab_favicon`, `login_background_image`, `color`, `menubar_logo_icon`, `menubar_logo`, `is_GPS_feature`, `status` FROM `crm_justdial_integration` WHERE clinic_id = $clinicId";
                                    $stmt = $cmrleads->prepare($sql);
                                    $stmt->execute();
                                    $stmt = $stmt->get_result();
                                    $sno = 1;
                                    while ($row = $stmt->fetch_assoc()):
                                    ?>
                                        <tr>
                                            <td><?= $sno++; ?></td>
                                            <td><?php echo 'Justdial'; ?></td>
                                            <td><?= ucfirst(htmlspecialchars($row['company_name'])); ?></td>
                                            <td><?= ucfirst(htmlspecialchars($row['address'])); ?></td>
                                            <td><?= ucfirst(htmlspecialchars($row['mobile'])); ?></td>
                                            <td>
                                                <?= ($row['status'] == 1) 
                                                    ? "<span class='badge bg-success'>Active</span>" 
                                                    : "<span class='badge bg-danger'>Inactive</span>"; ?>
                                            </td>
                                            <td class="text-center">
                                                <div class="d-flex gap-1 justify-content-center action-icons">
                                                    <?php if (canPerformAction($conn, 'crm_justdial_integration', 'edit')): ?>
                                                        <a href="add_crm_justdial_integration?id=<?= $row['id'] ?>" class="icon-btn icon-primary">
                                                            <i class="fa-solid fa-pen-to-square"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if (canPerformAction($conn, 'crm_justdial_integration', 'delete')): ?>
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


<!-- Delete Confirmation Script -->
<script>
$(document).on('click', '.delete-source', function () {

    let id = $(this).data('id');

    Swal.fire({
        title: "Are you sure?",
        text: "This CRM Source will be permanently deleted!",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#d33",
        cancelButtonColor: "#3085d6",
        confirmButtonText: "Yes, delete it!"
    }).then((result) => {

        if (result.isConfirmed) {
            window.location.href = "?type=delete&id=" + id;
        }

    });

});
</script>


<?php include('footer.php'); ?>
