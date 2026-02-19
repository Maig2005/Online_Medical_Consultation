<?php
// Start a new session or resume the existing one.
session_start();

// Redirect to login if the user is not authenticated or not a doctor.
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'doctor') {
    header("Location: ../login.php");
    exit();
}

// Include the database connection file.
require_once '../config/db_connect.php';

// Get the current logged-in user's ID from the session.
$user_id = $_SESSION['user_id'];

// Get the doctor's details for the header.
$sql = "SELECT first_name, last_name, specialization FROM doctors WHERE doctor_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor_details = $result->fetch_assoc();
$stmt->close();

// --- Fetch upcoming appointments for the logged-in doctor ---
// The 'profile_picture' column has been removed from the query to fix the fatal error.
$appointments_sql = "
    SELECT 
        a.appointment_id,
        a.appointment_datetime,
        p.full_name AS patient_name
    FROM 
        appointments a
    JOIN 
        patients p ON a.patient_id = p.patient_id
    WHERE 
        a.doctor_id = ? AND a.status = 'Approved' AND a.appointment_datetime >= NOW()
    ORDER BY 
        a.appointment_datetime ASC
    LIMIT 5
";

$appointments_stmt = $conn->prepare($appointments_sql);
if ($appointments_stmt) {
    $appointments_stmt->bind_param('i', $user_id);
    $appointments_stmt->execute();
    $upcoming_appointments = $appointments_stmt->get_result();
} else {
    $upcoming_appointments = false;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard</title>
    <!-- Include Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>
<body class="bg-gray-100 font-sans">
    <div class="flex h-screen">
        <!-- Sidebar - a mock-up based on your existing header.php -->
        <aside class="bg-gray-800 text-white w-64 space-y-6 py-7 px-2 absolute inset-y-0 left-0 transform -translate-x-full md:relative md:translate-x-0 transition duration-200 ease-in-out">
            <a href="#" class="text-white flex items-center space-x-2 px-4">
                <span class="text-2xl font-bold">MediCare</span>
            </a>
            <nav>
                <a href="doc_dashboard.php" class="block py-2.5 px-4 rounded transition duration-200 hover:bg-gray-700 hover:text-white">
                    <i class="fas fa-home mr-3"></i>Dashboard
                </a>
                <a href="appointments.php" class="block py-2.5 px-4 rounded transition duration-200 hover:bg-gray-700 hover:text-white">
                    <i class="fas fa-calendar-check mr-3"></i>Appointments
                </a>
                <a href="write_prescription.php" class="block py-2.5 px-4 rounded transition duration-200 hover:bg-gray-700 hover:text-white">
                    <i class="fas fa-prescription-bottle mr-3"></i>Write Prescription
                </a>
                <a href="view_doctor.php" class="block py-2.5 px-4 rounded transition duration-200 hover:bg-gray-700 hover:text-white">
                    <i class="fas fa-user-md mr-3"></i>View Doctors
                </a>
                <a href="patient_history.php" class="block py-2.5 px-4 rounded transition duration-200 hover:bg-gray-700 hover:text-white">
                    <i class="fas fa-history mr-3"></i>Patient History
                </a>
                <a href="../logout.php" class="block py-2.5 px-4 rounded transition duration-200 hover:bg-gray-700 hover:text-white">
                    <i class="fas fa-sign-out-alt mr-3"></i>Logout
                </a>
            </nav>
        </aside>

        <div class="flex-1 flex flex-col overflow-hidden">
            <header class="flex items-center justify-between bg-white shadow-md p-4">
                <div class="text-xl font-semibold text-gray-800">
                    Welcome, Dr. <?php echo htmlspecialchars($doctor_details['last_name']); ?>
                </div>
                <div class="flex items-center space-x-4">
                    <!-- Display doctor's specialization and the live date/time -->
                    <span class="text-gray-600"><?php echo htmlspecialchars($doctor_details['specialization']); ?></span>
                    <span class="text-gray-500 text-sm font-medium" id="live-datetime">
                        <!-- Date and time will be inserted here by JavaScript -->
                    </span>
                    <a href="../logout.php" class="text-red-500 hover:text-red-700 font-medium">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </header>

            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100 p-6">
                <div class="container mx-auto">
                    <!-- Dashboard Cards Section -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                        <!-- Write Prescription Card -->
                        <div class="bg-white p-6 rounded-2xl shadow-xl transform transition-transform hover:scale-105 duration-300">
                            <i class="fas fa-prescription-bottle text-5xl text-blue-600 mb-4"></i>
                            <h2 class="text-xl font-semibold text-gray-800 mb-2">Write Prescription</h2>
                            <p class="text-gray-600 mb-4">Create and send a new prescription for a patient.</p>
                            <a href="write_prescription.php" class="inline-block bg-blue-600 text-white font-bold py-2 px-4 rounded-xl hover:bg-blue-700 transition duration-300">
                                Get Started
                            </a>
                        </div>
                        
                        <!-- View Doctors Card -->
                        <div class="bg-white p-6 rounded-2xl shadow-xl transform transition-transform hover:scale-105 duration-300">
                            <i class="fas fa-user-md text-5xl text-green-600 mb-4"></i>
                            <h2 class="text-xl font-semibold text-gray-800 mb-2">View Doctors</h2>
                            <p class="text-gray-600 mb-4">Browse and find other doctors in the system.</p>
                            <a href="view_doctor.php" class="inline-block bg-green-600 text-white font-bold py-2 px-4 rounded-xl hover:bg-green-700 transition duration-300">
                                View
                            </a>
                        </div>
                        
                        <!-- Patient History Card -->
                        <div class="bg-white p-6 rounded-2xl shadow-xl transform transition-transform hover:scale-105 duration-300">
                            <i class="fas fa-history text-5xl text-purple-600 mb-4"></i>
                            <h2 class="text-xl font-semibold text-gray-800 mb-2">Patient History</h2>
                            <p class="text-gray-600 mb-4">Review past appointments and patient records.</p>
                            <a href="patient_history.php" class="inline-block bg-purple-600 text-white font-bold py-2 px-4 rounded-xl hover:bg-purple-700 transition duration-300">
                                View History
                            </a>
                        </div>
                    </div>

                    <!-- Upcoming Appointments Section -->
                    <div class="bg-white p-6 rounded-2xl shadow-xl">
                        <h2 class="text-2xl font-bold text-gray-800 mb-4">Upcoming Appointments</h2>
                        <?php if ($upcoming_appointments && $upcoming_appointments->num_rows > 0): ?>
                            <ul class="divide-y divide-gray-200">
                                <?php while ($appointment = $upcoming_appointments->fetch_assoc()): ?>
                                    <li class="py-4 flex items-center space-x-4">
                                        <!-- Display a default user icon since the profile picture column is not in the database -->
                                        <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center text-gray-500">
                                            <i class="fas fa-user-circle text-2xl"></i>
                                        </div>
                                        <div class="flex-1">
                                            <p class="text-lg font-medium text-gray-900"><?php echo htmlspecialchars($appointment['patient_name']); ?></p>
                                            <p class="text-sm text-gray-500">
                                                <i class="far fa-calendar-alt"></i> <?php echo date('F j, Y', strtotime($appointment['appointment_datetime'])); ?>
                                                <i class="far fa-clock ml-4"></i> <?php echo date('h:i A', strtotime($appointment['appointment_datetime'])); ?>
                                            </p>
                                        </div>
                                        <a href="view_appointment.php?id=<?php echo htmlspecialchars($appointment['appointment_id']); ?>"
                                           class="text-blue-600 hover:text-blue-900 transition duration-200 transform hover:scale-110">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </li>
                                <?php endwhile; ?>
                            </ul>
                        <?php else: ?>
                            <p class="text-gray-500 text-center py-4">No upcoming appointments found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        function updateDateTime() {
            const now = new Date();
            const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            const months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
            const dayOfWeek = days[now.getDay()];
            const monthName = months[now.getMonth()];
            const dayOfMonth = now.getDate();
            const year = now.getFullYear();
            let hours = now.getHours();
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12;
            hours = hours ? hours : 12; // the hour '0' should be '12'
            const formattedTime = hours + ':' + minutes + ':' + seconds + ' ' + ampm;
            
            const formattedDate = `${dayOfWeek}, ${monthName} ${dayOfMonth}, ${year}`;
            
            document.getElementById('live-datetime').textContent = `${formattedDate} | ${formattedTime}`;
        }

        // Call the function once to display the time immediately
        updateDateTime();

        // Update the time every second
        setInterval(updateDateTime, 1000);
    </script>
</body>
</html>
