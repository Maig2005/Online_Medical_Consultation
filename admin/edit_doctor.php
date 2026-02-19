<?php
// Include the database connection file.
require_once '../config/db_connect.php';

// Include the header file for consistent page layout.
include 'header.php';

$message = '';
$message_type = '';
$doctor_data = null;
$doctor_id = null;

// Check if a doctor ID is provided in the URL.
if (isset($_GET['id'])) {
    $doctor_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    // Fetch the doctor's data from the database.
    $stmt = $conn->prepare("SELECT * FROM doctors WHERE doctor_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $doctor_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $doctor_data = $result->fetch_assoc();
        $stmt->close();
    } else {
        $message = "Database error: " . $conn->error;
        $message_type = "error";
    }

    if (!$doctor_data) {
        $message = "Doctor not found.";
        $message_type = "error";
        $doctor_id = null; // Clear ID to prevent form from showing.
    }

} elseif ($_SERVER["REQUEST_METHOD"] == "POST") {
    // This section handles the form submission to update the doctor's details.

    // Sanitize and validate inputs.
    $doctor_id = filter_var($_POST['doctor_id'], FILTER_VALIDATE_INT);
    $first_name = htmlspecialchars($_POST['first_name']);
    $last_name = htmlspecialchars($_POST['last_name']);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $phone = htmlspecialchars($_POST['phone']);
    $specialization_id = filter_var($_POST['specialization'], FILTER_VALIDATE_INT);
    $password = $_POST['password'];

    if ($doctor_id) {
        // Build the SQL query for updating the doctor's information.
        $sql = "UPDATE doctors SET first_name = ?, last_name = ?, email = ?, phone = ?, specialization_id = ?";
        $params = [$first_name, $last_name, $email, $phone, $specialization_id];
        $types = "ssssi";

        // If a new password is provided, include it in the update.
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql .= ", password = ?";
            $params[] = $hashed_password;
            $types .= "s";
        }

        $sql .= " WHERE doctor_id = ?";
        $params[] = $doctor_id;
        $types .= "i";

        $stmt = $conn->prepare($sql);

        if ($stmt) {
            // Bind the parameters and execute the statement.
            $stmt->bind_param($types, ...$params);

            if ($stmt->execute()) {
                $message = "Doctor details updated successfully.";
                $message_type = "success";
            } else {
                $message = "Error updating doctor details: " . $stmt->error;
                $message_type = "error";
            }
            $stmt->close();
        } else {
            $message = "Database error: " . $conn->error;
            $message_type = "error";
        }

        // Fetch the updated doctor data to re-populate the form.
        $stmt = $conn->prepare("SELECT * FROM doctors WHERE doctor_id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $doctor_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $doctor_data = $result->fetch_assoc();
            $stmt->close();
        }
    } else {
        $message = "Invalid doctor ID.";
        $message_type = "error";
    }
}

// Fetch all specializations to populate the dropdown.
$specializations_query = $conn->query("SELECT id, specialization_name FROM specializations ORDER BY specialization_name");
$all_specializations = $specializations_query ? $specializations_query->fetch_all(MYSQLI_ASSOC) : [];
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">Edit Doctor Details</h1>

<!-- Display a status message if it exists -->
<?php if (!empty($message)): ?>
    <div class="mb-4 p-4 rounded-xl shadow-md <?php echo $message_type === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<?php if ($doctor_data): ?>
    <div class="bg-white p-8 rounded-xl shadow-md w-full max-w-2xl mx-auto">
        <form action="edit_doctor.php" method="POST" class="space-y-6">
            <!-- Hidden field for doctor ID -->
            <input type="hidden" name="doctor_id" value="<?php echo htmlspecialchars($doctor_data['doctor_id']); ?>">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="first_name" class="block text-sm font-medium text-gray-700">First Name</label>
                    <input type="text" name="first_name" id="first_name" value="<?php echo htmlspecialchars($doctor_data['first_name']); ?>" required
                           class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label for="last_name" class="block text-sm font-medium text-gray-700">Last Name</label>
                    <input type="text" name="last_name" id="last_name" value="<?php echo htmlspecialchars($doctor['last_name']); ?>" required
                           class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>
            
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Email Address</label>
                <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($doctor_data['email']); ?>" required
                       class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">New Password (optional)</label>
                <input type="password" name="password" id="password"
                       class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p class="mt-1 text-sm text-gray-500">Leave blank to keep the current password.</p>
            </div>

            <div>
                <label for="phone" class="block text-sm font-medium text-gray-700">Phone Number</label>
                <input type="text" name="phone" id="phone" value="<?php echo htmlspecialchars($doctor_data['phone']); ?>" required
                       class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label for="specialization" class="block text-sm font-medium text-gray-700">Specialization</label>
                <select name="specialization" id="specialization" required
                        class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Select Specialization</option>
                    <?php foreach ($all_specializations as $specialization): ?>
                        <option value="<?php echo $specialization['id']; ?>" 
                                <?php echo ($doctor_data['specialization_id'] == $specialization['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($specialization['specialization_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex justify-end space-x-4">
                <button type="submit" class="bg-blue-600 text-white font-bold py-2 px-6 rounded-xl shadow-md hover:bg-blue-700 transition duration-300">
                    Update Doctor
                </button>
                <a href="manage_doctors.php" class="bg-gray-300 text-gray-800 font-bold py-2 px-6 rounded-xl shadow-md hover:bg-gray-400 transition duration-300">
                    Cancel
                </a>
            </div>
        </form>
    </div>
<?php endif; ?>

<?php
// Include the reusable footer file.
include 'footer.php';
?>
