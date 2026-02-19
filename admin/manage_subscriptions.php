<?php
// Include the database connection file.
require_once '../config/db_connect.php';

// Include the header file for a consistent layout.
include 'header.php';

// Initialize variables for form data and status messages.
$message = '';
$message_type = '';

// Check if the form for adding a new subscription has been submitted.
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'add_subscription') {
    // Sanitize and validate form data to ensure security.
    $patient_id = filter_var($_POST['patient_id'], FILTER_SANITIZE_STRING);
    $plan_name = htmlspecialchars(trim($_POST['plan_name']));
    $amount = filter_var($_POST['amount'], FILTER_VALIDATE_FLOAT);
    $start_date = htmlspecialchars(trim($_POST['start_date']));
    $end_date = htmlspecialchars(trim($_POST['end_date']));
    $status = 'Active'; // New subscriptions are active by default.

    // Perform server-side validation.
    if (empty($patient_id) || empty($plan_name) || $amount === false || empty($start_date) || empty($end_date)) {
        $message = "All fields are required and must be in the correct format.";
        $message_type = "error";
    } else {
        // Prepare an INSERT statement to add the new subscription.
        $sql = "INSERT INTO subscriptions (patient_id, plan_name, amount, start_date, end_date, status) VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            // Bind the sanitized parameters to the prepared statement.
            $stmt->bind_param("ssisss", $patient_id, $plan_name, $amount, $start_date, $end_date, $status);
            
            // Execute the statement and check for success.
            if ($stmt->execute()) {
                $message = "Subscription added successfully!";
                $message_type = "success";
            } else {
                $message = "Failed to add subscription: " . $stmt->error;
                $message_type = "error";
            }
            $stmt->close();
        } else {
            $message = "Database error: Could not prepare statement.";
            $message_type = "error";
        }
    }
}

// --- Fetch all patients for the dropdown filter ---
$patients_query = $conn->query("SELECT patient_id, full_name FROM patients ORDER BY full_name");
$all_patients = $patients_query ? $patients_query->fetch_all(MYSQLI_ASSOC) : [];

// --- Fetch all subscriptions for display ---
// The SQL query selects all subscriptions and joins with the patients table.
$sql = "
    SELECT 
        s.subscription_id,
        p.full_name AS patient_name,
        s.plan_name, 
        s.amount, 
        s.start_date, 
        s.end_date, 
        s.status
    FROM 
        subscriptions s
    JOIN
        patients p ON s.patient_id = p.patient_id
    ORDER BY s.subscription_id DESC
";
$result = $conn->query($sql);

if (!$result) {
    $message = "Database query error: " . $conn->error;
    $message_type = "error";
}

?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">Manage Patient Subscriptions</h1>

<!-- Display a status message if it exists -->
<?php if ($message): ?>
    <div class="mb-4 p-4 rounded-xl shadow-md <?php echo $message_type === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<!-- Top actions section with Add Subscription button -->
<div class="flex justify-between items-center mb-6">
    <h2 class="text-xl font-semibold text-gray-700">Patient Subscriptions</h2>
    <button onclick="showModal()" class="bg-green-600 text-white font-bold py-2 px-4 rounded-xl shadow-md hover:bg-green-700 transition duration-300">
        <i class="fas fa-plus-circle mr-1"></i> Add New Subscription
    </button>
</div>

