<?php
session_start();
if (isset($_SESSION['login']) && $_SESSION['login'] == true) {
    $login_username = $_SESSION['username'];
    $login_userid = $_SESSION['userid'] ?? 0;
    $clinicId  = (int)($_SESSION['clinicId'] ?? 0);
    $role = $_SESSION['role'] ?? '';
    
} else {
    echo "<script>location.href='../../login';</script>";
    exit;
}

include ('header.php');
checkPageAccess($conn, 'test_master', 'add');

// Helper: resolve dept name to id (used for CSV when dept name provided)
function getDeptIdByName($conn, $deptName) {
    $deptName = trim($deptName);
    if ($deptName === '') return 0;
    $sql = "SELECT id FROM deptmaster WHERE dept = ? LIMIT 1";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "s", $deptName);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $id);
        if (mysqli_stmt_fetch($stmt)) {
            mysqli_stmt_close($stmt);
            return (int)$id;
        }
        mysqli_stmt_close($stmt);
    }
    return 0;
}

// Helper: sanitize posted string
function post_str($name) {
    return isset($_POST[$name]) ? trim($_POST[$name]) : '';
}
?>

<div class="content-wrapper">
    <div class="container-full">
        <div class="content-header">
            <div class="d-flex align-items-center">
                <div class="me-auto">
                    <a href="#" onclick="history.back()" aria-label="Go back">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <i class="fa-solid fa-clipboard-list me-1"></i> Test Master
                </div>

                <div class="box-body" style="max-height: 500px; overflow-x: auto;">
                    <div class="row">
                        <div class="col">
                            <form novalidate method="POST" enctype="multipart/form-data">
                                <div class="row">
                                    <!-- Code -->
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <h5>Code</h5>
                                           <div class="controls">
                                                <?php
                                                $sql = "SELECT MAX(CAST(code AS UNSIGNED)) AS max_code
                                                        FROM servmaster
                                                        WHERE code REGEXP '^[0-9]+$'";
                                                
                                                $result = mysqli_query($conn, $sql);
                                                $next_code = "000001";
                                                
                                                if ($result && $row = mysqli_fetch_assoc($result)) {
                                                    $next_number = intval($row['max_code']) + 1;
                                                    $next_code = str_pad($next_number, 6, '0', STR_PAD_LEFT);
                                                }
                                                ?>
                                                <input type="text" name="code[]" class="form-control"
                                                       value="<?= htmlspecialchars($next_code) ?>" readonly required>

                                            </div>

                                        </div>
                                    </div>

                                    <!-- Centre -->
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <h5>Centre <span class="text-danger">*</span></h5>

                                            <input list="centrelist" id="centre_input" class="form-control" required>
                                            <input type="hidden" name="centre" id="centre_id">

                                            <datalist id="centrelist">
                                                <?php
                                                if($role == 'superadmin')
                                                {
                                                    $sql = "SELECT id, clinic_name FROM clinic_info WHERE status = 1";
                                                
                                                }else{
                                                     $sql = "SELECT id, clinic_name FROM clinic_info WHERE status = 1 AND id = $clinicId";
                                                }
                                                
                                                
                                                
                                                $stmt = mysqli_query($conn, $sql);
                                                while ($row = mysqli_fetch_assoc($stmt)) {
                                                    $clinic_name = htmlspecialchars($row['clinic_name']);
                                                    $id = $row['id'];
                                                    echo '<option data-id="' . $id . '" value="' . $clinic_name . '"></option>';
                                                }
                                                ?>
                                            </datalist>
                                        </div>
                                    </div>

                                    <!-- Department -->
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <h5>Department <span class="text-danger">*</span></h5>
                                            <input list="deptlist" id="dept_input" class="form-control" required>
                                            <input type="hidden" name="dept" id="dept_id">
                                            <datalist id="deptlist">
                                                <?php
                                                if($role == 'superadmin'){
                                                    $sql = "SELECT id, dept FROM deptmaster WHERE status = 1";
                                                }else{
                                                    $sql = "SELECT id, dept FROM deptmaster WHERE status = 1 AND clinic_id = $clinicId";
                                                }
                                                $stmt = mysqli_query($conn, $sql);
                                                if ($stmt === false) {
                                                    die("Query failed: " . mysqli_error($conn));
                                                }
                                                while ($row = mysqli_fetch_assoc($stmt)) {
                                                    $id = $row['id'];
                                                    $dept = htmlspecialchars($row['dept']);
                                                    echo '<option data-id="' . $id . '" value="' . $dept . '"></option>';
                                                }
                                                ?>
                                            </datalist>
                                        </div>
                                    </div>

                                    <!-- Modality (single default for the main form; CSV supports per-row modality) -->
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <h5>Modality</h5>
                                            <input type="text" name="modality" class="form-control">
                                        </div>
                                    </div>

                                    <!-- Test Name -->
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <h5>Test Name<span class="text-danger">*</span></h5>
                                            <input type="text" name="servname" placeholder="" class="form-control"
                                                required data-validation-required-message="This field is required">
                                        </div>
                                    </div>

                                    <div class="col-md-3" style="display:none;">
                                        <div class="form-group">
                                            <h5>Price</h5>
                                            <input type="text" name="servrate0" placeholder="" class="form-control">
                                        </div>
                                    </div>

                                    <!-- Status -->
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <h5>status<span class="text-danger">*</span></h5>
                                            <select name="ServFlag" class="form-control" required>
                                                <option value="Y">Active</option>
                                                <option value="N">Deactive</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <!-- Categories -->
                                <div class="row">
                                    <div class="col-12 mt-4">
                                        <hr>
                                        <h2>CATEGORY:</h2>
                                        <?php
                                        $sno = 0;
                                        $sql = "SELECT id, cate FROM catemaster WHERE status = '1'";
                                        $stmt = mysqli_query($conn, $sql);
                                        while ($row = mysqli_fetch_array($stmt)) {
                                            $id = $row['id'];
                                            $cate = $row['cate'];
                                            $sno = $sno + 1;
                                            ?>
                                            <div class="form-group row">
                                                <label class="col-form-label col-md-2"><?php echo $sno; ?>.</label>
                                                <label class="col-form-label col-md-2"><?php echo htmlspecialchars($cate); ?></label>
                                                <input class="form-control col-md-2" type="hidden" name="cate[]"
                                                    value="<?php echo htmlspecialchars($cate); ?>">
                                                <div class="col-md-8">
                                                    <input class="form-control" type="text" name="cateVal[]">
                                                </div>
                                            </div>
                                        <?php } ?>
                                    </div>
                                </div>

                                <center>
                                    <div class="text-xs-right">
                                        <button type="submit" class="btn btn-info" name="save">SAVE</button>
                                    </div>
                                </center>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- CSV Upload -->
        <section class="content">
            <div class="box">
                <div class="box-body">
                    <div class="row">
                        <div class="col">
                            <form novalidate method="POST" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="form-group">
                                            <h5>Test Category (Upload CSV File)<span class="text-danger">*</span>
                                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                                <a href="load/get_Test_CSV_file.php" Download>
                                                    <i class="fa-solid fa-download"></i> Download Format</a>
                                            </h5>
                                            <input type="file" name="testName" placeholder="Upload CSV File"
                                                class="form-control" required data-validation-required-message="This field is required">
                                        </div>
                                    </div>
                                </div>
                                <div class="text-xs-right">
                                    <button type="submit" class="btn btn-info" name="uploadCSV">SAVE</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>

    </div>
