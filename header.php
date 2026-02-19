<?php
// Start a session to store user information after login
session_start();

// Check if the user is already logged in. If so, redirect them to their dashboard.
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    switch ($_SESSION['user_type']) {
        case 'patient':
            header("Location: patient/dashboard.php");
            break;
        case 'doctor':
            header("Location: doctor/doc_dashboard.php");
            break;
        case 'admin':
            header("Location: admin/dashboard.php");
            break;
        default:
            // If the user type is unknown, just send them to the login page
            header("Location: login.php");
            break;
    }
    exit();
}

// Include the database connection file.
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
                $dashboard_page = 'doctor/doc_dashboard.php';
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

        // Only proceed with the database query if a valid user type was selected
        if (empty($errors)) {
            $login_query = "SELECT {$user_id_column}, password FROM {$table_name} WHERE {$user_id_column} = ?";
            $stmt = $conn->prepare($login_query);
            $stmt->bind_param("s", $login_id);
            $stmt->execute();
            $result = $stmt->get_result();

            // Check if a user with the provided ID exists
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                $hashed_password_from_db = $user['password'];

                // Verify the password using password_verify()
                if (password_verify($password, $hashed_password_from_db)) {
                    // Password is correct, set session variables and redirect
                    $_SESSION['loggedin'] = true;
                    $_SESSION['user_type'] = $user_type;
                    $_SESSION['user_id'] = $user[$user_id_column];
                    
                    header("Location: " . $dashboard_page);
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
    <title>Login</title>
    <!-- Include Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans flex items-center justify-center min-h-screen">

<div class="bg-white p-8 rounded-xl shadow-md w-full max-w-sm">
    <h2 class="text-2xl font-bold text-center text-gray-800 mb-6">Login</h2>

    <?php if (!empty($errors)): ?>
        <div class="bg-red-100 text-red-700 p-3 rounded-xl mb-4">
            <?php foreach ($errors as $error): ?>
                <p><?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="login.php" method="post">
        <div class="mb-4">
            <label for="user_type" class="block text-gray-700 font-bold mb-2">User Type:</label>
            <select name="user_type" id="user_type" required
                    class="w-full px-3 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">-- Select --</option>
                <option value="patient">Patient</option>
                <option value="doctor">Doctor</option>
                <option value="admin">Admin</option>
            </select>
        </div>
        <div class="mb-4">
            <label for="login_id" class="block text-gray-700 font-bold mb-2">Login ID:</label>
            <input type="text" name="login_id" id="login_id" required
                   class="w-full px-3 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div class="mb-6">
            <label for="password" class="block text-gray-700 font-bold mb-2">Password:</label>
            <input type="password" name="password" id="password" required
                   class="w-full px-3 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded-xl hover:bg-blue-700 transition duration-300">
            Login
        </button>
    </form>
</div>

</body>
</html>
