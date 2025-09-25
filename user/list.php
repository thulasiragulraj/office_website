<?php
$pdo = require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/jwt.php';
require __DIR__ . '/../vendor/autoload.php';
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

// 🔑 Get Authorization header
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
    $role = $decoded->data->role ?? null;

    // 🔐 Only admin can view
    if ($role !== "admin") {
        header("Content-Type: application/json");
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Access denied: Admins only"]);
        exit;
    }

    // ✅ Fetch users table
    $stmt1 = $pdo->query("SELECT id, username, role, employee_id FROM users1");
    $users = $stmt1->fetchAll(PDO::FETCH_ASSOC);

    // ✅ Fetch employees table
    $stmt2 = $pdo->query("SELECT id, name, dept, joining_date, employee_id FROM employee");
    $employee = $stmt2->fetchAll(PDO::FETCH_ASSOC);

    // ✅ Fetch reports table
    $stmt3 = $pdo->query("SELECT id, date, employee_id, report, status FROM reports");
    $reports = $stmt3->fetchAll(PDO::FETCH_ASSOC);

    // 🔹 Build HTML for PDF
    $html = "<h1>Admin Report</h1>";

    // Users
    $html .= "<h2>Users</h2><table border='1' cellpadding='5' cellspacing='0' width='100%'>
                <tr><th>ID</th><th>Username</th><th>Role</th><th>Employee ID</th></tr>";
    foreach ($users as $u) {
        $html .= "<tr>
                    <td>{$u['id']}</td>
                    <td>{$u['username']}</td>
                    <td>{$u['role']}</td>
                    <td>{$u['employee_id']}</td>
                  </tr>";
    }
    $html .= "</table><br>";

    // Employees
    $html .= "<h2>Employees</h2><table border='1' cellpadding='5' cellspacing='0' width='100%'>
                <tr><th>ID</th><th>Name</th><th>Dept</th><th>Joining Date</th><th>Employee ID</th></tr>";
    foreach ($employee as $e) {
        $html .= "<tr>
                    <td>{$e['id']}</td>
                    <td>{$e['name']}</td>
                    <td>{$e['dept']}</td>
                    <td>{$e['joining_date']}</td>
                    <td>{$e['employee_id']}</td>
                  </tr>";
    }
    $html .= "</table><br>";

    // Reports
    $html .= "<h2>Reports</h2><table border='1' cellpadding='5' cellspacing='0' width='100%'>
                <tr><th>ID</th><th>Date</th><th>Employee ID</th><th>Report</th><th>Status</th></tr>";
    foreach ($reports as $r) {
        $html .= "<tr>
                    <td>{$r['id']}</td>
                    <td>{$r['date']}</td>
                    <td>{$r['employee_id']}</td>
                    <td>{$r['report']}</td>
                    <td>{$r['status']}</td>
                  </tr>";
    }
    $html .= "</table>";

    // ✅ Generate PDF
    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape'); 
    $dompdf->render();

    // 🛠 Clear buffer (to avoid corrupt PDF)
    if (ob_get_length()) {
        ob_end_clean();
    }

    // ✅ Force PDF download
    $fileName = "admin_report.pdf";
    header("Content-Type: application/pdf");
    header("Content-Disposition: attachment; filename=\"{$fileName}\"");
    header("Cache-Control: private, max-age=0, must-revalidate");
    header("Pragma: public");

    echo $dompdf->output();
    exit;

} catch (Exception $e) {
    header("Content-Type: application/json");
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Invalid or expired token",
        "error" => $e->getMessage()
    ]);
}
