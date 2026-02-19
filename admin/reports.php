<?php
// Define the page title before including the header
$page_title = 'Reports';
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

// Fetch lists for filters (Doctors, Specializations)
$doctors = [];
// Corrected to concatenate first_name and last_name
$sql_doctors = "SELECT doctor_id, CONCAT(first_name, ' ', last_name) as full_name FROM doctors ORDER BY full_name";
$result_doctors = $conn->query($sql_doctors);
if ($result_doctors) {
    while ($row = $result_doctors->fetch_assoc()) {
        $doctors[] = $row;
    }
}

$specializations = [];
$sql_specializations = "SELECT id, specialization_name FROM specializations ORDER BY specialization_name";
$result_specializations = $conn->query($sql_specializations);
if ($result_specializations) {
    while ($row = $result_specializations->fetch_assoc()) {
        $specializations[] = $row;
    }
}

$conn->close();
?>

<!-- Main content container -->
<div class="container mx-auto p-6 bg-gray-100 min-h-screen">
    <div class="bg-white rounded-xl shadow-lg p-8">
        <h1 class="text-4xl font-bold text-gray-800 mb-6">Reports Dashboard</h1>
        <p class="text-gray-500 mb-8">Generate and download various reports for management and analysis.</p>

        <!-- Reports Tabs -->
        <div class="flex border-b border-gray-200 mb-8">
            <button class="tab-button text-gray-600 font-semibold py-4 px-6 block hover:text-blue-600 focus:outline-none text-lg border-b-2 border-transparent" data-target="appointments-report">
                Appointments Report
            </button>
            <button class="tab-button text-gray-600 font-semibold py-4 px-6 block hover:text-blue-600 focus:outline-none text-lg border-b-2 border-transparent" data-target="revenue-report">
                Revenue Report
            </button>
            <button class="tab-button text-gray-600 font-semibold py-4 px-6 block hover:text-blue-600 focus:outline-none text-lg border-b-2 border-transparent" data-target="user-growth-report">
                User Growth Report
            </button>
            <button class="tab-button text-gray-600 font-semibold py-4 px-6 block hover:text-blue-600 focus:outline-none text-lg border-b-2 border-transparent" data-target="package-performance-report">
                Package Performance Report
            </button>
        </div>

        <!-- Appointments Report Section -->
        <div id="appointments-report" class="tab-content bg-gray-50 p-6 rounded-xl shadow-inner mb-8 active">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">Appointments Report</h2>
            <p class="text-gray-500 mb-6">Filter and export a list of appointments.</p>
            <form action="export_appointments.php" method="get" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-end">
                <div>
                    <label for="app_start_date" class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" id="app_start_date" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                </div>
                <div>
                    <label for="app_end_date" class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" id="app_end_date" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                </div>
                <div>
                    <label for="doctor" class="block text-sm font-medium text-gray-700 mb-1">Doctor</label>
                    <select name="doctor_id" id="doctor" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                        <option value="">All Doctors</option>
                        <?php foreach ($doctors as $doctor): ?>
                            <option value="<?php echo htmlspecialchars($doctor['doctor_id']); ?>"><?php echo htmlspecialchars($doctor['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="specialization" class="block text-sm font-medium text-gray-700 mb-1">Specialization</label>
                    <select name="specialization_id" id="specialization" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                        <option value="">All Specializations</option>
                        <?php foreach ($specializations as $spec): ?>
                            <option value="<?php echo htmlspecialchars($spec['id']); ?>"><?php echo htmlspecialchars($spec['specialization_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" id="status" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                        <option value="">All Statuses</option>
                        <option value="Scheduled">Scheduled</option>
                        <option value="Completed">Completed</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="lg:col-span-1 md:col-span-2">
                    <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded-xl shadow-md hover:bg-blue-700 transition duration-300 flex items-center justify-center">
                        <i class="fas fa-download mr-2"></i> Export to CSV
                    </button>
                </div>
            </form>
        </div>

        <!-- Revenue Report Section -->
        <div id="revenue-report" class="tab-content bg-gray-50 p-6 rounded-xl shadow-inner mb-8 hidden">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">Revenue Report</h2>
            <p class="text-gray-500 mb-6">Generate a detailed report of total revenue and breakdowns.</p>
            <form action="export_revenue.php" method="get" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-end">
                <div>
                    <label for="rev_start_date" class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" id="rev_start_date" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                </div>
                <div>
                    <label for="rev_end_date" class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" id="rev_end_date" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                </div>
                <div class="lg:col-span-1 md:col-span-2">
                    <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded-xl shadow-md hover:bg-blue-700 transition duration-300 flex items-center justify-center">
                        <i class="fas fa-download mr-2"></i> Export to CSV
                    </button>
                </div>
            </form>
        </div>
        
        <!-- User Growth Report Section -->
        <div id="user-growth-report" class="tab-content bg-gray-50 p-6 rounded-xl shadow-inner mb-8 hidden">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">User Growth Report</h2>
            <p class="text-gray-500 mb-6">Track the number of new patients, doctors, and subscriptions over a period.</p>
            <form action="export_user_growth.php" method="get" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-end">
                <div>
                    <label for="ug_start_date" class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" id="ug_start_date" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                </div>
                <div>
                    <label for="ug_end_date" class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" id="ug_end_date" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                </div>
                <div class="lg:col-span-1 md:col-span-2">
                    <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded-xl shadow-md hover:bg-blue-700 transition duration-300 flex items-center justify-center">
                        <i class="fas fa-download mr-2"></i> Export to CSV
                    </button>
                </div>
            </form>
        </div>

        <!-- Package Performance Report Section -->
        <div id="package-performance-report" class="tab-content bg-gray-50 p-6 rounded-xl shadow-inner mb-8 hidden">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">Package Performance Report</h2>
            <p class="text-gray-500 mb-6">Analyze which health packages are performing best.</p>
            <form action="export_package_performance.php" method="get" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-end">
                <div>
                    <label for="pp_start_date" class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" id="pp_start_date" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                </div>
                <div>
                    <label for="pp_end_date" class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" name="end_date" id="pp_end_date" class="w-full px-3 py-2 border border-gray-300 rounded-xl">
                </div>
                <div class="lg:col-span-1 md:col-span-2">
                    <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded-xl shadow-md hover:bg-blue-700 transition duration-300 flex items-center justify-center">
                        <i class="fas fa-download mr-2"></i> Export to CSV
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const tabButtons = document.querySelectorAll('.tab-button');
        const tabContents = document.querySelectorAll('.tab-content');

        tabButtons.forEach(button => {
            button.addEventListener('click', () => {
                // Deactivate all buttons and hide all content
                tabButtons.forEach(btn => {
                    btn.classList.remove('text-blue-600', 'border-blue-600');
                    btn.classList.add('text-gray-600', 'border-transparent');
                });
                tabContents.forEach(content => {
                    content.classList.add('hidden');
                });

                // Activate the clicked button and show its content
                const targetId = button.getAttribute('data-target');
                const targetContent = document.getElementById(targetId);
                
                button.classList.add('text-blue-600', 'border-blue-600');
                button.classList.remove('text-gray-600', 'border-transparent');
                targetContent.classList.remove('hidden');
            });
        });

        // Activate the first tab on page load
        if (tabButtons.length > 0) {
            tabButtons[0].click();
        }
    });
</script>

<?php include 'footer.php'; ?>
