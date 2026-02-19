<?php
// Define the page title *before* including the header file
$page_title = 'Manage Specializations';
include 'header.php';

// Check if the user is an admin; if not, redirect to the login page
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ensure the database connection variable is available
if (!isset($conn)) {
    require_once '../config/db_connect.php';
}

// Initialize variables for messages and the search query
$message = '';
$message_type = '';
$search_query = $_GET['search'] ?? '';

// Handle messages from other pages (e.g., delete_specialization.php)
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'deleted') {
        $message = 'Specialization deleted successfully.';
        $message_type = 'success';
    } elseif ($_GET['status'] === 'error') {
        $message = 'Error deleting specialization.';
        $message_type = 'error';
    }
}

// Fetch all existing specializations from the database
$specializations = [];
$sql = "SELECT id, specialization_name, description, icon_path FROM specializations";

// Add search functionality if a search query is present
if (!empty($search_query)) {
    $sql .= " WHERE specialization_name LIKE ? OR description LIKE ?";
}

$sql .= " ORDER BY specialization_name ASC";

$stmt = $conn->prepare($sql);

if (!empty($search_query)) {
    $search_param = "%" . $search_query . "%";
    $stmt->bind_param("ss", $search_param, $search_param);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $specializations[] = $row;
    }
}
$stmt->close();
$conn->close();
?>

<!-- Main content container -->
<div class="container mx-auto p-6 bg-gray-100 min-h-screen">
    <div class="bg-white rounded-xl shadow-lg p-8">
        <h1 class="text-4xl font-bold text-center text-gray-800 mb-10">Manage Specializations</h1>
        
        <!-- Message box for user feedback -->
        <?php if (!empty($message)): ?>
            <div class="container mx-auto max-w-xl p-4 mb-4 rounded-xl shadow-lg <?php echo ($message_type === 'success') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>" role="alert">
                <p><?php echo htmlspecialchars($message); ?></p>
            </div>
        <?php endif; ?>

        <!-- Search bar and Add Specialization button -->
        <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
            <form action="manage_specializations.php" method="GET" class="flex items-center w-full md:w-1/2">
                <input type="text" name="search" placeholder="Search specializations..." class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500" value="<?php echo htmlspecialchars($search_query); ?>">
                <button type="submit" class="ml-2 bg-blue-600 text-white font-bold py-2 px-6 rounded-xl hover:bg-blue-700 transition duration-300">Search</button>
            </form>
            <a href="add_specialization.php" class="bg-green-600 text-white font-bold py-2 px-6 rounded-xl hover:bg-green-700 transition duration-300 w-full md:w-auto text-center">Add New Specialization</a>
        </div>

        <!-- Specializations Table -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h2 class="text-2xl font-semibold text-gray-700 mb-4">Existing Specializations</h2>
            <div class="overflow-x-auto rounded-xl shadow-sm border border-gray-200">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Icon</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Specialization Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($specializations)): ?>
                            <?php foreach ($specializations as $specialization): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <img src="<?php echo htmlspecialchars($specialization['icon_path']); ?>"
                                             alt="<?php echo htmlspecialchars($specialization['specialization_name']); ?> Icon"
                                             class="icon-small object-cover rounded-md">
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($specialization['specialization_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500">
                                        <?php echo htmlspecialchars($specialization['description']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <a href="edit_specialization.php?id=<?php echo htmlspecialchars($specialization['id']); ?>" class="text-blue-600 hover:text-blue-900 mr-2">Edit</a>
                                        <a href="delete_specialization.php?id=<?php echo htmlspecialchars($specialization['id']); ?>" class="text-red-600 hover:text-red-900" onclick="return confirm('Are you sure you want to delete the specialization \'<?php echo htmlspecialchars($specialization['specialization_name']); ?>\'? This action cannot be undone.');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="px-6 py-4 text-center text-sm text-gray-500">No specializations found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
// Include the reusable footer file
include 'footer.php';
?>
