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

    // 🔐 Only admin can view
    if ($role !== "admin") {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Access denied: Admins only"]);
        exit;
    }

    // Get input data
    $data = json_decode(file_get_contents("php://input"), true);
    $username = strtolower(trim($data['username'] ?? ''));
    $password = strtolower(trim($data['password'] ?? ''));
    $role     = strtolower(trim($data['role'] ?? 'user')); // default user

    if (empty($username) || empty($password)) {
        echo json_encode(['status' => 'error', 'message' => 'Username and password required']);
        exit;
    }

    // Check if username already exists
    $stmt = $pdo->prepare("SELECT * FROM users1 WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->rowCount() > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Username already exists']);
        exit;
    }

    // Auto-generate employee_id (EMP101, EMP102...)
    $stmt = $pdo->query("SELECT employee_id FROM users1 ORDER BY id DESC LIMIT 1");
    $last = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($last) {
        $num = (int)substr($last['employee_id'], 3) + 1;
    } else {
        $num = 101;
    }
    $employee_id = 'EMP' . $num;

    // Hash password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user
    $stmt = $pdo->prepare("INSERT INTO users1 (username, password, role, employee_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$username, $password_hash, $role, $employee_id]);

    echo json_encode([
        'status' => 'success',
        'message' => 'Employee added successfully by admin',
        'employee_id' => $employee_id
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

