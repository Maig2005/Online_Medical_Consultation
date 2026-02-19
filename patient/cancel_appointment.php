<?php
// ================================================================
// --- FILE: patient/cancel_appointment.php ---
// DESCRIPTION:
// This script handles the cancellation of an appointment by a patient.
// ================================================================

// Start a session
session_start();

// Check if the user is logged in and is a patient, if not, redirect to login page
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_type"] !== 'patient') {
    header("location: ../login.php");
    exit;
}

// Include database connection file
require_once '../config/db_connect.php';

// Initialize a message variable
$message = "";
$message_type = "";

// Check if an appointment ID is provided via GET
if (isset($_GET['appointment_id']) && !empty(trim($_GET['appointment_id']))) {
    $appointment_id = trim($_GET['appointment_id']);
    $patient_id = $_SESSION['user_id'];

    // Prepare an update statement to cancel the appointment
    // This query also checks if the appointment belongs to the logged-in patient
    // and if its status is 'Pending', so a confirmed or past appointment can't be cancelled this way.
    $sql = "UPDATE appointments SET status = 'Cancelled' WHERE appointment_id = ? AND patient_id = ? AND status = 'Pending'";

    if ($stmt = mysqli_prepare($conn, $sql)) {
        // Bind parameters
        mysqli_stmt_bind_param($stmt, "ss", $appointment_id, $patient_id);
        
        // Execute the query
        if (mysqli_stmt_execute($stmt)) {
            // Check if any row was updated
            if (mysqli_stmt_affected_rows($stmt) == 1) {
                $message = "Appointment successfully cancelled.";
                $message_type = "success";
            } else {
                $message = "Error: Appointment could not be cancelled. It may have already been confirmed, cancelled, or does not belong to you.";
                $message_type = "error";
            }
        } else {
            $message = "Error executing query: " . mysqli_error($conn);
            $message_type = "error";
        }
        mysqli_stmt_close($stmt);
    } else {
        $message = "Error preparing statement: " . mysqli_error($conn);
        $message_type = "error";
    }
} else {
    $message = "Invalid appointment ID.";
    $message_type = "error";
}

// Close the database connection
mysqli_close($conn);

// Set the message in the session and redirect back to the appointments page
if ($message_type == "success") {
    $_SESSION['success_message'] = $message;
} else {
    $_SESSION['error_message'] = $message;
}
header("location: appointments.php");
exit;
?>
