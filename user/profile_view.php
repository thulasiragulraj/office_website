<?php
header("Content-Type: application/json");

$pdo = require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/jwt.php';
require_once __DIR__ . '/../vendor/autoload.php'; // ✅ Dompdf
use Dompdf\Dompdf;

// ---- ✅ Method validation ----
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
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
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Authorization token missing"]);
    exit;
}

$token = str_replace("Bearer ", "", $authHeader);

try {
    $decoded = verify_jwt($token);
    $username = $decoded->data->username ?? null;
    $role = $decoded->data->role ?? "user";

    // 🔍 Get employee_id from users table
    $stmtUser = $pdo->prepare("SELECT employee_id FROM users1 WHERE username = ?");
    $stmtUser->execute([$username]);
    $row = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$row || empty($row["employee_id"])) {
        echo json_encode(["success" => false, "message" => "Employee ID not linked for user"]);
        exit;
    }

    $employee_id = $row["employee_id"];

    // 🔍 Fetch employee details
    $stmt1 = $pdo->prepare("SELECT id, name, dept, joining_date, employee_id 
                            FROM employee WHERE employee_id = ?");
    $stmt1->execute([$employee_id]);
    $employee = $stmt1->fetch(PDO::FETCH_ASSOC);

    if (!$employee) {
        echo json_encode(["success" => false, "message" => "Employee not found"]);
        exit;
    }

    // 🔍 Fetch reports
    $stmt2 = $pdo->prepare("SELECT id, date, employee_id, report, status 
                            FROM reports WHERE employee_id = ?");
    $stmt2->execute([$employee_id]);
    $reports = $stmt2->fetchAll(PDO::FETCH_ASSOC);

    // 🔍 Fetch leave requests
    $stmt3 = $pdo->prepare("SELECT id, reason, leave_date, request_status
                            FROM leave_request1 WHERE employee_id = ?");
    $stmt3->execute([$employee_id]);
    $leave_request = $stmt3->fetchAll(PDO::FETCH_ASSOC);

    // ---- ✅ PDF download check ----
    if (isset($_GET['download']) && $_GET['download'] === 'pdf') {
        $html = "
        <style>
            body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
            h2 { text-align:center; margin-bottom:20px; }
            table { border-collapse: collapse; width: 100%; margin-bottom:20px; }
            th, td { border: 1px solid #000; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
        </style>
        <h2>Employee Report</h2>
        <h3>Employee Details</h3>
        <table>
            <tr><th>ID</th><td>{$employee['id']}</td></tr>
            <tr><th>Name</th><td>{$employee['name']}</td></tr>
            <tr><th>Department</th><td>{$employee['dept']}</td></tr>
            <tr><th>Joining Date</th><td>{$employee['joining_date']}</td></tr>
            <tr><th>Employee ID</th><td>{$employee['employee_id']}</td></tr>
        </table>";

        // Reports table
        $html .= "<h3>Reports</h3>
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
        foreach ($reports as $r) {
            $html .= "<tr>
                        <td>{$r['id']}</td>
                        <td>{$r['date']}</td>
                        <td>{$r['employee_id']}</td>
                        <td>{$r['report']}</td>
                        <td>{$r['status']}</td>
                      </tr>";
        }
        $html .= "</tbody></table>";

        // Leave requests table
        $html .= "<h3>Leave Requests</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Reason</th>
                    <th>Leave Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>";
        foreach ($leave_request as $l) {
            $html .= "<tr>
                        <td>{$l['id']}</td>
                        <td>{$l['reason']}</td>
                        <td>{$l['leave_date']}</td>
                        <td>{$l['request_status']}</td>
                      </tr>";
        }
        $html .= "</tbody></table>";

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="employee_report.pdf"');
        echo $dompdf->output();
        exit;
    }

    // ---- Default: return JSON ----
    echo json_encode([
        "success"=> true,
        "data" => [
            "employee" => $employee,
            "reports"  => $reports,
            "leave_request1" => $leave_request
        ]
    ]);

} catch (Exception $e) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Invalid or expired token",
        "error" => $e->getMessage()
    ]);
}
