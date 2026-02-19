<?php
// Include the database connection file
require_once '../config/db_connect.php';

header('Content-Type: application/json');

if (isset($_POST['check_id'])) {
    $id = $_POST['check_id'];
    
    // Check if any doctors are linked to this specialization
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM doctors WHERE specialization_id = ?");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    $row = $result->fetch_assoc();
    $count = $row['count'];
    $check_stmt->close();
    
    echo json_encode(['linked' => $count > 0, 'count' => $count]);
}
?>
