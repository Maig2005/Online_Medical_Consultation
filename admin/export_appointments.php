<?php
session_start();
require_once '../config/db_connect.php';

// Check if the user is an admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get the filter parameters from the URL
$start_date = $_GET['start_date'] ?? null;
$end_date = $_GET['end_date'] ?? null;
$status = $_GET['status'] ?? null;

// Set the HTTP headers for a CSV file download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="appointments_report.csv"');
header('Pragma: no-cache');
header('Expires: 0');

// Open a file pointer to the output stream
$output = fopen('php://output', 'w');

// Write the CSV header row
fputcsv($output, ['Appointment ID', 'Patient Name', 'Doctor Name', 'Specialization', 'Date', 'Time', 'Status']);

// SQL query to fetch appointments with related patient, doctor, and specialization data
$sql = "SELECT a.id, p.full_name AS patient_name, CONCAT(d.first_name, ' ', d.last_name) AS doctor_name, 
               s.specialization_name, a.appointment_date, a.appointment_time, a.status
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN doctors d ON a.doctor_id = d.doctor_id
        JOIN specializations s ON d.specialization_id = s.id
        WHERE 1=1";

$params = [];
$types = '';

// Add filters to the query based on the URL parameters
if (!empty($start_date)) {
    $sql .= " AND a.appointment_date >= ?";
    $params[] = $start_date;
    $types .= 's';
}

if (!empty($end_date)) {
    $sql .= " AND a.appointment_date <= ?";
    $params[] = $end_date;
    $types .= 's';
}

if (!empty($status) && $status !== 'All') {
    $sql .= " AND a.status = ?";
    $params[] = $status;
    $types .= 's';
}

$sql .= " ORDER BY a.appointment_date DESC";

// Prepare and execute the statement
if ($stmt = $conn->prepare($sql)) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    // Loop through the results and write each row to the CSV file
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['id'],
            $row['patient_name'],
            $row['doctor_name'],
            $row['specialization_name'],
            $row['appointment_date'],
            $row['appointment_time'],
            $row['status']
        ]);
    }
    
    $stmt->close();
}

// Close the file pointer and database connection
fclose($output);
$conn->close();
exit();
?>
