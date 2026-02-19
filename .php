<?php
// Start a session to store user information after login
session_start();

// Include the database connection file.
// This file contains the credentials to connect to your MySQL database.
require_once 'config/db_connect.php';

// Initialize an array to store any validation or login errors
$errors = array();

// Check if the form was submitted using the POST method
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Sanitize and validate common form inputs to prevent XSS attacks
    $user_type = $_POST['user_type'] ?? '';
    $login_id = trim($_POST['login_id'] ?? '');
    $password = $_POST['password'] ?? '';

    // Perform basic validation to ensure no fields are empty
    if (empty($user_type)) {
        $errors[] = "Please select a user type.";
    }
    if (empty($login_id)) {
        $errors[] = "Login ID is required.";
    }
    if (empty($password)) {
        $errors[] = "Password is required.";
    }

    // If there are no initial validation errors, proceed with login logic
    if (empty($errors)) {
        $table_name = '';
        $user_id_column = '';
        $dashboard_page = '';
        
        // Use a switch statement to determine the correct database table and dashboard page
        // based on the selected user type.
        switch ($user_type) {
            case 'patient':
                $table_name = 'patients';
                $user_id_column = 'patient_id';
                $dashboard_page = 'patient/dashboard.php'; 
                break;
            case 'doctor':
                $table_name = 'doctors';
                $user_id_column = 'doctor_id';
                $dashboard_page = 'doctor/dashboard.php';
                break;
            case 'admin':
                $table_name = 'admins';
                $user_id_column = 'admin_id';
                $dashboard_page = 'admin/dashboard.php';
                break;
            default:
                $errors[] = "Invalid user type selected.";
                break;
        }

        // If a valid user type was selected, proceed with the database query
        if (empty($errors)) {
            // Prepare a SQL query using a placeholder (?) to prevent SQL injection
            $login_query = "SELECT $user_id_column, password FROM $table_name WHERE $user_id_column = ?";
            $stmt = $conn->prepare($login_query);
            $stmt->bind_param("s", $login_id);
            $stmt->execute();
            $result = $stmt->get_result();

            // Check if a user with the provided ID exists
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                $hashed_password = $user['password'];

                // Verify the input password against the stored hash.
                // This is the secure way to check passwords in PHP.
                if (password_verify($password, $hashed_password)) {
                    // Password is correct, start a session and store user data
                    $_SESSION['loggedin'] = true;
                    $_SESSION['user_id'] = $user[$user_id_column];
                    $_SESSION['user_type'] = $user_type;
                    
                    // Redirect the user to their appropriate dashboard page
                    header("Location: $dashboard_page");
                    exit();
                } else {
                    $errors[] = "Invalid ID or password.";
                }
            } else {
                $errors[] = "Invalid ID or password.";
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #71b7e6, #9b59b6);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .login-container {
            width: 80%;
            max-width: 400px;
            padding: 30px;
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
            border-radius: 15px;
            text-align: center;
            backdrop-filter: blur(5px);
            transition: all 0.3s ease;
        }
        .login-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
        }
        .login-container h2 {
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
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 16px;
        }
        .form-group input:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 5px rgba(0, 123, 255, 0.25);
        }
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 16px;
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
        .login-button {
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
        .login-button:hover {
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
    </style>
</head>
<body>

<div class="login-container">
    <h2>User Login</h2>

    <?php if (!empty($errors)): ?>
        <ul class="error-message">
            <?php foreach ($errors as $error): ?>
                <li><?php echo $error; ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form action="login.php" method="post">
        <div class="form-group">
            <label for="user_type">User Type:</label>
            <select name="user_type" id="user_type" required>
                <option value="">-- Select --</option>
                <option value="patient" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] == 'patient') ? 'selected' : ''; ?>>Patient</option>
                <option value="doctor" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] == 'doctor') ? 'selected' : ''; ?>>Doctor</option>
                <option value="admin" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
            </select>
        </div>
        <div class="form-group">
            <label for="login_id">Login ID:</label>
            <input type="text" name="login_id" id="login_id" value="<?php echo $_POST['login_id'] ?? ''; ?>" required>
        </div>
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" name="password" id="password" required>
        </div>
        <button type="submit" class="login-button">Login</button>
    </form>

    <div class="link-text">
        Don't have an account? <a href="register.php">Register here</a>
    </div>

</div>

</body>
</html>
