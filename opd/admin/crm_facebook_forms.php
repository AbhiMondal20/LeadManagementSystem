<?php
    session_start();
    if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
        header("Location: ../../index");
        exit;
    }

    include("header.php");
    checkPageAccess($conn, 'crm_facebook_forms', 'view');
    $clinicId = intval($_SESSION['clinicId'] ?? 0);
    
    if (isset($_GET['type']) && $_GET['type'] === 'delete' && !empty($_GET['id'])) {
        
        $id = intval($_GET['id']);
        $clinicId = intval($_SESSION['clinicId'] ?? 0);
        $sql = "DELETE FROM crm_facebook_forms WHERE id = ? AND clinic_id = ?";
        $stmt = $cmrleads->prepare($sql);
        if (!$stmt) {
            die("Error preparing statement: " . $cmrleads->error);
        }
        $stmt->bind_param("ii", $id, $clinicId);
        if ($stmt->execute()) {
            echo "<script>
                    Swal.fire('Success!', 'Facebook Forms deleted successfully', 'success').then(function(){
                        window.location.href = 'crm_facebook_forms';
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
                    <?php if (canPerformAction($conn, 'crm_facebook_forms', 'add')): ?>
                        <a href="crm_add_facebook_forms" class="btn btn-info btn-sm">
                            <i class="fa-solid fa-circle-plus"></i> Add New Facebook Form
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <section class="content">
            <div class="row">
                <div class="box">
                    <div class="card-header bg-primary text-white">
                        <i class="fa-solid fa-list me-1"></i> CRM Facebook Form
                    </div>
                    <div class="box-body">
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table id="example" class="table table-hover display nowrap w-p100">
                            <thead class="bg-primary text-white">
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Form Id</th>
                                    <th>Facebook Page</th>
                                    <th>Campaign</th>
                                    <th>Corn Jobs Url</th>
                                    <th width="100">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            $i = '1';
                                $sql = "SELECT `id`, `lead_name`, `facebook_page_id`, `facebook_form_id`, `campaign`, `medium`, `source_name`, `salesperson`, `status`, `corn_jobs_url` FROM `crm_facebook_forms` WHERE clinic_id = '$clinicId'";
                                $result = $cmrleads->query($sql);
                                while ($row = $result->fetch_assoc()):
                            ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td><?= htmlspecialchars($row['lead_name']) ?></td>
                                    <td><?= htmlspecialchars($row['facebook_form_id']) ?></td>
                                    <td><?= htmlspecialchars($row['facebook_page_id']) ?></td>
                                    <td><?= htmlspecialchars($row['campaign']) ?></td>
                                     <td><?= $row['corn_jobs_url'] ?></td>
                                    <td class="text-center">
                                        
                                        
                                        <div class="d-flex gap-1 justify-content-center action-icons">
                                            <?php if (canPerformAction($conn, 'crm_facebook_forms', 'edit')): ?>
                                                <a target="_blank" href="crm_add_facebook_forms?id=<?= $row['id'] ?>" class="icon-btn icon-primary">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if (canPerformAction($conn, 'crm_facebook_forms', 'delete')): ?>
                                                <a href="javascript:void(0)" onclick="deleteForms(<?= $row['id'] ?>)" class="icon-btn">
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
    function deleteForms(id){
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
