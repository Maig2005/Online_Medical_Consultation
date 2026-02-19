<?php
// Include the database connection file directly to ensure the $conn variable is available
require_once '../config/db_connect.php';

// Include the reusable header file which contains session start and other HTML
include 'header.php';

// Initialize variables for filtering. Sanitize input to prevent XSS.
$filter_status = htmlspecialchars($_GET['status'] ?? 'all');
$filter_doctor = htmlspecialchars($_GET['doctor'] ?? 'all');
$filter_specialization = htmlspecialchars($_GET['specialization'] ?? 'all');
$start_date = htmlspecialchars($_GET['start_date'] ?? null);
$end_date = htmlspecialchars($_GET['end_date'] ?? null);
$search_term = htmlspecialchars($_GET['search'] ?? null);

// --- Fetch data for dropdown filters ---
// Fetch all doctors, aliasing doctor_id to id for consistent loop handling
$doctors_query = $conn->query("SELECT doctor_id AS id, CONCAT(first_name, ' ', last_name) AS doctor_name FROM doctors ORDER BY doctor_name");
$all_doctors = $doctors_query ? $doctors_query->fetch_all(MYSQLI_ASSOC) : [];

// Fetch all specializations
$specializations_query = $conn->query("SELECT id, specialization_name FROM specializations ORDER BY specialization_name");
$all_specializations = $specializations_query ? $specializations_query->fetch_all(MYSQLI_ASSOC) : [];

// Build the base SQL query to fetch appointment data.
// The 'appointment_datetime' column from your schema is now used instead of 'date' and 'time'.
// The 'full_name' column from the patients table is now used instead of 'patient_name'.
$sql = "
    SELECT 
        a.appointment_id,
        a.appointment_datetime,
        a.status,
        p.full_name,
        CONCAT(d.first_name, ' ', d.last_name) AS doctor_name,
        s.specialization_name
    FROM 
        appointments a
    JOIN 
        patients p ON a.patient_id = p.patient_id
    JOIN 
        doctors d ON a.doctor_id = d.doctor_id
    JOIN
        specializations s ON d.specialization_id = s.id
    WHERE 1=1
";

// Initialize arrays for prepared statement parameters and types
$params = [];
$types = '';

