<?php
// DB connection
$pdo = require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/jwt.php'; // JWT verify
require_once __DIR__ . '/../vendor/autoload.php'; // ✅ Dompdf include
use Dompdf\Dompdf;

// ---- ✅ Method validation ----
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header("Content-Type: application/json");
    http_response_code(405); 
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
    header("Content-Type: application/json");
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Authorization token missing"]);
    exit;
}

$token = str_replace("Bearer ", "", $authHeader);

try {
    $decoded = verify_jwt($token);
    if ($decoded->data->role !== "admin") {
        header("Content-Type: application/json");
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Access denied: Admins only"]);
        exit;
    }
} catch (Exception $e) {
    header("Content-Type: application/json");
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Invalid or expired token"
    ]);
    exit;
}

try {
    // Filters from query string (not body, since it's GET)
    $date        = $_GET["date"] ?? null;
    $employee_id = $_GET["employee_id"] ?? null;
    $status      = $_GET["status"] ?? null;

    // Base query
    $query = "SELECT r.id, r.date, r.employee_id, r.report, r.status
              FROM reports r 
              LEFT JOIN users u ON r.employee_id = u.employee_id 
              WHERE 1=1";
    $params = [];

    if ($date) {
        $query .= " AND r.date = ?";
        $params[] = $date;
    }

    if ($employee_id) {
        $query .= " AND r.employee_id = ?";
        $params[] = $employee_id;
    }

    if ($status) {
        $query .= " AND r.status = ?";
        $params[] = $status;
    }

    $query .= " ORDER BY r.date DESC, r.id DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ---- ✅ If ?download=pdf parameter set → generate PDF ----
    if (isset($_GET['download']) && $_GET['download'] === 'pdf') {
        $html = "
        <style>
            body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
            h2 { text-align:center; margin-bottom:20px; }
            table { border-collapse: collapse; width: 100%; }
            th, td { border: 1px solid #000; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
        </style>
        <h2>Reports List</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Employee ID</th>
                    <th>Report</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>";

        foreach ($reports as $row) {
            $html .= "<tr>
                        <td>{$row['id']}</td>
                        <td>{$row['date']}</td>
                        <td>{$row['employee_id']}</td>
                        <td>{$row['report']}</td>
                        <td>{$row['status']}</td>
                      </tr>";
        }

        $html .= "</tbody></table>";

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        // ✅ Send Adobe PDF download
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="reports.pdf"');
        echo $dompdf->output();
        exit;
    }

    // ---- Default: return JSON ----
    header("Content-Type: application/json");
    echo json_encode([
        "success"=> true,
        "reports" => $reports
    ]);

} catch (Exception $e) {
    header("Content-Type: application/json");
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
