<!-- This file contains the reusable HTML and CSS for the admin sidebar. -->
<div class="bg-gray-800 text-white w-64 min-h-screen p-4 flex flex-col justify-between shadow-lg">
    <div>
        <div class="text-3xl font-bold text-center mb-10 text-blue-400">Admin Panel</div>
        <nav>
            <ul>
                <li class="mb-2">
                    <a href="dashboard.php" class="flex items-center p-3 rounded-xl hover:bg-gray-700 transition duration-200">
                        <i class="fas fa-tachometer-alt mr-3"></i>
                        Dashboard
                    </a>
                </li>
                <li class="mb-2">
                    <a href="manage_specializations.php" class="flex items-center p-3 rounded-xl hover:bg-gray-700 transition duration-200">
                        <i class="fas fa-star mr-3"></i>
                        Manage Specializations
                    </a>
                </li>
                <li class="mb-2">
                    <a href="manage_packages.php" class="flex items-center p-3 rounded-xl hover:bg-gray-700 transition duration-200">
                        <i class="fas fa-box mr-3"></i>
                        Manage Health Packages
                    </a>
                </li>
                <li class="mb-2">
                    <a href="manage_announcements.php" class="flex items-center p-3 rounded-xl hover:bg-gray-700 transition duration-200">
                        <i class="fas fa-bullhorn mr-3"></i>
                        Manage Announcements
                    </a>
                </li>
                <li class="mb-2">
                    <a href="activity_logs.php" class="flex items-center p-3 rounded-xl hover:bg-gray-700 transition duration-200">
                        <i class="fas fa-file-alt mr-3"></i>
                        Activity Logs
                    </a>
                </li>
                <li class="mb-2">
                    <a href="reports.php" class="flex items-center p-3 rounded-xl hover:bg-gray-700 transition duration-200">
                        <i class="fas fa-chart-bar mr-3"></i>
                        Reports
                    </a>
                </li>
                <li class="mb-2">
                    <a href="manage_appointments.php" class="flex items-center p-3 rounded-xl hover:bg-gray-700 transition duration-200">
                        <i class="fas fa-calendar-alt mr-3"></i>
                        Manage Appointments
                    </a>
                </li>
                <li class="mb-2">
                    <a href="manage_doctors.php" class="flex items-center p-3 rounded-xl hover:bg-gray-700 transition duration-200">
                        <i class="fas fa-user-md mr-3"></i>
                        Manage Doctors
                    </a>
                </li>
                <li class="mb-2">
                    <a href="manage_patients.php" class="flex items-center p-3 rounded-xl hover:bg-gray-700 transition duration-200">
                        <i class="fas fa-procedures mr-3"></i>
                        Manage Patients
                    </a>
                </li>
                <li class="mb-2">
                    <a href="manage_subscriptions.php" class="flex items-center p-3 rounded-xl hover:bg-gray-700 transition duration-200">
                        <i class="fas fa-user-check mr-3"></i>
                        Subscriptions
                    </a>
                </li>
                <li class="mb-2">
                    <a href="manage_payments.php" class="flex items-center p-3 rounded-xl hover:bg-gray-700 transition duration-200">
                        <i class="fas fa-money-bill-wave mr-3"></i>
                        Payment History
                    </a>
                </li>
            </ul>
        </nav>
    </div>
    <div class="mt-auto">
        <a href="logout.php" class="flex items-center p-3 rounded-xl hover:bg-red-600 transition duration-200">
            <i class="fas fa-sign-out-alt mr-3"></i>
            Logout
        </a>
    </div>
</div>
