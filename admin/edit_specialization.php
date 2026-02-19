<?php
// Define the page title *before* including the header file
$page_title = 'Edit Specialization';
include 'header.php';

// Check if the user is an admin; if not, redirect to the login page.
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ensure the database connection variable is available
if (!isset($conn)) {
    require_once '../config/db_connect.php';
}

// Initialize variables for messages and data
$message = '';
$message_type = '';
$specialization_id = $_GET['id'] ?? null;
$specialization_name = '';
$description = '';
$current_icon_path = '';

// Check if a specialization ID is provided
if (!$specialization_id || !is_numeric($specialization_id)) {
    header('Location: manage_specializations.php');
    exit();
}

// Fetch the existing specialization data
$sql_select = "SELECT specialization_name, description, icon_path FROM specializations WHERE id = ?";
if ($stmt = $conn->prepare($sql_select)) {
    $stmt->bind_param("i", $specialization_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $specialization = $result->fetch_assoc();
        $specialization_name = $specialization['specialization_name'];
        $description = $specialization['description'];
        $current_icon_path = $specialization['icon_path'];
    } else {
        // Specialization not found, redirect to manage page
        header('Location: manage_specializations.php?status=error');
        exit();
    }
    $stmt->close();
} else {
    $message = 'Database prepare error: ' . $conn->error;
    $message_type = 'error';
}

// Handle form submission for updating the specialization
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate form inputs
    $new_specialization_name = trim($_POST['specialization_name'] ?? '');
    $new_description = trim($_POST['description'] ?? '');
    $errors = [];

    if (empty($new_specialization_name)) {
        $errors[] = 'Specialization name is required.';
    }
    if (empty($new_description)) {
        $errors[] = 'Description is required.';
    }

    // Handle file upload for the new icon (optional)
    $new_icon_path = $current_icon_path;
    if (isset($_FILES['icon']) && $_FILES['icon']['error'] === UPLOAD_ERR_OK) {
        $target_dir = '../assets/icons/';
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $file_name = basename($_FILES['icon']['name']);
        $file_type = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $unique_file_name = uniqid('icon_', true) . '.' . $file_type;
        $target_file = $target_dir . $unique_file_name;

        // Check for valid extensions and move the uploaded file
        $valid_extensions = ['svg', 'png', 'jpg', 'jpeg'];
        if (in_array($file_type, $valid_extensions) && move_uploaded_file($_FILES['icon']['tmp_name'], $target_file)) {
            // Delete the old icon file if it exists and is not the default
            if (!empty($current_icon_path) && file_exists($current_icon_path) && $current_icon_path !== '../assets/icons/default_icon.svg') {
                unlink($current_icon_path);
            }
            $new_icon_path = $target_file;
        } else {
            $errors[] = 'Invalid file type or upload failed. Only SVG, PNG, JPG, JPEG files are allowed.';
        }
    }

    // Update the database if no errors
    if (empty($errors)) {
        $sql_update = "UPDATE specializations SET specialization_name = ?, description = ?, icon_path = ? WHERE id = ?";
        if ($stmt = $conn->prepare($sql_update)) {
            $stmt->bind_param("sssi", $new_specialization_name, $new_description, $new_icon_path, $specialization_id);
            if ($stmt->execute()) {
                $message = 'Specialization updated successfully!';
                $message_type = 'success';
                // Update local variables to reflect the new data
                $specialization_name = $new_specialization_name;
                $description = $new_description;
                $current_icon_path = $new_icon_path;
            } else {
                $message = 'Error updating specialization: ' . $stmt->error;
                $message_type = 'error';
            }
            $stmt->close();
        } else {
            $message = 'Database prepare error: ' . $conn->error;
            $message_type = 'error';
        }
    } else {
        $message = 'Please correct the form errors.';
        $message_type = 'error';
        // Preserve form data on error
        $specialization_name = $new_specialization_name;
        $description = $new_description;
    }
}
$conn->close();
?>

<!-- Main content container -->
<div class="container mx-auto p-6 bg-gray-100 min-h-screen">
    <div class="bg-white rounded-xl shadow-lg p-8">
        <h1 class="text-4xl font-bold text-center text-gray-800 mb-10">Edit Specialization</h1>
        
        <!-- Message box for user feedback -->
        <?php if (!empty($message)): ?>
            <div class="container mx-auto max-w-xl p-4 mb-4 rounded-xl shadow-lg <?php echo ($message_type === 'success') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>" role="alert">
                <p><?php echo htmlspecialchars($message); ?></p>
                <?php if (!empty($errors)): ?>
                    <ul class="list-disc list-inside mt-2">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Edit Specialization Form -->
        <form action="edit_specialization.php?id=<?php echo htmlspecialchars($specialization_id); ?>" method="post" enctype="multipart/form-data" class="max-w-xl mx-auto space-y-6">
            <div class="mb-6">
                <label for="specialization_name" class="block text-gray-700 font-semibold mb-2">Specialization Name</label>
                <input type="text"
                       id="specialization_name"
                       name="specialization_name"
                       class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500"
                       value="<?php echo htmlspecialchars($specialization_name); ?>"
                       required>
            </div>
            <div class="mb-6">
                <label for="description" class="block text-gray-700 font-semibold mb-2">Description</label>
                <textarea id="description"
                          name="description"
                          rows="3"
                          class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500"
                          required><?php echo htmlspecialchars($description); ?></textarea>
            </div>
            <div class="mb-6">
                <label for="icon" class="block text-gray-700 font-semibold mb-2">Change Icon (Optional)</label>
                <input type="file"
                       id="icon"
                       name="icon"
                       class="w-full px-4 py-2 border border-gray-300 rounded-xl bg-white">
                <p class="text-sm text-gray-500 mt-2">Current Icon: <img src="<?php echo htmlspecialchars($current_icon_path); ?>" alt="Current Icon" class="inline-block icon-small ml-2"></p>
            </div>
            <button type="submit" class="w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-xl shadow-md hover:bg-blue-700 transition duration-300">
                Update Specialization
            </button>
            <a href="manage_specializations.php" class="block text-center mt-4 text-gray-600 hover:text-gray-800 transition duration-300">Back to Manage Specializations</a>
        </form>
    </div>
</div>

<?php
// Include the reusable footer file
include 'footer.php';
?>
