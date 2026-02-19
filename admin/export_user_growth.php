<?php
// Start a session to check for admin privileges
session_start();
// Include the database connection file
require_once '../config/db_connect.php';

// Check if the user is logged in and has admin privileges.
// If not, redirect them to the login page.
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get the start and end dates from the URL query parameters.
$start_date = $_GET['start_date'] ?? null;
$end_date = $_GET['end_date'] ?? null;

// Set the HTTP headers to force a file download and specify the filename.
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="user_growth_report.csv"');
header('Pragma: no-cache');
header('Expires: 0');

// Open a file pointer to the output stream.
$output = fopen('php://output', 'w');

// Write the header row for the CSV file.
fputcsv($output, ['Date', 'New Patients', 'New Doctors', 'New Subscriptions']);

// Initialize arrays for prepared statement parameters and types.
$params = [];
$types = '';

// This SQL query generates a series of dates and then left joins them with 
// counts of new patients, doctors, and subscriptions for each day.
// The `date_series` part creates a table of dates for the last 100 days
// to ensure a continuous timeline in the report, even on days with no activity.
$sql = "
    SELECT 
        date_series.date,
        COALESCE(new_patients.patient_count, 0) as new_patients,
        COALESCE(new_doctors.doctor_count, 0) as new_doctors,
        COALESCE(new_subscriptions.subscription_count, 0) as new_subscriptions
    FROM
        (SELECT CURDATE() - INTERVAL (a.a + (10 * b.a)) DAY AS date
         FROM (SELECT 0 as a UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) as a
         CROSS JOIN (SELECT 0 as a UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) as b
         ORDER BY date DESC
        ) AS date_series
    LEFT JOIN
        (SELECT DATE(created_at) as date, COUNT(*) as patient_count FROM patients GROUP BY DATE(created_at)) as new_patients
        ON date_series.date = new_patients.date
    LEFT JOIN
        (SELECT DATE(created_at) as date, COUNT(*) as doctor_count FROM doctors GROUP BY DATE(created_at)) as new_doctors
        ON date_series.date = new_doctors.date
    LEFT JOIN
        (SELECT DATE(subscription_start_date) as date, COUNT(*) as subscription_count FROM subscriptions GROUP BY DATE(subscription_start_date)) as new_subscriptions
        ON date_series.date = new_subscriptions.date
    WHERE 1=1
";

// Dynamically add date filters to the query if they are provided.
if (!empty($start_date)) {
    $sql .= " AND date_series.date >= ?";
    $params[] = $start_date;
    $types .= 's';
}
if (!empty($end_date)) {
    $sql .= " AND date_series.date <= ?";
    $params[] = $end_date;
    $types .= 's';
}

// Order the results by date in ascending order.
$sql .= " ORDER BY date_series.date ASC";


// Prepare and execute the SQL statement.
if ($stmt = $conn->prepare($sql)) {
    // If there are parameters, bind them to the prepared statement.
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    // Execute the statement.
    $stmt->execute();
    // Get the result set.
    $result = $stmt->get_result();
    
    // Loop through the results and write each row to the CSV output.
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [$row['date'], $row['new_patients'], $row['new_doctors'], $row['new_subscriptions']]);
    }
    
    // Close the statement.
    $stmt->close();
}

// Close the CSV output file pointer.
fclose($output);
// Close the database connection.
$conn->close();
// Terminate the script.
exit();
?>
