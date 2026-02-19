<?php
// Define the page title *before* including the header file.
$page_title = 'Manage Medical Packages';

// Include the generalized header file which now contains session_start().
include 'header.php';

// Include the database connection file.
require_once '../config/db_connect.php';

// Check if the user is an admin; if not, redirect to the login page
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Initialize variables for the form and errors
$package_name = '';
$description = '';
$price = '';
$errors = [];

// Handle form submission for adding a new package
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_package'])) {
    // Sanitize and validate form inputs
    $package_name = trim($_POST['package_name']);
    $description = trim($_POST['description']);
    $price = trim($_POST['price']);

    if (empty($package_name)) {
        $errors[] = "Package name is required.";
    }
    if (empty($description)) {
        $errors[] = "Description is required.";
    }
    if (empty($price) || !is_numeric($price) || $price < 0) {
        $errors[] = "Valid price is required.";
    }

    // If there are no errors, proceed with adding the package
    if (empty($errors)) {
        // --- Placeholder for database insertion logic ---
        $success_message = "New package '{$package_name}' added successfully!";
        
        // Clear the form fields after successful submission
        $package_name = '';
        $description = '';
        $price = '';
    }
}

// --- Placeholder for fetching existing packages from the database ---
$packages = [];
// You would query your 'packages' table and fetch the results here.

?>

<!-- Main content container -->
<div class="container mx-auto p-6 bg-gray-100 min-h-screen">
    <div class="bg-white rounded-xl shadow-lg p-8">
        <h1 class="text-4xl font-bold text-gray-800 text-center mb-6"><?php echo htmlspecialchars($page_title); ?></h1>

        <!-- Display success or error messages -->
        <?php if (!empty($success_message)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($success_message); ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <strong class="font-bold">Oops!</strong>
                <span class="block sm:inline">Please correct the following errors:</span>
                <ul class="mt-2 list-disc list-inside">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Form to add a new package -->
        <h2 class="text-2xl font-semibold text-gray-700 mb-4">Add New Package</h2>
        <form action="manage_packages.php" method="post" class="space-y-4">
            <div>
                <label for="package_name" class="block text-gray-700 font-medium">Package Name</label>
                <input type="text" id="package_name" name="package_name" value="<?php echo htmlspecialchars($package_name); ?>" class="mt-1 block w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" required>
            </div>
            <div>
                <label for="description" class="block text-gray-700 font-medium">Description</label>
                <textarea id="description" name="description" rows="3" class="mt-1 block w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" required><?php echo htmlspecialchars($description); ?></textarea>
            </div>
            <div>
                <label for="price" class="block text-gray-700 font-medium">Price (INR)</label>
                <input type="number" id="price" name="price" value="<?php echo htmlspecialchars($price); ?>" class="mt-1 block w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" required step="0.01">
            </div>
            <button type="submit" name="add_package" class="w-full bg-blue-600 text-white font-semibold py-2 px-4 rounded-md hover:bg-blue-700 transition duration-300">
                Add Package
            </button>
        </form>

        <hr class="my-8">

        <!-- Table to display existing packages -->
        <h2 class="text-2xl font-semibold text-gray-700 mb-4">Existing Packages</h2>
        <?php if (empty($packages)): ?>
            <p class="text-gray-500 text-center">No packages found. Add a new package to get started.</p>
        <?php else: ?>
            <div class="overflow-x-auto rounded-xl shadow-sm">
                <table class="min-w-full bg-white border-collapse">
                    <thead class="bg-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Package Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price (INR)</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($packages as $package): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($package['package_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($package['description']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($package['price']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <a href="edit_package.php?id=<?php echo $package['id']; ?>" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                <a href="delete_package.php?id=<?php echo $package['id']; ?>" class="ml-4 text-red-600 hover:text-red-900">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php 
// Corrected path: since footer.php is in the same directory, we just use the filename.
include 'footer.php';
?>
