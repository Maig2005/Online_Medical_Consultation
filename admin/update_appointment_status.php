<?php
// This script handles the update of an appointment's status based on user action.

// Include the database connection file. This is crucial for all database operations.
require_once '../config/db_connect.php';

// Check if both the appointment ID and the new status are provided in the URL.
if (isset($_GET['id']) && isset($_GET['status'])) {
    // Sanitize and validate the inputs to prevent SQL injection and unexpected data.
    $appointment_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    $new_status = htmlspecialchars($_GET['status']);

    // Define allowed statuses to prevent malicious data from being inserted.
    $allowed_statuses = ['Approved', 'Canceled'];

    // Ensure the ID is a valid integer and the status is one of the allowed values.
    if ($appointment_id !== false && in_array($new_status, $allowed_statuses)) {
        try {
            // Prepare the SQL UPDATE statement to change the status of the appointment.
            // Using a prepared statement is a best practice to prevent SQL injection.
            $stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE appointment_id = ?");

            if ($stmt) {
                // Bind the parameters to the prepared statement. 's' for string, 'i' for integer.
                $stmt->bind_param("si", $new_status, $appointment_id);

                // Execute the statement.
                if ($stmt->execute()) {
                    // If the update is successful, redirect back with a success message.
                    $message = urlencode("Appointment with ID " . $appointment_id . " has been " . strtolower($new_status) . ".");
                    header("Location: manage_appointments.php?status_message={$message}&message_type=success");
                    exit();
                } else {
                    // Handle the case where the execution failed.
                    $message = urlencode("Error updating appointment status: " . $stmt->error);
                    header("Location: manage_appointments.php?status_message={$message}&message_type=error");
                    exit();
                }
            } else {
                // Handle the case where the statement preparation failed.
                throw new Exception("SQL statement preparation failed: " . $conn->error);
            }
        } catch (Exception $e) {
            // Catch any exceptions and provide an error message.
            $message = urlencode("An error occurred: " . $e->getMessage());
            header("Location: manage_appointments.php?status_message={$message}&message_type=error");
            exit();
        } finally {
            // Always close the statement if it was successfully prepared.
            if (isset($stmt)) {
                $stmt->close();
            }
            // Always close the database connection.
            $conn->close();
        }
    } else {
        // Handle invalid input values.
        $message = urlencode("Invalid appointment ID or status provided.");
        header("Location: manage_appointments.php?status_message={$message}&message_type=error");
        exit();
    }
} else {
    // Handle the case where required parameters are missing.
    $message = urlencode("Required parameters missing.");
    header("Location: manage_appointments.php?status_message={$message}&message_type=error");
    exit();
}
?>
