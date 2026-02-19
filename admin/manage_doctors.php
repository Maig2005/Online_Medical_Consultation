<?php
// Include the database connection file to establish a database connection.
require_once '../config/db_connect.php';

// Include the header file for consistent page layout.
include 'header.php';

// Initialize variables for filtering and search, sanitizing input to prevent XSS attacks.
$search_term = htmlspecialchars($_GET['search'] ?? '');
$filter_status = htmlspecialchars($_GET['status'] ?? 'all');
$filter_specialization = htmlspecialchars($_GET['specialization'] ?? 'all');

// --- Fetch data for dropdown filters ---
// Fetch all specializations for the filter dropdown.
$specializations_query = $conn->query("SELECT id, specialization_name FROM specializations ORDER BY specialization_name");
$all_specializations = $specializations_query ? $specializations_query->fetch_all(MYSQLI_ASSOC) : [];

// --- Build the SQL query for fetching doctors ---
// The SQL query fetches doctor details, their specialization, and performance metrics.
// We use LEFT JOINs to ensure that doctors without appointments are still included.
$sql = "
    SELECT 
        d.doctor_id,
        d.first_name,
        d.last_name,
        d.phone,
        d.email,
        d.account_status,
        s.specialization_name,
        COUNT(DISTINCT a.patient_id) AS patients_seen
    FROM 
        doctors d
    LEFT JOIN
        specializations s ON d.specialization_id = s.id
    LEFT JOIN
        appointments a ON d.doctor_id = a.doctor_id
    WHERE 1=1
";

// Initialize arrays for prepared statement parameters and types.
$params = [];
$types = '';

