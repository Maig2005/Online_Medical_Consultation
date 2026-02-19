<?php
// Start a session to check if the user is logged in
session_start();

// Check if the user is logged in and is an admin.
// If not, redirect them to the login page.
if (!isset($_SESSION['loggedin']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Include the database connection file
require_once '../config/db_connect.php';

// Get the admin's ID from the session
$admin_id = $_SESSION['user_id'];

// Fetch admin's name or other details if needed
// For now, we will just use the ID from the session for the welcome message.
// You can expand this section to fetch the name from the 'admins' table if it exists.
$admin_name = "Admin"; // Default name
// Optional: Fetch the name from the database
// $query = "SELECT name FROM admins WHERE admin_id = ?";
// $stmt = $conn->prepare($query);
// $stmt->bind_param("s", $admin_id);
// $stmt->execute();
// $result = $stmt->get_result();
// if ($result->num_rows > 0) {
//     $user_data = $result->fetch_assoc();
//     $admin_name = $user_data['name'];
// }
// $stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f0f2f5;
            margin: 0;
            padding: 0;
        }
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 250px;
            background-color: #334e68;
            color: #fff;
            padding: 20px;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
        }
        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
            font-size: 24px;
        }
        .sidebar ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar ul li {
            margin-bottom: 10px;
        }
        .sidebar ul li a {
            display: block;
            color: #fff;
            text-decoration: none;
            padding: 12px 15px;
            border-radius: 8px;
            transition: background-color 0.3s ease;
        }
        .sidebar ul li a:hover {
            background-color: #4a657c;
        }
        .main-content {
            flex-grow: 1;
            padding: 30px;
            background-color: #f8f9fa;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
        }
        .header h1 {
            color: #1a202c;
            font-size: 32px;
        }
        .welcome-message {
            font-size: 18px;
            color: #4a5568;
        }
        .logout-button {
            padding: 10px 20px;
            background-color: #e53e3e;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: background-color 0.3s ease;
        }
        .logout-button:hover {
            background-color: #c53030;
        }
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        .card {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 12px rgba(0, 0, 0, 0.15);
        }
        .card h3 {
            margin-top: 0;
            font-size: 20px;
            color: #2d3748;
        }
        .card a {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 20px;
            background-color: #3182ce;
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            transition: background-color 0.3s ease;
        }
        .card a:hover {
            background-color: #2c5282;
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <div class="sidebar">
        <h2>Admin Panel</h2>
        <ul>
            <li><a href="#">Dashboard</a></li>
            <!-- New items for Content Management -->
            <li><a href="manage_specializations.php">Manage Specializations</a></li>
            <li><a href="manage_packages.php">Manage Health Packages</a></li>
            <li><a href="manage_announcements.php">Manage Announcements</a></li>
            
            <!-- New items for Monitoring & Reporting -->
            <li><a href="activity_logs.php">Activity Logs</a></li>
            <li><a href="reports.php">Reports</a></li>
            
            <!-- New items for Appointment Management -->
            <li><a href="manage_appointments.php">Manage Appointments</a></li>
            
            <!-- Existing items -->
            <li><a href="manage_doctors.php">Manage Doctors</a></li>
            <li><a href="manage_patients.php">Manage Patients</a></li>
            <li><a href="manage_subscriptions.php">Subscriptions</a></li>
            <li><a href="manage_payments.php">Payment History</a></li>
        </ul>
        <div style="margin-top: 30px; text-align: center;">
            <a href="../logout.php" class="logout-button">Logout</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1 class="welcome-message">Welcome, <?php echo htmlspecialchars($admin_name); ?>!</h1>
        </div>
        
        <div class="dashboard-grid">
            <!-- New cards for System Content Management -->
            <div class="card">
                <h3>Manage Specializations</h3>
                <p>Add or remove medical specializations.</p>
                <a href="manage_specializations.php">Go to Specializations</a>
            </div>
            <div class="card">
                <h3>Manage Packages</h3>
                <p>Create and update health packages and offers.</p>
                <a href="manage_packages.php">Go to Packages</a>
            </div>
            <div class="card">
                <h3>Manage Announcements</h3>
                <p>Upload announcements, news, and guidelines.</p>
                <a href="manage_announcements.php">Go to Announcements</a>
            </div>

            <!-- New cards for Monitoring & Reporting -->
            <div class="card">
                <h3>View Activity Logs</h3>
                <p>Monitor system activity and user actions.</p>
                <a href="activity_logs.php">View Logs</a>
            </div>
            <div class="card">
                <h3>Generate Reports</h3>
                <p>Create reports on users, revenue, and appointments.</p>
                <a href="reports.php">Generate Reports</a>
            </div>
            
            <!-- New cards for Appointment Management -->
            <div class="card">
                <h3>Manage Appointments</h3>
                <p>View, cancel, or reschedule all appointments.</p>
                <a href="manage_appointments.php">View Appointments</a>
            </div>

            <!-- Existing cards -->
            <div class="card">
                <h3>Manage Doctors</h3>
                <p>View, edit, or remove doctors from the system.</p>
                <a href="manage_doctors.php">Go to Doctors</a>
            </div>
            <div class="card">
                <h3>Manage Patients</h3>
                <p>View, edit, or remove patients from the system.</p>
                <a href="manage_patients.php">Go to Patients</a>
            </div>
            <div class="card">
                <h3>Add New Doctor</h3>
                <p>Register a new doctor account.</p>
                <a href="add_doctor.php">Add Doctor</a>
            </div>
            <div class="card">
                <h3>Remove Doctor</h3>
                <p>Deactivate a doctor's account.</p>
                <a href="remove_doctor.php">Remove Doctor</a>
            </div>
            <div class="card">
                <h3>Subscriptions</h3>
                <p>View and manage user subscriptions.</p>
                <a href="manage_subscriptions.php">Manage Subscriptions</a>
            </div>
            <div class="card">
                <h3>Payment History</h3>
                <p>Access the full history of all payments.</p>
                <a href="manage_payments.php">View History</a>
            </div>
        </div>
    </div>
</div>

</body>
</html>
