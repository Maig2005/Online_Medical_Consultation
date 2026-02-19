<?php
// Include the database connection file to establish a database connection.
require_once '../config/db_connect.php';

// Include the header file for consistent page layout.
include 'header.php';

// Initialize variables for filtering and search, sanitizing input to prevent XSS attacks.
$search_term = htmlspecialchars($_GET['search'] ?? '');
$filter_status = htmlspecialchars($_GET['status'] ?? 'Active'); // Default to showing only active patients

// --- Build the SQL query for fetching patients ---
// The SQL query fetches patient details and the total number of their appointments.
// We use a LEFT JOIN to include patients who have no appointments yet.
$sql = "
    SELECT 
        p.patient_id,
        p.full_name,
        p.email,
        p.phone,
        p.gender,
        p.account_status,
        COUNT(a.patient_id) AS total_appointments
    FROM 
        patients p
    LEFT JOIN
        appointments a ON p.patient_id = a.patient_id
    WHERE 1=1
";

// Initialize arrays for prepared statement parameters and types.
$params = [];
$types = '';

// Add filters to the query based on user input.
if (!empty($search_term)) {
    $sql .= " AND (p.full_name LIKE ? OR p.email LIKE ?)";
    $search_param = '%' . $search_term . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

// Add the filter for account status.
if ($filter_status !== 'all') {
    $sql .= " AND p.account_status = ?";
    $params[] = $filter_status;
    $types .= 's';
}


// Group the results by patient_id to get the aggregated count.
$sql .= " GROUP BY p.patient_id";

// Order the results by the patient's full name.
$sql .= " ORDER BY p.full_name";

// Prepare and execute the SQL statement.
$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    // Handle database query errors.
    $message = "Database query error: " . $conn->error;
    $message_type = "error";
    $result = false;
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">Manage Patients</h1>

<!-- Display a status message if it exists -->
<?php if (isset($_GET['status_message'])): ?>
    <div class="mb-4 p-4 rounded-xl shadow-md <?php echo htmlspecialchars($_GET['message_type']) === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?php echo htmlspecialchars(urldecode($_GET['status_message'])); ?>
    </div>
<?php endif; ?>

<!-- Top actions section with Add Patient button -->
<div class="flex justify-between items-center mb-6">
    <h2 class="text-xl font-semibold text-gray-700">Patient List</h2>
    <a href="add_patient.php" class="bg-green-600 text-white font-bold py-2 px-4 rounded-xl shadow-md hover:bg-green-700 transition duration-300">
        <i class="fas fa-plus-circle mr-1"></i> Add New Patient
    </a>
</div>

<!-- Filter and search form -->
<div class="bg-white p-6 rounded-xl shadow-md mb-6">
    <h2 class="text-xl font-semibold text-gray-700 mb-4">Filters & Search</h2>
    <form action="manage_patients.php" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
        <div>
            <label for="search" class="block text-sm font-medium text-gray-700">Search (Name/Email)</label>
            <input type="text" name="search" id="search" value="<?php echo htmlspecialchars($search_term); ?>"
                   class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
            <select name="status" id="status"
                    class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="all" <?php echo ($filter_status == 'all') ? 'selected' : ''; ?>>All</option>
                <option value="Active" <?php echo ($filter_status == 'Active') ? 'selected' : ''; ?>>Active</option>
                <option value="Blocked" <?php echo ($filter_status == 'Blocked') ? 'selected' : ''; ?>>Blocked</option>
                <option value="Removed" <?php echo ($filter_status == 'Removed') ? 'selected' : ''; ?>>Removed</option>
            </select>
        </div>
        <div class="flex items-center space-x-2">
            <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded-xl shadow-md hover:bg-blue-700 transition duration-300">
                <i class="fas fa-filter"></i> Apply Filters
            </button>
            <a href="manage_patients.php" class="w-full text-center bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-xl shadow-md hover:bg-gray-400 transition duration-300">
                <i class="fas fa-sync"></i> Reset
            </a>
        </div>
    </form>
</div>

<!-- Patients table -->
<div class="bg-white p-6 rounded-xl shadow-md overflow-x-auto">
    <?php if ($result && $result->num_rows > 0): ?>
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Gender</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Appointments</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php while ($patient = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($patient['full_name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($patient['email']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($patient['phone']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($patient['gender']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            <a href="patient_appointments.php?id=<?php echo $patient['patient_id']; ?>" class="text-blue-600 hover:text-blue-900 transition duration-200">
                                <?php echo htmlspecialchars($patient['total_appointments'] ?? 0); ?>
                            </a>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                <?php 
                                    if ($patient['account_status'] === 'Active') echo 'bg-green-100 text-green-800'; 
                                    elseif ($patient['account_status'] === 'Blocked') echo 'bg-yellow-100 text-yellow-800'; 
                                    elseif ($patient['account_status'] === 'Removed') echo 'bg-red-100 text-red-800'; 
                                ?>">
                                <?php echo htmlspecialchars($patient['account_status']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex items-center space-x-2">
                                <a href="edit_patient.php?id=<?php echo $patient['patient_id']; ?>" class="text-blue-600 hover:text-blue-900 transition duration-200">
                                    <i class="fas fa-edit mr-1"></i> Edit
                                </a>
                                <?php if ($patient['account_status'] === 'Active'): ?>
                                    <button onclick="showConfirmationModal(<?php echo $patient['patient_id']; ?>, 'Blocked', '<?php echo htmlspecialchars($patient['full_name']); ?>')"
                                            class="text-yellow-600 hover:text-yellow-900 transition duration-200">
                                        <i class="fas fa-ban mr-1"></i> Block
                                    </button>
                                    <button onclick="showConfirmationModal(<?php echo $patient['patient_id']; ?>, 'Removed', '<?php echo htmlspecialchars($patient['full_name']); ?>')"
                                            class="text-red-600 hover:text-red-900 transition duration-200">
                                        <i class="fas fa-trash-alt mr-1"></i> Remove
                                    </button>
                                <?php elseif ($patient['account_status'] === 'Blocked'): ?>
                                    <button onclick="showConfirmationModal(<?php echo $patient['patient_id']; ?>, 'Active', '<?php echo htmlspecialchars($patient['full_name']); ?>')"
                                            class="text-green-600 hover:text-green-900 transition duration-200">
                                        <i class="fas fa-check-circle mr-1"></i> Unblock
                                    </button>
                                    <button onclick="showConfirmationModal(<?php echo $patient['patient_id']; ?>, 'Removed', '<?php echo htmlspecialchars($patient['full_name']); ?>')"
                                            class="text-red-600 hover:text-red-900 transition duration-200">
                                        <i class="fas fa-trash-alt mr-1"></i> Remove
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="text-gray-500 text-center">No patients found.</p>
    <?php endif; ?>
</div>

<!-- Confirmation Modal -->
<div id="confirmation-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-xl bg-white">
        <div class="mt-3 text-center">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Confirm Action</h3>
            <div class="mt-2 px-7 py-3">
                <p id="modal-text" class="text-sm text-gray-500"></p>
            </div>
            <div class="items-center px-4 py-3">
                <button id="modal-confirm-btn" class="px-4 py-2 text-white text-base font-medium rounded-xl shadow-sm focus:outline-none focus:ring-2 ml-2">
                    Yes, I'm sure
                </button>
                <button onclick="document.getElementById('confirmation-modal').classList.add('hidden')"
                        class="px-4 py-2 bg-gray-300 text-gray-800 text-base font-medium rounded-xl shadow-sm hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-300 ml-2">
                    No
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // Function to show the confirmation modal for managing patient status.
    function showConfirmationModal(id, status, patientName) {
        const modal = document.getElementById('confirmation-modal');
        const modalText = document.getElementById('modal-text');
        const confirmBtn = document.getElementById('modal-confirm-btn');
        modal.classList.remove('hidden');

        // Reset button classes and text
        confirmBtn.className = 'px-4 py-2 text-white text-base font-medium rounded-xl shadow-sm focus:outline-none focus:ring-2 ml-2';

        let actionText = '';
        if (status === 'Removed') {
            actionText = 'remove';
            confirmBtn.classList.add('bg-red-600', 'hover:bg-red-700', 'focus:ring-red-300');
            confirmBtn.textContent = 'Yes, Remove';
        } else if (status === 'Blocked') {
            actionText = 'block';
            confirmBtn.classList.add('bg-yellow-600', 'hover:bg-yellow-700', 'focus:ring-yellow-300');
            confirmBtn.textContent = 'Yes, Block';
        } else if (status === 'Active') {
            actionText = 'unblock';
            confirmBtn.classList.add('bg-green-600', 'hover:bg-green-700', 'focus:ring-green-300');
            confirmBtn.textContent = 'Yes, Unblock';
        }

        modalText.textContent = `Are you sure you want to ${actionText} ${patientName}?`

        confirmBtn.onclick = function() {
            // Redirect to the update script with the patient ID and new status.
            window.location.href = `update_patient_status.php?id=${id}&status=${status}`;
        };
    }
</script>

<?php
// Include the reusable footer file.
include 'footer.php';
?>
