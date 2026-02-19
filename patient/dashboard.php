<?php
// Start a session
session_start();

// Check if the user is logged in, if not then redirect to login page
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_type"] !== 'patient') {
    header("location: ../login.php");
    exit;
}

// Include database connection file from the correct relative path
require_once '../config/db_connect.php';

// Define variables for patient data
$patient_name = "User";
$patient_id = $_SESSION["user_id"];

// Prepare a select statement to get patient details
//
// Assuming your column for patient's name is 'full_name'
//
$sql = "SELECT full_name FROM patients WHERE patient_id = ?";

if ($stmt = mysqli_prepare($conn, $sql)) {
    // Bind variables to the prepared statement as parameters
    mysqli_stmt_bind_param($stmt, "s", $param_id);
    
    // Set parameters
    $param_id = $patient_id;
    
    // Attempt to execute the prepared statement
    if (mysqli_stmt_execute($stmt)) {
        // Store result
        mysqli_stmt_store_result($stmt);
        
        // Check if patient exists
        if (mysqli_stmt_num_rows($stmt) == 1) {
            // Bind result variables
            mysqli_stmt_bind_result($stmt, $fetched_patient_name);
            if (mysqli_stmt_fetch($stmt)) {
                $patient_name = htmlspecialchars($fetched_patient_name);
            }
        }
    } else {
        echo "Oops! Something went wrong. Please try again later.";
    }
    // Close statement
    mysqli_stmt_close($stmt);
}
// Close connection
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard - Online Medical Consultation</title>
    <!-- Corrected the path for the stylesheet -->
    <link rel="stylesheet" href="../assets/css/styles.css">
    <style>
        /* Dashboard specific styles */
        .dashboard-container {
            padding: 4rem 2rem;
            max-width: 1400px; /* Increased width */
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            margin-top: 1rem; /* Reduced top margin */
            margin-bottom: 2rem;
            text-align: center;
        }

        .dashboard-container h2 {
            font-size: 2.5rem;
            color: #007bff;
            margin-bottom: 1rem;
        }

        .dashboard-container p {
            font-size: 1.2rem;
            color: #555;
            margin-bottom: 2rem;
        }

        .dashboard-card {
            background: #f8f9fa;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center; /* Centered the content of the card */
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            max-width: 1200px; /* Increased width for Quick Actions box */
            margin: 0 auto;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
        }

        .dashboard-card h3 {
            color: #4facfe;
            font-size: 1.5rem;
            margin-bottom: 1rem;
            text-align: center;
        }

        .dashboard-card ul {
            list-style: none;
            padding: 0;
            display: flex; /* Added flexbox to align items */
            flex-direction: column; /* Stack items vertically */
            align-items: center; /* Center items horizontally */
        }

        .dashboard-card li {
            background: #e9ecef;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 10px;
            display: flex;
            justify-content: center; /* Centered the content of list items */
            align-items: center;
            font-size: 1rem;
        }
        
        .logout-btn {
            background-color: #dc3545;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-size: 1rem;
            transition: background-color 0.3s ease;
            margin-top: 2rem;
            display: inline-block;
        }

        .logout-btn:hover {
            background-color: #c82333;
        }

        /* FOOTER */
        footer {
            background: rgba(0, 0, 0, 0.6);
            color: white;
            text-align: center;
            padding: 1.5rem;
            margin-top: auto;
        }
    </style>
</head>
<body>

<header>
    <h1>Online Medical Consultation</h1>
    <nav>
        <!-- Corrected paths for navigation links -->
        <a href="../index.php">Home</a>
        <a href="../about.php">About</a>
        <a href="../contact.php">Contact</a>
        <a href="../logout.php" class="logout-btn">Logout</a>
    </nav>
</header>

<section class="hero">
    <h2>Welcome to Your Dashboard, <?php echo $patient_name; ?>!</h2>
    <p>Manage your health records and appointments with ease.</p>
</section>

<main class="dashboard-container">
    <div class="dashboard-card">
        <h3>Quick Actions</h3>
        <ul>
            <li><a href="appointments.php">View Appointments</a></li>
            <li><a href="profile.php">View My Profile</a></li>
            <li><a href="view_doctors.php">View Doctors</a></li>
            <li><a href="subscription.php">View Subscription Plan</a></li>
            <li><a href="announcements.php">Announcements</a></li>
            <li><a href="#">View Past Prescriptions</a></li>
            <li><a href="#">View Medical History</a></li>
        </ul>
    </div>
</main>

<footer>
    <p>&copy; <?php echo date("Y"); ?> Online Medical Consultation. All rights reserved.</p>
</footer>

</body>
</html>
