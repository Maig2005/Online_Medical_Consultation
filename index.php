<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Medical Consultation</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>

<header>
    <h1>Online Medical Consultation</h1>
    <nav>
        <a href="index.php">Home</a>
        <a href="about.php">About</a>
        <a href="contact.php">Contact</a>
        <a href="login.php">Login</a>
        <a href="register.php">Patient Registration</a>
    </nav>
</header>

<section class="hero">
    <h2>Consult Doctors Anytime, Anywhere</h2>
    <p>Your health, our priority. Get expert advice without leaving your home.</p>
    <div class="buttons">
        <a href="login.php">Login</a>
        <a href="register.php">Register as Patient</a>
    </div>
</section>

<section class="roles">
    <div class="role-card">
        <h3>Patients</h3>
        <p>Book appointments, view prescriptions, and consult online with doctors.</p>
        <a href="register.php" class="btn">Get Started</a>
    </div>
    <div class="role-card">
        <h3>Doctors</h3>
        <p>Manage appointments, provide consultations, and write prescriptions.</p>
        <a href="login.php" class="btn">Login</a>
    </div>
    <div class="role-card">
        <h3>Admin</h3>
        <p>Manage doctors, patients, and appointments from one dashboard.</p>
        <a href="login.php" class="btn">Login</a>
    </div>
</section>

<footer>
    <p>&copy; <?php echo date("Y"); ?> Online Medical Consultation. All rights reserved.</p>
</footer>

</body>
</html>