</div>

<script>
    function swal(title, text = '', icon = '') {
        Swal.fire(title, text, icon);
    }
</script>

<!-- JS: datalist -> hidden id mapping and validation -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Centre mapping
    const centreInput = document.getElementById('centre_input');
    const centreId = document.getElementById('centre_id');
    const centreOptions = document.querySelectorAll('#centrelist option');

    function setCentreIdFromInput() {
        const v = centreInput.value.trim();
        let matched = false;
        centreOptions.forEach(opt => {
            if (opt.value === v) {
                centreId.value = opt.dataset.id;
                matched = true;
            }
        });
        if (!matched) centreId.value = "";
    }
    if (centreInput) centreInput.addEventListener('input', setCentreIdFromInput);

    // Dept mapping
    const deptInput = document.getElementById('dept_input');
    const deptId = document.getElementById('dept_id');
    const deptOptions = document.querySelectorAll('#deptlist option');

    function setDeptIdFromInput() {
        const v = deptInput.value.trim();
        let matched = false;
        deptOptions.forEach(opt => {
            if (opt.value === v) {
                deptId.value = opt.dataset.id;
                matched = true;
            }
        });
        if (!matched) deptId.value = "";
    }
    if (deptInput) deptInput.addEventListener('input', setDeptIdFromInput);

    // Optional: prevent form submit if centre or dept not selected
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (form.querySelector('button[name="save"]')) {
                if (!centreId.value) {
                    e.preventDefault();
                    swal('Validation Error', 'Please select a valid Centre from the list.', 'error');
                    return false;
                }
                if (!deptId.value) {
                    e.preventDefault();
                    swal('Validation Error', 'Please select a valid Department from the list.', 'error');
                    return false;
                }
            }
            return true;
        });
    });
});
</script>