// Add filters to the query based on user input
if ($filter_status !== 'all') {
    $sql .= " AND a.status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

if ($filter_doctor !== 'all') {
    $sql .= " AND a.doctor_id = ?";
    $params[] = $filter_doctor;
    $types .= 'i';
}

if ($filter_specialization !== 'all') {
    $sql .= " AND d.specialization_id = ?";
    $params[] = $filter_specialization;
    $types .= 'i';
}

// The filtering logic now correctly uses 'appointment_datetime'
if (!empty($start_date)) {
    $sql .= " AND a.appointment_datetime >= ?";
    $params[] = $start_date;
    $types .= 's';
}

if (!empty($end_date)) {
    $sql .= " AND a.appointment_datetime <= ?";
    $params[] = $end_date;
    $types .= 's';
}

if (!empty($search_term)) {
    $sql .= " AND (p.full_name LIKE ? OR CONCAT(d.first_name, ' ', d.last_name) LIKE ?)";
    $search_param = '%' . $search_term . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

// Order the results by appointment_datetime
$sql .= " ORDER BY a.appointment_datetime DESC";

// Prepare and execute the SQL statement
$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    // Handle database query error
    $message = "Database query error: " . $conn->error;
    $message_type = "error";
    $result = false;
}

?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">Manage Appointments</h1>

<!-- Display a status message if it exists -->
<?php if (isset($_GET['status_message'])): ?>
    <div class="mb-4 p-4 rounded-xl shadow-md <?php echo htmlspecialchars($_GET['message_type']) === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?php echo htmlspecialchars(urldecode($_GET['status_message'])); ?>
    </div>
<?php endif; ?>

<!-- Filter and search form -->
<div class="bg-white p-6 rounded-xl shadow-md mb-6">
    <h2 class="text-xl font-semibold text-gray-700 mb-4">Filters & Search</h2>
    <form action="manage_appointments.php" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
        <div>
            <label for="search" class="block text-sm font-medium text-gray-700">Search (Patient/Doctor)</label>
            <input type="text" name="search" id="search" value="<?php echo htmlspecialchars($search_term); ?>"
                   class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label for="doctor" class="block text-sm font-medium text-gray-700">Doctor</label>
            <select name="doctor" id="doctor"
                    class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="all">All Doctors</option>
                <?php foreach ($all_doctors as $doctor): ?>
                    <option value="<?php echo $doctor['id']; ?>" <?php echo ($filter_doctor == $doctor['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($doctor['doctor_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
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
                <option value="Pending" <?php echo ($filter_status == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                <option value="Approved" <?php echo ($filter_status == 'Approved') ? 'selected' : ''; ?>>Approved</option>
                <option value="Completed" <?php echo ($filter_status == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                <option value="Canceled" <?php echo ($filter_status == 'Canceled') ? 'selected' : ''; ?>>Canceled</option>
            </select>
        </div>
        <div class="flex items-center space-x-2">
            <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded-xl shadow-md hover:bg-blue-700 transition duration-300">
                <i class="fas fa-filter"></i> Apply Filters
            </button>
            <a href="manage_appointments.php" class="w-full text-center bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-xl shadow-md hover:bg-gray-400 transition duration-300">
                <i class="fas fa-sync"></i> Reset
            </a>
        </div>
    </form>
</div>

<!-- Appointments table -->
<div class="bg-white p-6 rounded-xl shadow-md overflow-x-auto">
    <?php if ($result && $result->num_rows > 0): ?>
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Doctor</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Specialization</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date & Time</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php while ($appointment = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($appointment['full_name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($appointment['doctor_name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($appointment['specialization_name']); ?></td>
                        <!-- Display the single 'appointment_datetime' column, formatted for both date and time -->
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php echo htmlspecialchars(date('Y-m-d h:i A', strtotime($appointment['appointment_datetime']))); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                <?php 
                                    if ($appointment['status'] === 'Approved') echo 'bg-green-100 text-green-800'; 
                                    elseif ($appointment['status'] === 'Canceled') echo 'bg-red-100 text-red-800'; 
                                    elseif ($appointment['status'] === 'Completed') echo 'bg-blue-100 text-blue-800'; 
                                    else echo 'bg-yellow-100 text-yellow-800'; 
                                ?>">
                                <?php echo htmlspecialchars($appointment['status']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex items-center space-x-2">
                                <button onclick="showDetailsModal(<?php echo $appointment['appointment_id']; ?>)"
                                        class="text-blue-600 hover:text-blue-900 transition duration-200">
                                    <i class="fas fa-eye mr-1"></i> View
                                </button>

                                <?php if ($appointment['status'] === 'Pending'): ?>
                                    <button onclick="showConfirmationModal(<?php echo $appointment['appointment_id']; ?>, 'Approved')"
                                            class="text-green-600 hover:text-green-900 transition duration-200">
                                        <i class="fas fa-check-circle mr-1"></i> Approve
                                    </button>
                                <?php endif; ?>

                                <?php if ($appointment['status'] !== 'Canceled' && $appointment['status'] !== 'Completed'): ?>
                                    <button onclick="showConfirmationModal(<?php echo $appointment['appointment_id']; ?>, 'Canceled')"
                                            class="text-red-600 hover:text-red-900 transition duration-200">
                                        <i class="fas fa-times-circle mr-1"></i> Cancel
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="text-gray-500 text-center">No appointments found.</p>
    <?php endif; ?>
</div>

<!-- Confirmation Modal -->
<div id="confirmation-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-xl bg-white">
        <div class="mt-3 text-center">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Confirm Action</h3>
            <div class="mt-2 px-7 py-3">
                <p class="text-sm text-gray-500">Are you sure you want to perform this action?</p>
            </div>
            <div class="items-center px-4 py-3">
                <button id="modal-confirm-btn" class="px-4 py-2 bg-green-500 text-white text-base font-medium rounded-xl shadow-sm hover:bg-green-600 focus:outline-none focus:ring-2 focus:ring-green-300">
                    Yes
                </button>
                <button onclick="document.getElementById('confirmation-modal').classList.add('hidden')"
                        class="px-4 py-2 bg-gray-300 text-gray-800 text-base font-medium rounded-xl shadow-sm hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-300 ml-2">
                    No
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Details Modal -->
<div id="details-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-full max-w-lg shadow-lg rounded-xl bg-white">
        <div class="mt-3 text-left">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Appointment Details</h3>
            <div class="mt-2">
                <p class="text-sm text-gray-500"><strong>Notes:</strong> <span id="details-notes"></span></p>
                <p class="text-sm text-gray-500 mt-2"><strong>Symptoms:</strong> <span id="details-symptoms"></span></p>
            </div>
            <div class="items-center px-4 py-3">
                <button onclick="document.getElementById('details-modal').classList.add('hidden')"
                        class="px-4 py-2 bg-blue-600 text-white text-base font-medium rounded-xl shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // Function to show the confirmation modal
    function showConfirmationModal(id, status) {
        const modal = document.getElementById('confirmation-modal');
        const confirmBtn = document.getElementById('modal-confirm-btn');
        modal.classList.remove('hidden');

        confirmBtn.onclick = function() {
            // Redirect to the update script with the appointment ID and new status
            window.location.href = `update_appointment_status.php?id=${id}&status=${status}`;
        };
    }

    // Function to show the details modal and fetch data
    async function showDetailsModal(id) {
        const modal = document.getElementById('details-modal');
        const notesSpan = document.getElementById('details-notes');
        const symptomsSpan = document.getElementById('details-symptoms');

        // Show a loading state
        notesSpan.textContent = 'Loading...';
        symptomsSpan.textContent = 'Loading...';
        modal.classList.remove('hidden');

        try {
            const response = await fetch(`get_appointment_details.php?id=${id}`);
            const data = await response.json();

            if (data.success) {
                notesSpan.textContent = data.notes || 'N/A';
                symptomsSpan.textContent = data.symptoms || 'N/A';
            } else {
                notesSpan.textContent = 'Error fetching details.';
                symptomsSpan.textContent = 'Error fetching details.';
                console.error('Error fetching appointment details:', data.error);
            }
        } catch (error) {
            notesSpan.textContent = 'Network error.';
            symptomsSpan.textContent = 'Network error.';
            console.error('Network error:', error);
        }
    }
</script>

<?php
// Include the reusable footer file
include 'footer.php';
?>
