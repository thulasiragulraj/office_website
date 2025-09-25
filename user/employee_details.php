<?php
header("Content-Type: application/json");

$pdo = require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/jwt.php';

// ---- ✅ Method validation ----
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method. Only POST is allowed."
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

    // 🔐 Only admin can insert employee details
    if ($role !== "admin") {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Access denied: Admins only"]);
        exit;
    }

    // ✅ Read input
    $data = json_decode(file_get_contents("php://input"), true);
    $employee_id   = trim($data["employee_id"] ?? "");
    $name          = strtolower(trim($data["name"] ?? ""));
    $dept          = strtolower(trim($data["dept"] ?? ""));
    $joining_date  =$data["joining_date"] ?? date("Y-m-d");

    if (empty($employee_id) || empty($name) || empty($dept)) {
        echo json_encode(["success" => false, "message" => "employee_id, name, dept required"]);
        exit;
    }

    // 🔍 Check if employee_id exists in users1
    $stmt = $pdo->prepare("SELECT * FROM users1 WHERE employee_id = ?");
    $stmt->execute([$employee_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(["success" => false, "message" => "employee_id not found in users1"]);
        exit;
    }

    // 🔍 Prevent duplicate employee entry
    $stmt = $pdo->prepare("SELECT * FROM employee WHERE employee_id = ?");
    $stmt->execute([$employee_id]);
    if ($stmt->rowCount() > 0) {
        echo json_encode(["success" => false, "message" => "Employee already exists"]);
        exit;
    }

    // 📝 Insert into employee table using employee_id
    $stmt = $pdo->prepare("INSERT INTO employee (name, dept, joining_date, employee_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $dept, $joining_date, $employee_id]);

    echo json_encode([
        "success"=> true,
        "message" => "Employee details inserted successfully",
        "data" => [
            "employee_id" => $employee_id,
            "name"        => $name,
            "dept"        => $dept,
            "joining_date"=> $joining_date
        ]
    ]);

} catch (Exception $e) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Invalid or expired token",
        "error" => $e->getMessage()
    ]);
}
