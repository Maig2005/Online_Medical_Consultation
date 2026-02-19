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

// Prepare a select statement to get all announcements
// The SQL query now correctly uses the 'message' column.
$sql = "SELECT title, message, created_at FROM announcements ORDER BY created_at DESC";

// Initialize announcements array
$announcements = [];

if ($stmt = mysqli_prepare($conn, $sql)) {
    // Attempt to execute the prepared statement
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        
        // Fetch all announcements into an array
        while ($row = mysqli_fetch_assoc($result)) {
            $announcements[] = $row;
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
    <title>Announcements - Online Medical Consultation</title>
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
            <h2 class="text-3xl font-bold text-gray-800 mb-6 text-center">Announcements</h2>
            
            <?php if (!empty($announcements)): ?>
                <?php foreach ($announcements as $announcement): ?>
                    <div class="border border-gray-200 bg-gray-50 p-6 rounded-xl mb-4 transition duration-300 hover:shadow-lg">
                        <h3 class="text-xl font-semibold text-gray-800 mb-2">
                            <?php echo htmlspecialchars($announcement['title']); ?>
                        </h3>
                        <p class="text-gray-600 mb-2">
                            <?php echo nl2br(htmlspecialchars($announcement['message'])); // Displaying the 'message' column ?>
                        </p>
                        <p class="text-sm text-gray-400">
                            Posted on: <?php echo htmlspecialchars(date('F j, Y', strtotime($announcement['created_at']))); ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Display if no announcements are found -->
                <div class="bg-yellow-50 text-yellow-800 border border-yellow-400 p-6 rounded-xl text-center">
                    <p class="text-lg font-semibold">No new announcements at this time.</p>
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
