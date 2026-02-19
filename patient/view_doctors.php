<?php
// ================================================================
// --- FILE: patient/view_doctors.php ---
// DESCRIPTION:
// This page displays a list of all doctors, grouped by department,
// and allows a patient to search for and book appointments with them.
// The 'approved' status check has been removed.
// ================================================================

// Start a session
session_start();

// Check if the user is logged in and is a patient, if not then redirect to login page
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_type"] !== 'patient') {
    header("location: ../login.php");
    exit;
}

// Include database connection file
require_once '../config/db_connect.php';

// Initialize variables for doctor data and search
$grouped_doctors = [];
$error_message = "";
$search_query = "";

// Start with a base SQL query to select all doctors. The `approved = 1` condition has been removed.
$sql = "SELECT doctor_id, first_name, last_name, specialization, department, qualification, experience_years 
        FROM doctors 
        WHERE 1=1"; // This is a safe starting point for conditional WHERE clauses

// Check if a search query was submitted
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_query = trim($_GET['search']);
    // Sanitize the search query to prevent SQL injection
    $sanitized_search_query = "%" . mysqli_real_escape_string($conn, $search_query) . "%";

    // Add search conditions to the SQL query
    $sql .= " AND (first_name LIKE ? OR last_name LIKE ? OR specialization LIKE ? OR department LIKE ?)";
}

// Order the results first by department, then by doctor's first name for a clean display
$sql .= " ORDER BY department, first_name ASC";

if ($stmt = mysqli_prepare($conn, $sql)) {
    // If there is a search query, bind the parameters
    if (!empty($search_query)) {
        mysqli_stmt_bind_param($stmt, "ssss", $sanitized_search_query, $sanitized_search_query, $sanitized_search_query, $sanitized_search_query);
    }
    
    // Attempt to execute the prepared statement
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);

        // Check if there are doctors to display
        if (mysqli_num_rows($result) > 0) {
            // Fetch all doctor records and group them by department
            while ($row = mysqli_fetch_assoc($result)) {
                $department = $row['department'];
                // If this is the first doctor for this department, create a new array for it
                if (!isset($grouped_doctors[$department])) {
                    $grouped_doctors[$department] = [];
                }
                // Add the current doctor to their department's array
                $grouped_doctors[$department][] = $row;
            }
        } else {
            $error_message = "No doctors found matching your search criteria.";
        }
    } else {
        $error_message = "Oops! Something went wrong. Please try again later.";
    }
    mysqli_stmt_close($stmt);
} else {
    $error_message = "Oops! Something went wrong. Please try again later.";
}

// Close the database connection
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Doctors</title>
    <link rel="stylesheet" href="../assets/css/styles.css">
    <style>
        /* Main container for the doctor list */
        .doctors-container {
            padding: 2rem;
            max-width: 1200px;
            margin: 2rem auto;
        }

        .doctors-container h2 {
            width: 100%;
            text-align: center;
            color: #007bff;
            margin-bottom: 2rem;
        }
        
        .department-group {
            margin-bottom: 3rem;
        }

        .department-group h3 {
            color: #0056b3;
            border-bottom: 2px solid #0056b3;
            padding-bottom: 10px;
            margin-bottom: 1.5rem;
            font-size: 1.8rem;
        }

        /* Container for cards within a department group */
        .doctor-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            justify-items: center;
        }

        /* Search form styling */
        .search-container {
            width: 100%;
            text-align: center;
            margin-bottom: 2rem;
        }

        .search-container input[type="text"] {
            width: 70%;
            max-width: 500px;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px 0 0 8px;
            outline: none;
            font-size: 1rem;
        }

        .search-container button {
            padding: 12px 20px;
            background-color: #007bff;
            color: white;
            border: 1px solid #007bff;
            border-radius: 0 8px 8px 0;
            cursor: pointer;
            transition: background-color 0.3s ease;
            font-size: 1rem;
        }

        .search-container button:hover {
            background-color: #0056b3;
        }

        /* Doctor card styling */
        .doctor-card {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            padding: 2rem;
            text-align: left;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            width: 100%;
        }

        .doctor-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.3);
        }

        .doctor-card h4 {
            color: #28a745;
            margin-bottom: 0.5rem;
            font-size: 1.4rem;
        }
        
        .doctor-card p {
            margin: 0.5rem 0;
            color: #555;
            font-size: 1rem;
        }

        .doctor-card .btn {
            display: inline-block;
            margin-top: 1.5rem;
            padding: 12px 24px;
            background-color: #28a745;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }
        
        .doctor-card .btn:hover {
            background-color: #218838;
        }
        
        /* Message styling */
        .message {
            text-align: center;
            font-size: 1.2rem;
            color: #777;
            padding: 2rem;
        }

        /* FOOTER */
        footer {
            background: rgba(0, 0, 0, 0.6);
            color: white;
            text-align: center;
            padding: 1.5rem;
            margin-top: auto;
        }
    </style>
</head>
<body>
<header>
    <h1>Online Medical Consultation</h1>
    <nav>
        <a href="../index.php">Home</a>
        <a href="../about.php">About</a>
        <a href="../contact.php">Contact</a>
        <a href="dashboard.php" class="back-btn">Back to Dashboard</a>
        <a href="../logout.php" class="logout-btn">Logout</a>
    </nav>
</header>

<main class="doctors-container">
    <h2>Available Doctors</h2>

    <div class="search-container">
        <form action="view_doctors.php" method="get">
            <input type="text" name="search" placeholder="Search by name, specialization, or department..." value="<?php echo htmlspecialchars($search_query); ?>">
            <button type="submit">Search</button>
        </form>
    </div>

    <?php if (!empty($grouped_doctors)): ?>
        <?php foreach ($grouped_doctors as $department_name => $doctors_in_department): ?>
            <div class="department-group">
                <h3>Department of <?php echo htmlspecialchars($department_name); ?></h3>
                <div class="doctor-cards-grid">
                    <?php foreach ($doctors_in_department as $doctor): ?>
                        <div class="doctor-card">
                            <h4>Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?></h4>
                            <p><strong>Specialization:</strong> <?php echo htmlspecialchars($doctor['specialization']); ?></p>
                            <p><strong>Qualification:</strong> <?php echo htmlspecialchars($doctor['qualification']); ?></p>
                            <p><strong>Experience:</strong> <?php echo htmlspecialchars($doctor['experience_years']); ?> years</p>
                            <a href="book_appointment.php?doctor_id=<?php echo htmlspecialchars($doctor['doctor_id']); ?>" class="btn">Book Appointment</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p class="message"><?php echo htmlspecialchars($error_message); ?></p>
    <?php endif; ?>
</main>

<footer>
    <p>&copy; <?php echo date("Y"); ?> Online Medical Consultation. All rights reserved.</p>
</footer>
</body>
</html>
