<?php
// This script will update the password for an existing admin user
// by securely hashing the new password and storing it in the database.

// Include the database connection file.
// This assumes you have the `db_connect.php` file in a `config` folder
// as discussed in our previous conversation.
require_once 'config/db_connect.php';

// The ID of the admin user you want to update.
// In your case, this is 'ADI/25/00002' as shown in your screenshot.
$admin_id_to_update = 'ADI/25/00002';

// The new password in plain text.
// CHANGE THIS TO THE PASSWORD YOU WANT TO USE FOR THE ADMIN.
$new_plain_text_password = 'your_new_admin_password_here';

// Use password_hash() to create a secure hash of the new password.
// This is the required format for your login script to work correctly.
$hashed_password = password_hash($new_plain_text_password, PASSWORD_DEFAULT);

// SQL query to update the password for the specified admin ID.
$sql = "UPDATE admins SET password = ? WHERE admin_id = ?";

// Prepare the statement to prevent SQL injection.
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $hashed_password, $admin_id_to_update);

// Execute the statement and check for success.
if ($stmt->execute()) {
    echo "Password for admin ID '" . htmlspecialchars($admin_id_to_update) . "' has been updated successfully.";
    echo "<br>You can now use the new password to log in.";
} else {
    echo "Error updating password: " . $conn->error;
}

// Close the statement and the database connection.
$stmt->close();
$conn->close();
?>
