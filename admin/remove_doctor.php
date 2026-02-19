<?php
// Include the database connection file.
require_once '../config/db_connect.php';

// Check if the doctor ID is provided in the URL.
if (isset($_GET['id'])) {
    $doctor_id = filter_var($_GET['id'], FILTER_SANITIZE_NUMBER_INT);
    
    // The status to be set for removal.
    $new_status = 'Removed';

    // Check if the ID is a valid integer.
    if ($doctor_id) {
        // SQL query to update the doctor's account status to 'Removed'.
        $sql = "UPDATE doctors SET account_status = ? WHERE doctor_id = ?";
        
        // Prepare the statement to prevent SQL injection.
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            // Bind the parameters and execute the statement.
            $stmt->bind_param("si", $new_status, $doctor_id);
            $stmt->execute();

            // Check if the update was successful.
            if ($stmt->affected_rows > 0) {
                $status_message = "Doctor successfully removed.";
                $message_type = "success";
            } else {
                $status_message = "Failed to remove doctor or no changes were made.";
                $message_type = "error";
            }
            $stmt->close();
        } else {
            $status_message = "Database error: Could not prepare statement.";
            $message_type = "error";
        }
    } else {
        $status_message = "Invalid doctor ID provided.";
        $message_type = "error";
    }
} else {
    $status_message = "Doctor ID not specified.";
    $message_type = "error";
}

// Redirect back to the manage doctors page with a status message.
header("Location: manage_doctors.php?status_message=" . urlencode($status_message) . "&message_type=" . urlencode($message_type));
exit();
?>
