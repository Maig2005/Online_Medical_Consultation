<?php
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
$patient_profile = [];
$error_message = "";
$success_message = "";

// Check if the form was submitted to update the profile
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    // Sanitize and validate input for editable fields
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $dob = trim($_POST['dob']);
    
    // Note: 'full_name' is intentionally not being updated here, as per your request.
    
    // Prepare an update statement for only the editable columns.
    $sql_update = "UPDATE patients SET phone = ?, address = ?, dob = ? WHERE patient_id = ?";

    if ($stmt_update = mysqli_prepare($conn, $sql_update)) {
        // The bind_param has been changed to "ssss" for phone, address, dob, and patient_id
        mysqli_stmt_bind_param($stmt_update, "ssss", $param_phone, $param_address, $param_dob, $param_id);
        
        $param_phone = $phone;
        $param_address = $address;
        $param_dob = $dob;
        $param_id = $patient_id;
        
        if (mysqli_stmt_execute($stmt_update)) {
            $success_message = "Profile updated successfully!";
        } else {
            $error_message = "Error: Could not update profile. Please try again later.";
        }
        mysqli_stmt_close($stmt_update);
    } else {
        $error_message = "Error: Could not prepare update statement.";
    }
}

// Fetch patient's profile from the database
// The query is now updated to select all details from the database.
$sql_fetch = "SELECT patient_id, full_name, email, phone, address, dob FROM patients WHERE patient_id = ?";

