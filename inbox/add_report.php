<?php
header("Content-Type: application/json");

$pdo = require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/jwt.php'; // 🔑 JWT functions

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
    $decoded = verify_jwt($token);

    // Only user or admin can access
    if (!in_array($decoded->data->role, ["user", "admin"])) {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Access denied"]);
        exit;
    }

    // Employee ID from token
    $employee_id = $decoded->data->employee_id ?? null;

} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Invalid or expired token"]);
    exit;
}

// ----------------------------
// 📥 Input Data
// ----------------------------
$input = file_get_contents("php://input");
$data  = json_decode($input, true);

try {
   // ---- Convert to lowercase except employee_id ----
    $date   = strtolower(trim($data["date"]   ?? ""));
    $report = strtolower(trim($data["report"] ?? ""));
    $status = strtolower(trim($data["status"] ?? "pending"));
    
    // Validation
    if (!$date || !$report) {
        throw new Exception("Both date and report are required");
    }

    // Current date check
    $today = date("Y-m-d");
    if ($date !== $today) {
        throw new Exception("Report can only be submitted for today's date ($today)");
    }

    // 🔍 Duplicate check
    $stmt = $pdo->prepare("SELECT id FROM reports WHERE date = ? AND employee_id = ?");
    $stmt->execute([$date, $employee_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        throw new Exception("You have already submitted your report for today");
    }

    // ✅ Insert into reports
    $stmt = $pdo->prepare("INSERT INTO reports (date, employee_id, report, status) VALUES (?, ?, ?, ?)");
    $stmt->execute([$date, $employee_id, $report, $status]);

    echo json_encode([
        "success"=> true,
        "message" => "Report added successfully",
        "report_id" => $pdo->lastInsertId()
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
