<?php
// Start a session and include the database connection file
session_start();
require_once '../config/db_connect.php';

// Check if the user is an admin; if not, redirect to the login page
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// --- Filtering Logic (same as in activity_logs.php) ---
$sql = "SELECT date_time, user_id, user_role, action_performed, ip_address FROM activity_logs WHERE 1=1";
$params = [];
$types = '';

if (isset($_GET['start_date']) && !empty($_GET['start_date'])) {
    $sql .= " AND DATE(date_time) >= ?";
    $params[] = $_GET['start_date'];
    $types .= 's';
}

if (isset($_GET['end_date']) && !empty($_GET['end_date'])) {
    $sql .= " AND DATE(date_time) <= ?";
    $params[] = $_GET['end_date'];
    $types .= 's';
}

if (isset($_GET['user_role']) && !empty($_GET['user_role'])) {
    $sql .= " AND user_role = ?";
    $params[] = $_GET['user_role'];
    $types .= 's';
}

if (isset($_GET['action_type']) && !empty($_GET['action_type'])) {
    $sql .= " AND action_performed LIKE ?";
    $params[] = '%' . $_GET['action_type'] . '%';
    $types .= 's';
}

$sql .= " ORDER BY date_time DESC";

$logs = [];
if ($stmt = $conn->prepare($sql)) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
    $stmt->close();
}
$conn->close();

// --- CSV Generation ---
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="activity_logs.csv"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// Write the CSV header
fputcsv($output, ['Date/Time', 'User ID', 'User Role', 'Action Performed', 'IP Address']);

// Write the data rows
if (!empty($logs)) {
    foreach ($logs as $log) {
        fputcsv($output, $log);
    }
}

fclose($output);
exit();
?>
