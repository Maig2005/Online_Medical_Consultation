<?php
// Include the database connection file.
require_once '../config/db_connect.php';

// Include the header file for consistent page layout.
include 'header.php';

$message = '';
$message_type = '';

// Check if the form has been submitted.
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and validate inputs.
    // Use the null coalescing operator (??) to prevent 'Undefined array key' warnings.
    $first_name = htmlspecialchars($_POST['first_name'] ?? '');
    $last_name = htmlspecialchars($_POST['last_name'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $phone = htmlspecialchars($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $gender = htmlspecialchars($_POST['gender'] ?? '');
    $dob = htmlspecialchars($_POST['dob'] ?? '');
    $qualification = htmlspecialchars($_POST['qualification'] ?? '');
    $license_no = htmlspecialchars($_POST['license_no'] ?? '');
    $experience_years = filter_var($_POST['experience_years'] ?? '', FILTER_VALIDATE_INT);
    $department = htmlspecialchars($_POST['department'] ?? '');
    $address = htmlspecialchars($_POST['address'] ?? '');
    $specialization_id = filter_var($_POST['specialization'] ?? '', FILTER_VALIDATE_INT);
    
    // Basic validation to ensure required fields are not empty.
    if (!empty($first_name) && !empty($last_name) && !empty($email) && !empty($phone) && !empty($password) && !empty($gender) && !empty($dob) && !empty($qualification) && !empty($license_no) && !empty($experience_years) && !empty($specialization_id) && !empty($department) && !empty($address)) {
        // Fetch specialization name from the database based on the selected ID
        $specialization_query = $conn->prepare("SELECT specialization_name FROM specializations WHERE id = ?");
        $specialization_query->bind_param("i", $specialization_id);
        $specialization_query->execute();
        $specialization_result = $specialization_query->get_result();
        $specialization_name = $specialization_result->fetch_assoc()['specialization_name'];
        $specialization_query->close();
        
        // Hash the password for security before storing it in the database.
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Prepare the SQL INSERT statement.
        $stmt = $conn->prepare("INSERT INTO doctors (first_name, last_name, gender, dob, phone, email, password, qualification, specialization, specialization_id, department, experience_years, license_no, address, approved, account_status, registration_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'Active', NOW())");
        
        if ($stmt) {
            // Bind the parameters and execute the statement.
            $stmt->bind_param("sssssssssisiss", $first_name, $last_name, $gender, $dob, $phone, $email, $hashed_password, $qualification, $specialization_name, $specialization_id, $department, $experience_years, $license_no, $address);
            
            if ($stmt->execute()) {
                $message = "Doctor account created successfully.";
                $message_type = "success";
                // Optionally, clear form data on success or redirect.
                $_POST = [];
            } else {
                $message = "Error creating doctor account: " . $stmt->error;
                $message_type = "error";
            }
            $stmt->close();
        } else {
            $message = "Database error: " . $conn->error;
            $message_type = "error";
        }
    } else {
        $message = "All fields are required. Please check your input.";
        $message_type = "error";
    }
}

// Fetch all specializations to populate the dropdown.
$specializations_query = $conn->query("SELECT id, specialization_name FROM specializations ORDER BY specialization_name");
$all_specializations = $specializations_query ? $specializations_query->fetch_all(MYSQLI_ASSOC) : [];
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">Add New Doctor</h1>

<!-- Display a status message if it exists -->
<?php if (!empty($message)): ?>
    <div class="mb-4 p-4 rounded-xl shadow-md <?php echo $message_type === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="bg-white p-8 rounded-xl shadow-md w-full max-w-2xl mx-auto">
    <form action="add_doctor.php" method="POST" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="first_name" class="block text-sm font-medium text-gray-700">First Name</label>
                <input type="text" name="first_name" id="first_name" required
                       class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="last_name" class="block text-sm font-medium text-gray-700">Last Name</label>
                <input type="text" name="last_name" id="last_name" required
                       class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-gray-700">Email Address</label>
            <input type="email" name="email" id="email" required
                   class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
            <input type="password" name="password" id="password" required
                   class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="phone" class="block text-sm font-medium text-gray-700">Phone Number</label>
                <input type="text" name="phone" id="phone" required
                       class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="gender" class="block text-sm font-medium text-gray-700">Gender</label>
                <select name="gender" id="gender" required
                        class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Select Gender</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="dob" class="block text-sm font-medium text-gray-700">Date of Birth</label>
                <input type="date" name="dob" id="dob" required
                       class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="qualification" class="block text-sm font-medium text-gray-700">Qualification</label>
                <input type="text" name="qualification" id="qualification" required
                       class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="specialization" class="block text-sm font-medium text-gray-700">Specialization</label>
                <select name="specialization" id="specialization" required
                        class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Select Specialization</option>
                    <?php foreach ($all_specializations as $specialization): ?>
                        <option value="<?php echo $specialization['id']; ?>">
                            <?php echo htmlspecialchars($specialization['specialization_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="department" class="block text-sm font-medium text-gray-700">Department</label>
                <input type="text" name="department" id="department" required
                       class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="experience_years" class="block text-sm font-medium text-gray-700">Experience (Years)</label>
                <input type="number" name="experience_years" id="experience_years" required
                       class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="license_no" class="block text-sm font-medium text-gray-700">License Number</label>
                <input type="text" name="license_no" id="license_no" required
                       class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        </div>

        <div>
            <label for="address" class="block text-sm font-medium text-gray-700">Address</label>
            <textarea name="address" id="address" rows="3" required
                      class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
        </div>

        <div class="flex justify-end space-x-4">
            <button type="submit" class="bg-blue-600 text-white font-bold py-2 px-6 rounded-xl shadow-md hover:bg-blue-700 transition duration-300">
                Add Doctor
            </button>
            <a href="manage_doctors.php" class="bg-gray-300 text-gray-800 font-bold py-2 px-6 rounded-xl shadow-md hover:bg-gray-400 transition duration-300">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php
// Include the reusable footer file.
include 'footer.php';
?>
