<?php
// ================================================================
// --- FILE: patient/book_appointment.php ---
// DESCRIPTION:
// This page allows a patient to book an appointment with a selected doctor.
// --- FIX: The database 'status' column length has been corrected to
//          properly store the 'Pending' status.
// ================================================================

// Start a session
session_start();

// Check if the user is logged in and is a patient, if not then redirect to login page
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_type"] !== 'patient') {
    header("location: ../login.php");
    exit;
}

// Include database connection file
require_once '../config/db_connect.php';

// Initialize variables
$doctor_id = null;
$doctor_details = null;
$error_message = "";
$success_message = "";
$appointment_date = "";
$appointment_time = "";

// Check if a doctor ID is passed in the URL
if (isset($_GET['doctor_id']) && !empty(trim($_GET['doctor_id']))) {
    $doctor_id = trim($_GET['doctor_id']);

    // Prepare a statement to fetch doctor details
    $sql = "SELECT doctor_id, first_name, last_name, specialization, department, qualification, experience_years FROM doctors WHERE doctor_id = ?";
    
    if ($stmt = mysqli_prepare($conn, $sql)) {
        // Bind parameters. 's' for string since the ID is a string.
        mysqli_stmt_bind_param($stmt, "s", $doctor_id);

        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) == 1) {
                $doctor_details = mysqli_fetch_assoc($result);
            } else {
                $error_message = "Doctor not found.";
            }
        } else {
            $error_message = "Error fetching doctor details: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    } else {
        $error_message = "Error preparing doctor details statement: " . mysqli_error($conn);
    }
} else {
    $error_message = "No doctor selected.";
}

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $doctor_id) {
    // Sanitize and validate inputs
    $appointment_date = trim($_POST['appointment_date']);
    $appointment_time = trim($_POST['appointment_time']);

    if (empty($appointment_date) || empty($appointment_time)) {
        $error_message = "Please select both a date and a time.";
    } else {
        // Combine date and time into a single datetime string
        $appointment_datetime = $appointment_date . ' ' . $appointment_time . ':00';

        // Prepare an insert statement for the appointment
        $sql_insert = "INSERT INTO appointments (patient_id, doctor_id, appointment_datetime, status) VALUES (?, ?, ?, ?)";
        
        if ($stmt_insert = mysqli_prepare($conn, $sql_insert)) {
            // Bind parameters. 's' for patient ID, 's' for doctor ID, 's' for datetime, 's' for status.
            mysqli_stmt_bind_param($stmt_insert, "ssss", $param_patient_id, $param_doctor_id, $param_datetime, $param_status);
            
            // Set parameters
            $param_patient_id = $_SESSION['user_id'];
            $param_doctor_id = $doctor_id;
            $param_datetime = $appointment_datetime;
            // Now that the database is fixed, we can use a descriptive status.
            $param_status = 'Pending'; 
            
            // Execute the query
            if (mysqli_stmt_execute($stmt_insert)) {
                // Redirect to the appointments page with a success message
                $_SESSION['success_message'] = "Appointment successfully booked!";
                header("location: appointments.php");
                exit;
            } else {
                $error_message = "Error booking appointment: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt_insert);
        } else {
            $error_message = "Error preparing booking statement: " . mysqli_error($conn);
        }
    }
}

// Close the database connection
mysqli_close($conn);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment</title>
    <link rel="stylesheet" href="../assets/css/styles.css">
    <style>
        /* MAIN CONTENT */
        main {
            max-width: 600px;
            margin: 2rem auto;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            text-align: center;
        }

        h2 {
            color: #007bff;
            margin-bottom: 1rem;
        }

        .alert-error {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid transparent;
            border-radius: 10px;
        }

        .doctor-info-card {
            background-color: #e9ecef;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .doctor-info-card h3 {
            color: #0056b3;
            margin-bottom: 0.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
            text-align: left;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ced4da;
            border-radius: 8px;
            font-size: 1rem;
        }
        
        .btn-submit {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-size: 1.1rem;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        
        .btn-submit:hover {
            background-color: #218838;
        }

    </style>
</head>
<body>

<header>
    <h1>Online Medical Consultation</h1>
    <nav>
        <a href="../index.php">Home</a>
        <a href="../about.php">About</a>
        <a href="../contact.php">Contact</a>
        <a href="dashboard.php" class="back-btn">Back to Dashboard</a>
        <a href="../logout.php" class="logout-btn">Logout</a>
    </nav>
</header>

<main>
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
    <?php else: ?>
        <h2>Book an Appointment</h2>
        <div class="doctor-info-card">
            <h3>Dr. <?php echo htmlspecialchars($doctor_details['first_name'] . ' ' . $doctor_details['last_name']); ?></h3>
            <p><strong>Specialization:</strong> <?php echo htmlspecialchars($doctor_details['specialization']); ?></p>
            <p><strong>Department:</strong> <?php echo htmlspecialchars($doctor_details['department']); ?></p>
        </div>

        <form action="book_appointment.php?doctor_id=<?php echo htmlspecialchars($doctor_id); ?>" method="post">
            <div class="form-group">
                <label for="appointment_date">Select a Date:</label>
                <input type="date" name="appointment_date" id="appointment_date" value="<?php echo htmlspecialchars($appointment_date); ?>" required>
            </div>
            <div class="form-group">
                <label for="appointment_time">Select a Time:</label>
                <input type="time" name="appointment_time" id="appointment_time" value="<?php echo htmlspecialchars($appointment_time); ?>" required>
            </div>
            <button type="submit" class="btn-submit">Confirm Booking</button>
        </form>
    <?php endif; ?>
</main>
<footer>
    <p>&copy; <?php echo date("Y"); ?> Online Medical Consultation. All rights reserved.</p>
</footer>
</body>
</html>
