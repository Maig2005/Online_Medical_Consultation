<?php
// Include the reusable header file
include 'header.php';

// Initialize variables for form data and messages
$specialization_name = '';
$description = '';
$message = '';
$message_type = '';

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate form inputs
    $specialization_name = trim($_POST['specialization_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $errors = [];

    if (empty($specialization_name)) {
        $errors[] = 'Specialization name is required.';
    }

    if (empty($description)) {
        $errors[] = 'Description is required.';
    }

    // Check for a file upload
    if (isset($_FILES['icon']) && $_FILES['icon']['error'] === UPLOAD_ERR_OK) {
        $target_dir = '../assets/icons/';
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $file_name = basename($_FILES['icon']['name']);
        $file_type = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $unique_file_name = uniqid('icon_', true) . '.' . $file_type;
        $target_file = $target_dir . $unique_file_name;

        $valid_extensions = ['svg', 'png', 'jpg', 'jpeg'];
        $max_file_size = 500000; // 500KB

        if ($_FILES['icon']['size'] > $max_file_size) {
            $errors[] = 'File is too large. Max size is 500KB.';
        } elseif (!in_array($file_type, $valid_extensions)) {
            $errors[] = 'Sorry, only SVG, JPG, JPEG, & PNG files are allowed.';
        } else {
            if (move_uploaded_file($_FILES['icon']['tmp_name'], $target_file)) {
                // File uploaded successfully, set the icon path
                $icon_path = $target_file;
            } else {
                $errors[] = 'Sorry, there was an error uploading your file.';
            }
        }
    } else {
        $errors[] = 'Icon file is required.';
    }

    // If no errors, proceed to insert into the database
    if (empty($errors)) {
        $sql = "INSERT INTO specializations (specialization_name, description, icon_path) VALUES (?, ?, ?)";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("sss", $specialization_name, $description, $icon_path);
            if ($stmt->execute()) {
                $message = 'New specialization added successfully!';
                $message_type = 'success';
                // Clear form inputs after successful submission
                $specialization_name = '';
                $description = '';
            } else {
                $message = 'Error adding specialization: ' . $stmt->error;
                $message_type = 'error';
            }
            $stmt->close();
        } else {
            $message = 'Database prepare error: ' . $conn->error;
            $message_type = 'error';
        }
    } else {
        $message = implode('<br>', $errors);
        $message_type = 'error';
    }
}
?>

<h1 class="text-4xl font-bold text-center text-gray-800 mb-10">Add New Specialization</h1>

<!-- Message box for user feedback -->
<?php if (!empty($message)): ?>
    <div class="container mx-auto max-w-xl p-4 mb-4 rounded-xl shadow-lg 
    <?php echo ($message_type === 'success') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<!-- Form for adding a new specialization -->
<div class="container mx-auto max-w-xl bg-white rounded-xl shadow-lg p-8">
    <!-- Back Button -->
    <a href="manage_specializations.php" class="inline-flex items-center px-4 py-2 mb-6 text-gray-700 bg-gray-200 rounded-xl hover:bg-gray-300 transition duration-300">
        <i class="fas fa-arrow-left mr-2"></i>
        Back to Specializations
    </a>

    <form action="add_specialization.php" method="post" enctype="multipart/form-data">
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
            <label for="icon" class="block text-gray-700 font-semibold mb-2">Specialization Icon</label>
            <input type="file" 
                   id="icon" 
                   name="icon" 
                   class="w-full px-4 py-2 border border-gray-300 rounded-xl bg-white" 
                   required>
        </div>
        <button type="submit" class="w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-xl shadow-md hover:bg-blue-700 transition duration-300">
            Add Specialization
        </button>
    </form>
</div>

<?php 
// Include the reusable footer file
include 'footer.php';
?>
