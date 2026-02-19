<?php
// Define the page title before including the header
$page_title = 'Activity Logs';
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

// --- Filtering Logic ---
$sql = "SELECT id, date_time, user_id, user_role, action_performed, ip_address FROM activity_logs WHERE 1=1";
$params = [];
$types = '';

// Filter by date range
if (isset($_GET['start_date']) && !empty($_GET['start_date'])) {
    $sql .= " AND DATE(date_time) >= ?";
    $params[] = $_GET['start_date'];
    $types .= 's';
}

if (isset($_GET['end_date']) && !empty($_GET['end_date'])) {
    $sql .= " AND DATE(date_time) <= ?";
    $params[] = $_GET['end_date'];
    $types .= 's';
}

// Filter by user role
if (isset($_GET['user_role']) && !empty($_GET['user_role'])) {
    $sql .= " AND user_role = ?";
    $params[] = $_GET['user_role'];
    $types .= 's';
}

// Filter by action type
if (isset($_GET['action_type']) && !empty($_GET['action_type'])) {
    $sql .= " AND action_performed LIKE ?";
    $params[] = '%' . $_GET['action_type'] . '%';
    $types .= 's';
}

// Order by most recent first
$sql .= " ORDER BY date_time DESC";

$logs = [];
if ($stmt = $conn->prepare($sql)) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
    $stmt->close();
}
$conn->close();

// Get the current filter values to pre-populate the form
$current_start_date = $_GET['start_date'] ?? '';
$current_end_date = $_GET['end_date'] ?? '';
$current_user_role = $_GET['user_role'] ?? '';
$current_action_type = $_GET['action_type'] ?? '';
?>

<!-- Main content container -->
<div class="container mx-auto p-6 bg-gray-100 min-h-screen">
    <div class="bg-white rounded-xl shadow-lg p-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-4xl font-bold text-gray-800">Activity Logs</h1>
            <div class="flex gap-4">
                <a href="export_logs.php?<?php echo http_build_query($_GET); ?>" class="bg-green-500 text-white font-bold py-2 px-4 rounded-xl shadow-md hover:bg-green-600 transition duration-300 flex items-center">
                    <i class="fas fa-file-csv mr-2"></i> Export to CSV
                </a>
            </div>
        </div>
        <p class="text-gray-500 mb-8">Monitor and filter system actions performed by users for accountability and auditing.</p>

        <!-- Filter Form -->
        <div class="bg-gray-50 p-6 rounded-xl shadow-inner mb-8">
            <h2 class="text-xl font-bold text-gray-800 mb-4">Filter Logs</h2>
            <form action="activity_logs.php" method="get" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="start_date" class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" id="start_date" value="<?php echo htmlspecialchars($current_start_date); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                </div>
                <div>
                    <label for="end_date" class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" id="end_date" value="<?php echo htmlspecialchars($current_end_date); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                </div>
                <div>
                    <label for="user_role" class="block text-sm font-medium text-gray-700 mb-1">User Role</label>
                    <select name="user_role" id="user_role" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                        <option value="">All Roles</option>
                        <option value="admin" <?php echo ($current_user_role === 'admin') ? 'selected' : ''; ?>>Admin</option>
                        <option value="doctor" <?php echo ($current_user_role === 'doctor') ? 'selected' : ''; ?>>Doctor</option>
                        <option value="patient" <?php echo ($current_user_role === 'patient') ? 'selected' : ''; ?>>Patient</option>
                    </select>
                </div>
                <div>
                    <label for="action_type" class="block text-sm font-medium text-gray-700 mb-1">Action Type</label>
                    <input type="text" name="action_type" id="action_type" placeholder="e.g., Login, Add Record" value="<?php echo htmlspecialchars($current_action_type); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                </div>
                <div class="lg:col-span-1 md:col-span-2 flex gap-4">
                    <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded-xl shadow-md hover:bg-blue-700 transition duration-300">
                        <i class="fas fa-filter mr-2"></i> Apply Filters
                    </button>
                    <a href="activity_logs.php" class="w-full text-center bg-gray-400 text-white font-bold py-2 px-4 rounded-xl shadow-md hover:bg-gray-500 transition duration-300">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Activity Log Table -->
        <div class="overflow-x-auto bg-white rounded-xl shadow-md">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date/Time</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User ID</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User Role</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action Performed</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IP Address</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (!empty($logs)): ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($log['date_time']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($log['user_id']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars(ucfirst($log['user_role'])); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($log['action_performed']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($log['ip_address']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500">No activity logs found for the selected filters.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
