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

// Get the current logged-in doctor's ID from the session.
$doctor_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// --- Fetch the doctor's upcoming, approved appointments for the dropdown list ---
// We join with the patients table to get the patient's name for a friendly display.
$appointments_sql = "
    SELECT 
        a.appointment_id,
        a.patient_id,
        p.full_name AS patient_name,
        a.appointment_datetime
    FROM 
        appointments a
    JOIN 
        patients p ON a.patient_id = p.patient_id
    WHERE 
        a.doctor_id = ? AND a.status = 'Approved' AND a.appointment_datetime >= NOW()
    ORDER BY 
        a.appointment_datetime ASC
";
$appointments_stmt = $conn->prepare($appointments_sql);
$appointments = false;
if ($appointments_stmt) {
    $appointments_stmt->bind_param('s', $doctor_id);
    $appointments_stmt->execute();
    $appointments = $appointments_stmt->get_result();
    $appointments_stmt->close();
}


// --- Handle form submission ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize and validate form inputs
    $appointment_id = filter_input(INPUT_POST, 'appointment_id', FILTER_SANITIZE_NUMBER_INT);
    $symptoms = trim($_POST['symptoms'] ?? '');
    $diagnosis = trim($_POST['diagnosis'] ?? '');
    $medications = trim($_POST['medications'] ?? '');

    // Basic validation
    if (empty($appointment_id) || empty($symptoms) || empty($diagnosis) || empty($medications)) {
        $message = "All fields are required.";
        $message_type = "error";
    } else {
        // First, get the patient_id associated with the selected appointment
        $patient_sql = "SELECT patient_id FROM appointments WHERE appointment_id = ? AND doctor_id = ?";
        $patient_stmt = $conn->prepare($patient_sql);
        if ($patient_stmt) {
            $patient_stmt->bind_param('is', $appointment_id, $doctor_id);
            $patient_stmt->execute();
            $patient_result = $patient_stmt->get_result();
            if ($patient_result->num_rows > 0) {
                $patient_data = $patient_result->fetch_assoc();
                $patient_id = $patient_data['patient_id'];

                // Insert the new prescription into the database
                $sql = "INSERT INTO prescriptions (appointment_id, doctor_id, patient_id, symptoms, diagnosis, medications) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                
                if ($stmt) {
                    $stmt->bind_param('isssss', $appointment_id, $doctor_id, $patient_id, $symptoms, $diagnosis, $medications);
                    
                    if ($stmt->execute()) {
                        $message = "Prescription created successfully!";
                        $message_type = "success";
                    } else {
                        $message = "Error creating prescription: " . $stmt->error;
                        $message_type = "error";
                    }
                    $stmt->close();
                } else {
                    $message = "Database query error: " . $conn->error;
                    $message_type = "error";
                }
            } else {
                $message = "Invalid appointment selected.";
                $message_type = "error";
            }
            $patient_stmt->close();
        } else {
            $message = "Database query error: " . $conn->error;
            $message_type = "error";
        }
    }
}

// Get the doctor's details for the header (for display purposes).
$sql = "SELECT first_name, last_name, specialization FROM doctors WHERE doctor_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor_details = $result->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Write Prescription</title>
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
                <a href="dashboard.php" class="block py-2.5 px-4 rounded transition duration-200 hover:bg-gray-700 hover:text-white">
                    <i class="fas fa-home mr-3"></i>Dashboard
                </a>
                <a href="appointments.php" class="block py-2.5 px-4 rounded transition duration-200 hover:bg-gray-700 hover:text-white">
                    <i class="fas fa-calendar-check mr-3"></i>Appointments
                </a>
                <a href="write_prescription.php" class="block py-2.5 px-4 rounded transition duration-200 hover:bg-gray-700 hover:text-white bg-gray-700">
                    <i class="fas fa-prescription-bottle mr-3"></i>Write Prescription
                </a>
                <a href="view_doctors.php" class="block py-2.5 px-4 rounded transition duration-200 hover:bg-gray-700 hover:text-white">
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
                    <span class="text-gray-600"><?php echo htmlspecialchars($doctor_details['specialization']); ?></span>
                    <a href="../logout.php" class="text-red-500 hover:text-red-700 font-medium">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </header>

            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100 p-6">
                <div class="container mx-auto">
                    <h1 class="text-3xl font-bold text-gray-800 mb-6">Write a New Prescription</h1>

                    <!-- Display success or error messages -->
                    <?php if (!empty($message)): ?>
                        <div class="p-4 mb-4 text-sm rounded-lg <?php echo $message_type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>

                    <div class="bg-white p-8 rounded-2xl shadow-xl max-w-2xl mx-auto">
                        <form action="write_prescription.php" method="POST">
                            
                            <!-- Appointment Selection -->
                            <div class="mb-6">
                                <label for="appointment_id" class="block text-gray-700 font-bold mb-2">Select Appointment</label>
                                <select name="appointment_id" id="appointment_id" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">-- Select an Appointment --</option>
                                    <?php
                                    if ($appointments && $appointments->num_rows > 0) {
                                        while ($appointment = $appointments->fetch_assoc()) {
                                            $formatted_date = date('F j, Y, g:i a', strtotime($appointment['appointment_datetime']));
                                            echo "<option value=\"" . htmlspecialchars($appointment['appointment_id']) . "\">" . htmlspecialchars($appointment['patient_name']) . " - " . $formatted_date . "</option>";
                                        }
                                    } else {
                                        echo "<option value=\"\" disabled>No upcoming appointments</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <!-- Symptoms -->
                            <div class="mb-6">
                                <label for="symptoms" class="block text-gray-700 font-bold mb-2">Symptoms</label>
                                <textarea name="symptoms" id="symptoms" rows="4" required
                                          class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                            </div>

                            <!-- Diagnosis -->
                            <div class="mb-6">
                                <label for="diagnosis" class="block text-gray-700 font-bold mb-2">Diagnosis</label>
                                <textarea name="diagnosis" id="diagnosis" rows="4" required
                                          class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                            </div>

                            <!-- Medications -->
                            <div class="mb-6">
                                <label for="medications" class="block text-gray-700 font-bold mb-2">Medications</label>
                                <textarea name="medications" id="medications" rows="4" required
                                          class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                            </div>
                            
                            <!-- Submit Button -->
                            <button type="submit"
                                    class="w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-xl hover:bg-blue-700 transition duration-300 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                                Submit Prescription
                            </button>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
