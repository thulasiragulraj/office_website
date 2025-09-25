<?php
header("Content-Type: application/json");

$pdo = require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/jwt.php';


// ---- ✅ Method validation ----
if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method. Only PUT is allowed."
    ]);
    exit;
}


// 🔑 Get Authorization header
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? '';

if (!$authHeader) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Authorization token missing"]);
    exit;
}

$token = str_replace("Bearer ", "", $authHeader);

try {
    $decoded = verify_jwt($token);
    $role = $decoded->data->role;

    // 🔐 Only admin can deactivate
    if ($role !== "admin") {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Access denied: Admins only"]);
        exit;
    }

    // ✅ Get input
    $data = json_decode(file_get_contents("php://input"), true);
    $employee_id = trim($data["employee_id"] ?? "");

    if (empty($employee_id)) {
        echo json_encode(["success" => false, "message" => "employee_id required"]);
        exit;
    }

    // 🔍 Check if employee exists
    $stmt = $pdo->prepare("SELECT * FROM employee WHERE employee_id = ?");
    $stmt->execute([$employee_id]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$employee) {
        echo json_encode(["success" => false, "message" => "Employee not found"]);
        exit;
    }

    // 🔄 Deactivate employee (employee + users1)
    $stmt1 = $pdo->prepare("UPDATE employee SET status = 'inactive' WHERE employee_id = ?");
    $stmt1->execute([$employee_id]);

    $stmt2 = $pdo->prepare("UPDATE users1 SET status = 'inactive' WHERE employee_id = ?");
    $stmt2->execute([$employee_id]);

    echo json_encode([
        "success"=> true,
        "message" => "Employee account deactivated successfully",
        "employee_id" => $employee_id
    ]);

} catch (Exception $e) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Invalid or expired token",
        "error" => $e->getMessage()
    ]);
}
