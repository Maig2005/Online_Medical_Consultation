<?php
// Start a session and include the database connection file
session_start();
require_once '../config/db_connect.php';

// Check if the user is an admin (you should implement this check)
// if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
//     header('Location: ../login.php');
//     exit();
// }

// Check if a specialization ID is provided in the URL
$specialization_id = $_GET['id'] ?? null;
if (!$specialization_id) {
    header('Location: manage_specializations.php');
    exit();
}

// First, get the icon_path to delete the file from the server
$sql_select = "SELECT icon_path FROM specializations WHERE id = ?";
$icon_path = '';

if ($stmt = $conn->prepare($sql_select)) {
    $stmt->bind_param("i", $specialization_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        $icon_path = $row['icon_path'];
    }
    $stmt->close();
}

// Now, delete the specialization from the database
$sql_delete = "DELETE FROM specializations WHERE id = ?";
if ($stmt = $conn->prepare($sql_delete)) {
    $stmt->bind_param("i", $specialization_id);
    if ($stmt->execute()) {
        // If the database record was successfully deleted, delete the icon file
        if (!empty($icon_path) && file_exists($icon_path)) {
            unlink($icon_path);
        }
        // Redirect to the manage page with a success message
        header('Location: manage_specializations.php?status=deleted');
        exit();
    } else {
        // Redirect with an error message
        header('Location: manage_specializations.php?status=error&message=db_error');
        exit();
    }
    $stmt->close();
} else {
    // Redirect with a prepare error message
    header('Location: manage_specializations.php?status=error&message=prepare_error');
    exit();
}

$conn->close();
?>
