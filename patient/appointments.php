<?php
// ================================================================
// --- FILE: patient/appointments.php ---
// DESCRIPTION:
// This page displays a patient's upcoming and past appointments.
// --- FIX: The database query has been corrected to use the
//          'first_name' and 'last_name' from the doctors table
//          instead of a non-existent 'full_name' column.
// --- FEATURE: The "Join Meeting" button is conditionally displayed
//              for confirmed appointments with a valid link.
// --- DEBUGGING ADDED: A block to help debug why the button may not show up.
// ================================================================

// Start a session
session_start();

// Check if the user is logged in, if not then redirect to login page
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_type"] !== 'patient') {
    header("location: ../login.php");
    exit;
}

// Include database connection file
require_once '../config/db_connect.php';

$patient_id = $_SESSION["user_id"];
$upcoming_appointments = [];
$past_appointments = [];
$error_message = "";
$success_message = "";

// Check for and display messages from the session
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Fetch appointments from the database for the logged-in patient
$sql = "SELECT a.appointment_id, a.appointment_datetime, a.status, a.meet_link, CONCAT(d.first_name, ' ', d.last_name) AS doctor_name, d.department
        FROM appointments a
        INNER JOIN doctors d ON a.doctor_id = d.doctor_id
        WHERE a.patient_id = ?
        ORDER BY a.appointment_datetime DESC";

if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "s", $param_id);
    $param_id = $patient_id;
    
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        $current_datetime = new DateTime();
        
        while ($appointment = mysqli_fetch_assoc($result)) {
            $appointment_datetime = new DateTime($appointment['appointment_datetime']);

            if ($appointment_datetime > $current_datetime) {
                // Upcoming appointments
                $upcoming_appointments[] = $appointment;
            } else {
                // Past appointments
                $past_appointments[] = $appointment;
            }
        }
    } else {
        $error_message .= "Error fetching appointments: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
} else {
    $error_message .= "Error preparing statement: " . mysqli_error($conn);
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments</title>
    <link rel="stylesheet" href="../assets/css/styles.css">
    <style>
        /* MAIN CONTENT */
        main {
            max-width: 900px;
            margin: 2rem auto;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }

        h2, h3 {
            color: #007bff;
            text-align: center;
            margin-bottom: 1rem;
        }
        
        h3 {
            margin-top: 2rem;
        }

        .alert {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 10px;
            text-align: center;
            font-weight: bold;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }

        .appointment-list {
            list-style: none;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .appointment-item {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .appointment-item > div {
            text-align: left;
        }
        
        .appointment-details p {
            margin: 0.5rem 0;
        }
        
        .appointment-details strong {
            color: #0056b3;
        }

        .appointment-actions {
            margin-top: 1rem;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .btn-action {
            color: #fff;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            text-decoration: none;
            transition: background-color 0.3s ease;
            font-size: 0.9rem;
            white-space: nowrap;
        }
        .btn-join {
            background-color: #28a745;
        }
        .btn-join:hover {
            background-color: #218838;
        }

        .btn-cancel {
            background-color: #dc3545;
        }
        .btn-cancel:hover {
            background-color: #c82333;
        }

        /* Status and Meet Link Styling */
        .status {
            font-weight: bold;
            padding: 0.3rem 0.6rem;
            border-radius: 5px;
            color: white;
            display: inline-block;
            text-transform: capitalize;
        }

        .status.confirmed {
            background-color: #28a745;
        }

        .status.pending {
            background-color: #ffc107;
            color: #333;
        }

        .status.cancelled {
            background-color: #dc3545;
        }
        .google-meet-link {
            display: block;
            margin-top: 0.5rem;
            font-size: 0.9rem;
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
    <h2>My Appointments</h2>
    
    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <h3>Upcoming Appointments</h3>
    <?php if (!empty($upcoming_appointments)): ?>
        <ul class="appointment-list">
            <?php foreach ($upcoming_appointments as $appointment): ?>
                <li class="appointment-item">
                    <div class="appointment-details">
                        <p><strong>Date:</strong> <?php echo htmlspecialchars(date('F j, Y, g:i a', strtotime($appointment['appointment_datetime']))); ?></p>
                        <p><strong>Doctor:</strong> Dr. <?php echo htmlspecialchars($appointment['doctor_name']); ?></p>
                        <p><strong>Department:</strong> <?php echo htmlspecialchars($appointment['department']); ?></p>
                        <p><strong>Status:</strong> <span class="status <?php echo htmlspecialchars(strtolower($appointment['status'])); ?>"><?php echo htmlspecialchars($appointment['status']); ?></span></p>
                    </div>
                    <div class="appointment-actions">
                        <!--
                            Uncomment the line below to debug the appointment data being fetched.
                            This will show you the status and meet_link values from your database.
                        -->
                        <?php // var_dump($appointment); ?>

                        <?php if (isset($appointment['meet_link']) && !empty($appointment['meet_link']) && strtolower($appointment['status']) == 'confirmed'): ?>
                            <a href="<?php echo htmlspecialchars($appointment['meet_link']); ?>" target="_blank" class="btn-action btn-join">Join Meeting</a>
                        <?php endif; ?>
                        
                        <?php if (strtolower($appointment['status']) == 'pending'): ?>
                            <a href="cancel_appointment.php?appointment_id=<?php echo htmlspecialchars($appointment['appointment_id']); ?>" 
                               class="btn-action btn-cancel" 
                               onclick="return confirm('Are you sure you want to cancel this appointment?');">
                                Cancel Appointment
                            </a>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>You have no upcoming appointments.</p>
    <?php endif; ?>

    <h3>Past Appointments</h3>
    <?php if (!empty($past_appointments)): ?>
        <ul class="appointment-list">
            <?php foreach ($past_appointments as $appointment): ?>
                <li class="appointment-item">
                    <div class="appointment-details">
                        <p><strong>Date:</strong> <?php echo htmlspecialchars(date('F j, Y, g:i a', strtotime($appointment['appointment_datetime']))); ?></p>
                        <p><strong>Doctor:</strong> Dr. <?php echo htmlspecialchars($appointment['doctor_name']); ?></p>
                        <p><strong>Department:</strong> <?php echo htmlspecialchars($appointment['department']); ?></p>
                        <p><strong>Status:</strong> <span class="status <?php echo htmlspecialchars(strtolower($appointment['status'])); ?>"><?php echo htmlspecialchars($appointment['status']); ?></span></p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>You have no past appointments.</p>
    <?php endif; ?>
</main>
<footer>
    <p>&copy; <?php echo date("Y"); ?> Online Medical Consultation. All rights reserved.</p>
</footer>
</body>
</html>
