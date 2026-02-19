<?php
session_start();
require_once '../config/db_connect.php';

// Check if the user is an admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get the date filters from the URL
$start_date = $_GET['start_date'] ?? null;
$end_date = $_GET['end_date'] ?? null;

// Set the CSV headers
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="revenue_report.csv"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// Write the CSV header row
fputcsv($output, ['Type', 'Date', 'Amount', 'Description']);

$params = [];
$types = '';

// SQL query to get revenue from appointments
// You will need a column for amount in your appointments table for this to work.
// For now, this is a placeholder. Assuming 'fee' column exists.
// You might need to adjust this query based on your actual schema.
$sql_appointments = "SELECT appointment_date as date, fee as amount, 'Appointment Fee' as description
                     FROM appointments
                     WHERE status = 'Completed' AND 1=1";

if (!empty($start_date)) {
    $sql_appointments .= " AND DATE(appointment_date) >= ?";
    $params[] = $start_date;
    $types .= 's';
}
if (!empty($end_date)) {
    $sql_appointments .= " AND DATE(appointment_date) <= ?";
    $params[] = $end_date;
    $types .= 's';
}

$appointments_revenue = [];
if ($stmt = $conn->prepare($sql_appointments)) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, ['Appointment', $row['date'], $row['amount'], $row['description']]);
    }
    $stmt->close();
}

// SQL query to get revenue from subscriptions
// Assuming a 'payment_history' or similar table exists.
// You might need to adjust this query based on your actual schema.
$sql_subscriptions = "SELECT payment_date as date, amount, 'Subscription Payment' as description
                      FROM payment_history
                      WHERE 1=1";
$params_sub = [];
$types_sub = '';

if (!empty($start_date)) {
    $sql_subscriptions .= " AND DATE(payment_date) >= ?";
    $params_sub[] = $start_date;
    $types_sub .= 's';
}
if (!empty($end_date)) {
    $sql_subscriptions .= " AND DATE(payment_date) <= ?";
    $params_sub[] = $end_date;
    $types_sub .= 's';
}

if ($stmt = $conn->prepare($sql_subscriptions)) {
    if (!empty($params_sub)) {
        $stmt->bind_param($types_sub, ...$params_sub);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, ['Subscription', $row['date'], $row['amount'], $row['description']]);
    }
    $stmt->close();
}

fclose($output);
$conn->close();
exit();
?>
