<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../login';</script>";
    exit;
}

$login_username = $_SESSION['username'];
include('header.php');
// only access admin
// checkPageAccess($conn, 'User_Master', 'add');

?>

<!-- Include SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="content-wrapper">
    <div class="container-full">
        <div class="content-header">
            <div class="d-flex align-items-center">
                <div class="me-auto">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/"><i class="fa fa-home"></i></a></li>
                        <li class="breadcrumb-item">User</li>
                        <li class="breadcrumb-item active">Add User</li>
                        <li class="breadcrumb-item active" ><a class="btn btn-sm btn-info text-white" onclick="goBack()"><i class="fa-solid fa-backward"></i> Back</a></li>
                    </ol>
                </div>
            </div>
        </div>

        <!-- User Form -->
        <section class="content">
            <div class="box">
                <div class="box-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row">

                            <div class="col-md-6">
                                <label>Username</label>
                                <input type="text" name="dUSERNAME" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label>Password</label>
                                <input type="password" name="dPASSWORD" class="form-control" required maxlength="8">
                            </div>

                            <div class="col-md-6">
                                <label>Full Name</label>
                                <input type="text" name="UNAME" class="form-control">
                            </div>

                            <div class="col-md-6">
                                <label>Phone</label>
                                <input type="text" name="phone" class="form-control" maxlength="10">
                            </div>

                            <div class="col-md-6">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control">
                            </div>

                            <div class="col-md-6">
                                <label>DB Year</label>
                                <input type="text" name="DBYEAR" class="form-control">
                            </div>

                            <div class="col-md-6">
                                <label>Profile Image</label>
                                <input type="file" name="img" class="form-control" accept="image/*" onchange="previewImage(event)">
                                <br>
                                <img id="imgPreview" src="#" alt="Image Preview" style="display:none; max-width:120px; max-height:120px; border:1px solid #ccc; border-radius:50%;"/>
                            </div>
                            <script>
                                function previewImage(event) {
                                    var reader = new FileReader();
                                    reader.onload = function(){
                                        var output = document.getElementById('imgPreview');
                                        output.src = reader.result;
                                        output.style.display = 'block';
                                    };
                                    if(event.target.files[0]){
                                        reader.readAsDataURL(event.target.files[0]);
                                    }
                                }
                            </script>

                            <div class="col-md-6">
                                <label>Role</label>
                                <select name="role" class="form-control" required>
                                    <option value="">Select</option>
                                    <option value="administrator">Admin</option>
                                    <option value="accountant">Accountant</option>
                                    <option value="doctor">Doctor</option>
                                    <option value="pharmacist">Pharmacist</option>
                                    <option value="pathologist">Pathologist</option>
                                    <option value="radiologist">Radiologist</option>
                                    <option value="superadmin">Super Admin</option>
                                    <option value="receptionist">Receptionist</option>
                                    <option value="nurse">Nurse</option>
                                    <option value="staff">Staff</option>
                                </select>
                            </div>

                            <div class="col-md-12">
                                <label>Access</label><br>
                                <?php
                                $accessAreas = [
                                    'Master',
                                    'Patient List',
                                    'New Registration',
                                    'OPD Billing',
                                    'Due Payment',
                                    'Return Billing',
                                    'Money Receipt',
                                    'Radiology Report',
                                    'Pathology Report',
                                    'Billing Report',
                                    'Appointment',
                                    'Doctor Share',
                                    'Center Share',
                                    'All'
                                ];
                                ?>
                                <script>
                                function toggleAllAccess(source) {
                                    const checkboxes = document.querySelectorAll('input[name="access[]"]');
                                    if (source.checked && source.value === 'All') {
                                        checkboxes.forEach(cb => { cb.checked = true; });
                                    } else if (!source.checked && source.value === 'All') {
                                        checkboxes.forEach(cb => { cb.checked = false; });
                                    }
                                    // If any other checkbox is unchecked, untick 'All'
                                    if (source.value !== 'All' && !source.checked) {
                                        document.getElementById('access_All').checked = false;
                                    }
                                    // If all except 'All' are checked, tick 'All'
                                    if (source.value !== 'All' && source.checked) {
                                        const allExceptAll = Array.from(checkboxes).filter(cb => cb.value !== 'All');
                                        if (allExceptAll.every(cb => cb.checked)) {
                                            document.getElementById('access_All').checked = true;
                                        }
                                    }
                                }
                                </script>
                                <?php
                                foreach ($accessAreas as $area) {
                                    $onclick = 'onclick="toggleAllAccess(this)"';
                                    $id = 'access_' . $area;
                                    // Give the "all" checkbox a unique id for reference in JS
                                    if ($area === 'all') {
                                        $id = 'access_all';
                                    }
                                    echo '<div class="form-check form-check-inline" style="cursor:pointer;">
                                            <input class="form-check-input" type="checkbox" name="access[]" value="' . $area . '" id="' . $id . '" ' . $onclick . '>
                                            <label class="form-check-label text-capitalize" for="' . $id . '" style="cursor:pointer;">' . $area . '</label>
                                          </div>';
                                }
                                ?>
                            </div>

                            <div class="col-md-6">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="Active">Active</option>
                                    <option value="Inactive">Inactive</option>
                                </select>
                            </div>

                        </div>

                        <br>
                        <div class="text-center">
                            <button type="submit" name="save" class="btn btn-info">Save User</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>
</div>

<?php
// Insert User
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save'])) {
    $dUSERNAME = trim($_POST['dUSERNAME']);
    $dPASSWORD = password_hash(trim($_POST['dPASSWORD']), PASSWORD_DEFAULT);
    $img = '';
    $DBYEAR = $_POST['DBYEAR'] ?? '';
    $UNAME = $_POST['UNAME'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $regmod = $_POST['role'] ?? '';
    $status = $_POST['status'] ?? 'Inactive';
    $access = isset($_POST['access']) ? implode(",", $_POST['access']) : '';

    // Check if username already exists
    $checkUser = $conn->prepare("SELECT userid FROM dba WHERE dUSERNAME = ?");
    $checkUser->bind_param("s", $dUSERNAME);
    $checkUser->execute();
    $checkUser->store_result();

    if ($checkUser->num_rows > 0) {
        echo '<script>Swal.fire("Error", "Username already exists!", "error");</script>';
    } else {
        // Upload image if exists
        if (!empty($_FILES['img']['name']) && $_FILES['img']['error'] == 0) {
            $img_name = time() . '_' . basename($_FILES['img']['name']);
            $target_dir = "upload/";
            $target_file = $target_dir . $img_name;
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            if (move_uploaded_file($_FILES['img']['tmp_name'], $target_file)) {
                $img = $img_name;
            }
        }

        // Insert into DB
        $stmt = $conn->prepare("INSERT INTO dba (dUSERNAME, dPASSWORD, img, DBYEAR, UNAME, phone, email, regmod, access, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssss", $dUSERNAME, $dPASSWORD, $img, $DBYEAR, $UNAME, $phone, $email, $regmod, $access, $status);

        if ($stmt->execute()) {
            echo '<script>
                    Swal.fire("Success", "User added successfully!", "success").then(() => {
                        window.location.href = "user-master.php";
                    });
                  </script>';
        } else {
            echo '<script>Swal.fire("Error", "Failed to insert user.", "error");</script>';
        }

        $stmt->close();
    }

    $checkUser->close();
}

include('footer.php');
?>
