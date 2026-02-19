<?php
// Start a session
session_start();

$name = $email = $subject = $message = "";
$name_err = $email_err = $subject_err = $message_err = "";
$success_message = "";

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate name
    if (empty(trim($_POST["name"]))) {
        $name_err = "Please enter your name.";
    } else {
        $name = trim($_POST["name"]);
    }

    // Validate email
    if (empty(trim($_POST["email"]))) {
        $email_err = "Please enter your email address.";
    } elseif (!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)) {
        $email_err = "Please enter a valid email address.";
    } else {
        $email = trim($_POST["email"]);
    }
    
    // Validate subject
    if (empty(trim($_POST["subject"]))) {
        $subject_err = "Please enter a subject.";
    } else {
        $subject = trim($_POST["subject"]);
    }

    // Validate message
    if (empty(trim($_POST["message"]))) {
        $message_err = "Please enter your message.";
    } else {
        $message = trim($_POST["message"]);
    }

    // If there are no errors, pretend to process the form
    if (empty($name_err) && empty($email_err) && empty($subject_err) && empty($message_err)) {
        // In a real application, you would connect to a mail server here
        // and send the email. For this example, we'll just show a success message.
        $success_message = "Thank you! Your message has been sent. We will get back to you shortly.";
        
        // Clear the form fields after successful submission
        $name = $email = $subject = $message = "";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Online Medical Consultation</title>
    <link rel="stylesheet" href="assets/css/styles.css">
    <style>
        /* CONTACT SECTION */
        .contact-section {
            padding: 4rem 2rem;
            max-width: 1100px; /* Increased the max-width for a wider box */
            width: 90%; /* Use a percentage for better responsiveness */
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.25); /* Stronger shadow for a highlighted look */
            margin-top: 2rem;
            margin-bottom: 2rem;
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease; /* Added a smooth transition */
        }
        
        .contact-section:hover {
            transform: translateY(-5px); /* Lift the box on hover */
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.35); /* Enhance the shadow on hover */
        }

        .contact-section h2 {
            font-size: 2.5rem;
            color: #007bff;
            margin-bottom: 1.5rem;
        }

        .contact-form {
            text-align: left;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-size: 1rem;
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ced4da;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        .form-group textarea {
            resize: vertical;
        }

        .error-message {
            color: #dc3545;
            font-size: 0.9rem;
            margin-top: 0.25rem;
            display: block;
        }

        .success-message {
            color: #28a745;
            font-size: 1rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .btn-submit {
            background-color: #007bff;
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.1rem;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .btn-submit:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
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
    <h2>Get in Touch with Us</h2>
    <p>We're here to answer your questions and assist you.</p>
</section>

<section class="contact-section">
    <h2>Contact Us</h2>
    <?php if (!empty($success_message)): ?>
        <p class="success-message"><?php echo $success_message; ?></p>
    <?php endif; ?>
    
    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" class="contact-form">
        <div class="form-group">
            <label for="name">Your Name</label>
            <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($name); ?>">
            <span class="error-message"><?php echo $name_err; ?></span>
        </div>

        <div class="form-group">
            <label for="email">Your Email</label>
            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>">
            <span class="error-message"><?php echo $email_err; ?></span>
        </div>

        <div class="form-group">
            <label for="subject">Subject</label>
            <input type="text" id="subject" name="subject" class="form-control" value="<?php echo htmlspecialchars($subject); ?>">
            <span class="error-message"><?php echo $subject_err; ?></span>
        </div>

        <div class="form-group">
            <label for="message">Message</label>
            <textarea id="message" name="message" class="form-control" rows="5"><?php echo htmlspecialchars($message); ?></textarea>
            <span class="error-message"><?php echo $message_err; ?></span>
        </div>

        <button type="submit" class="btn-submit">Send Message</button>
    </form>
</section>

<footer>
    <p>&copy; <?php echo date("Y"); ?> Online Medical Consultation. All rights reserved.</p>
</footer>

</body>
</html>
