<?php
header("Content-Type: application/json");

// Database connection
$pdo = require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/jwt.php'; // JWT functions

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// ---- ✅ Method validation ----
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method. Only POST is allowed."
    ]);
    exit;
}

// ----------------------------
// 🔑 Token validation
// ----------------------------
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? '';

if (!$authHeader) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Authorization token missing"]);
    exit;
}

$token = str_replace("Bearer ", "", $authHeader);

try {
    $decoded = verify_jwt($token); // Make sure this returns object with data->employee_id & data->role

    if (!in_array($decoded->data->role, ["user", "admin"])) {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Access denied"]);
        exit;
    }

    $employee_id = $decoded->data->employee_id ?? null;

    if (!$employee_id) {
        echo json_encode(["success" => false, "message" => "Employee ID missing in token"]);
        exit;
    }

} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Invalid or expired token"]);
    exit;
}

// ----------------------------
// 🔹 Process leave request
// ----------------------------
$input = json_decode(file_get_contents("php://input"), true);
$reason     = strtolower(trim($input['reason'] ?? ''));
$leave_date = strtolower(trim($input['leave_date'] ?? ''));

if (!$reason || !$leave_date) {
    echo json_encode(["success" => false, "message" => "reason and leave_date are required"]);
    exit;
}

// Optional: validate date format YYYY-MM-DD
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $leave_date)) {
    echo json_encode(["success" => false, "message" => "Invalid leave_date format. Use YYYY-MM-DD"]);
    exit;
}

// ----------------------------
// 🔹 Check for duplicate leave
// ----------------------------
$checkSql = "SELECT id FROM leave_request1 WHERE employee_id = :employee_id AND leave_date = :leave_date";
$stmt = $pdo->prepare($checkSql);
$stmt->execute([
    ':employee_id' => $employee_id,
    ':leave_date'  => $leave_date
]);

if ($stmt->rowCount() > 0) {
    echo json_encode(["success" => false, "message" => "Leave request for this date already exists"]);
    exit;
}

// ----------------------------
// 🔹 Insert leave request
// ----------------------------
$sql = "INSERT INTO leave_request1 (employee_id, reason, leave_date, request_status) 
        VALUES (:employee_id, :reason, :leave_date, 0)";

$stmt = $pdo->prepare($sql);
$result = $stmt->execute([
    ':employee_id' => $employee_id,
    ':reason'      => $reason,
    ':leave_date'  => $leave_date
]);

if ($result) {
    echo json_encode([
        "status"  => "success",
        "message" => "Leave request submitted successfully, pending admin approval"
    ]);
} else {
    echo json_encode([
        "status"  => "error",
        "message" => "Failed to submit leave request",
        "error"   => $stmt->errorInfo()
    ]);
}
?>
