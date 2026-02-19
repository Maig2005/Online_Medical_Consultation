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
$patient_id = $_SESSION["user_id"];
$subscription = null;

// Prepare a select statement to get the patient's current subscription details
// This assumes a 'subscriptions' table with a foreign key to the 'patients' table.
$sql = "SELECT plan_name, start_date, end_date FROM subscriptions WHERE patient_id = ? ORDER BY start_date DESC LIMIT 1";

if ($stmt = mysqli_prepare($conn, $sql)) {
    // Bind the patient ID to the prepared statement
    mysqli_stmt_bind_param($stmt, "s", $param_id);
    
    // Set parameter
    $param_id = $patient_id;
    
    // Attempt to execute the prepared statement
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        
        // Fetch the result
        if (mysqli_num_rows($result) > 0) {
            $subscription = mysqli_fetch_assoc($result);
        }
    } else {
        // Handle execution error
        echo "Oops! Something went wrong. Please try again later.";
        exit;
    }
    // Close statement
    mysqli_stmt_close($stmt);
} else {
    // Handle prepare statement error
    echo "Oops! Something went wrong with the database query. Please try again later.";
    exit;
}

// Close connection
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Subscription - Online Medical Consultation</title>
    <!-- Include Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f3f4f6; /* Light gray background */
        }
        .container {
            max-width: 900px;
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col">
    <!-- Header -->
    <header class="bg-white shadow-md py-4">
        <div class="container mx-auto px-4 flex items-center justify-between">
            <h1 class="text-xl font-bold text-gray-800">Online Medical Consultation</h1>
            <nav>
                <a href="dashboard.php" class="text-gray-600 hover:text-blue-600 px-3 transition duration-300">Dashboard</a>
                <a href="../logout.php" class="bg-red-600 text-white font-semibold py-2 px-4 rounded-xl hover:bg-red-700 transition duration-300">Logout</a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 container mx-auto px-4 py-8">
        <div class="bg-white rounded-2xl shadow-xl p-8 max-w-2xl mx-auto">
            <h2 class="text-3xl font-bold text-gray-800 mb-6 text-center">My Subscription Plan</h2>
            
            <?php if ($subscription): ?>
                <!-- Display active subscription -->
                <div class="border border-blue-400 bg-blue-50 text-blue-800 p-6 rounded-xl text-center">
                    <p class="text-xl font-semibold mb-2">Current Plan: <span class="text-blue-600"><?php echo htmlspecialchars($subscription['plan_name']); ?></span></p>
                    <p class="text-gray-700">Valid from: <?php echo htmlspecialchars($subscription['start_date']); ?></p>
                    <p class="text-gray-700">Expires on: <?php echo htmlspecialchars($subscription['end_date']); ?></p>
                </div>

                <div class="mt-8 text-center">
                    <a href="#" class="bg-indigo-600 text-white font-bold py-3 px-6 rounded-xl hover:bg-indigo-700 transition duration-300">
                        Upgrade or Change Plan
                    </a>
                </div>

            <?php else: ?>
                <!-- Display if no subscription is found -->
                <div class="bg-yellow-50 text-yellow-800 border border-yellow-400 p-6 rounded-xl text-center">
                    <p class="text-lg font-semibold mb-2">You do not have an active subscription plan.</p>
                    <p>Please subscribe to access all features.</p>
                </div>

                <div class="mt-8 text-center">
                    <a href="#" class="bg-green-600 text-white font-bold py-3 px-6 rounded-xl hover:bg-green-700 transition duration-300">
                        View Subscription Plans
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white text-center py-4 mt-auto">
        <p>&copy; <?php echo date("Y"); ?> Online Medical Consultation. All rights reserved.</p>
    </footer>
</body>
</html>
