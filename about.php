<?php
// Start a session
session_start(); 

// This page doesn't require a database connection for this version,
// but it's good practice to include it if you plan on adding dynamic content later.
// require_once 'config/db_connect.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Online Medical Consultation</title>
    <link rel="stylesheet" href="assets/css/styles.css">
    <style>
        /* ABOUT SECTION */
        .about-section {
            padding: 4rem 2rem;
            max-width: 1000px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            margin-top: 2rem;
            margin-bottom: 2rem;
            text-align: center;
        }

        .about-section h2 {
            font-size: 2.5rem;
            color: #007bff;
            margin-bottom: 1.5rem;
        }

        .about-section p {
            font-size: 1.1rem;
            color: #555;
            line-height: 1.8;
            margin-bottom: 1rem;
        }

        .about-content {
            text-align: left;
            margin-top: 2rem;
        }

        .about-content h3 {
            text-align: center;
            color: #4facfe;
            font-size: 1.8rem;
            margin-top: 2rem;
            margin-bottom: 1rem;
        }

        .team-container {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 2rem;
        }

        .team-member {
            text-align: center;
            width: 200px;
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .team-member:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
            border: 3px solid #ffd700;
        }

        .team-member img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 10px;
            border: 3px solid #007bff;
        }

        .team-member h4 {
            color: #333;
            margin-bottom: 5px;
        }

        .team-member p {
            font-size: 0.9rem;
            color: #777;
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
        <a href="index.php">Home</a>
        <a href="about.php">About</a>
        <a href="contact.php">Contact</a>
        <a href="login.php">Login</a>
        <a href="register.php">Patient Registration</a>
    </nav>
</header>

<section class="hero">
    <h2>Empowering Your Health Journey</h2>
    <p>Learn more about our mission to provide accessible and reliable healthcare.</p>
</section>

<section class="about-section">
    <h2>Our Story</h2>
    <p>
        Founded on the principle that quality healthcare should be accessible to everyone, our platform was created to bridge the gap between patients and medical professionals. We believe that technology can break down geographical barriers and make it easier for people to get the care they need, when they need it.
    </p>

    <div class="about-content">
        <h3>Our Mission</h3>
        <p>
            To provide a seamless, secure, and user-friendly online platform for medical consultations, ensuring patient confidentiality and delivering expert advice from a network of certified doctors.
        </p>
        
        <h3>Our Vision</h3>
        <p>
            To be a leading provider of digital healthcare solutions, transforming how people access and manage their health, and fostering a healthier global community.
        </p>
    </div>

    <h3>Meet the Team</h3>
    <div class="team-container">
        <div class="team-member">
            <img src="http://localhost/online_medical_consultation/assets/images/WhatsApp%20Image%202025-08-08%20at%2023.58.43_98af5e23.jpg" alt="Team Member 1">
            <h4>Dr. Gokul Chandra Ghosh</h4>
            <p>Founder & CEO</p>
        </div>
        <div class="team-member">
            <img src="http://localhost/online_medical_consultation/assets/images/DSCN0121.JPG" alt="Team Member 2">
            <h4>Dr. Sanchita Ghosh</h4>
            <p>Chief Medical Officer</p>
        </div>
        <div class="team-member">
            <img src="http://localhost/online_medical_consultation/assets/images/DSCN0101.JPG" alt="Mainak Ghosh">
            <h4>Mainak Ghosh</h4>
            <p>Lead Developer</p>
        </div>
    </div>
</section>

<footer>
    <p>&copy; <?php echo date("Y"); ?> Online Medical Consultation. All rights reserved.</p>
</footer>

</body>
</html>
