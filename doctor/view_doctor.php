<?php
// Start a new session or resume the existing one.
session_start();

// Redirect to login if the user is not authenticated or is not a patient.
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'patient') {
    header("Location: ../login.php");
    exit();
}

// Include the database connection file.
require_once '../config/db_connect.php';

// Initialize a variable to hold the doctor's details.
$doctor_details = null;

// Check if a doctor_id is provided in the URL.
if (isset($_GET['doctor_id']) && !empty($_GET['doctor_id'])) {
    $doctor_id = $_GET['doctor_id'];

    // Prepare a SQL statement to get the doctor's details.
    $sql = "SELECT first_name, last_name, specialization, bio, contact_info, image_url FROM doctors WHERE doctor_id = ?";
    
    // Create a prepared statement to prevent SQL injection.
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        // Bind the doctor_id parameter.
        $stmt->bind_param("s", $doctor_id);

        // Execute the statement.
        $stmt->execute();

        // Get the result.
        $result = $stmt->get_result();

        // Check if a doctor was found.
        if ($result->num_rows > 0) {
            $doctor_details = $result->fetch_assoc();
        }

        // Close the statement.
        $stmt->close();
    }
}

// Close the database connection.
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Doctor - Online Medical Consultation</title>
    <!-- Include Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>
<body class="bg-gray-100 font-sans">
    <div class="flex h-screen">
        <!-- Assuming you have a sidebar for the patient dashboard -->
        <!-- You can include it here like this: <?php // include 'sidebar.php'; ?> -->
        
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Header -->
            <header class="flex items-center justify-between bg-white shadow-md p-4">
                <div class="text-xl font-semibold text-gray-800">
                    <a href="dashboard.php" class="text-gray-600 hover:text-blue-600 transition duration-300">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-600">Patient Dashboard</span>
                    <a href="../logout.php" class="bg-red-600 text-white font-semibold py-2 px-4 rounded-xl hover:bg-red-700 transition duration-300">Logout</a>
                </div>
            </header>

            <!-- Main Content -->
            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-200 p-6">
                <div class="container mx-auto max-w-4xl">
                    <div class="bg-white p-8 rounded-2xl shadow-xl">
                        <?php if ($doctor_details): ?>
                            <div class="flex flex-col md:flex-row items-center md:items-start space-y-6 md:space-y-0 md:space-x-8">
                                <div class="w-32 h-32 md:w-40 md:h-40 flex-shrink-0">
                                    <img src="<?php echo htmlspecialchars($doctor_details['image_url'] ?? 'https://placehold.co/160x160/cbd5e1/4b5563?text=Dr+Photo'); ?>" 
                                         alt="Doctor's Profile Picture" 
                                         onerror="this.src='https://placehold.co/160x160/cbd5e1/4b5563?text=Dr+Photo'"
                                         class="w-full h-full object-cover rounded-full border-4 border-blue-500 shadow-lg">
                                </div>
                                <div class="flex-1 text-center md:text-left">
                                    <h1 class="text-4xl font-bold text-gray-800">
                                        Dr. <?php echo htmlspecialchars($doctor_details['first_name'] . ' ' . $doctor_details['last_name']); ?>
                                    </h1>
                                    <p class="text-blue-600 text-xl font-semibold mt-2">
                                        <?php echo htmlspecialchars($doctor_details['specialization']); ?>
                                    </p>
                                    <div class="mt-4 text-gray-700">
                                        <h3 class="font-semibold text-lg mb-2">About Dr. <?php echo htmlspecialchars($doctor_details['last_name']); ?></h3>
                                        <p class="leading-relaxed">
                                            <?php echo nl2br(htmlspecialchars($doctor_details['bio'] ?? 'No biography available.')); ?>
                                        </p>
                                    </div>
                                    <div class="mt-6">
                                        <h3 class="font-semibold text-lg mb-2">Contact Information</h3>
                                        <p class="text-gray-600">
                                            <?php echo htmlspecialchars($doctor_details['contact_info'] ?? 'Contact information not available.'); ?>
                                        </p>
                                    </div>
                                    
                                    <a href="book_appointment.php?doctor_id=<?php echo urlencode($doctor_id); ?>" 
                                       class="mt-8 inline-block bg-blue-600 text-white font-semibold py-3 px-8 rounded-full shadow-lg hover:bg-blue-700 transition duration-300 transform hover:scale-105">
                                        Book an Appointment
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="bg-red-50 text-red-800 border border-red-400 p-6 rounded-xl text-center">
                                <h2 class="text-2xl font-bold mb-2">Doctor Not Found</h2>
                                <p>The requested doctor could not be found. Please check the ID and try again.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
