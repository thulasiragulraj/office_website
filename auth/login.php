<?php
header("Content-Type: application/json");

// DB connection
$pdo = require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/jwt.php'; // JWT functions


// ---- ✅ Method validation ----
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method. Only POST is allowed."
    ]);
    exit;
}

// Get JSON input
$input = file_get_contents("php://input");
$data = json_decode($input, true);

$username = strtolower(trim($data["username"] ?? ""));
$password = trim($data["password"] ?? "");

if (empty($username) || empty($password)) {
    echo json_encode([
        "success" => false,
        "message" => "Username and password required"
    ]);
    exit;
}

try {
    // 🔍 Check user
    $stmt = $pdo->prepare("SELECT id, username, password, role,employee_id FROM users1 WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
   
    //checking condition
   if (!$user) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid username"
    ]);
    exit;
}

if (!password_verify($password, $user["password"])) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid password"
    ]);
    exit;
}

    // 🔑 Generate JWT token
    $token = generate_jwt([
        "id"       => $user["id"],
        "username" => $user["username"],
        "role"     => $user["role"],
          "employee_id" => $user["employee_id"]
    ]);

    // ✅ Success response
    echo json_encode([
        "success"=> true,
        "message" => "Login successful",
        "token"   => $token,
        "data" => [
            "id"       => $user["id"],
            "username" => $user["username"],
            "role"     => $user["role"],
            "employee_id" =>$user["employee_id"]
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