<!-- Subscriptions table -->
<div class="bg-white p-6 rounded-xl shadow-md overflow-x-auto">
    <?php if ($result && $result->num_rows > 0): ?>
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plan Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Start Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">End Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php while ($subscription = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($subscription['patient_name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($subscription['plan_name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">$<?php echo htmlspecialchars(number_format($subscription['amount'], 2)); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($subscription['start_date']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($subscription['end_date']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                <?php 
                                    if ($subscription['status'] === 'Active') echo 'bg-green-100 text-green-800'; 
                                    elseif ($subscription['status'] === 'Expired') echo 'bg-red-100 text-red-800'; 
                                    else echo 'bg-gray-100 text-gray-800';
                                ?>">
                                <?php echo htmlspecialchars($subscription['status']); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex items-center space-x-2">
                                <a href="edit_subscription.php?id=<?php echo $subscription['subscription_id']; ?>" class="text-blue-600 hover:text-blue-900 transition duration-200">
                                    <i class="fas fa-edit mr-1"></i> Edit
                                </a>
                                <button onclick="showConfirmationModal(<?php echo $subscription['subscription_id']; ?>, '<?php echo htmlspecialchars($subscription['plan_name']); ?>')"
                                        class="text-red-600 hover:text-red-900 transition duration-200">
                                    <i class="fas fa-trash-alt mr-1"></i> Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="text-gray-500 text-center">No subscriptions found. Click "Add New Subscription" to get started.</p>
    <?php endif; ?>
</div>

<!-- Add Subscription Modal -->
<div id="add-edit-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-xl bg-white">
        <div class="mt-3 text-left">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Add New Subscription</h3>
            <div class="mt-2">
                <form action="manage_subscriptions.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="add_subscription">
                    <div>
                        <label for="patient_id" class="block text-sm font-medium text-gray-700">Patient</label>
                        <select name="patient_id" id="patient_id" required
                                class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <?php foreach ($all_patients as $patient): ?>
                                <option value="<?php echo htmlspecialchars($patient['patient_id']); ?>">
                                    <?php echo htmlspecialchars($patient['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="plan_name" class="block text-sm font-medium text-gray-700">Plan Name</label>
                        <input type="text" name="plan_name" id="plan_name" required
                               class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="amount" class="block text-sm font-medium text-gray-700">Amount ($)</label>
                        <input type="number" step="0.01" name="amount" id="amount" required
                               class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="start_date" class="block text-sm font-medium text-gray-700">Start Date</label>
                        <input type="date" name="start_date" id="start_date" required
                               class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="end_date" class="block text-sm font-medium text-gray-700">End Date</label>
                        <input type="date" name="end_date" id="end_date" required
                               class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="flex items-center space-x-2">
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white text-base font-medium rounded-xl shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300">
                            Add Subscription
                        </button>
                        <button type="button" onclick="document.getElementById('add-edit-modal').classList.add('hidden')"
                                class="px-4 py-2 bg-gray-300 text-gray-800 text-base font-medium rounded-xl shadow-sm hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-300">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Confirmation Modal for Deletion -->
<div id="confirmation-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-xl bg-white">
        <div class="mt-3 text-center">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Confirm Deletion</h3>
            <div class="mt-2 px-7 py-3">
                <p id="modal-text" class="text-sm text-gray-500"></p>
            </div>
            <div class="flex items-center justify-center px-4 py-3 space-x-4">
                <button id="modal-confirm-btn" class="px-4 py-2 text-white text-base font-medium rounded-xl shadow-sm focus:outline-none focus:ring-2 bg-red-600 hover:bg-red-700 focus:ring-red-300">
                    Yes, Delete
                </button>
                <button onclick="document.getElementById('confirmation-modal').classList.add('hidden')"
                        class="px-4 py-2 bg-gray-300 text-gray-800 text-base font-medium rounded-xl shadow-sm hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-300">
                    Cancel
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // Function to show the add subscription modal.
    function showModal() {
        document.getElementById('add-edit-modal').classList.remove('hidden');
    }

    // Function to show the confirmation modal for deleting a subscription.
    function showConfirmationModal(id, planName) {
        const modal = document.getElementById('confirmation-modal');
        const modalText = document.getElementById('modal-text');
        const confirmBtn = document.getElementById('modal-confirm-btn');
        modal.classList.remove('hidden');

        modalText.textContent = `Are you sure you want to delete the subscription for plan "${planName}"? This action cannot be undone.`

        confirmBtn.onclick = function() {
            // Redirect to the delete script with the subscription ID.
            window.location.href = `delete_subscription.php?id=${id}`;
        };
    }
</script>

<?php
// Include the reusable footer file.
include 'footer.php';
?>
