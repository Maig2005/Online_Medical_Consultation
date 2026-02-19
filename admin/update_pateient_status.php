<?php
// Include the database connection file.
require_once '../config/db_connect.php';

// Check if the patient ID and new status are provided in the URL.
if (isset($_GET['id']) && isset($_GET['status'])) {
    $patient_id = filter_var($_GET['id'], FILTER_SANITIZE_NUMBER_INT);
    $new_status = htmlspecialchars($_GET['status']);

    // Check if the ID is a valid integer and the status is one of the allowed values.
    if ($patient_id && in_array($new_status, ['Active', 'Blocked', 'Removed'])) {
        // SQL query to update the patient's account status.
        $sql = "UPDATE patients SET account_status = ? WHERE patient_id = ?";
        
        // Prepare the statement to prevent SQL injection.
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            // Bind the parameters and execute the statement.
            $stmt->bind_param("si", $new_status, $patient_id);
            $stmt->execute();

            // Check if the update was successful.
            if ($stmt->affected_rows > 0) {
                $status_message = "Patient status updated successfully.";
                $message_type = "success";
            } else {
                $status_message = "Failed to update patient status or no changes were made.";
                $message_type = "error";
            }
            $stmt->close();
        } else {
            $status_message = "Database error: Could not prepare statement.";
            $message_type = "error";
        }
    } else {
        $status_message = "Invalid patient ID or status provided.";
        $message_type = "error";
    }
} else {
    $status_message = "Patient ID and status not specified.";
    $message_type = "error";
}

// Redirect back to the manage patients page with a status message.
header("Location: manage_patients.php?status_message=" . urlencode($status_message) . "&message_type=" . urlencode($message_type));
exit();
?>
