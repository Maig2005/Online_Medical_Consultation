<?php
// Define the page title *before* including the header file
$page_title = 'Add New Announcement';
include 'header.php';

// Check if the user is an admin; if not, redirect to the login page
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ensure the database connection variable is available
if (!isset($conn)) {
    // We assume the header.php or an included file already established the connection.
    // If not, this is a fallback.
    require_once '../config/db_connect.php';
}

// Initialize variables for form data and messages
$title = '';
$message_text = '';
$form_message = '';
$message_type = '';

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate form inputs
    $title = trim($_POST['title'] ?? '');
    $message_text = trim($_POST['message'] ?? '');
    $errors = [];

    if (empty($title)) {
        $errors[] = 'Announcement title is required.';
    }

    if (empty($message_text)) {
        $errors[] = 'Announcement message is required.';
    }

    // Process the form if there are no errors
    if (empty($errors)) {
        $sql = "INSERT INTO announcements (title, message) VALUES (?, ?)";

        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ss", $title, $message_text);

            if ($stmt->execute()) {
                // Redirect to the manage page with a success message
                header('Location: manage_announcements.php?status=added');
                exit();
            } else {
                $form_message = 'Error adding announcement: ' . $stmt->error;
                $message_type = 'error';
            }
            $stmt->close();
        } else {
            $form_message = 'Database prepare error: ' . $conn->error;
            $message_type = 'error';
        }
    } else {
        // Concatenate all errors into a single message
        $form_message = implode('<br>', $errors);
        $message_type = 'error';
    }
}
?>

<!-- Main content container -->
<div class="container mx-auto p-6 bg-gray-100 min-h-screen">
    <div class="bg-white rounded-xl shadow-lg p-8 max-w-2xl mx-auto">
        <h1 class="text-4xl font-bold text-center text-gray-800 mb-6">Add New Announcement</h1>
        <p class="text-center text-gray-500 mb-8">Create a new announcement to be displayed to users.</p>

        <!-- Message box for user feedback -->
        <?php if (!empty($form_message)): ?>
            <div class="container mx-auto max-w-xl p-4 mb-4 rounded-xl shadow-lg <?php echo ($message_type === 'success') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>" role="alert">
                <p><?php echo $form_message; ?></p>
            </div>
        <?php endif; ?>

        <!-- Form to add a new announcement -->
        <form action="add_announcement.php" method="post" class="space-y-6">
            <div>
                <label for="title" class="block text-gray-700 font-semibold mb-2">Title</label>
                <input type="text"
                       id="title"
                       name="title"
                       class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500"
                       value="<?php echo htmlspecialchars($title); ?>"
                       required>
            </div>
            <div>
                <label for="message" class="block text-gray-700 font-semibold mb-2">Message</label>
                <textarea id="message"
                          name="message"
                          rows="5"
                          class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500"
                          required><?php echo htmlspecialchars($message_text); ?></textarea>
            </div>
            
            <div class="flex justify-between items-center gap-4">
                <a href="manage_announcements.php" class="flex-1 text-center bg-gray-400 text-white font-bold py-3 px-4 rounded-xl shadow-md hover:bg-gray-500 transition duration-300">
                    Cancel
                </a>
                <button type="submit" class="flex-1 bg-blue-600 text-white font-bold py-3 px-4 rounded-xl shadow-md hover:bg-blue-700 transition duration-300">
                    Add Announcement
                </button>
            </div>
        </form>
    </div>
</div>

<?php
// Include the reusable footer file
include 'footer.php';
?>