<!-- insert data -->
<?php
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['save'])) {

    $login_username = $_SESSION['username'] ?? '';
    $success = true;
    $now = date("Y-m-d H:i:s");

    // Basic inputs
    $servname  = trim($_POST['servname'] ?? '');
    $dept_id   = intval($_POST['dept'] ?? 0);
    $ServFlag  = $_POST['ServFlag'] ?? 'Y';
    $clinic_id = intval($_POST['centre'] ?? 0);
    $main_modality = trim($_POST['modality'] ?? '');

    if ($servname === '' || $clinic_id === 0) {
        echo "<script>Swal.fire('Error','Required fields missing','error');</script>";
        exit;
    }

    if (empty($_POST['cateVal']) || !is_array($_POST['cateVal'])) {
        echo "<script>Swal.fire('Error','No category values provided','error');</script>";
        exit;
    }

    /* ================= TRANSACTION START ================= */
    mysqli_begin_transaction($conn);

    /* ===== Duplicate Check ===== */
    $checkSql = "SELECT COUNT(*) 
                 FROM servmaster 
                 WHERE servname = ? AND clinic_id = ? AND cate = ?";
    $checkStmt = mysqli_prepare($conn, $checkSql);
    if (!$checkStmt) {
        mysqli_rollback($conn);
        die("Prepare failed (check): " . mysqli_error($conn));
    }

    /* ===== Insert Statement ===== */
    $insertSql = "INSERT INTO servmaster 
        (servname, cateVal, dept_id, ServFlag, added_by, date, modality, cate, code, clinic_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $insertStmt = mysqli_prepare($conn, $insertSql);
    if (!$insertStmt) {
        mysqli_rollback($conn);
        die("Prepare failed (insert): " . mysqli_error($conn));
    }

    foreach ($_POST['cateVal'] as $i => $cateVal) {

        if (trim($cateVal) === '') {
            continue;
        }

        $cate     = trim($_POST['cate'][$i] ?? '');
        $modality = trim($_POST['modality'][$i] ?? $main_modality);
        $code     = trim($_POST['code'][$i] ?? '');

        $cateValRate = floatval($cateVal);

        /* === Duplicate Check === */
        mysqli_stmt_bind_param($checkStmt, "sis", $servname, $clinic_id, $cate);
        mysqli_stmt_execute($checkStmt);
        mysqli_stmt_bind_result($checkStmt, $count);
        mysqli_stmt_fetch($checkStmt);
        mysqli_stmt_free_result($checkStmt);

        if ($count > 0) {
            mysqli_rollback($conn);
            echo "<script>
                Swal.fire('Error','Service already exists for category: {$cate}','error');
            </script>";
            exit;
        }

        /* === Insert === */
        mysqli_stmt_bind_param(
            $insertStmt,
            "sdissssssi",
            $servname,
            $cateValRate,
            $dept_id,
            $ServFlag,
            $login_username,
            $now,
            $modality,
            $cate,
            $code,
            $clinic_id
        );

        if (!mysqli_stmt_execute($insertStmt)) {
            mysqli_rollback($conn);
            echo "<script>
                Swal.fire('Error','Insert failed: " . addslashes(mysqli_stmt_error($insertStmt)) . "','error');
            </script>";
            exit;
        }
    }

    /* ================= COMMIT ================= */
    mysqli_commit($conn);

    mysqli_stmt_close($checkStmt);
    mysqli_stmt_close($insertStmt);

    /* ===== Activity Log ===== */
    $desc = "Added Test: {$servname} | DeptID: {$dept_id} | ClinicID: {$clinic_id}";
    logActivity($conn, 'Insert Test', $desc);

    echo "<script>
        Swal.fire('Success','Service saved successfully!','success');
        setTimeout(function(){
            window.location.href = 'test_master';
        }, 1000);
    </script>";
}

// CSV Upload
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["uploadCSV"])) {
    if (isset($_FILES["testName"]) && $_FILES["testName"]["error"] == UPLOAD_ERR_OK) {
        $csvFile = $_FILES["testName"]["tmp_name"];
        if (($fileHandle = fopen($csvFile, "r")) !== false) {
            // read header row and skip (if present)
            $header = fgetcsv($fileHandle);

            $added_by = $login_username;
            $date = date("Y-m-d H:i:s");

            // Prepare statements used inside loop
            $checkSql = "SELECT COUNT(*) FROM servmaster WHERE servname = ?";
            $checkStmt = mysqli_prepare($conn, $checkSql);

            // Update statement: dept_id (i), modality (s), ServFlag (s), cate (s), cateVal (d), code (s), added_by (s), servname (s)
            $updateSql = "UPDATE servmaster SET dept_id = ?, modality = ?, ServFlag = ?, cate = ?, cateVal = ?, code = ?, added_by = ? WHERE servname = ?";
            $updateStmt = mysqli_prepare($conn, $updateSql);

            // Insert statement: servname, cateVal, dept_id, ServFlag, added_by, date, modality, code, clinic_id
            $insertSql = "INSERT INTO servmaster (servname, cateVal, dept_id, ServFlag, added_by, date, modality, code, clinic_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $insertStmt = mysqli_prepare($conn, $insertSql);

            if (!$checkStmt || !$updateStmt || !$insertStmt) {
                fclose($fileHandle);
                die("Prepare failed (CSV): " . mysqli_error($conn));
            }

            while (($data = fgetcsv($fileHandle, 1000, ",")) !== false) {
                // Expected columns per your format:
                // 0: dept (name or id), 1: modality, 2: servname, 3: ServFlag, 4: cate, 5: cateVal (servrate), 6: code
                $dept = isset($data[0]) ? trim($data[0]) : '';
                $modality = isset($data[1]) ? trim($data[1]) : '';
                $servname = isset($data[2]) ? trim($data[2]) : '';
                $ServFlag = isset($data[3]) ? trim($data[3]) : 'Y';
                $cate = isset($data[4]) ? trim($data[4]) : '';
                $cateVal = isset($data[5]) ? trim($data[5]) : '';
                $code = isset($data[6]) ? trim($data[6]) : '';

                if ($servname === '') continue; // skip empty rows

                // Resolve dept to id: if numeric use as id, else try find by name
                if (is_numeric($dept) && intval($dept) > 0) {
                    $dept_id = intval($dept);
                } else {
                    $dept_id = getDeptIdByName($conn, $dept);
                }

                // Check if service exists (use COUNT)
                mysqli_stmt_bind_param($checkStmt, "s", $servname);
                mysqli_stmt_execute($checkStmt);
                mysqli_stmt_bind_result($checkStmt, $exists_count);
                mysqli_stmt_fetch($checkStmt);
                mysqli_stmt_reset($checkStmt);

                if ($exists_count > 0) {
                    // Update existing record
                    // types: i s s s d s s s  -> dept_id (i), modality (s), ServFlag (s), cate (s), cateVal (d), code (s), added_by (s), servname (s)
                    $cateVal_num = is_numeric($cateVal) ? floatval($cateVal) : 0.0;
                    mysqli_stmt_bind_param($updateStmt, "isssdsss",
                        $dept_id,
                        $modality,
                        $ServFlag,
                        $cate,
                        $cateVal_num,
                        $code,
                        $added_by,
                        $servname
                    );
                    if (!mysqli_stmt_execute($updateStmt)) {
                        $err = mysqli_stmt_error($updateStmt);
                        echo "<script>Swal.fire('Error!', 'Error updating data: " . addslashes($err) . "', 'error');</script>";
                        break;
                    }
                } else {
                    // Insert new record
                    $cateVal_num = is_numeric($cateVal) ? floatval($cateVal) : 0.0;
                    $clinic_id = 0; // unknown from CSV
                    // types: s d i s s s s s i  -> servname, cateVal, dept_id, ServFlag, added_by, date, modality, code, clinic_id
                    mysqli_stmt_bind_param($insertStmt, "sdisssssi",
                        $servname,
                        $cateVal_num,
                        $dept_id,
                        $ServFlag,
                        $added_by,
                        $date,
                        $modality,
                        $code,
                        $clinic_id
                    );
                    if (!mysqli_stmt_execute($insertStmt)) {
                        $err = mysqli_stmt_error($insertStmt);
                        echo "<script>Swal.fire('Error!', 'Error inserting data: " . addslashes($err) . "', 'error');</script>";
                        break;
                    }
                }
            } // end while

            // close prepared statements
            if (isset($checkStmt)) mysqli_stmt_close($checkStmt);
            if (isset($updateStmt)) mysqli_stmt_close($updateStmt);
            if (isset($insertStmt)) mysqli_stmt_close($insertStmt);

            fclose($fileHandle);

            echo "<script>
                Swal.fire('Success!', 'Data processed successfully.', 'success');
                setTimeout(function(){ window.location.href = window.location.href; }, 1000);
            </script>";

           // LOG: CSV insert
    $desc = "CSV Insert: $servname | Cate: $cate | Rate: $cateVal_num | DeptID: $dept_id | Code: $code";
    logActivity($conn, 'Insert Test', $desc);
        } else {
            echo "<script>Swal.fire('Error!', 'Cannot open uploaded file.', 'error');</script>";
        }
    } else {
        echo "<script>Swal.fire('Error!', 'Failed to upload file.', 'error');</script>";
    }
}

include ('footer.php');
?>
