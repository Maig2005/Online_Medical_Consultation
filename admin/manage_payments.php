<?php
// Include the database connection file.
require_once '../config/db_connect.php';

// Include the header file for a consistent layout.
include 'header.php';

// Initialize variables for filtering and search.
$filter_payment_method = htmlspecialchars($_GET['payment_method'] ?? 'all');
$filter_user_type = htmlspecialchars($_GET['user_type'] ?? 'all');
$start_date = htmlspecialchars($_GET['start_date'] ?? '');
$end_date = htmlspecialchars($_GET['end_date'] ?? '');
$search_term = htmlspecialchars($_GET['search'] ?? '');

// --- Fetch all payments for display ---
// The SQL query selects all payments and joins with the patients table to get the user's name.
// This is a dynamic query to support filtering and searching.
$sql = "
    SELECT 
        p.payment_id,
        p.transaction_id,
        p.created_at AS transaction_date,
        p.amount,
        p.payment_method,
        p.status,
        u.full_name AS user_name,
        'Patient' AS user_type
    FROM 
        payments p
    JOIN
        patients u ON p.patient_id = u.patient_id
    WHERE 1=1
";

// Initialize arrays for prepared statement parameters and types
$params = [];
$types = '';

// Add filters to the query based on user input
if ($filter_payment_method !== 'all') {
    $sql .= " AND p.payment_method = ?";
    $params[] = $filter_payment_method;
    $types .= 's';
}

if ($filter_user_type === 'Patient') {
    // The query is already set up for patients, so no change is needed.
    // If we had a doctors table, we would add another condition here.
}

if (!empty($start_date)) {
    $sql .= " AND p.created_at >= ?";
    $params[] = $start_date;
    $types .= 's';
}

if (!empty($end_date)) {
    $sql .= " AND p.created_at <= ?";
    $params[] = $end_date;
    $types .= 's';
}

if (!empty($search_term)) {
    $sql .= " AND p.transaction_id LIKE ?";
    $search_param = '%' . $search_term . '%';
    $params[] = $search_param;
    $types .= 's';
}

// Order the results by transaction date.
$sql .= " ORDER BY p.created_at DESC";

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

<h1 class="text-3xl font-bold text-gray-800 mb-6">Payment History</h1>

<!-- Display a status message if it exists -->
<?php if (isset($message)): ?>
    <div class="mb-4 p-4 rounded-xl shadow-md <?php echo $message_type === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<!-- Filter and search form -->
<div class="bg-white p-6 rounded-xl shadow-md mb-6">
    <h2 class="text-xl font-semibold text-gray-700 mb-4">Filters & Search</h2>
    <form action="manage_payments.php" method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
        <div>
            <label for="search" class="block text-sm font-medium text-gray-700">Search by Transaction ID</label>
            <input type="text" name="search" id="search" value="<?php echo $search_term; ?>"
                   class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label for="payment_method" class="block text-sm font-medium text-gray-700">Payment Method</label>
            <select name="payment_method" id="payment_method"
                    class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="all" <?php echo ($filter_payment_method == 'all') ? 'selected' : ''; ?>>All</option>
                <option value="Credit Card" <?php echo ($filter_payment_method == 'Credit Card') ? 'selected' : ''; ?>>Credit Card</option>
                <option value="PayPal" <?php echo ($filter_payment_method == 'PayPal') ? 'selected' : ''; ?>>PayPal</option>
                <option value="Bank Transfer" <?php echo ($filter_payment_method == 'Bank Transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
            </select>
        </div>
        <div>
            <label for="user_type" class="block text-sm font-medium text-gray-700">User Type</label>
            <select name="user_type" id="user_type"
                    class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="all" <?php echo ($filter_user_type == 'all') ? 'selected' : ''; ?>>All</option>
                <option value="Patient" <?php echo ($filter_user_type == 'Patient') ? 'selected' : ''; ?>>Patient</option>
                <!-- Add more user types here if applicable, e.g., <option value="Doctor">Doctor</option> -->
            </select>
        </div>
        <div>
            <label for="start_date" class="block text-sm font-medium text-gray-700">Start Date</label>
            <input type="date" name="start_date" id="start_date" value="<?php echo $start_date; ?>"
                   class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label for="end_date" class="block text-sm font-medium text-gray-700">End Date</label>
            <input type="date" name="end_date" id="end_date" value="<?php echo $end_date; ?>"
                   class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div class="col-span-1 md:col-span-2 lg:col-span-5 flex items-center space-x-2">
            <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded-xl shadow-md hover:bg-blue-700 transition duration-300">
                <i class="fas fa-filter"></i> Apply Filters
            </button>
            <a href="manage_payments.php" class="w-full text-center bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-xl shadow-md hover:bg-gray-400 transition duration-300">
                <i class="fas fa-sync"></i> Reset
            </a>
            <!-- Export button (placeholder) -->
            <button type="button" class="w-full bg-indigo-600 text-white font-bold py-2 px-4 rounded-xl shadow-md hover:bg-indigo-700 transition duration-300">
                <i class="fas fa-file-export"></i> Export
            </button>
        </div>
    </form>
</div>

<!-- Payments table -->
<div class="bg-white p-6 rounded-xl shadow-md overflow-x-auto">
    <?php if ($result && $result->num_rows > 0): ?>
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Transaction ID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Service/Package</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Method</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php while ($payment = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($payment['transaction_id']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($payment['transaction_date']))); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">$<?php echo htmlspecialchars(number_format($payment['amount'], 2)); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($payment['user_name']); ?> (<?php echo htmlspecialchars($payment['user_type']); ?>)</td>
                        <td class="px-6 py-4 whitespace-nowrap">N/A</td> <!-- This column needs to be populated based on your specific logic -->
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($payment['payment_method']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                <?php 
                                    if ($payment['status'] === 'Completed') echo 'bg-green-100 text-green-800'; 
                                    elseif ($payment['status'] === 'Failed') echo 'bg-red-100 text-red-800'; 
                                    else echo 'bg-yellow-100 text-yellow-800'; 
                                ?>">
                                <?php echo htmlspecialchars($payment['status']); ?>
                            </span>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="text-gray-500 text-center">No payments found.</p>
    <?php endif; ?>
</div>

<?php
// Include the reusable footer file.
include 'footer.php';
?>