if ($stmt_fetch = mysqli_prepare($conn, $sql_fetch)) {
    mysqli_stmt_bind_param($stmt_fetch, "s", $param_id);
    $param_id = $patient_id;
    
    if (mysqli_stmt_execute($stmt_fetch)) {
        $result = mysqli_stmt_get_result($stmt_fetch);
        if (mysqli_num_rows($result) == 1) {
            $patient_profile = mysqli_fetch_assoc($result);
        } else {
            // Patient profile not found
            $patient_profile = null;
        }
    } else {
        $error_message = "Error: Could not fetch profile.";
    }
    mysqli_stmt_close($stmt_fetch);
} else {
    $error_message = "Error: Could not prepare fetch statement.";
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Online Medical Consultation</title>
    <link rel="stylesheet" href="../assets/css/styles.css">
    <style>
        .profile-container {
            max-width: 1000px;
            margin: 4rem auto;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            text-align: center;
            transition: box-shadow 0.3s ease-in-out;
        }
        .profile-container:hover {
            box-shadow: 0 8px 20px rgba(0,0,0,0.3);
        }
        .profile-container h2 {
            color: #007bff;
            margin-bottom: 2rem;
        }
        .profile-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            text-align: left;
            margin-bottom: 2rem;
        }
        .detail-item {
            display: flex;
            align-items: center;
            background-color: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            transition: transform 0.2s ease;
        }
        .detail-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }
        .detail-item .icon {
            margin-right: 1rem;
            color: #007bff;
            font-size: 1.5rem;
        }
        .detail-item strong {
            display: block;
            font-size: 1rem;
            color: #495057;
            margin-bottom: 0.25rem;
        }
        .detail-item span {
            font-size: 1.1rem;
            color: #343a40;
        }
        .edit-form {
            display: none;
            text-align: left;
        }
        .form-group {
            margin-bottom: 1rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }
        .form-group input {
            width: 100%;
            padding: 8px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        .button-group {
            display: flex;
            justify-content: space-between;
            margin-top: 2rem;
        }
        .btn-action {
            display: inline-block;
            padding: 12px 25px;
            color: white;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .btn-edit-profile {
            background-color: #007bff;
        }
        .btn-edit-profile:hover {
            background-color: #0056b3;
        }
        .btn-back {
            background-color: #6c757d;
        }
        .btn-back:hover {
            background-color: #5a6268;
        }
        .btn-save-profile {
            background-color: #28a745;
        }
        .btn-save-profile:hover {
            background-color: #218838;
        }
        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
<header>
    <h1>Online Medical Consultation</h1>
    <nav>
        <a href="../index.php">Home</a>
        <a href="dashboard.php">Dashboard</a>
        <a href="appointments.php">Appointments</a>
        <a href="../logout.php" class="logout-btn">Logout</a>
    </nav>
</header>
<main class="profile-container">
    <h2>My Profile</h2>
    <?php if ($success_message): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>
    <?php if ($error_message): ?>
        <div class="alert alert-error"><?php echo $error_message; ?></div>
    <?php endif; ?>
    <div class="button-group">
        <a href="dashboard.php" class="btn-action btn-back">Back to Dashboard</a>
        <button id="edit-toggle-btn" class="btn-action btn-edit-profile">Edit Profile</button>
    </div>
    <hr style="margin-top: 20px;">
    <?php if ($patient_profile): ?>
        <!-- Read-only view -->
        <div id="profile-view" class="profile-details-grid">
            <div class="detail-item">
                <span class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 14c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4zm-2-5c0 1.66-1.34 3-3 3s-3-1.34-3-3 1.34-3 3-3 3 1.34 3 3zm10 0c0 1.66-1.34 3-3 3s-3-1.34-3-3 1.34-3 3-3 3 1.34 3 3z"/></svg>
                </span>
                <div>
                    <strong>Patient ID</strong>
                    <span><?php echo htmlspecialchars($patient_profile['patient_id']); ?></span>
                </div>
            </div>
            <div class="detail-item">
                <span class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                </span>
                <div>
                    <strong>Full Name</strong>
                    <span><?php echo htmlspecialchars($patient_profile['full_name']); ?></span>
                </div>
            </div>
            <div class="detail-item">
                <span class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
                </span>
                <div>
                    <strong>Email</strong>
                    <span><?php echo htmlspecialchars($patient_profile['email']); ?></span>
                </div>
            </div>
            <div class="detail-item">
                <span class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm-1 14H5c-.55 0-1-.45-1-1v-4c0-.55.45-1 1-1h14c.55 0 1 .45 1 1v4c0 .55-.45 1-1 1z"/></svg>
                </span>
                <div>
                    <strong>Phone Number</strong>
                    <span><?php echo htmlspecialchars($patient_profile['phone']); ?></span>
                </div>
            </div>
            <div class="detail-item">
                <span class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
                </span>
                <div>
                    <strong>Address</strong>
                    <span><?php echo htmlspecialchars($patient_profile['address']); ?></span>
                </div>
            </div>
            <div class="detail-item">
                <span class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zM7 10h5v5H7z"/></svg>
                </span>
                <div>
                    <strong>Date of Birth</strong>
                    <span><?php echo htmlspecialchars($patient_profile['dob']); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Editable form -->
        <form id="profile-edit-form" class="edit-form" method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="form-group">
                <label for="full_name">Full Name:</label>
                <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($patient_profile['full_name']); ?>" disabled>
            </div>
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($patient_profile['email']); ?>" disabled>
            </div>
            <div class="form-group">
                <label for="phone">Phone Number:</label>
                <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($patient_profile['phone']); ?>">
            </div>
            <div class="form-group">
                <label for="address">Address:</label>
                <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($patient_profile['address']); ?>">
            </div>
            <div class="form-group">
                <label for="dob">Date of Birth:</label>
                <input type="date" id="dob" name="dob" value="<?php echo htmlspecialchars($patient_profile['dob']); ?>">
            </div>
            
            <input type="hidden" name="update_profile" value="1">
            <div class="button-group">
                <button type="submit" class="btn-action btn-save-profile">Save Changes</button>
            </div>
        </form>

    <?php else: ?>
        <p>Your profile could not be loaded. Please try again later.</p>
    <?php endif; ?>
</main>
<footer>
    <p>&copy; <?php echo date("Y"); ?> Online Medical Consultation. All rights reserved.</p>
</footer>

<script>
document.getElementById('edit-toggle-btn').addEventListener('click', function() {
    const profileView = document.getElementById('profile-view');
    const profileEditForm = document.getElementById('profile-edit-form');
    const button = document.getElementById('edit-toggle-btn');
    
    if (profileView.style.display === 'none') {
        profileView.style.display = 'block';
        profileEditForm.style.display = 'none';
        button.textContent = 'Edit Profile';
        button.classList.remove('btn-save-profile');
        button.classList.add('btn-edit-profile');
    } else {
        profileView.style.display = 'none';
        profileEditForm.style.display = 'block';
        button.textContent = 'Cancel Edit';
        button.classList.remove('btn-edit-profile');
        button.classList.add('btn-save-profile');
    }
});
</script>

</body>
</html>