// Add filters to the query based on user input.
if (!empty($search_term)) {
    $sql .= " AND (d.first_name LIKE ? OR d.last_name LIKE ? OR d.email LIKE ?)";
    $search_param = '%' . $search_term . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

if ($filter_status !== 'all') {
    $sql .= " AND d.account_status = ?";
    $params[] = $filter_status;
    $types .= 's';
} else {
    // Exclude doctors with 'Blocked' and 'Removed' status from the default 'All' view
    $sql .= " AND d.account_status != 'Removed' AND d.account_status != 'Blocked'";
}

if ($filter_specialization !== 'all') {
    $sql .= " AND d.specialization_id = ?";
    $params[] = $filter_specialization;
    $types .= 'i';
}

// Group the results by doctor_id to get aggregated metrics.
$sql .= " GROUP BY d.doctor_id";

// Order the results by the doctor's last name.
$sql .= " ORDER BY d.last_name, d.first_name";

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

<h1 class="text-3xl font-bold text-gray-800 mb-6">Manage Doctors</h1>

<!-- Display a status message if it exists -->
<?php if (isset($_GET['status_message'])): ?>
    <div class="mb-4 p-4 rounded-xl shadow-md <?php echo htmlspecialchars($_GET['message_type']) === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?php echo htmlspecialchars(urldecode($_GET['status_message'])); ?>
    </div>
<?php endif; ?>

<!-- Top actions section with Add Doctor button -->
<div class="flex justify-between items-center mb-6">
    <h2 class="text-xl font-semibold text-gray-700">Doctor List</h2>
    <a href="add_doctor.php" class="bg-green-600 text-white font-bold py-2 px-4 rounded-xl shadow-md hover:bg-green-700 transition duration-300">
        <i class="fas fa-plus-circle mr-1"></i> Add New Doctor
    </a>
</div>

<!-- Filter and search form -->
<div class="bg-white p-6 rounded-xl shadow-md mb-6">
    <h2 class="text-xl font-semibold text-gray-700 mb-4">Filters & Search</h2>
    <form action="manage_doctors.php" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
        <div>
            <label for="search" class="block text-sm font-medium text-gray-700">Search (Name/Email)</label>
            <input type="text" name="search" id="search" value="<?php echo htmlspecialchars($search_term); ?>"
                   class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label for="specialization" class="block text-sm font-medium text-gray-700">Specialization</label>
            <select name="specialization" id="specialization"
                    class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="all">All Specializations</option>
                <?php foreach ($all_specializations as $specialization): ?>
                    <option value="<?php echo $specialization['id']; ?>" <?php echo ($filter_specialization == $specialization['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($specialization['specialization_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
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
            <a href="manage_doctors.php" class="w-full text-center bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-xl shadow-md hover:bg-gray-400 transition duration-300">
                <i class="fas fa-sync"></i> Reset
            </a>
        </div>
    </form>
</div>

<!-- Doctors table -->
<div class="bg-white p-6 rounded-xl shadow-md overflow-x-auto">
    <?php if ($result && $result->num_rows > 0): ?>
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Specialization</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patients Seen</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php while ($doctor = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($doctor['specialization_name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                <?php 
                                    if ($doctor['account_status'] === 'Active') echo 'bg-green-100 text-green-800'; 
                                    elseif ($doctor['account_status'] === 'Blocked') echo 'bg-red-100 text-red-800'; 
                                    else echo 'bg-gray-100 text-gray-800'; 
                                ?>">
                                <?php echo htmlspecialchars($doctor['account_status']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-center"><?php echo htmlspecialchars($doctor['patients_seen'] ?? 0); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex items-center space-x-2">
                                <a href="edit_doctor.php?id=<?php echo $doctor['doctor_id']; ?>" class="text-blue-600 hover:text-blue-900 transition duration-200">
                                    <i class="fas fa-edit mr-1"></i> Edit
                                </a>
                                <?php if ($doctor['account_status'] === 'Active'): ?>
                                    <button onclick="showConfirmationModal(<?php echo $doctor['doctor_id']; ?>, 'Blocked', '<?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?>')"
                                            class="text-red-600 hover:text-red-900 transition duration-200">
                                        <i class="fas fa-ban mr-1"></i> Block
                                    </button>
                                    <button onclick="showConfirmationModal(<?php echo $doctor['doctor_id']; ?>, 'Removed', '<?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?>')"
                                            class="text-gray-600 hover:text-gray-900 transition duration-200">
                                        <i class="fas fa-trash-alt mr-1"></i> Remove
                                    </button>
                                <?php elseif ($doctor['account_status'] === 'Blocked'): ?>
                                    <button onclick="showConfirmationModal(<?php echo $doctor['doctor_id']; ?>, 'Active', '<?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?>')"
                                            class="text-green-600 hover:text-green-900 transition duration-200">
                                        <i class="fas fa-check-circle mr-1"></i> Unblock
                                    </button>
                                    <button onclick="showConfirmationModal(<?php echo $doctor['doctor_id']; ?>, 'Removed', '<?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?>')"
                                            class="text-gray-600 hover:text-gray-900 transition duration-200">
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
        <p class="text-gray-500 text-center">No doctors found.</p>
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
    // Function to show the confirmation modal for blocking/unblocking/removing a doctor.
    function showConfirmationModal(id, status, doctorName) {
        const modal = document.getElementById('confirmation-modal');
        const modalText = document.getElementById('modal-text');
        const confirmBtn = document.getElementById('modal-confirm-btn');
        modal.classList.remove('hidden');

        // Reset button classes and text
        confirmBtn.className = 'px-4 py-2 text-white text-base font-medium rounded-xl shadow-sm focus:outline-none focus:ring-2 ml-2';

        let actionText = '';
        if (status === 'Blocked') {
            actionText = 'block';
            confirmBtn.classList.add('bg-orange-600', 'hover:bg-orange-700', 'focus:ring-orange-300');
            confirmBtn.textContent = 'Yes, Block';
        } else if (status === 'Active') {
            actionText = 'unblock';
            confirmBtn.classList.add('bg-green-600', 'hover:bg-green-700', 'focus:ring-green-300');
            confirmBtn.textContent = 'Yes, Unblock';
        } else if (status === 'Removed') {
            actionText = 'remove';
            confirmBtn.classList.add('bg-red-600', 'hover:bg-red-700', 'focus:ring-red-300');
            confirmBtn.textContent = 'Yes, Remove';
        }

        modalText.textContent = `Are you sure you want to ${actionText} ${doctorName}? You can change this status later using the filter.`

        confirmBtn.onclick = function() {
            // Redirect to the update script with the doctor ID and new status.
            window.location.href = `update_doctor_status.php?id=${id}&status=${status}`;
        };
    }
</script>

<?php
// Include the reusable footer file.
include 'footer.php';
?>
