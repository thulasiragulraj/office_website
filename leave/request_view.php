<?php
header("Content-Type: application/json");

// DB connection
$pdo = require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/jwt.php'; // JWT verify (optional)

// ---- ✅ Method validation ----
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method. Only GET is allowed."
    ]);
    exit;
}

// 🔑 Token validation (only admin can view)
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
    if ($decoded->data->role !== "admin") {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Access denied: Admins only"]);
        exit;
    }

    // 🔍 Fetch all pending leave requests
    $sql = "SELECT id, employee_id, reason, leave_date, request_status 
            FROM leave_request1 
            WHERE request_status = 0";  // 0 = Pending
    $stmt = $pdo->query($sql);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success"=> true,
        "message" => "Pending leave requests fetched successfully",
        "data" => $requests
    ]);

} catch (Exception $e) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Invalid or expired token",
        "error"   => $e->getMessage()
    ]);
}
