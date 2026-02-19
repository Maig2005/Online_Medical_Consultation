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
header('Content-Disposition: attachment; filename="package_performance_report.csv"');
header('Pragma: no-cache');
header('Expires: 0');

// Open a file pointer to the output stream.
$output = fopen('php://output', 'w');

// Write the header row for the CSV file.
fputcsv($output, ['Package Name', 'Total Sales', 'Total Revenue']);

// This SQL query calculates the number of sales and total revenue for each health package
// by joining the subscriptions table with the health_packages table.
$sql = "
    SELECT 
        hp.package_name,
        COUNT(s.id) AS total_sales,
        SUM(hp.price) AS total_revenue
    FROM 
        subscriptions s
    JOIN 
        health_packages hp ON s.package_id = hp.id
    WHERE 1=1
";

$params = [];
$types = '';

// Dynamically add date filters to the query if they are provided.
if (!empty($start_date)) {
    $sql .= " AND s.subscription_start_date >= ?";
    $params[] = $start_date;
    $types .= 's';
}
if (!empty($end_date)) {
    $sql .= " AND s.subscription_start_date <= ?";
    $params[] = $end_date;
    $types .= 's';
}

// Group the results by package name to get the aggregated data.
$sql .= " GROUP BY hp.package_name";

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
        fputcsv($output, [$row['package_name'], $row['total_sales'], $row['total_revenue']]);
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
