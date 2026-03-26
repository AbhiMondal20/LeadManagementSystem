<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET");
header("Access-Control-Allow-Headers: Content-Type, Authorization, Access-Control-Allow-Headers, X-Requested-With");

include_once('../../db_conn.php'); // ✅ Database connection

// ------------------ CONFIG ------------------
// 🔐 Use a secure Bearer Token
$VALID_BEARER_TOKEN = "Abhitechbot_RxEaseERP_2025@SecureToken";
// --------------------------------------------

// ✅ Function: Verify Bearer Token
function authenticate() {
    global $VALID_BEARER_TOKEN;
    $headers = [];

    // Support both Apache & PHP built-in servers
    if (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
    } else {
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) == 'HTTP_') {
                $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value;
            }
        }
    }

    if (!isset($headers['Authorization'])) {
        echo json_encode(["success" => false, "message" => "Authorization header missing"]);
        http_response_code(401);
        exit;
    }

    $authHeader = $headers['Authorization'];
    if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        $token = $matches[1];
        if ($token === $VALID_BEARER_TOKEN) {
            return true; // ✅ Valid token
        } else {
            echo json_encode(["success" => false, "message" => "Invalid or expired token"]);
            http_response_code(403);
            exit;
        }
    } else {
        echo json_encode(["success" => false, "message" => "Malformed Authorization header"]);
        http_response_code(400);
        exit;
    }
}

// 🔐 Enforce Authentication for every request
authenticate();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // ✅ FETCH ALL REGISTRATION DATA
    $sql = "SELECT `id`, `rno`, `opid`, `se`, `rdate`, `rtime`, `paymentType`, 
                   `rtitle`, `rfname`, `rmname`, `rlname`, `rsex`, `rage`, 
                   `fname`, `radd1`, `radd2`, `rcity`, `rdist`, `rstate`, 
                   `phone`, `dept`, `rdoc`, `rdocname`, `wamt`, `rcountry`, 
                   `addedBy`, `date`, `modifiedBy`, `modifiedDate`, 
                   `visitType`, `uploadPrescription`, `visitDate`, clinic_id
            FROM registration";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        echo json_encode(["success" => true, "data" => $data]);
    } else {
        echo json_encode(["success" => false, "message" => "No records found"]);
    }

} elseif ($method === 'POST') {
    // ✅ INSERT NEW REGISTRATION DATA
    $input = json_decode(file_get_contents("php://input"), true);

    if (!$input) {
        echo json_encode(["success" => false, "message" => "Invalid JSON input"]);
        exit;
    }

    // 🔸 Sanitize Inputs
    $fields = [
        'rno','opid','se','rdate','rtime','paymentType','rtitle','rfname','rmname',
        'rlname','rsex','rage','fname','radd1','radd2','rcity','rdist','rstate','phone',
        'dept','rdoc','rdocname','wamt','rcountry','addedBy','visitType','uploadPrescription','visitDate', 'clinic_id'
    ];

    $data = [];
    foreach ($fields as $field) {
        $data[$field] = $conn->real_escape_string($input[$field] ?? '');
    }

    $sql = "INSERT INTO registration 
        (`rno`,`opid`,`se`,`rdate`,`rtime`,`paymentType`,`rtitle`,`rfname`,`rmname`,`rlname`,
         `rsex`,`rage`,`fname`,`radd1`,`radd2`,`rcity`,`rdist`,`rstate`,`phone`,`dept`,
         `rdoc`,`rdocname`,`wamt`,`rcountry`,`addedBy`,`visitType`,`uploadPrescription`,`visitDate`, 'clinic_id')
        VALUES (
         '{$data['rno']}','{$data['opid']}','{$data['se']}','{$data['rdate']}','{$data['rtime']}',
         '{$data['paymentType']}','{$data['rtitle']}','{$data['rfname']}','{$data['rmname']}','{$data['rlname']}',
         '{$data['rsex']}','{$data['rage']}','{$data['fname']}','{$data['radd1']}','{$data['radd2']}',
         '{$data['rcity']}','{$data['rdist']}','{$data['rstate']}','{$data['phone']}','{$data['dept']}',
         '{$data['rdoc']}','{$data['rdocname']}','{$data['wamt']}','{$data['rcountry']}','{$data['addedBy']}',
         '{$data['visitType']}','{$data['uploadPrescription']}','{$data['visitDate']}','{$data['clinic_id']}'
    )";

    if ($conn->query($sql)) {
        echo json_encode([
            "success" => true,
            "message" => "Registration added successfully",
            "id" => $conn->insert_id
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Database Error: " . $conn->error]);
    }

} else {
    echo json_encode(["success" => false, "message" => "Invalid Request Method"]);
}
?>
