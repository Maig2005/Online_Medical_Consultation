<?php
// Include the database connection file.
require_once '../config/db_connect.php';

// Check if the user is a doctor and is logged in.
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'doctor') {
    // If the user is not logged in or is not a doctor, redirect them to the login page.
    header("Location: ../login.php");
    exit();
}

// Check if the form was submitted via POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get the form data
    $appointment_id = $_POST['appointment_id'] ?? '';
    $action = $_POST['action'] ?? '';
    $message = '';
    $message_type = '';

    // Validate the appointment ID and action
    if (!empty($appointment_id) && !empty($action)) {
        if ($action === 'approve') {
            $meeting_link = $_POST['meeting_link'] ?? '';
            if (empty($meeting_link)) {
                $message = "Meeting link is required to approve the appointment.";
                $message_type = "error";
            } else {
                $sql = "UPDATE appointments SET status = 'Approved', meeting_link = ? WHERE appointment_id = ?";
                $stmt = $conn->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param('si', $meeting_link, $appointment_id);
                    if ($stmt->execute()) {
                        $message = "Appointment approved successfully!";
                        $message_type = "success";
                    } else {
                        $message = "Error updating appointment: " . $stmt->error;
                        $message_type = "error";
                    }
                    $stmt->close();
                } else {
                    $message = "Database query error: " . $conn->error;
                    $message_type = "error";
                }
            }
        } elseif ($action === 'reschedule') {
            $new_datetime = $_POST['new_datetime'] ?? '';
            if (empty($new_datetime)) {
                $message = "New date and time are required to reschedule the appointment.";
                $message_type = "error";
            } else {
                $sql = "UPDATE appointments SET status = 'Rescheduled', appointment_datetime = ? WHERE appointment_id = ?";
                $stmt = $conn->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param('si', $new_datetime, $appointment_id);
                    if ($stmt->execute()) {
                        $message = "Appointment rescheduled successfully!";
                        $message_type = "success";
                    } else {
                        $message = "Error updating appointment: " . $stmt->error;
                        $message_type = "error";
                    }
                    $stmt->close();
                } else {
                    $message = "Database query error: " . $conn->error;
                    $message_type = "error";
                }
            }
        } else {
            $message = "Invalid action specified.";
            $message_type = "error";
        }
    } else {
        $message = "Invalid request.";
        $message_type = "error";
    }
} else {
    // If the request method is not POST, redirect back to the appointments page.
    $message = "Invalid request method.";
    $message_type = "error";
}

// Close the database connection
$conn->close();

// Redirect back to the appointments page with a status message.
// The `exit()` call ensures that no further code is executed after the redirect.
header("Location: appointments.php?status_message=" . urlencode($message) . "&message_type=" . urlencode($message_type));
exit();
?>
