<?php
header("Content-Type: application/json");

$pdo = require __DIR__ . '/../config/db.php';  

// Use file_exists to avoid fatal error
$validationFile = __DIR__ . '/../config/validation.php';
if(file_exists($validationFile)){
    require_once $validationFile;
}

// ---- ✅ Method validation ----
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method. Only POST is allowed."
    ]);
    exit;
}

// ---- Get JSON input ----
$input = file_get_contents("php://input");
$data = json_decode($input, true);

if(!$data) {
    echo json_encode(["success" => false, "message" => "Invalid JSON input"]);
    exit;
}

// ---- Auto Generate Employee ID ----
$stmt = $pdo->query("SELECT employee_id FROM employee ORDER BY id DESC LIMIT 1");
$lastEmp = $stmt->fetch(PDO::FETCH_ASSOC);
$num = $lastEmp ? ((int)substr($lastEmp['employee_id'], 3) + 1) : 101;
$empId = "EMP" . $num;

// ---- Employee details validation ----
$name = strtolower(trim($data["name"] ?? ""));
$dept = strtolower(trim($data["dept"] ?? ""));
$joiningDate = $data["joining_date"] ?? date("Y-m-d");

if(!$name || !$dept) {
    echo json_encode(["success" => false, "message" => "Employee name and department are required"]);
    exit;
}

// ---- Users table validation ----
$username = strtolower(trim($data["username"] ?? ""));
$password = trim($data["password"] ?? ""); // ❌ No strtolower here
$role     = strtolower(trim($data["role"] ?? "user"));

if(!$username || !$password) {
    echo json_encode(["success" => false, "message" => "Username and password are required"]);
    exit;
}

// ---- Duplicate check ----
$checkStmt = $pdo->prepare("SELECT id FROM users1 WHERE username = ?");
$checkStmt->execute([$username]);
$existingUser = $checkStmt->fetch(PDO::FETCH_ASSOC);

if ($existingUser) {
    echo json_encode([
        "success" => false,
        "message" => "Username already exists"
    ]);
    exit;
}

// ---- Transaction start ----
try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("INSERT INTO employee (name, dept, joining_date, employee_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $dept, $joiningDate, $empId]);
    $employeeDbId = $pdo->lastInsertId();

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users1 (username, password, role, employee_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$username, $hashedPassword, $role, $empId]);
    $userId = $pdo->lastInsertId();

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "message" => "User & Employee registered successfully",
        "data" => [
            "user_id"      => $userId,
            "username"     => $username,
            "employee_id"  => $empId,
            "employee_row" => $employeeDbId
        ]
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
