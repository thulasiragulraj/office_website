<?php
header("Content-Type: application/json");

$pdo = require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/jwt.php';

// ---- ✅ Method validation ----
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method. Only GET is allowed."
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

    // 🔐 Only admin can view
    if ($role !== "admin") {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Access denied: Admins only"]);
        exit;
    }

    // ✅ Read input
    $input = file_get_contents("php://input");
    $data = json_decode($input, true);
    $search =trim($data["search"] ?? "");

    if (empty($search)) {
        echo json_encode(["success" => false, "message" => "Search term is required"]);
        exit;
    }

    // 🔍 Search employee by employee_id OR username OR role
    $stmt = $pdo->prepare("
        SELECT e.id, e.name, e.dept, e.joining_date, e.employee_id, u.username, u.role
        FROM employee e
        JOIN users1 u ON e.employee_id = u.employee_id
        WHERE e.employee_id LIKE ?
           OR u.username LIKE ?
           OR u.role LIKE ?
    ");
    $like = "%" . $search . "%";
    $stmt->execute([$like, $like, $like]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$employee) {
        echo json_encode(["success" => false, "message" => "No employee found"]);
        exit;
    }

    // 🔍 Fetch reports of employee
    $stmt2 = $pdo->prepare("SELECT id, date, employee_id, report, status FROM reports WHERE employee_id = ?");
    $stmt2->execute([$employee["employee_id"]]);
    $reports = $stmt2->fetchAll(PDO::FETCH_ASSOC);

    // ✅ Combine all data
    $result = [
        "employee" => $employee,
        "reports"  => $reports
    ];

    echo json_encode([
        "success"=> true,
        "data"   => $result
    ]);

} catch (Exception $e) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Invalid or expired token",
        "error" => $e->getMessage()
    ]);
}
