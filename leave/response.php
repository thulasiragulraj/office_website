<?php
header("Content-Type: application/json");

$pdo = require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/jwt.php';

// ---- ✅ Method validation ----
if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method. Only PATCH is allowed."
    ]);
    exit;
}


// 🔑 Get Authorization header
$headers    = getallheaders();
$authHeader = $headers['Authorization'] ?? '';

if (!$authHeader) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Authorization token missing"]);
    exit;
}

$token = str_replace("Bearer ", "", $authHeader);

try {
    // ✅ Verify JWT
    $decoded = verify_jwt($token);
    $role    = $decoded->data->role ?? null;

    if ($role !== "admin") {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Access denied: Admins only"]);
        exit;
    }
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode([
        "status"  => "error",
        "message" => "Invalid token",
        "error"   => $e->getMessage()
    ]);
    exit;
}

// ✅ Get JSON input
$input       = json_decode(file_get_contents("php://input"), true);
$employee_id = $input['employee_id'] ?? null;
$leave_date  = strtolower(trim($input['leave_date'] ?? null));

if (!$employee_id || !$leave_date) {
    echo json_encode(["success" => false, "message" => "employee_id and leave_date are required"]);
    exit;
}

// 🔎 Step 1: Check pending leave
$sqlCheck = "SELECT request_status FROM leave_request1 
             WHERE employee_id = :employee_id AND leave_date = :leave_date";
$stmtCheck = $pdo->prepare($sqlCheck);
$stmtCheck->execute([
    ':employee_id' => $employee_id,
    ':leave_date'  => $leave_date
]);
$row = $stmtCheck->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    echo json_encode(["success" => false, "message" => "No leave request found for this employee/date"]);
    exit;
}

if ($row['request_status'] == 1) {
    echo json_encode(["success" => false, "message" => "Leave request already approved"]);
    exit;
}

// ✅ Step 2: Update request_status from 0 → 1
$sql = "UPDATE leave_request1 
        SET request_status = 1 
        WHERE employee_id = :employee_id 
          AND leave_date = :leave_date 
          AND request_status = 0";

$stmt   = $pdo->prepare($sql);
$stmt->execute([
    ':employee_id' => $employee_id,
    ':leave_date'  => $leave_date
]);

if ($stmt->rowCount() > 0) {
    echo json_encode(["success"=> true, "message" => "Leave request approved successfully"]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to approve leave request"]);
}
