<?php
// Include the database connection file to establish a database connection.
require_once '../config/db_connect.php';

// Include the header file for consistent page layout.
include 'header.php';

// Initialize variables for form data and status messages.
$full_name = '';
$email = '';
$phone = '';
$gender = '';
$account_status = 'Active';
$message = '';
$message_type = '';

// Check if the form has been submitted.
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and validate form data.
    $full_name = htmlspecialchars(trim($_POST['full_name']));
    $email = htmlspecialchars(trim($_POST['email']));
    $phone = htmlspecialchars(trim($_POST['phone']));
    $gender = htmlspecialchars(trim($_POST['gender']));
    $account_status = htmlspecialchars(trim($_POST['account_status']));

    // Simple validation
    if (empty($full_name) || empty($email) || empty($phone) || empty($gender) || empty($account_status)) {
        $message = "All fields are required.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format.";
        $message_type = "error";
    } else {
        // Prepare an INSERT statement to add the new patient.
        $sql = "INSERT INTO patients (full_name, email, phone, gender, account_status) VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            // Bind parameters to the prepared statement.
            $stmt->bind_param("sssss", $full_name, $email, $phone, $gender, $account_status);
            
            // Execute the statement.
            if ($stmt->execute()) {
                $message = "Patient added successfully!";
                $message_type = "success";
                
                // Clear form fields on success.
                $full_name = $email = $phone = $gender = '';
            } else {
                $message = "Failed to add patient: " . $stmt->error;
                $message_type = "error";
            }
            $stmt->close();
        } else {
            $message = "Database error: Could not prepare statement.";
            $message_type = "error";
        }
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">Add New Patient</h1>

<!-- Display a status message if it exists -->
<?php if ($message): ?>
    <div class="mb-4 p-4 rounded-xl shadow-md <?php echo $message_type === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<!-- Form to add a new patient -->
<div class="bg-white p-6 rounded-xl shadow-md">
    <form action="add_patient.php" method="POST" class="space-y-4">
        <div>
            <label for="full_name" class="block text-sm font-medium text-gray-700">Full Name</label>
            <input type="text" name="full_name" id="full_name" required value="<?php echo htmlspecialchars($full_name); ?>"
                   class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label for="email" class="block text-sm font-medium text-gray-700">Email Address</label>
            <input type="email" name="email" id="email" required value="<?php echo htmlspecialchars($email); ?>"
                   class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label for="phone" class="block text-sm font-medium text-gray-700">Phone Number</label>
            <input type="text" name="phone" id="phone" required value="<?php echo htmlspecialchars($phone); ?>"
                   class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label for="gender" class="block text-sm font-medium text-gray-700">Gender</label>
            <select name="gender" id="gender" required
                    class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="Male" <?php echo ($gender === 'Male') ? 'selected' : ''; ?>>Male</option>
                <option value="Female" <?php echo ($gender === 'Female') ? 'selected' : ''; ?>>Female</option>
                <option value="Other" <?php echo ($gender === 'Other') ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>
        <div>
            <label for="account_status" class="block text-sm font-medium text-gray-700">Account Status</label>
            <select name="account_status" id="account_status" required
                    class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="Active" <?php echo ($account_status === 'Active') ? 'selected' : ''; ?>>Active</option>
                <option value="Blocked" <?php echo ($account_status === 'Blocked') ? 'selected' : ''; ?>>Blocked</option>
            </select>
        </div>
        <div class="flex items-center space-x-4">
            <button type="submit" class="bg-blue-600 text-white font-bold py-2 px-6 rounded-xl shadow-md hover:bg-blue-700 transition duration-300">
                <i class="fas fa-user-plus mr-2"></i> Add Patient
            </button>
            <a href="manage_patients.php" class="text-gray-600 hover:text-gray-900 transition duration-300">
                <i class="fas fa-arrow-left mr-2"></i> Back to Patient List
            </a>
        </div>
    </form>
</div>

<?php
// Include the reusable footer file.
include 'footer.php';
?>
