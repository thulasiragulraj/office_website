<?php
header("Content-Type: application/json");

$pdo = require __DIR__ . '/../config/db.php';

// ---- ✅ Method validation ----
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method. Only GET is allowed."
    ]);
    exit;
}


// Get input (from JSON body or GET param)
$input = file_get_contents("php://input");
$data = json_decode($input, true);

$search = trim($data["search"] ?? ($_GET["search"] ?? ""));

if (!$search) {
    echo json_encode([
        "success" => false,
        "message" => "Search term is required"
    ]);
    exit;
}

try {
    // 🔍 Search by username OR employee_id OR role
    $stmt = $pdo->prepare("
        SELECT id, username, role, employee_id, status
        FROM users1
        WHERE username LIKE ?
           OR employee_id LIKE ?
           OR role LIKE ?
    ");
    
    $like = "%" . $search . "%";
    $stmt->execute([$like, $like, $like]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($results) {
        echo json_encode([
            "success"=> true,
            "count" => count($results),
            "data" => $results
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "No matching users found"
        ]);
    }

} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
