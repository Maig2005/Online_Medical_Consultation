<?php
// Include the database connection file to establish a database connection.
require_once '../config/db_connect.php';

// Check if both 'id' and 'status' are present in the URL query string.
if (isset($_GET['id']) && isset($_GET['status'])) {
    // Sanitize and validate the doctor ID to ensure it's a safe integer.
    $doctor_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    // Sanitize the status to ensure it's a valid string.
    $new_status = htmlspecialchars($_GET['status']);

    // Check if the ID is valid and the status is one of the allowed values.
    if ($doctor_id && ($new_status === 'Active' || $new_status === 'Blocked' || $new_status === 'Removed')) {
        // Prepare the SQL UPDATE statement to change the doctor's account status.
        $stmt = $conn->prepare("UPDATE doctors SET account_status = ? WHERE doctor_id = ?");

        if ($stmt) {
            // Bind the new status and doctor ID as parameters to the statement.
            $stmt->bind_param("si", $new_status, $doctor_id);

            // Execute the statement.
            if ($stmt->execute()) {
                // If the update is successful, set a success message.
                $status_message = "Doctor account status updated to '{$new_status}' successfully.";
                $message_type = "success";
            } else {
                // If the update fails, set an error message.
                $status_message = "Error updating doctor account status: " . $stmt->error;
                $message_type = "error";
            }
            // Close the statement.
            $stmt->close();
        } else {
            // If the statement preparation fails, set a database error message.
            $status_message = "Database error: " . $conn->error;
            $message_type = "error";
        }
    } else {
        // If the provided ID or status is invalid, set an error message.
        $status_message = "Invalid doctor ID or status provided.";
        $message_type = "error";
    }
} else {
    // If 'id' or 'status' is missing from the URL, set an error message.
    $status_message = "Missing doctor ID or status in request.";
    $message_type = "error";
}

// Close the database connection.
$conn->close();

// Redirect back to the manage_doctors.php page with a status message in the URL.
header("Location: manage_doctors.php?status_message=" . urlencode($status_message) . "&message_type=" . urlencode($message_type));
exit();
?>
