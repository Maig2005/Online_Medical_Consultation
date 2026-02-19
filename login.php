<?php
// Start a session to store user information after login
session_start();

// Include the database connection file.
require_once 'config/db_connect.php';

// Initialize an array to store any validation or login errors
$errors = array();

// Check if the form was submitted using the POST method
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Sanitize and validate common form inputs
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
        
        // Use a switch statement to determine the correct database table,
        // user ID column, and dashboard page based on the selected user type.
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

        // Only proceed if a valid user type was selected
        if (!empty($table_name)) {
            // Step 1: Fetch the user record based on the login ID only.
            // This is safer and allows for a separate password check.
            $sql = "SELECT * FROM $table_name WHERE $user_id_column = ?";
            
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("s", $login_id);
                $stmt->execute();
                $result = $stmt->get_result();
                
                // Step 2: Check if a user with that login ID exists.
                if ($result->num_rows > 0) {
                    $user = $result->fetch_assoc();
                    
                    // Step 3: Securely verify the password using password_verify()
                    // This is the correct way to check a hashed password.
                    if (password_verify($password, $user['password'])) {
                        
                        // Verify if the account is active (for patients and doctors).
                        if (($user_type === 'patient' || $user_type === 'doctor') && isset($user['status'])) {
                            if ($user['status'] !== 'active') {
                                $errors[] = "Your account is not active. Please contact support.";
                            }
                        }
                        
                        // If no new errors were found, proceed with login.
                        if (empty($errors)) {
                            // Store user information in session variables
                            $_SESSION['loggedin'] = true;
                            $_SESSION['user_id'] = $user[$user_id_column];
                            $_SESSION['user_type'] = $user_type;
                            
                            // Set the full name for the welcome message
                            if ($user_type === 'patient' || $user_type === 'admin') {
                                $_SESSION['full_name'] = $user['full_name'];
                            } else if ($user_type === 'doctor') {
                                $_SESSION['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
                            }
                            
                            // Redirect to the appropriate dashboard page
                            header("Location: $dashboard_page");
                            exit();
                        }
                    } else {
                        // Password did not match
                        $errors[] = "Invalid login ID or password. Please check your credentials.";
                    }
                } else {
                    // User ID was not found
                    $errors[] = "Invalid login ID or password. Please check your credentials.";
                }
                $stmt->close();
            } else {
                // Database preparation error
                $errors[] = "Database query error: " . $conn->error;
            }
        }
    }
}

// Close the database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <!-- Include Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">
    <div class="bg-white p-8 rounded-2xl shadow-xl w-full max-w-md">
        <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Login to MediCare</h2>

        <!-- Display error messages -->
        <?php if (!empty($errors)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl relative mb-4">
                <ul class="list-disc list-inside">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="login.php" method="post">
            <div class="mb-4">
                <label for="user_type" class="block text-gray-700 font-bold mb-2">User Type:</label>
                <select name="user_type" id="user_type" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Select --</option>
                    <option value="patient" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] == 'patient') ? 'selected' : ''; ?>>Patient</option>
                    <option value="doctor" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] == 'doctor') ? 'selected' : ''; ?>>Doctor</option>
                    <option value="admin" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>
            <div class="mb-4">
                <label for="login_id" class="block text-gray-700 font-bold mb-2">Login ID:</label>
                <input type="text" name="login_id" id="login_id" value="<?php echo htmlspecialchars($_POST['login_id'] ?? ''); ?>" required
                       class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="mb-6">
                <label for="password" class="block text-gray-700 font-bold mb-2">Password:</label>
                <input type="password" name="password" id="password" required
                       class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <button type="submit"
                    class="w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-xl hover:bg-blue-700 transition duration-300 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                Login
            </button>
        </form>
    </div>
</body>
</html>
