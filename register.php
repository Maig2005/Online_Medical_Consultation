<?php
// Start a session
session_start();

// Include the database connection file
require_once 'config/db_connect.php';

// Initialize variables for form data, errors, and messages
$errors = array();
$success_message = '';
$patient_details = array();
$is_existing_patient = false;

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize and validate form inputs for patient
    $full_name = trim($_POST['full_name'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $dob = $_POST['dob'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Basic validation
    if (empty($full_name)) {
        $errors[] = "Full Name is required.";
    }
    if (empty($gender)) {
        $errors[] = "Gender is required.";
    }
    if (empty($dob)) {
        $errors[] = "Date of Birth is required.";
    }
    if (empty($phone)) {
        $errors[] = "Phone number is required.";
    }
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    if (empty($address)) {
        $errors[] = "Address is required.";
    }
    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    // If no validation errors, check for existing patient
    if (empty($errors)) {
        // Check if a patient with the same email and phone already exists
        $check_query = "SELECT patient_id, full_name, gender, dob, phone, email, address FROM patients WHERE email = ? AND phone = ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param("ss", $email, $phone);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            // Patient found, retrieve and display their details
            $existing_patient = $check_result->fetch_assoc();
            $raw_patient_id_from_db = $existing_patient['patient_id'];
            
            // Extract the numeric part of the ID, assuming the database might store a formatted string
            preg_match('/\d+$/', $raw_patient_id_from_db, $matches);
            $numeric_patient_id = isset($matches[0]) ? (int)$matches[0] : 0;

            $current_year = date('y');
            $formatted_id = sprintf('PI/%s/%06d', $current_year, $numeric_patient_id);
            
            $patient_details = [
                'id' => $formatted_id,
                'full_name' => $existing_patient['full_name'],
                'gender' => $existing_patient['gender'],
                'dob' => $existing_patient['dob'],
                'phone' => $existing_patient['phone'],
                'email' => $existing_patient['email'],
                'address' => $existing_patient['address']
            ];
            
            $success_message = "A patient with this email and phone number already exists. Here are their details:";
            $is_existing_patient = true;

        } else {
            // No existing patient found, proceed with new registration
            
            // Hash the password for security
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert new patient into the database
            $insert_query = "INSERT INTO patients (full_name, gender, dob, phone, email, address, password) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param("sssssss", $full_name, $gender, $dob, $phone, $email, $address, $hashed_password);

            if ($stmt->execute()) {
                // The new, more reliable way to get the patient ID.
                // Instead of relying on insert_id, we query the database for the row
                // we just inserted using the unique email and phone number.
                $new_patient_query = "SELECT patient_id, full_name, gender, dob, phone, email, address FROM patients WHERE email = ? AND phone = ?";
                $new_patient_stmt = $conn->prepare($new_patient_query);
                $new_patient_stmt->bind_param("ss", $email, $phone);
                $new_patient_stmt->execute();
                $new_patient_result = $new_patient_stmt->get_result();

                if ($new_patient_result->num_rows > 0) {
                    $new_patient = $new_patient_result->fetch_assoc();
                    
                    // Get the raw patient ID from the database
                    $raw_patient_id_from_db = $new_patient['patient_id'];

                    // Extract the numeric part of the ID, assuming the database might store a formatted string
                    preg_match('/\d+$/', $raw_patient_id_from_db, $matches);
                    $numeric_patient_id = isset($matches[0]) ? (int)$matches[0] : 0;
                    
                    // Format the ID using the retrieved numeric patient_id
                    $current_year = date('y');
                    $formatted_id = sprintf('PI/%s/%06d', $current_year, $numeric_patient_id);

                    // Populate patient details array with fresh data
                    $patient_details = [
                        'id' => $formatted_id,
                        'full_name' => $new_patient['full_name'],
                        'gender' => $new_patient['gender'],
                        'dob' => $new_patient['dob'],
                        'phone' => $new_patient['phone'],
                        'email' => $new_patient['email'],
                        'address' => $new_patient['address']
                    ];
                    $success_message = "Registration successful! Here are your details:";
                    
                    $_POST = array(); // Clear form fields
                } else {
                    $errors[] = "Error retrieving new patient details. The query returned no rows.";
                }
                $new_patient_stmt->close();
            } else {
                $errors[] = "Error: " . $stmt->error;
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Registration</title>
    <link rel="stylesheet" href="assets/css/styles.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #71b7e6, #9b59b6);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .container {
            width: 90%;
            max-width: 600px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
            border-radius: 15px;
            text-align: center;
            backdrop-filter: blur(5px);
            transition: all 0.3s ease;
        }
        .container:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
        }
        .container h2 {
            color: #333;
            margin-bottom: 25px;
            font-size: 28px;
        }
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 16px;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 5px rgba(0, 123, 255, 0.25);
        }
        .form-group select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-color: #fff;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23666' width='18px' height='18px'%3E%3Cpath d='M7 10l5 5 5-5z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 10px center;
            cursor: pointer;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .form-group select:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 5px rgba(0, 123, 255, 0.25);
        }
        .error-message {
            color: red;
            background-color: #fdd;
            border: 1px solid red;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
            list-style-type: none;
            padding-left: 20px;
            text-align: left;
        }
        .success-message {
            color: green;
            background-color: #ddf;
            border: 1px solid green;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
            text-align: left;
        }
        .details p {
            margin: 8px 0;
        }
        .form-button {
            width: 100%;
            padding: 12px;
            background-color: #007bff;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        .form-button:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
        }
        .link-text {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }
        .link-text a {
            color: #007bff;
            text-decoration: none;
            font-weight: 600;
        }
        .link-text a:hover {
            text-decoration: underline;
        }
        .password-container {
            position: relative;
            width: 100%;
        }
        .password-container input {
            padding-right: 40px;
        }
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #999;
            transition: color 0.3s ease;
        }
        .toggle-password:hover {
            color: #007bff;
        }
        .login-btn {
            display: inline-block;
            padding: 10px 20px;
            margin-top: 20px;
            background-color: #007bff;
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        .login-btn:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
        }
        @media (max-width: 480px) {
            .container {
                padding: 15px;
            }
            .container h2 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Patient Registration</h2>

    <?php if (!empty($errors)): ?>
        <ul class="error-message">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
        <div class="success-message">
            <p><?php echo htmlspecialchars($success_message); ?></p>
            <div class="details">
                <p><strong>Patient ID:</strong> <?php echo htmlspecialchars($patient_details['id']); ?></p>
                <p><strong>Full Name:</strong> <?php echo htmlspecialchars($patient_details['full_name']); ?></p>
                <p><strong>Gender:</strong> <?php echo htmlspecialchars($patient_details['gender']); ?></p>
                <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars($patient_details['dob']); ?></p>
                <p><strong>Phone Number:</strong> <?php echo htmlspecialchars($patient_details['phone']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($patient_details['email']); ?></p>
                <p><strong>Address:</strong> <?php echo nl2br(htmlspecialchars($patient_details['address'])); ?></p>
            </div>
            <?php if (!$is_existing_patient): ?>
                <a href="login.php" class="login-btn">Go to Login</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
    <form action="register.php" method="post">
        <div class="form-group">
            <label for="full_name">Full Name:</label>
            <input type="text" name="full_name" id="full_name" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label for="gender">Gender:</label>
            <select name="gender" id="gender" required>
                <option value="">-- Select --</option>
                <option value="Male" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                <option value="Female" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                <option value="Other" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>
        <div class="form-group">
            <label for="dob">Date of Birth:</label>
            <input type="date" name="dob" id="dob" value="<?php echo htmlspecialchars($_POST['dob'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label for="phone">Phone Number:</label>
            <input type="tel" name="phone" id="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label for="address">Address:</label>
            <textarea name="address" id="address" rows="3" required><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="password">Password:</label>
            <div class="password-container">
                <input type="password" name="password" id="password" required>
                <span class="toggle-password" onclick="togglePassword('password')">
                    <svg id="eye-icon-password" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 4.5c-6.17 0-10 4.1-12 7.5 2 3.4 5.83 7.5 12 7.5s10-4.1 12-7.5c-2-3.4-5.83-7.5-12-7.5zm0 13c-2.48 0-4.5-2.02-4.5-4.5s2.02-4.5 4.5-4.5 4.5 2.02 4.5 4.5-2.02 4.5-4.5 4.5zm0-7c-1.38 0-2.5 1.12-2.5 2.5s1.12 2.5 2.5 2.5 2.5-1.12 2.5-2.5-1.12-2.5-2.5-2.5z"/>
                    </svg>
                </span>
            </div>
        </div>
        
        <div class="form-group">
            <label for="confirm_password">Confirm Password:</label>
            <div class="password-container">
                <input type="password" name="confirm_password" id="confirm_password" required>
                <span class="toggle-password" onclick="togglePassword('confirm_password')">
                    <svg id="eye-icon-confirm-password" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 4.5c-6.17 0-10 4.1-12 7.5 2 3.4 5.83 7.5 12 7.5s10-4.1 12-7.5c-2-3.4-5.83-7.5-12-7.5zm0 13c-2.48 0-4.5-2.02-4.5-4.5s2.02-4.5 4.5-4.5 4.5 2.02 4.5 4.5-2.02 4.5-4.5 4.5zm0-7c-1.38 0-2.5 1.12-2.5 2.5s1.12 2.5 2.5 2.5 2.5-1.12 2.5-2.5-1.12-2.5-2.5-2.5z"/>
                    </svg>
                </span>
            </div>
        </div>

        <button type="submit" class="form-button">Register</button>
    </form>
    <?php endif; ?>

    <div class="link-text">
        Already have an account? <a href="login.php">Login here</a>
    </div>
</div>

<script>
    function togglePassword(inputId) {
        const passwordInput = document.getElementById(inputId);
        const icon = document.getElementById(`eye-icon-${inputId}`);
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);

        if (type === 'text') {
            // Change to eye-off icon
            icon.innerHTML = `<path d="M15.5 12c0-1.38-1.12-2.5-2.5-2.5-1.37 0-2.5 1.12-2.5 2.5s1.13 2.5 2.5 2.5 2.5-1.12 2.5-2.5zm1-3.5c-2.82 0-5.11 1.74-6.16 4.25-.09.22-.14.46-.14.75 0 .29.05.53.14.75 1.05 2.51 3.34 4.25 6.16 4.25 2.82 0 5.11-1.74 6.16-4.25.09-.22.14-.46.14-.75 0-.29-.05-.53-.14-.75-1.05-2.51-3.34-4.25-6.16-4.25zm0 8.5c-1.93 0-3.5-1.57-3.5-3.5s1.57-3.5 3.5-3.5 3.5 1.57 3.5 3.5-1.57 3.5-3.5 3.5zm0-7c-1.38 0-2.5 1.12-2.5 2.5s1.12 2.5 2.5 2.5 2.5-1.12 2.5-2.5-1.12-2.5-2.5-2.5z"/>`;
        } else {
            // Change back to eye icon
            icon.innerHTML = `<path d="M12 4.5c-6.17 0-10 4.1-12 7.5 2 3.4 5.83 7.5 12 7.5s10-4.1 12-7.5c-2-3.4-5.83-7.5-12-7.5zm0 13c-2.48 0-4.5-2.02-4.5-4.5s2.02-4.5 4.5-4.5 4.5 2.02 4.5 4.5-2.02 4.5-4.5 4.5zm0-7c-1.38 0-2.5 1.12-2.5 2.5s1.12 2.5 2.5 2.5 2.5-1.12 2.5-2.5-1.12-2.5-2.5-2.5z"/>`;
        }
    }
</script>

</body>
</html>
