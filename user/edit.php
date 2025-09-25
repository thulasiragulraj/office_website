<?php
header("Content-Type: application/json");

$pdo = require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/jwt.php';

// ---- ✅ Method validation ----
if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method. Only PATCH is allowed."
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

    // 🔐 Only admin can edit
    if ($role !== "admin") {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Access denied: Admins only"]);
        exit;
    }

    // ✅ Read input
    $data = json_decode(file_get_contents("php://input"), true);
    $employee_id = $data["employee_id"] ?? null;

    if (!$employee_id) {
        echo json_encode(["success" => false, "message" => "employee_id required"]);
        exit;
    }

    // 🔍 Check if employee exists
    $stmt = $pdo->prepare("SELECT id, name, dept, joining_date, employee_id FROM employee WHERE employee_id = ?");
    $stmt->execute([$employee_id]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$employee) {
        echo json_encode(["success" => false, "message" => "Employee not found"]);
        exit;
    }

    // ✅ Update fields if provided (convert to lowercase where needed)
    $updateFields = [];
    $params = [];

    if (!empty($data["name"])) {
        $updateFields[] = "name = ?";
        $params[] = strtolower(trim($data["name"]));
    }
    if (!empty($data["dept"])) {
        $updateFields[] = "dept = ?";
        $params[] = strtolower(trim($data["dept"]));
    }
    if (!empty($data["joining_date"])) {
        $updateFields[] = "joining_date = ?";
        $params[] = $data["joining_date"]; // date lowercase தேவையில்லை
    }

    if (count($updateFields) > 0) {
        $params[] = $employee_id;
        $sql = "UPDATE employee SET " . implode(", ", $updateFields) . " WHERE employee_id = ?";
        $stmtUpdate = $pdo->prepare($sql);
        $stmtUpdate->execute($params);
    }

    // ✅ Fetch updated data
    $stmt = $pdo->prepare("SELECT id, name, dept, joining_date, employee_id FROM employee WHERE employee_id = ?");
    $stmt->execute([$employee_id]);
    $updatedEmployee = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "success"=> true,
        "message" => "Employee updated successfully",
        "data" => $updatedEmployee
    ]);

} catch (Exception $e) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Invalid or expired token",
        "error" => $e->getMessage()
    ]);
}
