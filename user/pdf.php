<?php
header("Content-Type: application/json");

$pdo = require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/jwt.php';
require_once __DIR__ . '/../vendor/autoload.php'; // Composer autoload
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\Writer\PngWriter;

// ---- Method validation ----
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method. Only POST is allowed."
    ]);
    exit;
}

// 🔑 Authorization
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

    if ($role !== "admin") {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Access denied: Admins only"]);
        exit;
    }

    // Input
    $data = json_decode(file_get_contents("php://input"), true);
    $username = strtolower(trim($data['username'] ?? ''));
    $password = trim($data['password'] ?? '');
    $role     = strtolower(trim($data['role'] ?? 'user'));

    if (empty($username) || empty($password)) {
        echo json_encode(['status' => 'error', 'message' => 'Username and password required']);
        exit;
    }

    // Check username
    $stmt = $pdo->prepare("SELECT * FROM users1 WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->rowCount() > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Username already exists']);
        exit;
    }

    // Auto-generate employee_id
    $stmt = $pdo->query("SELECT employee_id FROM users1 ORDER BY id DESC LIMIT 1");
    $last = $stmt->fetch(PDO::FETCH_ASSOC);
    $num = $last ? (int)substr($last['employee_id'], 3) + 1 : 101;
    $employee_id = 'EMP' . $num;

    // Hash password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // ---- Generate QR code ----
    $qrDir = __DIR__ . '/../qrcodes';
    if (!file_exists($qrDir)) mkdir($qrDir, 0777, true);

    $qrFileName = $employee_id . ".png";
    $qrFilePath = $qrDir . "/" . $qrFileName;

    $result = Builder::create()
        ->writer(new PngWriter())
        ->data($employee_id)
        ->encoding(new Encoding('UTF-8'))
        ->size(300)
        ->margin(10)
        ->build();

    $result->saveToFile($qrFilePath);

    // Path for DB
    $qr_code = '/qrcodes/' . $qrFileName;

    // Insert user into DB
    $stmt = $pdo->prepare("INSERT INTO users1 (username, password, role, employee_id, qr_code) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$username, $password_hash, $role, $employee_id, $qr_code]);

    // Base64 for frontend display
    $qrBase64 = base64_encode(file_get_contents($qrFilePath));

    // Response
    echo json_encode([
        'status' => 'success',
        'message' => 'Employee added successfully by admin',
        'employee_id' => $employee_id,
        'qr_code_file' => $qr_code,   // Web path from DB
        'qr_code_base64' => 'data:image/png;base64,' . $qrBase64
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
